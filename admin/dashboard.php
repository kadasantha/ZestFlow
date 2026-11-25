<?php
/**
 * ZestFlow - Super Admin Analytics & Command Dashboard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_ADMIN);
$user = current_user();
$db = Database::getConnection();

// 1. KPI Queries
$totalRevenue = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE payment_status = 'Paid'")->fetchColumn();
$activeJobsCount = (int)$db->query("SELECT COUNT(*) FROM job_cards WHERE status NOT IN ('Completed', 'Cancelled')")->fetchColumn();
$activeCustomersCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role_id = " . ROLE_CUSTOMER . " AND is_active = 1")->fetchColumn();
$pendingAppointments = (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn();
$lowStockCount = (int)$db->query("SELECT COUNT(*) FROM inventory WHERE quantity <= min_threshold")->fetchColumn();
$shopRevenue = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'Paid'")->fetchColumn();
$pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Completed', 'Delivered', 'Cancelled')")->fetchColumn();
$pendingPayouts = (int)$db->query("SELECT COUNT(*) FROM payout_requests WHERE status = 'Pending'")->fetchColumn();

// 2. Recent Jobs
$recentJobs = $db->query("
    SELECT j.*, u.full_name AS customer_name
    FROM job_cards j
    JOIN users u ON j.customer_id = u.user_id
    ORDER BY j.received_at DESC
    LIMIT 5
")->fetchAll();

// 3. Recent Invoices
$recentInvoices = $db->query("
    SELECT i.*, u.full_name AS customer_name
    FROM invoices i
    JOIN users u ON i.customer_id = u.user_id
    ORDER BY i.created_at DESC
    LIMIT 5
")->fetchAll();

// 4. Recent Shop Orders
$recentOrders = $db->query("
    SELECT o.*, u.full_name AS customer_name
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.user_id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetchAll();

$pageTitle = "Admin Analytics Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2>Store Performance <span class="gradient-text">Analytics</span></h2>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Real-time KPIs, financial revenue, and workshop diagnostics</p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-secondary btn-sm"><?= icon('trending-up') ?> Daily Report</a>
                <a href="<?= BASE_URL ?>/admin/settings.php" class="btn btn-secondary btn-sm"><?= icon('settings') ?> System Settings</a>
                <a href="<?= BASE_URL ?>/tech/job-intake.php" class="btn btn-primary btn-sm">+ Intake Repair</a>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-4" style="margin-bottom: 1.5rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-success); background: var(--status-success-bg);"><?= icon('wallet') ?></div>
                <div class="stat-info">
                    <h4>Repair Revenue (Paid)</h4>
                    <div class="stat-value"><?= format_currency($totalRevenue) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-success); background: var(--status-success-bg);"><?= icon('shopping-bag') ?></div>
                <div class="stat-info">
                    <h4>Shop Revenue (Paid)</h4>
                    <div class="stat-value"><?= format_currency($shopRevenue) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper"><?= icon('wrench') ?></div>
                <div class="stat-info">
                    <h4>Active Repairs</h4>
                    <div class="stat-value"><?= number_format($activeJobsCount) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-warning); background: var(--status-warning-bg);"><?= icon('package') ?></div>
                <div class="stat-info">
                    <h4>Pending Shop Orders</h4>
                    <div class="stat-value"><?= number_format($pendingOrders) ?></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-4" style="margin-bottom: 2rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-warning); background: var(--status-warning-bg);"><?= icon('calendar') ?></div>
                <div class="stat-info">
                    <h4>Pending Bookings</h4>
                    <div class="stat-value"><?= number_format($pendingAppointments) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-danger); background: var(--status-danger-bg);"><?= icon('alert-triangle') ?></div>
                <div class="stat-info">
                    <h4>Low Stock Parts</h4>
                    <div class="stat-value <?= $lowStockCount > 0 ? 'is-alert' : '' ?>"><?= number_format($lowStockCount) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-info); background: var(--status-info-bg);"><?= icon('banknote') ?></div>
                <div class="stat-info">
                    <h4>Pending Payout Requests</h4>
                    <div class="stat-value"><?= number_format($pendingPayouts) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-info); background: var(--status-info-bg);"><?= icon('users') ?></div>
                <div class="stat-info">
                    <h4>Active Customers</h4>
                    <div class="stat-value"><?= number_format($activeCustomersCount) ?></div>
                </div>
            </div>
        </div>

        <!-- Split Grid: Recent Jobs & Recent Invoices -->
        <div class="grid grid-cols-2" style="gap: 1.5rem; margin-bottom: 1.5rem;">
            <!-- Recent Repair Jobs -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icon('smartphone') ?> Recent Repair Cards</h3>
                    <a href="<?= BASE_URL ?>/admin/jobs.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Job ID</th>
                                <th>Customer</th>
                                <th>Device</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentJobs as $job): ?>
                                <tr>
                                    <td><strong class="font-mono"><?= sanitize($job['job_id']) ?></strong></td>
                                    <td><?= sanitize($job['customer_name']) ?></td>
                                    <td><?= sanitize($job['device_brand']) ?> <?= sanitize($job['device_model']) ?></td>
                                    <td><?= get_job_status_badge($job['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Invoices -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= icon('credit-card') ?> Latest Invoices</h3>
                    <a href="<?= BASE_URL ?>/admin/invoices.php" class="btn btn-outline btn-sm">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentInvoices as $inv): ?>
                                <tr>
                                    <td><strong class="font-mono"><?= sanitize($inv['invoice_number']) ?></strong></td>
                                    <td><?= sanitize($inv['customer_name']) ?></td>
                                    <td><strong><?= format_currency($inv['total_amount']) ?></strong></td>
                                    <td><?= get_invoice_status_badge($inv['payment_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Shop Orders -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('shopping-bag') ?> Recent Shop Orders</h3>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Channel</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><strong class="font-mono"><?= sanitize($order['order_id']) ?></strong></td>
                                <td><span class="badge <?= $order['channel'] === 'POS' ? 'badge-warning' : 'badge-info' ?>"><?= sanitize($order['channel']) ?></span></td>
                                <td><?= $order['customer_name'] ? sanitize($order['customer_name']) : 'Walk-in' ?></td>
                                <td><strong><?= format_currency($order['total_amount']) ?></strong></td>
                                <td><?= get_order_status_badge($order['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
