<?php
/**
 * ZestFlow - Database & Environment Health Check Diagnostic Tool
 */

// Diagnostic page: only reachable from the server itself. It must not require a login
// (it exists to debug a broken database), so restrict it by origin instead.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit('Not found.');
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = "System Health Check";
require_once __DIR__ . '/includes/header.php';

$diagnostics = [];
$dbConnected = false;
$stats = [];

try {
    $db = Database::getConnection();
    $dbConnected = true;
    
    // Check tables count
    $tables = ['roles', 'users', 'system_settings', 'appointments', 'job_cards', 'inventory', 'job_parts', 'invoices'];
    foreach ($tables as $tbl) {
        $count = $db->query("SELECT COUNT(*) FROM `$tbl`")->fetchColumn();
        $stats[$tbl] = $count;
    }
} catch (Exception $e) {
    $diagnostics[] = $e->getMessage();
}
?>

<div class="container" style="margin-top: 3rem; margin-bottom: 4rem;">
    <div class="card animate-fade-in">
        <div class="card-header">
            <h3 class="card-title"><?= icon('settings') ?> ZestFlow System Diagnostic &amp; DB Connection Test</h3>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline btn-sm">Return Home</a>
        </div>

        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Connection Status -->
            <div style="display: flex; align-items: center; gap: 1rem; padding: 1.25rem; background: var(--bg-subtle); border-radius: var(--radius-sm); border: 1px solid var(--border-glass);">
                <div style="color: <?= $dbConnected ? 'var(--status-success)' : 'var(--status-danger)' ?>;">
                    <?= $dbConnected ? icon('check-circle', 32) : icon('x-circle', 32) ?>
                </div>
                <div>
                    <h4 style="margin-bottom: 0.25rem;">
                        Database Connection: <?= $dbConnected ? '<span style="color: var(--status-success);">Active &amp; Connected</span>' : '<span style="color: var(--status-danger);">Failed</span>' ?>
                    </h4>
                    <p style="font-size: 0.85rem; color: var(--text-secondary);">
                        Host: <code><?= DB_HOST ?>:<?= DB_PORT ?></code> | Database: <code><?= DB_NAME ?></code> | User: <code><?= DB_USER ?></code>
                    </p>
                </div>
            </div>

            <?php if (!empty($diagnostics)): ?>
                <div class="alert alert-danger">
                    <strong>Errors Detected:</strong>
                    <ul style="margin-left: 1.25rem; margin-top: 0.5rem;">
                        <?php foreach ($diagnostics as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Table Record Statistics -->
            <?php if ($dbConnected): ?>
                <h4 style="margin-top: 0.5rem;">Database Schema &amp; Seed Data Verification</h4>
                <div class="grid grid-cols-4" style="gap: 1rem;">
                    <?php foreach ($stats as $tableName => $recordCount): ?>
                        <div class="stat-card" style="padding: 1rem;">
                            <div class="stat-icon-wrapper" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                <?= icon('folder') ?>
                            </div>
                            <div class="stat-info">
                                <h4><?= sanitize($tableName) ?></h4>
                                <div class="stat-value" style="font-size: 1.35rem; color: var(--primary);">
                                    <?= number_format($recordCount) ?> <span style="font-size: 0.8rem; font-weight: normal; color: var(--text-muted);">records</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="padding: 1.25rem; background: var(--primary-soft); border: 1px solid var(--primary-border); border-radius: var(--radius-sm); margin-top: 1rem;">
                    <h5 style="color: var(--primary); margin-bottom: 0.5rem;">Quick Next Action:</h5>
                    <p style="font-size: 0.9rem; color: var(--text-secondary);">
                        If your tables show 0 records or error "table doesn't exist", ensure you imported <a href="<?= BASE_URL ?>/database/schema.sql" style="text-decoration: underline;"><code>database/schema.sql</code></a> into phpMyAdmin.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
