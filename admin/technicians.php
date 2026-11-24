<?php
/**
 * ZestFlow - Admin Technician Staff CRUD
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_technician') {
        $userId    = (int)($_POST['user_id'] ?? 0);
        $fullName  = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $address   = trim($_POST['address'] ?? '');
        $rate      = (float)($_POST['commission_rate'] ?? 0);
        $password  = $_POST['password'] ?? '';
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (empty($fullName) || empty($email) || empty($phone)) {
            $error = 'Please fill out name, email, and phone.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif ($userId === 0 && strlen($password) < 6) {
            $error = 'Password must be at least 6 characters for a new technician.';
        } elseif ($rate < 0 || $rate > 100) {
            $error = 'Commission rate must be between 0 and 100%.';
        } else {
            try {
                $dupStmt = $db->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :id");
                $dupStmt->execute([':email' => $email, ':id' => $userId]);
                if ($dupStmt->fetch()) {
                    $error = 'Another account already uses this email.';
                } elseif ($userId > 0) {
                    if (!empty($password)) {
                        if (strlen($password) < 6) {
                            $error = 'Password must be at least 6 characters.';
                        } else {
                            $stmt = $db->prepare("
                                UPDATE users SET full_name = :name, email = :email, phone = :phone, address = :address,
                                    commission_rate = :rate, is_active = :active, password_hash = :pass
                                WHERE user_id = :id AND role_id = " . ROLE_TECHNICIAN . "
                            ");
                            $stmt->execute([
                                ':name' => $fullName, ':email' => $email, ':phone' => $phone, ':address' => $address,
                                ':rate' => $rate, ':active' => $isActive, ':pass' => password_hash($password, PASSWORD_BCRYPT), ':id' => $userId
                            ]);
                        }
                    } else {
                        $stmt = $db->prepare("
                            UPDATE users SET full_name = :name, email = :email, phone = :phone, address = :address,
                                commission_rate = :rate, is_active = :active
                            WHERE user_id = :id AND role_id = " . ROLE_TECHNICIAN . "
                        ");
                        $stmt->execute([
                            ':name' => $fullName, ':email' => $email, ':phone' => $phone, ':address' => $address,
                            ':rate' => $rate, ':active' => $isActive, ':id' => $userId
                        ]);
                    }
                    if (empty($error)) {
                        set_flash_message('success', "Technician <strong>" . sanitize($fullName) . "</strong> updated.");
                    }
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO users (role_id, full_name, email, password_hash, phone, address, commission_rate, is_active)
                        VALUES (" . ROLE_TECHNICIAN . ", :name, :email, :pass, :phone, :address, :rate, :active)
                    ");
                    $stmt->execute([
                        ':name' => $fullName, ':email' => $email, ':pass' => password_hash($password, PASSWORD_BCRYPT),
                        ':phone' => $phone, ':address' => $address, ':rate' => $rate, ':active' => $isActive
                    ]);
                    set_flash_message('success', "Technician <strong>" . sanitize($fullName) . "</strong> added.");
                }

                if (empty($error)) {
                    redirect('/admin/technicians.php');
                }
            } catch (PDOException $e) {
                $error = 'Failed to save technician: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'toggle_active') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = :id AND role_id = " . ROLE_TECHNICIAN)->execute([':id' => $userId]);
        redirect('/admin/technicians.php');
    }
}

$editTech = null;
if (isset($_GET['edit'])) {
    $editStmt = $db->prepare("SELECT * FROM users WHERE user_id = :id AND role_id = " . ROLE_TECHNICIAN);
    $editStmt->execute([':id' => (int)$_GET['edit']]);
    $editTech = $editStmt->fetch();
}

$technicians = $db->query("
    SELECT u.*,
        (SELECT COUNT(*) FROM job_cards WHERE technician_id = u.user_id AND status NOT IN ('Completed', 'Cancelled')) AS active_jobs,
        (SELECT COUNT(*) FROM job_cards WHERE technician_id = u.user_id AND status = 'Completed') AS completed_jobs
    FROM users u
    WHERE u.role_id = " . ROLE_TECHNICIAN . "
    ORDER BY u.is_active DESC, u.full_name ASC
")->fetchAll();

$pageTitle = "Technician Management";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon"><?= icon('x-circle') ?></span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid split-main-aside" style="gap: 1.5rem; align-items: start;">
            <div style="min-width: 0;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('wrench') ?> Technicians (<?= count($technicians) ?>)</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr><th>Name</th><th>Contact</th><th>Commission</th><th>Active Jobs</th><th>Completed</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($technicians as $t): ?>
                                    <tr>
                                        <td><strong><?= sanitize($t['full_name']) ?></strong></td>
                                        <td style="font-size: 0.85rem;"><?= sanitize($t['email']) ?><br><span style="color: var(--text-muted);"><?= sanitize($t['phone']) ?></span></td>
                                        <td><?= $t['commission_rate'] !== null ? sanitize((string)$t['commission_rate']) . '%' : '—' ?></td>
                                        <td><?= (int)$t['active_jobs'] ?></td>
                                        <td><?= (int)$t['completed_jobs'] ?></td>
                                        <td><?= $t['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
                                        <td><div class="row-actions">
                                            <a href="<?= BASE_URL ?>/admin/technicians.php?edit=<?= $t['user_id'] ?>#tech-form" class="btn btn-secondary btn-sm">Edit</a>
                                            <form action="<?= BASE_URL ?>/admin/technicians.php" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="user_id" value="<?= $t['user_id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= $t['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                            </form>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="tech-form">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= $editTech ? icon('pencil') . ' Edit Technician' : icon('plus') . ' Add Technician' ?></h3>
                        <?php if ($editTech): ?>
                            <a href="<?= BASE_URL ?>/admin/technicians.php" class="btn btn-secondary btn-sm">Cancel</a>
                        <?php endif; ?>
                    </div>

                    <form action="<?= BASE_URL ?>/admin/technicians.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_technician">
                        <input type="hidden" name="user_id" value="<?= $editTech['user_id'] ?? 0 ?>">

                        <div class="form-group">
                            <label class="form-label" for="full_name">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= sanitize($editTech['full_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email *</label>
                            <input type="email" id="email" name="email" class="form-control" required value="<?= sanitize($editTech['email'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone *</label>
                            <input type="text" id="phone" name="phone" class="form-control" required value="<?= sanitize($editTech['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="address">Address</label>
                            <input type="text" id="address" name="address" class="form-control" value="<?= sanitize($editTech['address'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="commission_rate">Commission Rate (% of labor fee)</label>
                            <input type="number" step="0.01" id="commission_rate" name="commission_rate" class="form-control" value="<?= sanitize((string)($editTech['commission_rate'] ?? 10)) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password">Password <?= $editTech ? '(leave empty to keep current)' : '*' ?></label>
                            <input type="password" id="password" name="password" class="form-control" <?= $editTech ? '' : 'required' ?> placeholder="Min 6 characters">
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                            <input type="checkbox" name="is_active" value="1" <?= (!$editTech || $editTech['is_active']) ? 'checked' : '' ?>>
                            Active account
                        </label>

                        <button type="submit" class="btn btn-primary btn-block"><?= $editTech ? 'Save Changes' : 'Add Technician' ?></button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
