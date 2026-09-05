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
$baseLaborFee = (float)($feeStmt->fetchColumn() ?: 45.00);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $customerId   = (int)($_POST['customer_id'] ?? 0);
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
        // Generate unique Job ID: JOB-YYYYMMDD-XXXX
        $datePrefix = 'JOB-' . date('Ymd') . '-';
        $randomSuffix = strtoupper(bin2hex(random_bytes(2)));
        $jobId = $datePrefix . $randomSuffix;

        try {
            $stmt = $db->prepare("
                INSERT INTO job_cards (
                    job_id, customer_id, technician_id, device_type, device_brand, 
                    device_model, serial_number, physical_condition, reported_issue, 
                    labor_fee, estimated_cost, status, customer_approved
                ) VALUES (
                    :job_id, :cust_id, :tech_id, :dev_type, :dev_brand,
                    :dev_model, :serial, :condition, :issue,
                    :labor_fee, :est_cost, 'Received', 0
                )
            ");
            $stmt->execute([
                ':job_id'    => $jobId,
                ':cust_id'   => $customerId,
                ':tech_id'   => $user['id'],
                ':dev_type'  => $deviceType,
                ':dev_brand' => $deviceBrand,
                ':dev_model' => $deviceModel,
                ':serial'    => $serialNumber,
                ':condition' => $condition,
                ':issue'     => $issue,
                ':labor_fee' => $laborFee,
                ':est_cost'  => $laborFee
            ]);

            set_flash_message('success', "Job Card <strong>$jobId</strong> created successfully!");
            redirect('/tech/dashboard.php');
        } catch (PDOException $e) {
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
                    <h3 class="card-title">📥 Register Device Intake (Job Card)</h3>
                    <a href="<?= BASE_URL ?>/tech/dashboard.php" class="btn btn-secondary btn-sm">← Queue</a>
                </div>

                <?= render_flash_messages() ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <span class="alert-icon">✕</span>
                        <span class="alert-text"><?= sanitize($error) ?></span>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/tech/job-intake.php" method="POST">
                    <?= csrf_field() ?>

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

                    <div class="grid grid-cols-3" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="device_type">Device Type *</label>
                            <select id="device_type" name="device_type" class="form-control" required>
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
                            <input type="text" id="device_model" name="device_model" class="form-control" placeholder="e.g. XPS 15 9500" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="serial_number">Serial Number / IMEI *</label>
                            <input type="text" id="serial_number" name="serial_number" class="form-control" placeholder="e.g. SN-DELL-8849201" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="labor_fee">Base Diagnostic / Labor Fee ($)</label>
                            <input type="number" step="0.01" id="labor_fee" name="labor_fee" class="form-control" value="<?= $baseLaborFee ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="physical_condition">Cosmetic &amp; Physical Condition on Intake *</label>
                        <input type="text" id="physical_condition" name="physical_condition" class="form-control" placeholder="e.g. Scratches on lid, rubber feet missing, dent on corner" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="reported_issue">Client Reported Fault Description *</label>
                        <textarea id="reported_issue" name="reported_issue" class="form-control" placeholder="Details provided by customer regarding symptoms, failure triggers..." required></textarea>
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
