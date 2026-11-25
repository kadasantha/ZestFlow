<?php
/**
 * ZestFlow - Admin Invoices & Billing Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

const INVOICE_PAYMENT_STATUSES = ['Unpaid', 'Paid', 'Partial', 'Cancelled'];
const INVOICE_PAYMENT_METHODS  = ['Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'Online'];

// Filter tab (kept across the update redirect)
$filter = $_GET['status'] ?? 'All';
if ($filter !== 'All' && !in_array($filter, INVOICE_PAYMENT_STATUSES, true)) {
    $filter = 'All';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_payment') {
    require_csrf();
    $invoiceId = (int)($_POST['invoice_id'] ?? 0);
    $status    = $_POST['payment_status'] ?? '';
    $method    = $_POST['payment_method'] ?? '';
    $back      = '/admin/invoices.php?status=' . urlencode($filter);

    if (!in_array($status, INVOICE_PAYMENT_STATUSES, true)) {
        set_flash_message('danger', 'Please choose a valid payment status.');
        redirect($back);
    }
    if (in_array($status, ['Paid', 'Partial'], true) && !in_array($method, INVOICE_PAYMENT_METHODS, true)) {
        set_flash_message('warning', "Choose how the customer paid before marking the invoice as $status.");
        redirect($back);
    }

    if ($status === 'Paid') {
        // Keep the original payment time if it was already paid
        $stmt = $db->prepare("UPDATE invoices SET payment_status = 'Paid', payment_method = :method, paid_at = COALESCE(paid_at, NOW()) WHERE invoice_id = :id");
        $stmt->execute([':method' => $method, ':id' => $invoiceId]);
    } elseif ($status === 'Partial') {
        $stmt = $db->prepare("UPDATE invoices SET payment_status = 'Partial', payment_method = :method, paid_at = NULL WHERE invoice_id = :id");
        $stmt->execute([':method' => $method, ':id' => $invoiceId]);
    } else {
        $stmt = $db->prepare("UPDATE invoices SET payment_status = :status, payment_method = NULL, paid_at = NULL WHERE invoice_id = :id");
        $stmt->execute([':status' => $status, ':id' => $invoiceId]);
    }

    $numStmt = $db->prepare("SELECT invoice_number FROM invoices WHERE invoice_id = :id");
    $numStmt->execute([':id' => $invoiceId]);
    $invoiceNumber = $numStmt->fetchColumn();

    if ($invoiceNumber) {
        set_flash_message('success', "Invoice <strong>" . sanitize($invoiceNumber) . "</strong> marked as <strong>$status</strong>.");
    } else {
        set_flash_message('warning', 'Invoice not found.');
    }
    redirect($back);
}

// Counts for the filter tabs
$tabs = ['All' => 0] + array_fill_keys(INVOICE_PAYMENT_STATUSES, 0);
foreach ($db->query("SELECT payment_status, COUNT(*) AS n FROM invoices GROUP BY payment_status") as $row) {
    $tabs[$row['payment_status']] = (int)$row['n'];
    $tabs['All'] += (int)$row['n'];
}

$sql = "
    SELECT i.*, u.full_name AS customer_name, j.device_brand, j.device_model, j.status AS job_status
    FROM invoices i
    JOIN users u ON i.customer_id = u.user_id
    JOIN job_cards j ON i.job_id = j.job_id
";
if ($filter !== 'All') {
    $stmt = $db->prepare($sql . " WHERE i.payment_status = :status ORDER BY i.created_at DESC");
    $stmt->execute([':status' => $filter]);
} else {
    $stmt = $db->query($sql . " ORDER BY FIELD(i.payment_status, 'Unpaid', 'Partial', 'Paid', 'Cancelled'), i.created_at DESC");
}
$invoices = $stmt->fetchAll();

$pageTitle = "Invoices & Billing Ledger";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="chip-row" style="margin-bottom: 1.25rem;" role="navigation" aria-label="Filter invoices by payment status">
            <?php foreach ($tabs as $tab => $n): ?>
                <a href="?status=<?= urlencode($tab) ?>" class="chip <?= $filter === $tab ? 'active' : '' ?>"><?= $tab ?> &nbsp;<span style="opacity: 0.7;"><?= (int)$n ?></span></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('credit-card') ?> Billing &amp; Invoices Ledger</h3>
            </div>

            <?php if (empty($invoices)): ?>
                <?= empty_state('file-text', 'No invoices in this list.', 'Invoices are created when a repair reaches Ready for Pickup.') ?>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Job Card</th>
                            <th>Customer</th>
                            <th>Device</th>
                            <th>Labor</th>
                            <th>Parts</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment Method</th>
                            <th>Update Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td><strong class="font-mono"><?= sanitize($inv['invoice_number']) ?></strong><br><span style="font-size: 0.75rem; color: var(--text-muted);"><?= format_date($inv['created_at']) ?></span></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/index.php?job_query=<?= urlencode($inv['job_id']) ?>#tracker" class="font-mono" target="_blank"><?= sanitize($inv['job_id']) ?></a>
                                    <div style="margin-top: 0.3rem;"><?= get_job_status_badge($inv['job_status']) ?></div>
                                </td>
                                <td><?= sanitize($inv['customer_name']) ?></td>
                                <td><?= sanitize($inv['device_brand']) ?> <?= sanitize($inv['device_model']) ?></td>
                                <td><?= format_currency($inv['labor_cost']) ?></td>
                                <td><?= format_currency($inv['parts_cost']) ?></td>
                                <td><strong style="color: var(--primary);"><?= format_currency($inv['total_amount']) ?></strong></td>
                                <td><?= get_invoice_status_badge($inv['payment_status']) ?></td>
                                <td>
                                    <?= sanitize($inv['payment_method'] ?? '-') ?>
                                    <?php if (!empty($inv['paid_at'])): ?>
                                        <br><span style="font-size: 0.75rem; color: var(--text-muted);">Paid <?= format_datetime($inv['paid_at']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="<?= BASE_URL ?>/admin/invoices.php?status=<?= urlencode($filter) ?>" method="POST" style="display: flex; gap: 0.4rem; align-items: center;"
                                          onsubmit="return checkInvoiceForm(this);">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_payment">
                                        <input type="hidden" name="invoice_id" value="<?= (int)$inv['invoice_id'] ?>">
                                        <select name="payment_status" class="form-control" style="width: 115px; padding: 0.4rem 0.6rem;" aria-label="Payment status">
                                            <?php foreach (INVOICE_PAYMENT_STATUSES as $s): ?>
                                                <?php $selected = $inv['payment_status'] === 'Unpaid' ? $s === 'Paid' : $inv['payment_status'] === $s; ?>
                                                <option value="<?= $s ?>" <?= $selected ? 'selected' : '' ?>><?= $s ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="payment_method" class="form-control" style="width: 135px; padding: 0.4rem 0.6rem;" aria-label="Payment method">
                                            <option value="">Method...</option>
                                            <?php foreach (INVOICE_PAYMENT_METHODS as $m): ?>
                                                <option value="<?= $m ?>" <?= ($inv['payment_method'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function checkInvoiceForm(form) {
    var status = form.payment_status.value;
    if ((status === 'Paid' || status === 'Partial') && !form.payment_method.value) {
        alert('Please choose the payment method.');
        return false;
    }
    if (status === 'Cancelled') {
        return confirm('Cancel this invoice?');
    }
    return true;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
