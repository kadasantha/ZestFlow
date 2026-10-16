<?php
/**
 * ZestFlow - Technician Open Job Queue (Self-Assign)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_TECHNICIAN);
$user = current_user();
$db = Database::getConnection();

// Handle Claim Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'claim_job') {
    require_csrf();
    $jobId = trim($_POST['job_id'] ?? '');

    $stmt = $db->prepare("UPDATE job_cards SET technician_id = :tech_id WHERE job_id = :job_id AND technician_id IS NULL");
    $stmt->execute([':tech_id' => $user['id'], ':job_id' => $jobId]);

    if ($stmt->rowCount() > 0) {
        set_flash_message('success', "Job <strong>$jobId</strong> claimed! It now appears in your Workshop Board.");
    } else {
        set_flash_message('warning', 'That job has already been claimed by another technician.');
    }
    redirect('/tech/queue.php');
}

$queueStmt = $db->query("
    SELECT j.*, u.full_name AS customer_name, u.phone AS customer_phone
    FROM job_cards j
    JOIN users u ON j.customer_id = u.user_id
    WHERE j.technician_id IS NULL AND j.status NOT IN ('Completed', 'Cancelled')
    ORDER BY j.received_at ASC
");
$queue = $queueStmt->fetchAll();

$pageTitle = "Open Job Queue";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>Open <span class="gradient-text">Job Queue</span></h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Unassigned repair jobs available to claim. First come, first served.</p>
            </div>
            <a href="<?= BASE_URL ?>/tech/dashboard.php" class="btn btn-secondary btn-sm">My Workshop Board</a>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('inbox') ?> Unassigned Jobs (<?= count($queue) ?>)</h3>
            </div>

            <?php if (empty($queue)): ?>
                <?= empty_state('inbox', 'No unassigned jobs right now. Check back soon.', 'New intakes will show up here for any technician to claim.') ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Job ID</th>
                                <th>Customer</th>
                                <th>Device Details</th>
                                <th>Reported Issue</th>
                                <th>Stage</th>
                                <th>Intake Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($queue as $job): ?>
                                <tr>
                                    <td><strong class="font-mono" style="color: var(--primary);"><?= sanitize($job['job_id']) ?></strong></td>
                                    <td>
                                        <strong><?= sanitize($job['customer_name']) ?></strong><br>
                                        <span style="font-size: 0.78rem; color: var(--text-muted);"><?= sanitize($job['customer_phone']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?></strong><br>
                                        <span class="font-mono" style="font-size: 0.78rem; color: var(--text-muted);">SN: <?= sanitize($job['serial_number']) ?></span>
                                    </td>
                                    <td style="max-width: 250px; font-size: 0.85rem; color: var(--text-secondary);">
                                        <?= sanitize($job['reported_issue']) ?>
                                    </td>
                                    <td><?= get_job_status_badge($job['status']) ?></td>
                                    <td><?= format_date($job['received_at']) ?></td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/tech/queue.php" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="claim_job">
                                            <input type="hidden" name="job_id" value="<?= sanitize($job['job_id']) ?>">
                                            <button type="submit" class="btn btn-primary btn-sm">Claim Job</button>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
