<?php
/**
 * ZestFlow - Admin Appointments Management
 * Admin reviews bookings, assigns a technician, confirms/cancels, and leaves a note for the customer.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

const APPOINTMENT_STATUSES = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];

// Active technicians available for assignment
$technicians = $db->query("
    SELECT user_id, full_name FROM users
    WHERE role_id = " . ROLE_TECHNICIAN . " AND is_active = 1
    ORDER BY full_name ASC
")->fetchAll();
$technicianIds = array_map('intval', array_column($technicians, 'user_id'));

// Handle Assignment & Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_csrf();
    $aptId  = (int)($_POST['appointment_id'] ?? 0);
    $action = $_POST['action'];

    if ($action === 'update_status') {
        $status = in_array($_POST['status'] ?? '', APPOINTMENT_STATUSES, true) ? $_POST['status'] : 'Pending';
        $notes  = trim($_POST['admin_notes'] ?? '');
        $techId = (int)($_POST['technician_id'] ?? 0);
        $techId = in_array($techId, $technicianIds, true) ? $techId : null;

        if ($status === 'Confirmed' && $techId === null) {
            set_flash_message('warning', "Assign a technician before confirming appointment #$aptId.");
            redirect('/admin/appointments.php#apt-' . $aptId);
        }

        $stmt = $db->prepare("
            UPDATE appointments
            SET status = :status, admin_notes = :notes, technician_id = :tech_id
            WHERE appointment_id = :id
        ");
        $stmt->execute([':status' => $status, ':notes' => $notes, ':tech_id' => $techId, ':id' => $aptId]);

        $techName = '';
        foreach ($technicians as $t) {
            if ((int)$t['user_id'] === $techId) $techName = $t['full_name'];
        }
        set_flash_message('success', "Appointment #$aptId updated: <strong>$status</strong>" . ($techName ? " &middot; assigned to <strong>" . sanitize($techName) . "</strong>" : '') . '.');
        redirect('/admin/appointments.php');
    }
}

// Status filter tabs
$filter = $_GET['status'] ?? 'Open';
$filterSql = match ($filter) {
    'Pending'   => "WHERE a.status = 'Pending'",
    'Confirmed' => "WHERE a.status = 'Confirmed'",
    'Closed'    => "WHERE a.status IN ('Completed', 'Cancelled')",
    'All'       => '',
    default     => "WHERE a.status IN ('Pending', 'Confirmed')",
};

$appointments = $db->query("
    SELECT a.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
           t.full_name AS technician_name, j.job_id
    FROM appointments a
    JOIN users u ON a.customer_id = u.user_id
    LEFT JOIN users t ON a.technician_id = t.user_id
    LEFT JOIN job_cards j ON j.appointment_id = a.appointment_id
    $filterSql
    ORDER BY FIELD(a.status, 'Pending', 'Confirmed', 'Completed', 'Cancelled'), a.appointment_date ASC, a.appointment_time ASC
")->fetchAll();

$counts = $db->query("SELECT status, COUNT(*) FROM appointments GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$tabs = [
    'Open'      => ($counts['Pending'] ?? 0) + ($counts['Confirmed'] ?? 0),
    'Pending'   => $counts['Pending'] ?? 0,
    'Confirmed' => $counts['Confirmed'] ?? 0,
    'Closed'    => ($counts['Completed'] ?? 0) + ($counts['Cancelled'] ?? 0),
    'All'       => array_sum($counts),
];

$pageTitle = "Appointments Manager";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>Appointments</h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Assign a technician, confirm the slot, and start the job card when the device is dropped off.</p>
            </div>
        </div>

        <div class="chip-row" style="margin-bottom: 1.25rem;" role="navigation" aria-label="Filter appointments">
            <?php foreach ($tabs as $tab => $n): ?>
                <a href="?status=<?= $tab ?>" class="chip <?= $filter === $tab ? 'active' : '' ?>"><?= $tab ?> &nbsp;<span style="opacity: 0.7;"><?= (int)$n ?></span></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('calendar') ?> Customer Drop-Off Appointments</h3>
            </div>

            <?php if (empty($appointments)): ?>
                <?= empty_state('calendar', 'No appointments in this view.', 'New customer bookings appear here as Pending.') ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Device &amp; Issue</th>
                                <th>Date &amp; Time</th>
                                <th>Technician</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $apt): $isOpen = in_array($apt['status'], ['Pending', 'Confirmed'], true); ?>
                                <tr id="apt-<?= $apt['appointment_id'] ?>">
                                    <td>#<?= $apt['appointment_id'] ?></td>
                                    <td>
                                        <strong><?= sanitize($apt['customer_name']) ?></strong><br>
                                        <span style="font-size: 0.78rem; color: var(--text-muted);"><?= sanitize($apt['customer_phone']) ?></span>
                                    </td>
                                    <td style="min-width: 220px;">
                                        <strong><?= sanitize($apt['device_type']) ?> &middot; <?= sanitize($apt['device_model']) ?></strong><br>
                                        <span style="font-size: 0.8125rem; color: var(--text-secondary);"><?= sanitize($apt['issue_description']) ?></span>
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <strong><?= format_date($apt['appointment_date']) ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?= date('g:i A', strtotime($apt['appointment_time'])) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($apt['technician_name']): ?>
                                            <span style="display: inline-flex; align-items: center; gap: 0.4rem;"><?= icon('user', 14) ?> <?= sanitize($apt['technician_name']) ?></span>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= get_appointment_status_badge($apt['status']) ?></td>
                                    <td>
                                        <div class="row-actions">
                                            <?php if ($apt['job_id']): ?>
                                                <a href="<?= BASE_URL ?>/tech/job-details.php?id=<?= urlencode($apt['job_id']) ?>" class="btn btn-secondary btn-sm"><?= icon('wrench') ?> <?= sanitize($apt['job_id']) ?></a>
                                            <?php elseif ($apt['status'] === 'Confirmed'): ?>
                                                <a href="<?= BASE_URL ?>/tech/job-intake.php?appointment_id=<?= $apt['appointment_id'] ?>" class="btn btn-primary btn-sm"><?= icon('inbox') ?> Start Job Card</a>
                                            <?php endif; ?>
                                            <?php if (!$apt['job_id']): ?>
                                                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('manage-<?= $apt['appointment_id'] ?>').toggleAttribute('hidden')"><?= icon('pencil') ?> Manage</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php if (!$apt['job_id']): ?>
                                <tr id="manage-<?= $apt['appointment_id'] ?>" class="manage-row" <?= ($isOpen && !$apt['technician_id'] && $apt['status'] === 'Pending') ? '' : 'hidden' ?>>
                                    <td colspan="7">
                                        <form action="<?= BASE_URL ?>/admin/appointments.php" method="POST" class="manage-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="appointment_id" value="<?= $apt['appointment_id'] ?>">

                                            <div class="form-group">
                                                <label class="form-label" for="tech-<?= $apt['appointment_id'] ?>">Assign Technician</label>
                                                <select id="tech-<?= $apt['appointment_id'] ?>" name="technician_id" class="form-control">
                                                    <option value="">-- Unassigned --</option>
                                                    <?php foreach ($technicians as $t): ?>
                                                        <option value="<?= $t['user_id'] ?>" <?= (int)$apt['technician_id'] === (int)$t['user_id'] ? 'selected' : '' ?>><?= sanitize($t['full_name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label" for="status-<?= $apt['appointment_id'] ?>">Status</label>
                                                <select id="status-<?= $apt['appointment_id'] ?>" name="status" class="form-control">
                                                    <?php foreach (APPOINTMENT_STATUSES as $s): ?>
                                                        <option value="<?= $s ?>" <?= ($apt['status'] === 'Pending' ? $s === 'Confirmed' : $apt['status'] === $s) ? 'selected' : '' ?>><?= $s ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group" style="flex: 2;">
                                                <label class="form-label" for="notes-<?= $apt['appointment_id'] ?>">Note to customer</label>
                                                <input type="text" id="notes-<?= $apt['appointment_id'] ?>" name="admin_notes" class="form-control" placeholder="e.g. Please bring the charger and any accessories." value="<?= sanitize($apt['admin_notes'] ?? '') ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary"><?= icon('check') ?> Save</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
