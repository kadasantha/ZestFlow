<?php
/**
 * ZestFlow - Daily Summary Report (Shop vs Repair)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$date = trim($_GET['date'] ?? '') ?: date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

// ---- Shop Section ----
$shopOrdersStmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = :date");
$shopOrdersStmt->execute([':date' => $date]);
[$shopOrderCount, $shopOrderValue] = $shopOrdersStmt->fetch(PDO::FETCH_NUM);

$shopOnlineStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = :date AND channel = 'Online'");
$shopOnlineStmt->execute([':date' => $date]);
$shopOnlineCount = (int)$shopOnlineStmt->fetchColumn();

$shopPosStmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = :date AND channel = 'POS'");
$shopPosStmt->execute([':date' => $date]);
$shopPosCount = (int)$shopPosStmt->fetchColumn();

$shopCollectedStmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'Paid' AND DATE(paid_at) = :date");
$shopCollectedStmt->execute([':date' => $date]);
$shopCollected = (float)$shopCollectedStmt->fetchColumn();

// ---- Repair Section ----
$jobsCompletedStmt = $db->prepare("SELECT COUNT(*) FROM job_cards WHERE DATE(completed_at) = :date AND status = 'Completed'");
$jobsCompletedStmt->execute([':date' => $date]);
$jobsCompletedCount = (int)$jobsCompletedStmt->fetchColumn();

$invoicesStmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM invoices WHERE DATE(created_at) = :date");
$invoicesStmt->execute([':date' => $date]);
[$invoiceCount, $invoiceValue] = $invoicesStmt->fetch(PDO::FETCH_NUM);

$repairCollectedStmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'Paid' AND DATE(paid_at) = :date");
$repairCollectedStmt->execute([':date' => $date]);
$repairCollected = (float)$repairCollectedStmt->fetchColumn();

$grandTotalCollected = $shopCollected + $repairCollected;

$pageTitle = "Daily Summary Report";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h2>Daily <span class="gradient-text">Summary Report</span></h2>
            <form action="<?= BASE_URL ?>/admin/reports.php" method="GET" style="display: flex; gap: 0.75rem;">
                <input type="date" name="date" class="form-control" value="<?= sanitize($date) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()">
            </form>
        </div>

        <div class="card" style="margin-bottom: 2rem; text-align: center; padding: 2rem;">
            <span style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); font-weight: 700;">Total Cash Collected on <?= format_date($date) ?></span>
            <div style="font-size: 2.75rem; font-weight: 800; color: var(--text-primary); font-family: var(--font-heading); letter-spacing: -0.03em; margin-top: 0.25rem;"><?= format_currency($grandTotalCollected) ?></div>
        </div>

        <div class="grid grid-cols-2" style="gap: 1.5rem;">
            <!-- Shop Section -->
            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= icon('shopping-bag') ?> Shop</h3></div>
                <div class="grid grid-cols-2" style="gap: 1rem; margin-bottom: 1.25rem;">
                    <div class="stat-card">
                        <div class="stat-icon-wrapper"><?= icon('package') ?></div>
                        <div class="stat-info">
                            <h4>Orders Placed</h4>
                            <div class="stat-value"><?= (int)$shopOrderCount ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon-wrapper" style="color: var(--status-success); background: var(--status-success-bg);"><?= icon('banknote') ?></div>
                        <div class="stat-info">
                            <h4>Cash Collected</h4>
                            <div class="stat-value"><?= format_currency($shopCollected) ?></div>
                        </div>
                    </div>
                </div>
                <table class="table">
                    <tbody>
                        <tr><td>Order Value Placed Today</td><td style="text-align: right;"><strong><?= format_currency($shopOrderValue) ?></strong></td></tr>
                        <tr><td>Online Orders</td><td style="text-align: right;"><?= $shopOnlineCount ?></td></tr>
                        <tr><td>POS (In-Store) Orders</td><td style="text-align: right;"><?= $shopPosCount ?></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Repair Section -->
            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= icon('wrench') ?> Repair</h3></div>
                <div class="grid grid-cols-2" style="gap: 1rem; margin-bottom: 1.25rem;">
                    <div class="stat-card">
                        <div class="stat-icon-wrapper"><?= icon('check-circle') ?></div>
                        <div class="stat-info">
                            <h4>Jobs Completed</h4>
                            <div class="stat-value"><?= $jobsCompletedCount ?></div>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon-wrapper" style="color: var(--status-success); background: var(--status-success-bg);"><?= icon('banknote') ?></div>
                        <div class="stat-info">
                            <h4>Cash Collected</h4>
                            <div class="stat-value"><?= format_currency($repairCollected) ?></div>
                        </div>
                    </div>
                </div>
                <table class="table">
                    <tbody>
                        <tr><td>Invoices Issued Today</td><td style="text-align: right;"><?= (int)$invoiceCount ?></td></tr>
                        <tr><td>Invoice Value Issued Today</td><td style="text-align: right;"><strong><?= format_currency($invoiceValue) ?></strong></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
