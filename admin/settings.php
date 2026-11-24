<?php
/**
 * ZestFlow - Admin Store & System Settings
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $settings = [
        'store_name'              => trim($_POST['store_name'] ?? ''),
        'store_phone'             => trim($_POST['store_phone'] ?? ''),
        'store_email'             => trim($_POST['store_email'] ?? ''),
        'store_address'           => trim($_POST['store_address'] ?? ''),
        'base_labor_fee'          => trim($_POST['base_labor_fee'] ?? '13500.00'),
        'daily_appointment_limit' => trim($_POST['daily_appointment_limit'] ?? '12'),
        'tax_rate'                => trim($_POST['tax_rate'] ?? '0')
    ];

    // Numeric settings drive pricing and booking, so reject values that would break them
    $invalid = match (true) {
        !is_numeric($settings['base_labor_fee']) || (float)$settings['base_labor_fee'] < 0
            => 'Base labor fee must be a number of 0 or more.',
        !ctype_digit($settings['daily_appointment_limit']) || (int)$settings['daily_appointment_limit'] < 1
            => 'Daily appointment limit must be a whole number of at least 1.',
        !is_numeric($settings['tax_rate']) || (float)$settings['tax_rate'] < 0 || (float)$settings['tax_rate'] > 100
            => 'Tax rate must be between 0 and 100.',
        $settings['store_email'] !== '' && !filter_var($settings['store_email'], FILTER_VALIDATE_EMAIL)
            => 'Store email is not a valid email address.',
        default => null,
    };

    if ($invalid !== null) {
        set_flash_message('danger', $invalid . ' Settings were not saved.');
        redirect('/admin/settings.php');
    }

    $stmt = $db->prepare("UPDATE system_settings SET setting_value = :val WHERE setting_key = :key");
    foreach ($settings as $key => $val) {
        $stmt->execute([':val' => $val, ':key' => $key]);
    }

    set_flash_message('success', 'System settings updated successfully.');
    redirect('/admin/settings.php');
}

// Load current settings
$rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
$current = [];
foreach ($rows as $r) {
    $current[$r['setting_key']] = $r['setting_value'];
}

$pageTitle = "Store & System Settings";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="container" style="max-width: 740px; margin: 0 auto;">
            <div class="card animate-fade-in" style="padding: 2.25rem;">
                <div class="card-header">
                    <h3 class="card-title"><?= icon('settings') ?> System &amp; Workshop Configuration</h3>
                </div>

                <?= render_flash_messages() ?>

                <form action="<?= BASE_URL ?>/admin/settings.php" method="POST">
                    <?= csrf_field() ?>

                    <h4 style="margin-bottom: 1rem; color: var(--primary); font-size: 1.1rem;">Store Identification</h4>
                    <div class="form-group">
                        <label class="form-label" for="store_name">Store / Business Name</label>
                        <input type="text" id="store_name" name="store_name" class="form-control" value="<?= sanitize($current['store_name'] ?? 'ZestFlow Hardware Care') ?>" required>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="store_phone">Support Hotline</label>
                            <input type="text" id="store_phone" name="store_phone" class="form-control" value="<?= sanitize($current['store_phone'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="store_email">Support Email Address</label>
                            <input type="email" id="store_email" name="store_email" class="form-control" value="<?= sanitize($current['store_email'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="store_address">Physical Repair Workshop Address</label>
                        <input type="text" id="store_address" name="store_address" class="form-control" value="<?= sanitize($current['store_address'] ?? '') ?>" required>
                    </div>

                    <h4 style="margin: 1.75rem 0 1rem 0; color: var(--primary); font-size: 1.1rem;">Repair Rates &amp; Capacity</h4>
                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="base_labor_fee">Default Baseline Labor Fee (Rs.)</label>
                            <input type="number" step="0.01" id="base_labor_fee" name="base_labor_fee" class="form-control" value="<?= sanitize($current['base_labor_fee'] ?? '13500.00') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="daily_appointment_limit">Daily Appointment Booking Limit</label>
                            <input type="number" id="daily_appointment_limit" name="daily_appointment_limit" class="form-control" value="<?= sanitize($current['daily_appointment_limit'] ?? '12') ?>" required>
                        </div>
                    </div>

                    <h4 style="margin: 1.75rem 0 1rem 0; color: var(--primary); font-size: 1.1rem;">Shop &amp; POS</h4>
                    <div class="form-group">
                        <label class="form-label" for="tax_rate">Sales Tax Rate (% applied to shop orders)</label>
                        <input type="number" step="0.01" id="tax_rate" name="tax_rate" class="form-control" value="<?= sanitize($current['tax_rate'] ?? '0') ?>" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                        Save Configuration Settings
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
