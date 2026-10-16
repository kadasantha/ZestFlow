<?php
/**
 * ZestFlow - Dynamic Sidebar Navigation Component
 * Adapts based on current logged in user role (Admin, Tech, Customer)
 *
 * Each section is [label|null, [[href, active-route, icon, text], ...]]
 */

$user = current_user();
if (!$user) return;
$role = $user['role_id'];

if ($role === ROLE_ADMIN) {
    $sidebarSections = [
        ['Workshop', [
            ['/admin/dashboard.php',    'admin/dashboard',    'dashboard',      'Dashboard'],
            ['/admin/appointments.php', 'admin/appointments', 'calendar',       'Appointments'],
            ['/admin/jobs.php',         'admin/jobs',         'wrench',         'Repair Jobs'],
            ['/admin/inventory.php',    'admin/inventory',    'package',        'Parts Inventory'],
            ['/admin/invoices.php',     'admin/invoices',     'file-text',      'Invoices & Billing'],
        ]],
        ['Shop', [
            ['/admin/products.php',     'admin/products',     'shopping-bag',   'Products'],
            ['/admin/orders.php',       'admin/orders',       'clipboard-list', 'Shop Orders'],
            ['/pos/terminal.php',       'pos/terminal',       'monitor',        'POS Terminal'],
        ]],
        ['Staff & Reports', [
            ['/admin/technicians.php',  'admin/technicians',  'briefcase',      'Technicians'],
            ['/admin/payouts.php',      'admin/payouts',      'banknote',       'Payout Requests'],
            ['/admin/reports.php',      'admin/reports',      'bar-chart',      'Daily Reports'],
            ['/admin/users.php',        'admin/users',        'users',          'Users & Staff'],
            ['/admin/settings.php',     'admin/settings',     'settings',       'Store Settings'],
        ]],
    ];
} elseif ($role === ROLE_TECHNICIAN) {
    $sidebarSections = [
        ['Workshop', [
            ['/tech/dashboard.php',     'tech/dashboard',     'dashboard',      'My Workshop Board'],
            ['/tech/queue.php',         'tech/queue',         'inbox',          'Open Job Queue'],
            ['/tech/job-intake.php',    'tech/job-intake',    'plus',           'Intake New Repair'],
            ['/tech/inventory.php',     'tech/inventory',     'search',         'Parts Lookup'],
        ]],
        ['Finance', [
            ['/tech/earnings.php',      'tech/earnings',      'wallet',         'My Earnings'],
            ['/pos/terminal.php',       'pos/terminal',       'monitor',        'POS Terminal'],
        ]],
    ];
} else { /* ROLE_CUSTOMER */
    $sidebarSections = [
        ['Repairs', [
            ['/customer/dashboard.php',        'customer/dashboard', 'smartphone',   'My Active Repairs'],
            ['/customer/book-appointment.php', 'book-appointment',   'calendar',     'Book Appointment'],
            ['/customer/invoices.php',         'customer/invoices',  'receipt',      'Billing & Receipts'],
        ]],
        ['Shopping', [
            ['/shop/index.php',                'shop/index',         'shopping-bag', 'Shop'],
            ['/customer/orders.php',           'customer/orders',    'package',      'My Orders'],
        ]],
    ];
}
?>
<aside class="sidebar" aria-label="Portal navigation">
    <div class="sidebar-title">
        <span class="sidebar-title-label"><?= sanitize($user['role_name']) ?> Portal</span>
        <span class="sidebar-title-name"><?= sanitize($user['name']) ?></span>
    </div>

    <ul class="sidebar-menu">
        <?php foreach ($sidebarSections as [$sectionLabel, $links]): ?>
            <?php if ($sectionLabel): ?>
                <li class="sidebar-section-label"><?= sanitize($sectionLabel) ?></li>
            <?php endif; ?>
            <?php foreach ($links as [$href, $route, $iconName, $text]): ?>
                <li>
                    <a href="<?= BASE_URL . $href ?>" class="sidebar-link <?= is_active_route($route) ?>">
                        <span class="sidebar-icon"><?= icon($iconName) ?></span> <?= sanitize($text) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-link sidebar-link-danger">
            <span class="sidebar-icon"><?= icon('log-out') ?></span> Sign Out
        </a>
    </div>
</aside>
