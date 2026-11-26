<?php
/**
 * ZestFlow - Book Appointment
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_CUSTOMER, "Please sign in as a customer to book an appointment.");
$user = current_user();
$db = Database::getConnection();

const APPOINTMENT_TIME_SLOTS = ['09:00:00', '10:30:00', '12:00:00', '14:00:00', '15:30:00', '17:00:00'];

$error = '';
$deviceType = '';
$deviceModel = '';
$issueDesc = '';
$aptDate = '';
$aptTime = '';

// Check Daily Limit Setting
$limitStmt = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'daily_appointment_limit'");
$dailyLimit = (int)($limitStmt->fetchColumn() ?: 12);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $deviceType  = trim($_POST['device_type'] ?? '');
    $deviceModel = trim($_POST['device_model'] ?? '');
    $issueDesc   = trim($_POST['issue_description'] ?? '');
    $aptDate     = trim($_POST['appointment_date'] ?? '');
    $aptTime     = trim($_POST['appointment_time'] ?? '');

    if (empty($deviceType) || empty($deviceModel) || empty($issueDesc) || empty($aptDate) || empty($aptTime)) {
        $error = 'Please fill out all required appointment fields.';
    } elseif (!in_array($aptTime, APPOINTMENT_TIME_SLOTS, true)) {
        $error = 'Please choose one of the available appointment time slots.';
    } elseif (!($slot = DateTime::createFromFormat('!Y-m-d H:i', $aptDate . ' ' . substr($aptTime, 0, 5)))
              || $slot->format('Y-m-d') !== $aptDate) {
        $error = 'Please choose a valid appointment date and time.';
    } elseif ($slot < new DateTime()) {
        $error = 'Appointment date and time cannot be in the past.';
    } else {
        // Count bookings for this date
        $countStmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = :date AND status != 'Cancelled'");
        $countStmt->execute([':date' => $aptDate]);
        $currentCount = (int)$countStmt->fetchColumn();

        if ($currentCount >= $dailyLimit) {
            $error = "Selected date is fully booked (limit: $dailyLimit per day). Please select another date.";
        } else {
            // Save appointment
            $insert = $db->prepare("
                INSERT INTO appointments (customer_id, device_type, device_model, issue_description, appointment_date, appointment_time, status)
                VALUES (:cust_id, :dev_type, :dev_model, :issue, :apt_date, :apt_time, 'Pending')
            ");
            $insert->execute([
                ':cust_id'   => $user['id'],
                ':dev_type'  => $deviceType,
                ':dev_model' => $deviceModel,
                ':issue'     => $issueDesc,
                ':apt_date'  => $aptDate,
                ':apt_time'  => $aptTime
            ]);

            set_flash_message('success', 'Appointment booked successfully! Our technician will review your request.');
            redirect('/customer/dashboard.php');
        }
    }
}

$pageTitle = "Book Service Appointment";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container" style="max-width: 680px; margin: 0 auto;">
            <div class="card animate-fade-in" style="padding: 2.25rem;">
                <div class="card-header">
                    <h3 class="card-title"><?= icon('calendar') ?> Schedule Repair Drop-Off</h3>
                    <a href="<?= BASE_URL ?>/customer/dashboard.php" class="btn btn-secondary btn-sm"><?= icon('arrow-left') ?> Back</a>
                </div>

                <?= render_flash_messages() ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <span class="alert-icon"><?= icon('x-circle') ?></span>
                        <span class="alert-text"><?= sanitize($error) ?></span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/customer/book-appointment.php" method="POST">
                    <?= csrf_field() ?>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="device_type">Device Category *</label>
                            <select id="device_type" name="device_type" class="form-control" required>
                                <option value="">-- Select Type --</option>
                                <option value="Laptop" <?= $deviceType === 'Laptop' ? 'selected' : '' ?>>Laptop</option>
                                <option value="Desktop Gaming PC" <?= $deviceType === 'Desktop Gaming PC' ? 'selected' : '' ?>>Desktop Gaming PC</option>
                                <option value="MacBook / Apple Device" <?= $deviceType === 'MacBook / Apple Device' ? 'selected' : '' ?>>MacBook / Apple Device</option>
                                <option value="Workstation" <?= $deviceType === 'Workstation' ? 'selected' : '' ?>>Workstation / Server</option>
                                <option value="Component / GPU" <?= $deviceType === 'Component / GPU' ? 'selected' : '' ?>>GPU / Dedicated Component</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="device_model">Device Model / Brand *</label>
                            <input type="text" id="device_model" name="device_model" class="form-control" placeholder="e.g. Dell XPS 15 9500" value="<?= sanitize($deviceModel) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="issue_description">Reported Problem Description *</label>
                        <textarea id="issue_description" name="issue_description" class="form-control" placeholder="Describe symptoms, error codes, physical damages, or unusual sounds..." required><?= sanitize($issueDesc) ?></textarea>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="appointment_date">Preferred Date *</label>
                            <input type="date" id="appointment_date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= sanitize($aptDate) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="appointment_time">Preferred Time Slot *</label>
                            <select id="appointment_time" name="appointment_time" class="form-control" required>
                                <?php foreach (APPOINTMENT_TIME_SLOTS as $timeSlot): ?>
                                    <option value="<?= $timeSlot ?>" <?= $aptTime === $timeSlot ? 'selected' : '' ?>>
                                        <?= date('h:i A', strtotime($timeSlot)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                        Confirm Appointment Booking
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
