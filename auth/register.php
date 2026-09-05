<?php
/**
 * ZestFlow - Customer Registration
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if (is_logged_in()) {
    redirect(get_role_dashboard_url());
}

$error = '';
$fullName = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $db = Database::getConnection();

            // Check if email already exists
            $checkStmt = $db->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
            $checkStmt->execute([':email' => $email]);
            if ($checkStmt->fetch()) {
                $error = 'An account with this email address already exists.';
            } else {
                // Insert new customer
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $insertStmt = $db->prepare("
                    INSERT INTO users (role_id, full_name, email, password_hash, phone, address, is_active)
                    VALUES (:role_id, :full_name, :email, :password_hash, :phone, :address, 1)
                ");
                $insertStmt->execute([
                    ':role_id'       => ROLE_CUSTOMER,
                    ':full_name'     => $fullName,
                    ':email'         => $email,
                    ':password_hash' => $passwordHash,
                    ':phone'         => $phone,
                    ':address'       => $address
                ]);

                $newUserId = (int)$db->lastInsertId();

                // Automatically log in newly registered customer
                login_user([
                    'user_id'   => $newUserId,
                    'role_id'   => ROLE_CUSTOMER,
                    'role_name' => 'Customer',
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone
                ]);

                set_flash_message('success', 'Registration successful! Welcome to ZestFlow.');
                redirect('/customer/dashboard.php');
            }
        } catch (PDOException $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Create Customer Account";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width: 540px; margin-top: 3rem; margin-bottom: 4rem;">
    <div class="card animate-fade-in" style="padding: 2.25rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 16px; background: rgba(0, 210, 255, 0.1); margin-bottom: 1rem; border: 1px solid rgba(0, 210, 255, 0.2);">
                <span style="font-size: 2rem;">👤</span>
            </div>
            <h2>Create an <span class="gradient-text">Account</span></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.35rem;">
                Book drop-off appointments and track device repair progress live
            </p>
        </div>

        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon">✕</span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth/register.php" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required placeholder="John Doe" value="<?= sanitize($fullName) ?>">
            </div>

            <div class="grid grid-cols-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required placeholder="name@domain.com" value="<?= sanitize($email) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number *</label>
                    <input type="text" id="phone" name="phone" class="form-control" required placeholder="+1 (555) 000-0000" value="<?= sanitize($phone) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="address">Address (Optional)</label>
                <input type="text" id="address" name="address" class="form-control" placeholder="Street, City, State" value="<?= sanitize($address) ?>">
            </div>

            <div class="grid grid-cols-2" style="gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Min 6 characters">
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="Re-enter password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                Create Free Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-secondary);">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login.php" style="font-weight: 600;">Sign In here</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
