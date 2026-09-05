<?php
/**
 * ZestFlow - Admin User & Staff Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$users = $db->query("
    SELECT u.*, r.role_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    ORDER BY u.role_id ASC, u.created_at DESC
")->fetchAll();

$pageTitle = "Users & Staff Directory";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">👥 User &amp; Staff Directory</h3>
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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= $u['user_id'] ?></td>
                                <td>
                                    <?php if ($u['role_id'] == ROLE_ADMIN): ?>
                                        <span class="badge badge-danger">👑 <?= sanitize($u['role_name']) ?></span>
                                    <?php elseif ($u['role_id'] == ROLE_TECHNICIAN): ?>
                                        <span class="badge badge-warning">🔧 <?= sanitize($u['role_name']) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-info">👤 <?= sanitize($u['role_name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= sanitize($u['full_name']) ?></strong></td>
                                <td><?= sanitize($u['email']) ?></td>
                                <td><?= sanitize($u['phone']) ?></td>
                                <td>
                                    <?= $u['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?>
                                </td>
                                <td><?= format_date($u['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
