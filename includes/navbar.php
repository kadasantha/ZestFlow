<?php
/**
 * ZestFlow - Dynamic Navigation Bar Component
 */

$user = current_user();
$cartItemCount = array_sum($_SESSION['cart'] ?? []);
?>
<header class="navbar">
    <div class="container navbar-inner">
        <!-- Brand Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="brand-logo" title="ZestFlow Home">
            <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="ZestFlow Logo">
        </a>

        <!-- Navigation Links -->
        <nav>
            <ul class="nav-links" id="nav-links">
                <li><a href="<?= BASE_URL ?>/index.php" class="nav-link <?= is_active_route('/index.php') ?>">Home</a></li>
                <li><a href="<?= BASE_URL ?>/shop/index.php" class="nav-link <?= is_active_route('/shop/') ?>">🛍️ Shop</a></li>

                <?php if ($user): ?>
                    <!-- Logged-in Role-Specific Navigation -->
                    <?php if ($user['role_id'] === ROLE_ADMIN): ?>
                        <li><a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= is_active_route('/admin/') ?>">Admin Portal</a></li>
                    <?php elseif ($user['role_id'] === ROLE_TECHNICIAN): ?>
                        <li><a href="<?= BASE_URL ?>/tech/dashboard.php" class="nav-link <?= is_active_route('/tech/') ?>">Workshop Board</a></li>
                    <?php else: ?>
                        <li><a href="<?= BASE_URL ?>/customer/dashboard.php" class="nav-link <?= is_active_route('/customer/dashboard') ?>">My Repairs</a></li>
                        <li><a href="<?= BASE_URL ?>/shop/cart.php" class="nav-link <?= is_active_route('/shop/cart') ?>">🛒 Cart<?= $cartItemCount > 0 ? " ($cartItemCount)" : '' ?></a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Guest Navigation -->
                    <li><a href="<?= BASE_URL ?>/index.php#services" class="nav-link">Repair Services</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php#tracker" class="nav-link">Live Tracker</a></li>
                    <li><a href="<?= BASE_URL ?>/shop/cart.php" class="nav-link <?= is_active_route('/shop/cart') ?>">🛒 Cart<?= $cartItemCount > 0 ? " ($cartItemCount)" : '' ?></a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- User Authentication Actions -->
        <div class="navbar-actions">
            <?php if ($user): ?>
                <div class="user-profile-badge">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <div class="user-profile-info" style="display: flex; flex-direction: column; line-height: 1.1;">
                        <span style="font-size: 0.85rem; font-weight: 600; color: #FFF;"><?= sanitize($user['name']) ?></span>
                        <span style="font-size: 0.72rem; color: var(--text-secondary);"><?= sanitize($user['role_name']) ?></span>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-secondary btn-sm" title="Sign out">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm">Sign In</a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </div>

        <!-- Mobile Menu Toggle -->
        <button type="button" class="mobile-menu-toggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="nav-links">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
