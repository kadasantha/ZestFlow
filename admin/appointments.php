<?php
/**
 * ZestFlow - Admin Appointments Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_csrf();
    $aptId  = (int)($_POST['appointment_id'] ?? 0);
    $action = $_POST['action'];

    if ($action === 'update_status') {
        $status = $_POST['status'] ?? 'Pending';
        $notes  = trim($_POST['admin_notes'] ?? '');

        $stmt = $db->prepare("UPDATE appointments SET status = :status, admin_notes = :notes WHERE appointment_id = :id");
        $stmt->execute([':status' => $status, ':notes' => $notes, ':id' => $aptId]);
        set_flash_message('success', "Appointment #$aptId status updated to '$status'.");
        redirect('/admin/appointments.php');
    }
}

$appointments = $db->query("
    SELECT a.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
    FROM appointments a
    JOIN users u ON a.customer_id = u.user_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
")->fetchAll();

$pageTitle = "Appointments Manager";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">📅 Customer Drop-Off Appointments</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Device Details</th>
                            <th>Date &amp; Time</th>
                            <th>Reported Issue</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $apt): ?>
                            <tr>
                                <td>#<?= $apt['appointment_id'] ?></td>
                                <td>
                                    <strong><?= sanitize($apt['customer_name']) ?></strong><br>
                                    <span style="font-size: 0.78rem; color: var(--text-muted);"><?= sanitize($apt['customer_phone']) ?></span>
                                </td>
                                <td><?= sanitize($apt['device_type']) ?> - <?= sanitize($apt['device_model']) ?></td>
                                <td>
                                    <strong><?= format_date($apt['appointment_date']) ?></strong><br>
                                    <span style="font-size: 0.8rem; color: var(--text-secondary);"><?= sanitize($apt['appointment_time']) ?></span>
                                </td>
                                <td style="max-width: 250px; font-size: 0.85rem;"><?= sanitize($apt['issue_description']) ?></td>
                                <td><?= get_appointment_status_badge($apt['status']) ?></td>
                                <td style="font-size: 0.85rem; color: var(--text-secondary);"><?= sanitize($apt['admin_notes'] ?? 'None') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
