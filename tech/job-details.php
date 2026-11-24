<?php
/**
 * ZestFlow - Job Card Detail, Status Progression & Parts Consumption
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role([ROLE_ADMIN, ROLE_TECHNICIAN]);
$user = current_user();
$db = Database::getConnection();

const STAGE_ORDER = ['Received', 'Diagnostic', 'Awaiting Approval', 'In-Repair', 'Ready for Pickup', 'Completed'];

$jobId = trim($_GET['id'] ?? '');
if (empty($jobId)) {
    set_flash_message('danger', 'No job specified.');
    redirect('/tech/dashboard.php');
}

function fetch_job(PDO $db, string $jobId): ?array {
    $stmt = $db->prepare("
        SELECT j.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
               t.full_name AS technician_name, t.commission_rate
        FROM job_cards j
        JOIN users u ON j.customer_id = u.user_id
        LEFT JOIN users t ON j.technician_id = t.user_id
        WHERE j.job_id = :job_id
        LIMIT 1
    ");
    $stmt->execute([':job_id' => $jobId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$job = fetch_job($db, $jobId);
if (!$job) {
    set_flash_message('danger', "Job <strong>$jobId</strong> was not found.");
    redirect('/tech/dashboard.php');
}

// Technicians may only manage jobs they've personally claimed
if ($user['role_id'] === ROLE_TECHNICIAN && (int)$job['technician_id'] !== (int)$user['id']) {
    set_flash_message('warning', 'You can only manage jobs assigned to you. Claim it from the Open Queue first.');
    redirect('/tech/queue.php');
}

$error = '';

// Closed jobs are read-only; once the invoice exists (Ready for Pickup) prices are frozen
// so the invoice, the job and the technician's commission can never disagree.
$jobIsClosed    = in_array($job['status'], ['Completed', 'Cancelled'], true);
$pricingLocked  = $jobIsClosed || $job['status'] === 'Ready for Pickup';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($jobIsClosed && in_array($action, ['update_details', 'add_part', 'advance_status', 'cancel_job'], true)) {
        set_flash_message('warning', "Job <strong>" . sanitize($jobId) . "</strong> is {$job['status']} and can no longer be changed.");
        redirect('/tech/job-details.php?id=' . urlencode($jobId));
    }
    if ($pricingLocked && $action === 'add_part') {
        set_flash_message('warning', 'The invoice for this job has already been issued, so parts can no longer be added.');
        redirect('/tech/job-details.php?id=' . urlencode($jobId));
    }

    if ($action === 'update_details') {
        $diagnosticNotes = trim($_POST['diagnostic_notes'] ?? '');
        $estimatedCost   = (float)($_POST['estimated_cost'] ?? 0);
        $laborFee        = (float)($_POST['labor_fee'] ?? $job['labor_fee']);
        $customerApproved = isset($_POST['customer_approved']) ? 1 : 0;

        // After invoicing only the notes may change; keep the billed figures as they are
        if ($pricingLocked) {
            $estimatedCost    = (float)$job['estimated_cost'];
            $laborFee         = (float)$job['labor_fee'];
            $customerApproved = (int)$job['customer_approved'];
        }

        if ($laborFee < 0 || $estimatedCost < 0) {
            set_flash_message('danger', 'Labor fee and estimated cost cannot be negative.');
            redirect('/tech/job-details.php?id=' . urlencode($jobId));
        }

        $stmt = $db->prepare("
            UPDATE job_cards
            SET diagnostic_notes = :notes, estimated_cost = :est_cost, labor_fee = :labor_fee, customer_approved = :approved
            WHERE job_id = :job_id
        ");
        $stmt->execute([
            ':notes'    => $diagnosticNotes,
            ':est_cost' => $estimatedCost,
            ':labor_fee'=> $laborFee,
            ':approved' => $customerApproved,
            ':job_id'   => $jobId
        ]);

        set_flash_message('success', 'Job details updated.');
        redirect('/tech/job-details.php?id=' . urlencode($jobId));
    }

    if ($action === 'add_part') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty    = max(1, (int)($_POST['quantity'] ?? 1));

        $itemStmt = $db->prepare("SELECT * FROM inventory WHERE item_id = :id LIMIT 1");
        $itemStmt->execute([':id' => $itemId]);
        $item = $itemStmt->fetch();

        if (!$item) {
            $error = 'Selected part could not be found.';
        } elseif ($item['quantity'] < $qty) {
            $error = "Insufficient stock for {$item['part_name']} (only {$item['quantity']} available).";
        } else {
            $db->beginTransaction();
            try {
                $insertPart = $db->prepare("
                    INSERT INTO job_parts (job_id, item_id, quantity, unit_price)
                    VALUES (:job_id, :item_id, :qty, :price)
                ");
                $insertPart->execute([
                    ':job_id' => $jobId,
                    ':item_id'=> $itemId,
                    ':qty'    => $qty,
                    ':price'  => $item['selling_price']
                ]);

                // Guarded decrement: fails instead of going negative if another job took the last units
                $decrementStmt = $db->prepare("UPDATE inventory SET quantity = quantity - :qty WHERE item_id = :id AND quantity >= :qty_check");
                $decrementStmt->execute([':qty' => $qty, ':id' => $itemId, ':qty_check' => $qty]);
                if ($decrementStmt->rowCount() === 0) {
                    throw new RuntimeException("Insufficient stock for {$item['part_name']}; it was just used on another job.");
                }

                $db->commit();
                set_flash_message('success', "Added {$qty}x " . sanitize($item['part_name']) . " to this job.");
            } catch (PDOException $e) { // must precede RuntimeException: PDOException extends it
                $db->rollBack();
                $error = 'Failed to add part: ' . $e->getMessage();
            } catch (RuntimeException $e) {
                $db->rollBack();
                $error = $e->getMessage();
            }
        }

        if (empty($error)) {
            redirect('/tech/job-details.php?id=' . urlencode($jobId));
        }
    }

    if ($action === 'advance_status') {
        $currentIndex = array_search($job['status'], STAGE_ORDER, true);
        $nextStatus = ($currentIndex !== false && $currentIndex < count(STAGE_ORDER) - 1)
            ? STAGE_ORDER[$currentIndex + 1]
            : null;

        if ($nextStatus === 'In-Repair' && (int)$job['customer_approved'] !== 1 && $job['status'] === 'Awaiting Approval') {
            $error = 'Customer must approve the quote before repair can begin. Check "Customer Approved" in the details form first.';
        } elseif ($nextStatus === null) {
            $error = 'This job has no further stage to advance to.';
        } else {
            $db->beginTransaction();
            try {
                if ($nextStatus === 'Completed') {
                    $rate = (float)($job['commission_rate'] ?? 0);
                    $commission = round((float)$job['labor_fee'] * ($rate / 100), 2);
                    $stmt = $db->prepare("
                        UPDATE job_cards SET status = :status, technician_commission = :commission, completed_at = NOW()
                        WHERE job_id = :job_id
                    ");
                    $stmt->execute([':status' => $nextStatus, ':commission' => $commission, ':job_id' => $jobId]);
                } else {
                    $stmt = $db->prepare("UPDATE job_cards SET status = :status WHERE job_id = :job_id");
                    $stmt->execute([':status' => $nextStatus, ':job_id' => $jobId]);
                }

                // Auto-generate the billing invoice once a job is ready for pickup (if not already created)
                if ($nextStatus === 'Ready for Pickup') {
                    $existsStmt = $db->prepare("SELECT invoice_id FROM invoices WHERE job_id = :job_id LIMIT 1");
                    $existsStmt->execute([':job_id' => $jobId]);
                    if (!$existsStmt->fetch()) {
                        $partsStmt = $db->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM job_parts WHERE job_id = :job_id");
                        $partsStmt->execute([':job_id' => $jobId]);
                        $partsCost = (float)$partsStmt->fetchColumn();

                        $taxRateStmt = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'tax_rate'");
                        $taxRate = (float)($taxRateStmt->fetchColumn() ?: 0);

                        $laborCost = (float)$job['labor_fee'];
                        $taxAmount = round(($laborCost + $partsCost) * ($taxRate / 100), 2);
                        $totalAmount = $laborCost + $partsCost + $taxAmount;

                        $invoiceNumber = generate_reference_id('INV');
                        $insertInv = $db->prepare("
                            INSERT INTO invoices (invoice_number, job_id, customer_id, labor_cost, parts_cost, tax_amount, discount_amount, total_amount, payment_status)
                            VALUES (:inv_num, :job_id, :cust_id, :labor, :parts, :tax, 0.00, :total, 'Unpaid')
                        ");
                        $insertInv->execute([
                            ':inv_num' => $invoiceNumber,
                            ':job_id'  => $jobId,
                            ':cust_id' => $job['customer_id'],
                            ':labor'   => $laborCost,
                            ':parts'   => $partsCost,
                            ':tax'     => $taxAmount,
                            ':total'   => $totalAmount
                        ]);
                    }
                }

                $db->commit();
                set_flash_message('success', "Job advanced to <strong>$nextStatus</strong>.");
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Failed to advance status: ' . $e->getMessage();
            }
        }

        if (empty($error)) {
            redirect('/tech/job-details.php?id=' . urlencode($jobId));
        }
    }

    if ($action === 'cancel_job') {
        $stmt = $db->prepare("UPDATE job_cards SET status = 'Cancelled' WHERE job_id = :job_id");
        $stmt->execute([':job_id' => $jobId]);
        set_flash_message('warning', "Job <strong>$jobId</strong> was cancelled.");
        redirect('/tech/job-details.php?id=' . urlencode($jobId));
    }

    // Refresh job data after any handled POST that didn't redirect (i.e. an error occurred)
    $job = fetch_job($db, $jobId);
}

$parts = $db->prepare("
    SELECT jp.*, i.part_name, i.part_sku
    FROM job_parts jp
    JOIN inventory i ON jp.item_id = i.item_id
    WHERE jp.job_id = :job_id
    ORDER BY jp.added_at ASC
");
$parts->execute([':job_id' => $jobId]);
$parts = $parts->fetchAll();
$partsTotal = array_sum(array_column($parts, 'subtotal'));

$inventoryItems = $db->query("SELECT * FROM inventory WHERE quantity > 0 ORDER BY part_name ASC")->fetchAll();

$currentIndex = array_search($job['status'], STAGE_ORDER, true);
$nextStatus = ($currentIndex !== false && $currentIndex < count(STAGE_ORDER) - 1) ? STAGE_ORDER[$currentIndex + 1] : null;
$isClosed = in_array($job['status'], ['Completed', 'Cancelled'], true);

$pageTitle = "Job Card: " . $jobId;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon"><?= icon('x-circle') ?></span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
            <div>
                <h2 class="font-mono"><?= sanitize($jobId) ?></h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem; margin-top: 0.25rem;">
                    <?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?> &middot;
                    Customer: <strong><?= sanitize($job['customer_name']) ?></strong>
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <?= get_job_status_badge($job['status']) ?>
                <a href="<?= BASE_URL ?>/tech/dashboard.php" class="btn btn-secondary btn-sm"><?= icon('arrow-left') ?> Board</a>
            </div>
        </div>

        <div class="grid grid-cols-3" style="gap: 1.5rem; align-items: start;">
            <!-- Left: Job Info & Status Progression -->
            <div style="grid-column: span 2; display: flex; flex-direction: column; gap: 1.5rem;">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('clipboard-list') ?> Repair Progress</h3>
                    </div>

                    <div class="repair-tracker" style="margin: 1.5rem 0;">
                        <div class="tracker-line">
                            <div class="tracker-line-progress" style="width: <?= $currentIndex !== false ? min(100, ($currentIndex / 4) * 100) : 0 ?>%;"></div>
                        </div>
                        <?php foreach (STAGE_ORDER as $i => $stage): ?>
                            <div class="tracker-step <?= $currentIndex !== false && $currentIndex >= $i ? ($currentIndex == $i ? 'active' : 'completed') : '' ?>">
                                <div class="tracker-icon"><?= $i + 1 ?></div>
                                <span class="tracker-label"><?= sanitize($stage) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($isClosed): ?>
                        <p style="text-align: center; color: var(--text-muted); padding: 0.5rem 0;">
                            This job is <?= sanitize($job['status']) ?> and no longer editable.
                        </p>
                    <?php else: ?>
                        <div style="display: flex; gap: 0.75rem; justify-content: center; margin-top: 1rem;">
                            <?php if ($nextStatus): ?>
                                <form action="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($jobId) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="advance_status">
                                    <button type="submit" class="btn btn-primary">
                                        Advance to: <?= sanitize($nextStatus) ?> <?= icon('arrow-right') ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form action="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($jobId) ?>" method="POST" onsubmit="return confirm('Cancel this job? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel_job">
                                <button type="submit" class="btn btn-danger">Cancel Job</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('activity') ?> Diagnostics &amp; Quote</h3>
                    </div>
                    <form action="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($jobId) ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_details">

                        <div class="form-group">
                            <label class="form-label" for="diagnostic_notes">Diagnostic Notes</label>
                            <textarea id="diagnostic_notes" name="diagnostic_notes" class="form-control" <?= $isClosed ? 'disabled' : '' ?>><?= sanitize($job['diagnostic_notes']) ?></textarea>
                        </div>

                        <div class="grid grid-cols-2" style="gap: 1rem;">
                            <div class="form-group">
                                <label class="form-label" for="labor_fee">Labor Fee (Rs.)</label>
                                <input type="number" step="0.01" id="labor_fee" name="labor_fee" class="form-control" value="<?= sanitize((string)$job['labor_fee']) ?>" <?= $pricingLocked ? 'disabled' : '' ?> min="0">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="estimated_cost">Estimated / Quoted Cost (Rs.)</label>
                                <input type="number" step="0.01" id="estimated_cost" name="estimated_cost" class="form-control" value="<?= sanitize((string)$job['estimated_cost']) ?>" <?= $pricingLocked ? 'disabled' : '' ?> min="0">
                            </div>
                        </div>

                        <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.9rem; color: var(--text-secondary); margin: 0.75rem 0 1.25rem 0;">
                            <input type="checkbox" name="customer_approved" value="1" <?= $job['customer_approved'] ? 'checked' : '' ?> <?= $pricingLocked ? 'disabled' : '' ?>>
                            Customer has approved this diagnostic quote
                        </label>

                        <?php if (!$isClosed): ?>
                            <button type="submit" class="btn btn-secondary btn-block">Save Details</button>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('briefcase') ?> Parts Used (<?= count($parts) ?>)</h3>
                    </div>

                    <?php if (!empty($parts)): ?>
                        <div class="table-responsive" style="margin-bottom: 1.25rem;">
                            <table class="table">
                                <thead>
                                    <tr><th>Part</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($parts as $p): ?>
                                        <tr>
                                            <td><strong><?= sanitize($p['part_name']) ?></strong> <span class="font-mono" style="font-size: 0.75rem; color: var(--text-muted);">(<?= sanitize($p['part_sku']) ?>)</span></td>
                                            <td><?= (int)$p['quantity'] ?></td>
                                            <td><?= format_currency($p['unit_price']) ?></td>
                                            <td><strong><?= format_currency($p['subtotal']) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr><td colspan="3" style="text-align: right;">Parts Total</td><td><strong style="color: var(--primary);"><?= format_currency($partsTotal) ?></strong></td></tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php else: ?>
                        <?= empty_state('package', 'No parts consumed yet.') ?>
                    <?php endif; ?>

                    <?php if (!$pricingLocked): ?>
                        <form action="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($jobId) ?>" method="POST" style="display: flex; gap: 0.75rem; align-items: flex-end;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_part">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label class="form-label" for="item_id">Add Part from Inventory</label>
                                <select id="item_id" name="item_id" class="form-control" required>
                                    <option value="">-- Select Part --</option>
                                    <?php foreach ($inventoryItems as $item): ?>
                                        <option value="<?= $item['item_id'] ?>">
                                            <?= sanitize($item['part_name']) ?> (<?= (int)$item['quantity'] ?> in stock &middot; <?= format_currency($item['selling_price']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="width: 100px; margin-bottom: 0;">
                                <label class="form-label" for="quantity">Qty</label>
                                <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Add</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Customer & Device Summary -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('user') ?> Customer</h3></div>
                    <p><strong><?= sanitize($job['customer_name']) ?></strong></p>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;"><?= sanitize($job['customer_phone']) ?></p>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;"><?= sanitize($job['customer_email']) ?></p>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('laptop') ?> Device</h3></div>
                    <p><strong><?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?></strong></p>
                    <p style="color: var(--text-secondary); font-size: 0.85rem;"><?= sanitize($job['device_type']) ?></p>
                    <p class="font-mono" style="font-size: 0.85rem; margin-top: 0.5rem;">SN: <?= sanitize($job['serial_number']) ?></p>
                    <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.5rem;"><?= sanitize($job['physical_condition']) ?></p>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('file-text') ?> Reported Issue</h3></div>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;"><?= sanitize($job['reported_issue']) ?></p>
                </div>

                <?php if ($job['technician_commission'] !== null): ?>
                    <div class="card" style="border-color: var(--status-success-border);">
                        <div class="card-header"><h3 class="card-title"><?= icon('wallet') ?> Technician Commission</h3></div>
                        <div class="stat-value"><?= format_currency($job['technician_commission']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
