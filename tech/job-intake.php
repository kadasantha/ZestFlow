<?php
/**
 * ZestFlow - Technician Repair Intake
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role([ROLE_ADMIN, ROLE_TECHNICIAN]);
$user = current_user();
$db = Database::getConnection();

// Fetch customers list for dropdown
$customers = $db->query("SELECT user_id, full_name, email, phone FROM users WHERE role_id = " . ROLE_CUSTOMER . " ORDER BY full_name ASC")->fetchAll();

// Fetch Base Labor Fee Setting
$feeStmt = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'base_labor_fee'");
$baseLaborFee = (float)($feeStmt->fetchColumn() ?: 13500.00);

$error = '';

// Optional: intake started from a confirmed appointment (admin "Start Job Card" / tech "My Appointments")
$appointment = null;
$appointmentId = (int)($_POST['appointment_id'] ?? $_GET['appointment_id'] ?? 0);
if ($appointmentId > 0) {
    $aptStmt = $db->prepare("
        SELECT a.*, u.full_name AS customer_name, t.full_name AS technician_name
        FROM appointments a
        JOIN users u ON a.customer_id = u.user_id
        LEFT JOIN users t ON a.technician_id = t.user_id
        WHERE a.appointment_id = :id AND a.status = 'Confirmed'
          AND NOT EXISTS (SELECT 1 FROM job_cards j WHERE j.appointment_id = a.appointment_id)
        LIMIT 1
    ");
    $aptStmt->execute([':id' => $appointmentId]);
    $appointment = $aptStmt->fetch() ?: null;

    if (!$appointment) {
        set_flash_message('warning', "Appointment #$appointmentId is not confirmed or already has a job card.");
        redirect($user['role_id'] === ROLE_ADMIN ? '/admin/appointments.php' : '/tech/dashboard.php');
    }
    // Technicians may only start intake for appointments assigned to them
    if ($user['role_id'] === ROLE_TECHNICIAN && (int)$appointment['technician_id'] !== (int)$user['id']) {
        set_flash_message('warning', 'That appointment is assigned to another technician.');
        redirect('/tech/dashboard.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $customerId   = $appointment ? (int)$appointment['customer_id'] : (int)($_POST['customer_id'] ?? 0);
    $deviceType   = trim($_POST['device_type'] ?? '');
    $deviceBrand  = trim($_POST['device_brand'] ?? '');
    $deviceModel  = trim($_POST['device_model'] ?? '');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $condition    = trim($_POST['physical_condition'] ?? '');
    $issue        = trim($_POST['reported_issue'] ?? '');
    $laborFee     = (float)($_POST['labor_fee'] ?? $baseLaborFee);

    if (empty($customerId) || empty($deviceType) || empty($deviceBrand) || empty($deviceModel) || empty($serialNumber) || empty($issue)) {
        $error = 'Please fill out all mandatory device and customer fields.';
    } else {
        $jobId = generate_reference_id('JOB');

        try {
            // Walk-in jobs stay unassigned (technician_id NULL) so they land in the open queue.
            // Jobs started from an appointment go straight to the technician the admin assigned.
            $assignedTechId = $appointment['technician_id'] ?? null;

            $db->beginTransaction();
            $stmt = $db->prepare("
                INSERT INTO job_cards (
                    job_id, appointment_id, customer_id, technician_id, device_type, device_brand,
                    device_model, serial_number, physical_condition, reported_issue,
                    labor_fee, estimated_cost, status, customer_approved
                ) VALUES (
                    :job_id, :apt_id, :cust_id, :tech_id, :dev_type, :dev_brand,
                    :dev_model, :serial, :condition, :issue,
                    :labor_fee, :est_cost, 'Received', 0
                )
            ");
            $stmt->execute([
                ':job_id'    => $jobId,
                ':apt_id'    => $appointment ? $appointmentId : null,
                ':cust_id'   => $customerId,
                ':tech_id'   => $assignedTechId,
                ':dev_type'  => $deviceType,
                ':dev_brand' => $deviceBrand,
                ':dev_model' => $deviceModel,
                ':serial'    => $serialNumber,
                ':condition' => $condition,
                ':issue'     => $issue,
                ':labor_fee' => $laborFee,
                ':est_cost'  => $laborFee
            ]);

            // The drop-off has happened: close the appointment
            if ($appointment) {
                $db->prepare("UPDATE appointments SET status = 'Completed' WHERE appointment_id = :id")
                   ->execute([':id' => $appointmentId]);
            }
            $db->commit();

            if ($assignedTechId) {
                set_flash_message('success', "Job Card <strong>$jobId</strong> created from appointment #$appointmentId and assigned to <strong>" . sanitize($appointment['technician_name']) . "</strong>.");
                redirect('/tech/job-details.php?id=' . urlencode($jobId));
            }
            set_flash_message('success', "Job Card <strong>$jobId</strong> created and added to the open workshop queue!");
            redirect('/tech/queue.php');
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = 'Failed to create job card: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Intake New Repair Job";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container" style="max-width: 800px; margin: 0 auto;">
            <div class="card animate-fade-in" style="padding: 2.25rem;">
                <div class="card-header">
                    <h3 class="card-title"><?= icon('inbox') ?> Register Device Intake (Job Card)</h3>
                    <a href="<?= BASE_URL ?>/tech/dashboard.php" class="btn btn-secondary btn-sm"><?= icon('arrow-left') ?> Queue</a>
                </div>

                <?= render_flash_messages() ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <span class="alert-icon"><?= icon('x-circle') ?></span>
                        <span class="alert-text"><?= sanitize($error) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($appointment): ?>
                    <div class="alert alert-info">
                        <span class="alert-icon"><?= icon('calendar') ?></span>
                        <span class="alert-text">
                            Starting from <strong>appointment #<?= $appointmentId ?></strong>
                            (<?= format_date($appointment['appointment_date']) ?>, <?= date('g:i A', strtotime($appointment['appointment_time'])) ?>).
                            The job card will be assigned to <strong><?= sanitize($appointment['technician_name'] ?? 'the open queue') ?></strong>.
                        </span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/tech/job-intake.php" method="POST">
                    <?= csrf_field() ?>
                    <?php if ($appointment): ?>
                        <input type="hidden" name="appointment_id" value="<?= $appointmentId ?>">
                    <?php endif; ?>

                    <?php if ($appointment): ?>
                    <div class="form-group">
                        <span class="form-label">Customer</span>
                        <div class="form-control" style="background: var(--bg-muted);"><?= sanitize($appointment['customer_name']) ?></div>
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label class="form-label" for="customer_id">Select Customer *</label>
                        <select id="customer_id" name="customer_id" class="form-control" required>
                            <option value="">-- Choose Registered Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['user_id'] ?>">
                                    <?= sanitize($c['full_name']) ?> (<?= sanitize($c['phone']) ?> - <?= sanitize($c['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-3" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="device_type">Device Type *</label>
                            <select id="device_type" name="device_type" class="form-control" required>
                                <?php if ($appointment): ?>
                                    <option value="<?= sanitize($appointment['device_type']) ?>" selected><?= sanitize($appointment['device_type']) ?></option>
                                <?php endif; ?>
                                <option value="Laptop">Laptop</option>
                                <option value="Desktop Gaming PC">Desktop Gaming PC</option>
                                <option value="MacBook / Apple Device">MacBook / Apple Device</option>
                                <option value="Workstation">Workstation</option>
                                <option value="Component / GPU">Component / GPU</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="device_brand">Brand / OEM *</label>
                            <input type="text" id="device_brand" name="device_brand" class="form-control" placeholder="e.g. Dell, ASUS, Apple" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="device_model">Model *</label>
                            <input type="text" id="device_model" name="device_model" class="form-control" placeholder="e.g. XPS 15 9500" value="<?= sanitize($appointment['device_model'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="serial_number">Serial Number / IMEI *</label>
                            <input type="text" id="serial_number" name="serial_number" class="form-control" placeholder="e.g. SN-DELL-8849201" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="labor_fee">Base Diagnostic / Labor Fee (Rs.)</label>
                            <input type="number" step="0.01" id="labor_fee" name="labor_fee" class="form-control" value="<?= $baseLaborFee ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="physical_condition">Cosmetic &amp; Physical Condition on Intake *</label>
                        <input type="text" id="physical_condition" name="physical_condition" class="form-control" placeholder="e.g. Scratches on lid, rubber feet missing, dent on corner" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="reported_issue">Client Reported Fault Description *</label>
                        <textarea id="reported_issue" name="reported_issue" class="form-control" placeholder="Details provided by customer regarding symptoms, failure triggers..." required><?= sanitize($appointment['issue_description'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                        Generate Job Card &amp; Begin Diagnostics
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
