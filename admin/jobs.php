<?php
/**
 * ZestFlow - Admin Repair Jobs Master List
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$jobs = $db->query("
    SELECT j.*, u.full_name AS customer_name, t.full_name AS technician_name
    FROM job_cards j
    JOIN users u ON j.customer_id = u.user_id
    LEFT JOIN users t ON j.technician_id = t.user_id
    ORDER BY j.received_at DESC
")->fetchAll();

$pageTitle = "Repair Jobs Directory";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('wrench') ?> Master Repair Jobs Directory</h3>
                <a href="<?= BASE_URL ?>/tech/job-intake.php" class="btn btn-primary btn-sm">+ New Intake</a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Job ID</th>
                            <th>Customer</th>
                            <th>Technician</th>
                            <th>Device</th>
                            <th>Stage</th>
                            <th>Estimate</th>
                            <th>Intake Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td><strong class="font-mono" style="color: var(--primary);"><?= sanitize($job['job_id']) ?></strong></td>
                                <td><?= sanitize($job['customer_name']) ?></td>
                                <td><?= sanitize($job['technician_name'] ?? 'Unassigned') ?></td>
                                <td><?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?></td>
                                <td><?= get_job_status_badge($job['status']) ?></td>
                                <td><?= $job['estimated_cost'] ? format_currency($job['estimated_cost']) : 'Pending' ?></td>
                                <td><?= format_date($job['received_at']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/index.php?job_query=<?= urlencode($job['job_id']) ?>#tracker" class="btn btn-secondary btn-sm" target="_blank">
                                        Track
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
