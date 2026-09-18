<?php
/**
 * ZestFlow - Shopping Cart
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'update_quantity') {
        cart_set_quantity($productId, (int)($_POST['quantity'] ?? 1));
    } elseif ($action === 'remove_item') {
        cart_remove($productId);
        set_flash_message('info', 'Item removed from cart.');
    } elseif ($action === 'clear_cart') {
        cart_clear();
        set_flash_message('info', 'Cart cleared.');
    }
    redirect('/shop/cart.php');
}

$items = cart_line_items($db);
$total = 0;
foreach ($items as $item) { $total += $item['subtotal']; }

$user = current_user();

$pageTitle = "Your Cart";
require_once __DIR__ . '/../includes/header.php';
?>

<section style="padding: 2.5rem 0 4rem 0;">
    <div class="container" style="max-width: 960px;">
        <h1 style="margin-bottom: 1.5rem;">Your <span class="gradient-text">Cart</span> 🛒</h1>

        <?= render_flash_messages() ?>

        <?php if (empty($items)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: var(--text-muted); margin-bottom: 1.25rem; font-size: 1.05rem;">Your cart is empty.</p>
                <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): $p = $item['product']; ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="" style="width: 48px; height: 48px; object-fit: contain; background: var(--bg-surface-elevated); border-radius: 8px; padding: 4px;">
                                            <div>
                                                <strong><?= sanitize($p['name']) ?></strong><br>
                                                <span style="font-size: 0.78rem; color: var(--text-muted);"><?= sanitize($p['category']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= format_currency($p['price']) ?></td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/shop/cart.php" method="POST" style="display: flex; gap: 0.4rem;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_quantity">
                                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                            <input type="number" name="quantity" class="form-control cart-qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= (int)$p['stock_quantity'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                        </form>
                                    </td>
                                    <td><strong><?= format_currency($item['subtotal']) ?></strong></td>
                                    <td>
                                        <form action="<?= BASE_URL ?>/shop/cart.php" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    <form action="<?= BASE_URL ?>/shop/cart.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn btn-secondary btn-sm">Clear Cart</button>
                    </form>
                    <div style="text-align: right;">
                        <div style="font-size: 0.85rem; color: var(--text-secondary);">Order Total</div>
                        <div style="font-size: 1.6rem; font-weight: 800; color: var(--primary);"><?= format_currency($total) ?></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem;">
                <?php if ($user && $user['role_id'] === ROLE_CUSTOMER): ?>
                    <a href="<?= BASE_URL ?>/shop/checkout.php" class="btn btn-primary btn-lg">Proceed to Checkout →</a>
                <?php elseif ($user): ?>
                    <div class="alert alert-warning" style="margin: 0;">
                        <span class="alert-icon">⚠</span>
                        <span class="alert-text">Only customer accounts can check out. Sign in with a customer account to purchase.</span>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php?redirect=checkout" class="btn btn-primary btn-lg">Sign In to Checkout →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
