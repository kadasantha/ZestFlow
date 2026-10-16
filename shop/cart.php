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

<section class="shop-page">
    <div class="container" style="max-width: 1120px;">
        <div class="shop-page-head">
            <div>
                <h1>Shopping Cart</h1>
                <p><?= empty($items) ? 'Your cart is empty.' : count($items) . ' item' . (count($items) === 1 ? '' : 's') . ' in your cart' ?></p>
            </div>
            <?= checkout_steps(1) ?>
        </div>

        <?= render_flash_messages() ?>

        <?php if (empty($items)): ?>
            <div class="card">
                <?= empty_state('shopping-cart', 'Your cart is empty', 'Browse laptops, desktops and accessories to add items.') ?>
                <div style="text-align: center; margin: -0.75rem 0 1rem;">
                    <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-primary"><?= icon('shopping-bag') ?> Browse Products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="split-main-aside-wide">
                <!-- Line items -->
                <div class="card" style="padding: 0;">
                    <ul class="line-items">
                        <?php foreach ($items as $item): $p = $item['product']; ?>
                            <li class="line-item">
                                <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="line-item-thumb">
                                    <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="">
                                </a>
                                <div class="line-item-info">
                                    <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="line-item-name"><?= sanitize($p['name']) ?></a>
                                    <div class="line-item-meta"><?= sanitize($p['category']) ?> &middot; <?= format_currency($p['price']) ?> each</div>
                                    <div class="line-item-actions">
                                        <form action="<?= BASE_URL ?>/shop/cart.php" method="POST" class="qty-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_quantity">
                                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                            <label class="sr-only" for="qty-<?= $p['product_id'] ?>">Quantity</label>
                                            <input type="number" id="qty-<?= $p['product_id'] ?>" name="quantity" class="form-control cart-qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= (int)$p['stock_quantity'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                        </form>
                                        <form action="<?= BASE_URL ?>/shop/cart.php" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                            <button type="submit" class="btn-link-danger"><?= icon('x', 14) ?> Remove</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="line-item-total"><?= format_currency($item['subtotal']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="line-items-foot">
                        <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-secondary btn-sm"><?= icon('arrow-left') ?> Continue Shopping</a>
                        <form action="<?= BASE_URL ?>/shop/cart.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="clear_cart">
                            <button type="submit" class="btn-link-danger">Clear cart</button>
                        </form>
                    </div>
                </div>

                <!-- Summary -->
                <aside class="card summary-card">
                    <h3 class="summary-title">Order Summary</h3>
                    <dl class="summary-rows">
                        <div><dt>Subtotal</dt><dd><?= format_currency($total) ?></dd></div>
                        <div><dt>Delivery</dt><dd>Chosen at checkout</dd></div>
                    </dl>
                    <div class="summary-total"><span>Total</span><strong><?= format_currency($total) ?></strong></div>

                    <?php if ($user && $user['role_id'] === ROLE_CUSTOMER): ?>
                        <a href="<?= BASE_URL ?>/shop/checkout.php" class="btn btn-primary btn-lg btn-block">Proceed to Checkout <?= icon('arrow-right') ?></a>
                    <?php elseif ($user): ?>
                        <div class="alert alert-warning" style="margin: 0;">
                            <span class="alert-icon"><?= icon('alert-triangle') ?></span>
                            <span class="alert-text">Only customer accounts can check out. Sign in with a customer account to purchase.</span>
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/auth/login.php?redirect=checkout" class="btn btn-primary btn-lg btn-block">Sign In to Checkout <?= icon('arrow-right') ?></a>
                    <?php endif; ?>

                    <ul class="summary-assurances">
                        <li><?= icon('banknote') ?> Cash on delivery or pay at pickup</li>
                        <li><?= icon('shield-check') ?> Warranty-backed hardware</li>
                        <li><?= icon('truck') ?> Store pickup or home delivery</li>
                    </ul>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
