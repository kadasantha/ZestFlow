<?php
/**
 * ZestFlow - User Authentication (Login)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// If user is already logged in, redirect directly to their dashboard
if (is_logged_in()) {
    redirect(get_role_dashboard_url());
}

$error = '';
$email = '';

// Optional post-login destination. Only known internal targets are accepted (no open redirect).
$redirectKey = (string)($_POST['redirect'] ?? $_GET['redirect'] ?? '');
$redirectTargets = ['checkout' => ['/shop/checkout.php', ROLE_CUSTOMER]];

// Handle POST Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email and password.';
    } else {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("
                SELECT u.user_id, u.role_id, u.full_name, u.email, u.password_hash, u.phone, u.is_active, r.role_name
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE u.email = :email
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && $user['is_active'] == 1 && password_verify($password, $user['password_hash'])) {
                // Successful Login
                login_user($user);
                set_flash_message('success', "Welcome back, " . htmlspecialchars($user['full_name']) . "!");
                [$targetPath, $targetRole] = $redirectTargets[$redirectKey] ?? [null, null];
                redirect($targetPath !== null && (int)$user['role_id'] === $targetRole
                    ? $targetPath
                    : get_role_dashboard_url($user['role_id']));
            } else {
                $error = 'Invalid email or password. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Database connection error: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Sign In";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container auth-shell" style="max-width: 460px;">
    <div class="card auth-card animate-fade-in">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div class="auth-icon"><?= icon('lock', 22) ?></div>
            <h2>Sign In to <span class="gradient-text">ZestFlow</span></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.35rem;">
                Access your repair jobs, workshop queue, or store management
            </p>
        </div>

        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon"><?= icon('x-circle') ?></span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth/login.php" method="POST">
            <?php if (isset($redirectTargets[$redirectKey])): ?>
                <input type="hidden" name="redirect" value="<?= sanitize($redirectKey) ?>">
            <?php endif; ?>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required placeholder="e.g. admin@zestflow.com" value="<?= sanitize($email) ?>">
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <label class="form-label" for="password" style="margin-bottom: 0;">Password</label>
                </div>
                <input type="password" id="password" name="password" class="form-control" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                Sign In to Account
            </button>
        </form>

        <!-- Quick Demo Credentials Box for Testing -->
        <div class="demo-credentials">
            <div style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.5rem; font-weight: 700;">
                Quick Demo Credentials (Password: <code>password123</code>)
            </div>
            <div class="demo-credentials-list">
                <a href="javascript:void(0)" onclick="fillCredentials('admin@zestflow.com', 'password123')" >
                    <?= icon('shield') ?> Super Admin: <code>admin@zestflow.com</code>
                </a>
                <a href="javascript:void(0)" onclick="fillCredentials('tech.alex@zestflow.com', 'password123')" >
                    <?= icon('wrench') ?> Technician: <code>tech.alex@zestflow.com</code>
                </a>
                <a href="javascript:void(0)" onclick="fillCredentials('john.doe@gmail.com', 'password123')" >
                    <?= icon('user') ?> Customer: <code>john.doe@gmail.com</code>
                </a>
            </div>
        </div>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-secondary);">
            Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php" style="font-weight: 600;">Register as Customer</a>
        </div>
    </div>
</div>

<script>
function fillCredentials(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
