<?php
/**
 * ZestFlow - Admin User & Staff Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_active') {
    require_csrf();
    $targetId = (int)($_POST['user_id'] ?? 0);
    if ($targetId === (int)current_user()['id']) {
        set_flash_message('warning', 'You cannot deactivate your own account.');
    } else {
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = :id")->execute([':id' => $targetId]);
        set_flash_message('success', 'Account status updated.');
    }
    redirect('/admin/users.php');
}

$users = $db->query("
    SELECT u.*, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    ORDER BY u.role_id ASC, u.created_at DESC
")->fetchAll();

$userCounts = $db->query("
    SELECT
        SUM(CASE WHEN role_id = " . ROLE_ADMIN . " THEN 1 ELSE 0 END) AS super_admins,
        SUM(CASE WHEN role_id = " . ROLE_TECHNICIAN . " THEN 1 ELSE 0 END) AS technicians,
        SUM(CASE WHEN role_id = " . ROLE_CUSTOMER . " THEN 1 ELSE 0 END) AS customers
    FROM users
")->fetch();

$pageTitle = "Users & Staff Directory";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="grid grid-cols-3" style="margin-bottom: 1.5rem;">
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-danger); background: var(--status-danger-bg);"><?= icon('shield') ?></div>
                <div class="stat-info">
                    <h4>Super Admins</h4>
                    <div class="stat-value"><?= number_format((int)$userCounts['super_admins']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-warning); background: var(--status-warning-bg);"><?= icon('wrench') ?></div>
                <div class="stat-info">
                    <h4>Technicians</h4>
                    <div class="stat-value"><?= number_format((int)$userCounts['technicians']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrapper" style="color: var(--status-info); background: var(--status-info-bg);"><?= icon('users') ?></div>
                <div class="stat-info">
                    <h4>Customers</h4>
                    <div class="stat-value"><?= number_format((int)$userCounts['customers']) ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('users') ?> User &amp; Staff Directory</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Role</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= $u['user_id'] ?></td>
                                <td>
                                    <?php if ($u['role_id'] == ROLE_ADMIN): ?>
                                        <span class="badge badge-danger"><?= icon('shield') ?> <?= sanitize($u['role_name']) ?></span>
                                    <?php elseif ($u['role_id'] == ROLE_TECHNICIAN): ?>
                                        <span class="badge badge-warning"><?= icon('wrench') ?> <?= sanitize($u['role_name']) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-info"><?= icon('user') ?> <?= sanitize($u['role_name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= sanitize($u['full_name']) ?></strong></td>
                                <td><?= sanitize($u['email']) ?></td>
                                <td><?= sanitize($u['phone']) ?></td>
                                <td>
                                    <?= $u['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?>
                                </td>
                                <td><?= format_date($u['created_at']) ?></td>
                                <td>
                                    <?php if ($u['role_id'] == ROLE_TECHNICIAN): ?>
                                        <a href="<?= BASE_URL ?>/admin/technicians.php?edit=<?= $u['user_id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <?php elseif ($u['user_id'] != current_user()['id']): ?>
                                        <form action="<?= BASE_URL ?>/admin/users.php" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
