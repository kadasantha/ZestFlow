<?php
/**
 * ZestFlow - Technician Commission Earnings & Payout Requests
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_TECHNICIAN);
$user = current_user();
$db = Database::getConnection();

// Total commission earned from completed jobs
$earnedStmt = $db->prepare("SELECT COALESCE(SUM(technician_commission), 0) FROM job_cards WHERE technician_id = :id AND status = 'Completed'");
$earnedStmt->execute([':id' => $user['id']]);
$totalEarned = (float)$earnedStmt->fetchColumn();

// Amount already tied up in pending/approved/paid payout requests
$claimedStmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payout_requests WHERE technician_id = :id AND status IN ('Pending', 'Approved', 'Paid')");
$claimedStmt->execute([':id' => $user['id']]);
$totalClaimed = (float)$claimedStmt->fetchColumn();

$availableBalance = max(0, $totalEarned - $totalClaimed);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_payout') {
    require_csrf();
    $amount = (float)($_POST['amount'] ?? 0);

    if ($amount <= 0) {
        $error = 'Please enter a valid payout amount.';
    } elseif ($amount > $availableBalance) {
        $error = 'Requested amount exceeds your available commission balance.';
    } else {
        $stmt = $db->prepare("INSERT INTO payout_requests (technician_id, amount, status) VALUES (:id, :amount, 'Pending')");
        $stmt->execute([':id' => $user['id'], ':amount' => $amount]);
        set_flash_message('success', 'Payout request submitted for admin review.');
        redirect('/tech/earnings.php');
    }
}

$completedJobs = $db->prepare("
    SELECT job_id, device_brand, device_model, labor_fee, technician_commission, completed_at
    FROM job_cards
    WHERE technician_id = :id AND status = 'Completed'
    ORDER BY completed_at DESC
");
$completedJobs->execute([':id' => $user['id']]);
$completedJobs = $completedJobs->fetchAll();

$payoutRequests = $db->prepare("SELECT * FROM payout_requests WHERE technician_id = :id ORDER BY requested_at DESC");
$payoutRequests->execute([':id' => $user['id']]);
$payoutRequests = $payoutRequests->fetchAll();

$pageTitle = "My Earnings";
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

        <h2 style="margin-bottom: 2rem;">My <span class="gradient-text">Commission Earnings</span></h2>

        <div class="grid grid-cols-3" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-success); background: var(--status-success-bg);"><?= icon('banknote') ?></div>
                <div class="stat-info">
                    <h4>Total Commission Earned</h4>
                    <div class="stat-value"><?= format_currency($totalEarned) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-warning); background: var(--status-warning-bg);"><?= icon('hourglass') ?></div>
                <div class="stat-info">
                    <h4>Pending / Paid Requests</h4>
                    <div class="stat-value"><?= format_currency($totalClaimed) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper"><?= icon('check-circle') ?></div>
                <div class="stat-info">
                    <h4>Available to Request</h4>
                    <div class="stat-value"><?= format_currency($availableBalance) ?></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-3" style="gap: 1.5rem; align-items: start;">
            <div style="grid-column: span 2; display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('wrench') ?> Completed Jobs</h3></div>
                    <?php if (empty($completedJobs)): ?>
                        <?= empty_state('check-circle', 'No completed jobs yet.', 'Commission is earned when a job you handled is completed.') ?>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Job ID</th><th>Device</th><th>Labor Fee</th><th>Commission</th><th>Completed</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($completedJobs as $j): ?>
                                        <tr>
                                            <td class="font-mono"><?= sanitize($j['job_id']) ?></td>
                                            <td><?= sanitize($j['device_brand']) ?> <?= sanitize($j['device_model']) ?></td>
                                            <td><?= format_currency($j['labor_fee']) ?></td>
                                            <td><strong style="color: var(--status-success);"><?= format_currency($j['technician_commission']) ?></strong></td>
                                            <td><?= format_date($j['completed_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('history') ?> Payout Request History</h3></div>
                    <?php if (empty($payoutRequests)): ?>
                        <?= empty_state('history', "You haven't requested any payouts yet.") ?>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Requested</th><th>Amount</th><th>Status</th><th>Admin Notes</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payoutRequests as $req): ?>
                                        <tr>
                                            <td><?= format_datetime($req['requested_at']) ?></td>
                                            <td><strong><?= format_currency($req['amount']) ?></strong></td>
                                            <td><?= get_payout_status_badge($req['status']) ?></td>
                                            <td style="font-size: 0.85rem; color: var(--text-secondary);"><?= sanitize($req['admin_notes'] ?? '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= icon('credit-card') ?> Request Payout</h3></div>
                <?php if ($availableBalance <= 0): ?>
                    <?= empty_state('wallet', 'No available balance to request right now.') ?>
                <?php else: ?>
                    <form action="<?= BASE_URL ?>/tech/earnings.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="request_payout">
                        <div class="form-group">
                            <label class="form-label" for="amount">Amount (Rs.) — max <?= format_currency($availableBalance) ?></label>
                            <input type="number" step="0.01" min="0.01" max="<?= $availableBalance ?>" id="amount" name="amount" class="form-control" value="<?= $availableBalance ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Submit Request</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
