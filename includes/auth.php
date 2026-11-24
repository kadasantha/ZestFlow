<?php
/**
 * ZestFlow - Authentication & Role-Based Access Control (RBAC)
 * 
 * Handles user authentication state, role verification, session security,
 * and page access guards.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';

// Role Constants matching database `roles` table
define('ROLE_ADMIN', 1);
define('ROLE_TECHNICIAN', 2);
define('ROLE_CUSTOMER', 3);

/**
 * Check if a user is currently authenticated
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Retrieve the current authenticated user's session payload
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'role_id'   => (int)$_SESSION['role_id'],
        'role_name' => $_SESSION['role_name'] ?? 'User',
        'name'      => $_SESSION['full_name'] ?? 'Guest',
        'email'     => $_SESSION['email'] ?? '',
        'phone'     => $_SESSION['phone'] ?? ''
    ];
}

/**
 * Get the current user's role ID
 */
function user_role(): ?int {
    return is_logged_in() ? (int)$_SESSION['role_id'] : null;
}

/**
 * Check if the user has a specific role or belongs to an allowed list of roles
 */
function has_role(int|array $allowedRoles): bool {
    if (!is_logged_in()) return false;
    
    $currentRole = user_role();
    if (is_array($allowedRoles)) {
        return in_array($currentRole, $allowedRoles, true);
    }
    return $currentRole === $allowedRoles;
}

/**
 * Guard requiring a logged in user, redirects to login if unauthenticated
 */
function require_login(string $redirectMessage = "Please sign in to access this page."): void {
    if (!is_logged_in()) {
        set_flash_message('warning', $redirectMessage);
        redirect('/auth/login.php');
    }

    // Re-validate the account on every protected request, so an admin deactivating
    // (or deleting) a user takes effect immediately rather than at their next login.
    require_once __DIR__ . '/../config/database.php';
    $stmt = Database::getConnection()->prepare("SELECT role_id, is_active FROM users WHERE user_id = :id LIMIT 1");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $account = $stmt->fetch();

    if (!$account || (int)$account['is_active'] !== 1) {
        logout_user();
        session_start();
        set_flash_message('warning', 'Your account is no longer active. Please contact the store.');
        redirect('/auth/login.php');
    }
    $_SESSION['role_id'] = (int)$account['role_id']; // keep role in sync if an admin changed it
}

/**
 * Guard requiring specific role(s) to access a protected page
 */
function require_role(int|array $allowedRoles, string $redirectMessage = "Unauthorized access."): void {
    require_login();

    if (!has_role($allowedRoles)) {
        set_flash_message('danger', $redirectMessage);
        
        // Redirect to the user's appropriate portal dashboard
        $roleId = user_role();
        redirect(get_role_dashboard_url($roleId));
    }
}

/**
 * Get the appropriate dashboard route for a given role ID
 */
function get_role_dashboard_url(?int $roleId = null): string {
    if ($roleId === null) {
        $roleId = user_role();
    }

    return match ($roleId) {
        ROLE_ADMIN      => '/admin/dashboard.php',
        ROLE_TECHNICIAN => '/tech/dashboard.php',
        ROLE_CUSTOMER   => '/customer/dashboard.php',
        default         => '/index.php'
    };
}

/**
 * Log in a user and set up session state
 */
function login_user(array $user): void {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']   = (int)$user['user_id'];
    $_SESSION['role_id']   = (int)$user['role_id'];
    $_SESSION['role_name'] = $user['role_name'] ?? match((int)$user['role_id']) {
        ROLE_ADMIN      => 'Super Admin',
        ROLE_TECHNICIAN => 'Technician',
        ROLE_CUSTOMER   => 'Customer',
        default         => 'User'
    };
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['phone']     = $user['phone'] ?? '';
    $_SESSION['logged_in_at'] = time();
}

/**
 * Safely destroy session and log out
 */
function logout_user(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}
