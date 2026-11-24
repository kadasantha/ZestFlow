<?php
/**
 * ZestFlow - Admin Technician Payout Request Review
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payout') {
    require_csrf();
    $payoutId = (int)($_POST['payout_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');

    if (!in_array($newStatus, ['Pending', 'Approved', 'Paid', 'Rejected'], true)) {
        set_flash_message('danger', 'Invalid payout status.');
        redirect('/admin/payouts.php');
    }

    $stmt = $db->prepare("UPDATE payout_requests SET status = :status, admin_notes = :notes, processed_at = NOW() WHERE payout_id = :id");
    $stmt->execute([':status' => $newStatus, ':notes' => $notes, ':id' => $payoutId]);

    set_flash_message('success', "Payout request #$payoutId marked as <strong>$newStatus</strong>.");
    redirect('/admin/payouts.php');
}

$requests = $db->query("
    SELECT pr.*, u.full_name AS technician_name, u.email AS technician_email
    FROM payout_requests pr
    JOIN users u ON pr.technician_id = u.user_id
    ORDER BY FIELD(pr.status, 'Pending', 'Approved', 'Paid', 'Rejected'), pr.requested_at DESC
")->fetchAll();

$pageTitle = "Technician Payout Requests";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('banknote') ?> Technician Payout Requests (<?= count($requests) ?>)</h3>
            </div>

            <?php if (empty($requests)): ?>
                <?= empty_state('banknote', 'No payout requests yet.', 'Technician payout requests will appear here.') ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Technician</th><th>Amount</th><th>Requested</th><th>Status</th><th>Update</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td><strong><?= sanitize($r['technician_name']) ?></strong><br><span style="font-size: 0.78rem; color: var(--text-muted);"><?= sanitize($r['technician_email']) ?></span></td>
                                    <td><strong style="color: var(--primary);"><?= format_currency($r['amount']) ?></strong></td>
                                    <td><?= format_datetime($r['requested_at']) ?></td>
                                    <td><?= get_payout_status_badge($r['status']) ?></td>
                                    <td>
                                        <?php if (in_array($r['status'], ['Paid', 'Rejected'], true)): ?>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">Finalized</span>
                                        <?php else: ?>
                                            <form action="<?= BASE_URL ?>/admin/payouts.php" method="POST" style="display: flex; gap: 0.4rem;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="process_payout">
                                                <input type="hidden" name="payout_id" value="<?= $r['payout_id'] ?>">
                                                <select name="status" class="form-control" style="width: 130px; padding: 0.4rem 0.6rem;">
                                                    <option value="Pending" <?= $r['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="Approved" <?= $r['status'] === 'Approved' ? 'selected' : '' ?>>Approved</option>
                                                    <option value="Paid">Mark Paid</option>
                                                    <option value="Rejected">Reject</option>
                                                </select>
                                                <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                                            </form>
                                        <?php endif; ?>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
