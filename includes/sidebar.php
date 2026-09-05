<?php
/**
 * ZestFlow - Dynamic Sidebar Navigation Component
 * Adapts based on current logged in user role (Admin, Tech, Customer)
 */

$user = current_user();
if (!$user) return;
$role = $user['role_id'];
?>
<aside class="sidebar">
    <div style="margin-bottom: 1.5rem; padding: 0 0.5rem;">
        <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted);">
            <?= sanitize($user['role_name']) ?> Portal
        </span>
    </div>

    <ul class="sidebar-menu">
        <?php if ($role === ROLE_ADMIN): ?>
            <li>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link <?= is_active_route('admin/dashboard') ?>">
                    <span class="sidebar-icon">📊</span> Dashboard & KPIs
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/appointments.php" class="sidebar-link <?= is_active_route('admin/appointments') ?>">
                    <span class="sidebar-icon">📅</span> Appointments
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/jobs.php" class="sidebar-link <?= is_active_route('admin/jobs') ?>">
                    <span class="sidebar-icon">🛠️</span> Repair Jobs (All)
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/inventory.php" class="sidebar-link <?= is_active_route('admin/inventory') ?>">
                    <span class="sidebar-icon">📦</span> Inventory Stock
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/invoices.php" class="sidebar-link <?= is_active_route('admin/invoices') ?>">
                    <span class="sidebar-icon">💳</span> Invoices & Billing
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/users.php" class="sidebar-link <?= is_active_route('admin/users') ?>">
                    <span class="sidebar-icon">👥</span> Users & Staff
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/settings.php" class="sidebar-link <?= is_active_route('admin/settings') ?>">
                    <span class="sidebar-icon">⚙️</span> Store Settings
                </a>
            </li>

        <?php elseif ($role === ROLE_TECHNICIAN): ?>
            <li>
                <a href="<?= BASE_URL ?>/tech/dashboard.php" class="sidebar-link <?= is_active_route('tech/dashboard') ?>">
                    <span class="sidebar-icon">📋</span> Workshop Queue
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/tech/job-intake.php" class="sidebar-link <?= is_active_route('tech/job-intake') ?>">
                    <span class="sidebar-icon">➕</span> Intake New Repair
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/tech/inventory.php" class="sidebar-link <?= is_active_route('tech/inventory') ?>">
                    <span class="sidebar-icon">🔍</span> Parts Lookup
                </a>
            </li>

        <?php else: /* ROLE_CUSTOMER */ ?>
            <li>
                <a href="<?= BASE_URL ?>/customer/dashboard.php" class="sidebar-link <?= is_active_route('customer/dashboard') ?>">
                    <span class="sidebar-icon">📱</span> My Active Repairs
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/customer/book-appointment.php" class="sidebar-link <?= is_active_route('book-appointment') ?>">
                    <span class="sidebar-icon">🗓️</span> Book Appointment
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/customer/invoices.php" class="sidebar-link <?= is_active_route('customer/invoices') ?>">
                    <span class="sidebar-icon">🧾</span> Billing & Receipts
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div style="margin-top: auto; padding: 1rem 0.5rem; border-top: 1px solid var(--border-glass);">
        <a href="<?= BASE_URL ?>/auth/logout.php" class="sidebar-link" style="color: var(--status-danger);">
            <span class="sidebar-icon">🚪</span> Sign Out
        </a>
    </div>
</aside>
