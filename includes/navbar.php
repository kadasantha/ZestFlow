<?php
/**
 * ZestFlow - Dynamic Navigation Bar Component
 */

$user = current_user();
$cartItemCount = array_sum($_SESSION['cart'] ?? []);
$isHome = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(dirname(__DIR__) . '/index.php');
$isShop = is_active_route('/shop/') && !is_active_route('/shop/cart') && !is_active_route('/shop/checkout');
$cartBadge = $cartItemCount > 0 ? '<span class="nav-count">' . (int)$cartItemCount . '</span>' : '';
?>
<header class="navbar">
    <div class="container navbar-inner">
        <!-- Brand Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="brand-logo" title="ZestFlow Home">
            <?= brand_logo() ?>
        </a>

        <!-- Navigation Links -->
        <nav aria-label="Primary">
            <ul class="nav-links" id="nav-links">
                <li><a href="<?= BASE_URL ?>/index.php" class="nav-link <?= $isHome ? 'active' : '' ?>">Home</a></li>
                <li><a href="<?= BASE_URL ?>/shop/index.php" class="nav-link <?= $isShop ? 'active' : '' ?>"><?= icon('shopping-bag') ?> Shop</a></li>

                <?php if ($user): ?>
                    <!-- Logged-in Role-Specific Navigation -->
                    <?php if ($user['role_id'] === ROLE_ADMIN): ?>
                        <li><a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= is_active_route('/admin/') ?>"><?= icon('dashboard') ?> Admin Portal</a></li>
                    <?php elseif ($user['role_id'] === ROLE_TECHNICIAN): ?>
                        <li><a href="<?= BASE_URL ?>/tech/dashboard.php" class="nav-link <?= is_active_route('/tech/') ?>"><?= icon('wrench') ?> Workshop Board</a></li>
                    <?php else: ?>
                        <li><a href="<?= BASE_URL ?>/customer/dashboard.php" class="nav-link <?= is_active_route('/customer/') ?>"><?= icon('smartphone') ?> My Repairs</a></li>
                        <li><a href="<?= BASE_URL ?>/shop/cart.php" class="nav-link <?= is_active_route('/shop/cart') ?>"><?= icon('shopping-cart') ?> Cart <?= $cartBadge ?></a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Guest Navigation -->
                    <li><a href="<?= BASE_URL ?>/index.php#services" class="nav-link">Repair Services</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php#tracker" class="nav-link">Track a Repair</a></li>
                    <li><a href="<?= BASE_URL ?>/shop/cart.php" class="nav-link <?= is_active_route('/shop/cart') ?>"><?= icon('shopping-cart') ?> Cart <?= $cartBadge ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- User Authentication Actions -->
        <div class="navbar-actions">
            <?php if ($user): ?>
                <div class="user-profile-badge">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="user-profile-info">
                        <span class="user-profile-name"><?= sanitize($user['name']) ?></span>
                        <span class="user-profile-role"><?= sanitize($user['role_name']) ?></span>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-chrome btn-sm" title="Sign out"><?= icon('log-out') ?> Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-chrome btn-sm">Sign In</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Create Account</a>
            <?php endif; ?>
        </div>

        <!-- Mobile Menu Toggle -->
        <button type="button" class="mobile-menu-toggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="nav-links">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
