<?php
/**
 * ZestFlow - Technician Workshop Dashboard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_TECHNICIAN);
$user = current_user();
$db = Database::getConnection();

// Fetch jobs claimed by this technician
$jobsStmt = $db->prepare("
    SELECT j.*, u.full_name AS customer_name, u.phone AS customer_phone
    FROM job_cards j
    JOIN users u ON j.customer_id = u.user_id
    WHERE j.technician_id = :tech_id
    ORDER BY FIELD(j.status, 'In-Repair', 'Diagnostic', 'Awaiting Approval', 'Received', 'Ready for Pickup', 'Completed', 'Cancelled'), j.received_at ASC
");
$jobsStmt->execute([':tech_id' => $user['id']]);
$jobs = $jobsStmt->fetchAll();

// Count of unassigned jobs waiting in the open queue
$queueCount = (int)$db->query("SELECT COUNT(*) FROM job_cards WHERE technician_id IS NULL AND status NOT IN ('Completed', 'Cancelled')")->fetchColumn();

$pageTitle = "Technician Workshop Board";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>Technician <span class="gradient-text">Workshop Queue</span> 🔧</h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Logged in as: <strong><?= sanitize($user['name']) ?></strong></p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= BASE_URL ?>/tech/queue.php" class="btn btn-accent">
                    📋 Open Queue<?= $queueCount > 0 ? " ($queueCount)" : '' ?>
                </a>
                <a href="<?= BASE_URL ?>/tech/job-intake.php" class="btn btn-primary">
                    + Intake New Repair
                </a>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-4" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper">📥</div>
                <div class="stat-info">
                    <h4>Received &amp; Intake</h4>
                    <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'Received')) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">🔬</div>
                <div class="stat-info">
                    <h4>In Diagnostics</h4>
                    <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'Diagnostic')) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">⚙️</div>
                <div class="stat-info">
                    <h4>Active Repair</h4>
                    <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'In-Repair')) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper">✅</div>
                <div class="stat-info">
                    <h4>Ready for Pickup</h4>
                    <div class="stat-value"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'Ready for Pickup')) ?></div>
                </div>
            </div>
        </div>

        <!-- Workshop Jobs Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">🛠️ Workshop Repair Queue</h3>
            </div>

            <?php if (empty($jobs)): ?>
                <p style="color: var(--text-muted); text-align: center; padding: 2rem 0;">No active repair jobs in your queue.</p>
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
                                <th>Estimated Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $job): ?>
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
                                    <td><strong><?= $job['estimated_cost'] ? format_currency($job['estimated_cost']) : 'Pending' ?></strong></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($job['job_id']) ?>" class="btn btn-primary btn-sm">
                                            Manage
                                        </a>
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
