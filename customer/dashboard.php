<?php
/**
 * ZestFlow - Customer Dashboard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_CUSTOMER, "Customer login required.");
$user = current_user();

$db = Database::getConnection();

// Fetch Active Repairs for this customer
$jobStmt = $db->prepare("
    SELECT * FROM job_cards 
    WHERE customer_id = :customer_id 
    ORDER BY received_at DESC
");
$jobStmt->execute([':customer_id' => $user['id']]);
$repairs = $jobStmt->fetchAll();

// Fetch Appointments for this customer
$aptStmt = $db->prepare("
    SELECT a.*, t.full_name AS technician_name
    FROM appointments a
    LEFT JOIN users t ON a.technician_id = t.user_id
    WHERE a.customer_id = :customer_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$aptStmt->execute([':customer_id' => $user['id']]);
$appointments = $aptStmt->fetchAll();

$pageTitle = "Customer Portal";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>Welcome, <span class="gradient-text"><?= sanitize($user['name']) ?></span></h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Track your device repair statuses and scheduled drop-offs.</p>
            </div>
            <a href="<?= BASE_URL ?>/customer/book-appointment.php" class="btn btn-primary">
                + Book New Repair
            </a>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-3" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper"><?= icon('wrench') ?></div>
                <div class="stat-info">
                    <h4>Active Repairs</h4>
                    <div class="stat-value"><?= count(array_filter($repairs, fn($r) => !in_array($r['status'], ['Completed', 'Cancelled']))) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper"><?= icon('calendar') ?></div>
                <div class="stat-info">
                    <h4>Upcoming Appointments</h4>
                    <div class="stat-value"><?= count(array_filter($appointments, fn($a) => in_array($a['status'], ['Pending', 'Confirmed']))) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper"><?= icon('check-circle') ?></div>
                <div class="stat-info">
                    <h4>Completed Services</h4>
                    <div class="stat-value"><?= count(array_filter($repairs, fn($r) => $r['status'] === 'Completed')) ?></div>
                </div>
            </div>
        </div>

        <!-- Repairs List Table -->
        <div class="card" style="margin-bottom: 2rem;">
            <div class="card-header">
                <h3 class="card-title"><?= icon('smartphone') ?> My Repair Jobs</h3>
            </div>

            <?php if (empty($repairs)): ?>
                <div style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                    <p style="font-size: 1.1rem; margin-bottom: 1rem;">You currently have no registered repair jobs.</p>
                    <a href="<?= BASE_URL ?>/customer/book-appointment.php" class="btn btn-outline btn-sm">Book a Drop-Off Appointment</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Job ID</th>
                                <th>Device</th>
                                <th>Serial Number</th>
                                <th>Status</th>
                                <th>Intake Date</th>
                                <th>Estimated Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($repairs as $job): ?>
                                <tr>
                                    <td><strong class="font-mono" style="color: var(--primary);"><?= sanitize($job['job_id']) ?></strong></td>
                                    <td><strong><?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?></strong> <span style="font-size: 0.8rem; color: var(--text-muted);">(<?= sanitize($job['device_type']) ?>)</span></td>
                                    <td class="font-mono" style="font-size: 0.85rem;"><?= sanitize($job['serial_number']) ?></td>
                                    <td><?= get_job_status_badge($job['status']) ?></td>
                                    <td><?= format_datetime($job['received_at']) ?></td>
                                    <td><strong><?= $job['estimated_cost'] ? format_currency($job['estimated_cost']) : 'Pending' ?></strong></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/index.php?job_query=<?= urlencode($job['job_id']) ?>#tracker" class="btn btn-secondary btn-sm">
                                            Live Tracker
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Appointments List -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('calendar') ?> My Appointments</h3>
            </div>
            <?php if (empty($appointments)): ?>
                <?= empty_state('calendar', 'No appointments booked yet.', 'Book a drop-off slot to get your device looked at.') ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Device</th>
                                <th>Appointment Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Technician</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $apt): ?>
                                <tr>
                                    <td>#<?= $apt['appointment_id'] ?></td>
                                    <td><?= sanitize($apt['device_type']) ?> - <?= sanitize($apt['device_model']) ?></td>
                                    <td><strong><?= format_date($apt['appointment_date']) ?></strong></td>
                                    <td><?= sanitize($apt['appointment_time']) ?></td>
                                    <td><?= get_appointment_status_badge($apt['status']) ?></td>
                                    <td><?= $apt['technician_name'] ? sanitize($apt['technician_name']) : '<span style="color: var(--text-muted);">To be assigned</span>' ?></td>
                                    <td style="font-size: 0.85rem; color: var(--text-secondary);"><?= sanitize($apt['admin_notes'] ?: 'Pending review') ?></td>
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
