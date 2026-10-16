<?php
/**
 * ZestFlow - Public Shop: Product Detail Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

$db = Database::getConnection();

$productId = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM products WHERE product_id = :id AND is_active = 1 LIMIT 1");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    set_flash_message('danger', 'Product not found or no longer available.');
    redirect('/shop/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    require_csrf();
    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    cart_add($productId, $qty);
    set_flash_message('success', "Added <strong>" . sanitize($product['name']) . "</strong> to your cart.");
    redirect('/shop/product.php?id=' . $productId);
}

$related = $db->prepare("SELECT * FROM products WHERE category = :cat AND product_id != :id AND is_active = 1 LIMIT 4");
$related->execute([':cat' => $product['category'], ':id' => $productId]);
$related = $related->fetchAll();

$pageTitle = $product['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<section class="shop-page">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>/shop/index.php">Shop</a>
            <span aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/shop/index.php?category=<?= urlencode($product['category']) ?>"><?= sanitize($product['category']) ?></a>
            <span aria-hidden="true">/</span>
            <span class="breadcrumbs-current"><?= sanitize($product['name']) ?></span>
        </nav>

        <?= render_flash_messages() ?>

        <div class="product-detail">
            <div class="product-gallery">
                <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($product['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($product['name']) ?>">
            </div>

            <div class="product-info">
                <div class="product-info-top">
                    <span class="badge badge-secondary"><?= sanitize($product['category']) ?></span>
                    <?php if ($product['stock_quantity'] <= 0): ?>
                        <span class="badge badge-danger"><span class="badge-dot"></span>Out of stock</span>
                    <?php elseif ($product['stock_quantity'] <= 5): ?>
                        <span class="badge badge-warning"><span class="badge-dot"></span>Only <?= (int)$product['stock_quantity'] ?> left</span>
                    <?php else: ?>
                        <span class="badge badge-success"><span class="badge-dot"></span>In stock</span>
                    <?php endif; ?>
                </div>

                <h1 class="product-title"><?= sanitize($product['name']) ?></h1>
                <p class="product-brand">by <strong><?= sanitize($product['brand']) ?></strong></p>

                <div class="product-price"><?= format_currency($product['price']) ?></div>

                <p class="product-desc">
                    <?= nl2br(sanitize($product['description'] ?: 'No description available for this product.')) ?>
                </p>

                <?php if ($product['stock_quantity'] <= 0): ?>
                    <div class="alert alert-danger">
                        <span class="alert-icon"><?= icon('x-circle') ?></span>
                        <span class="alert-text">Currently out of stock. Check back soon or contact the workshop.</span>
                    </div>
                <?php else: ?>
                    <form action="<?= BASE_URL ?>/shop/product.php?id=<?= $productId ?>" method="POST" class="buy-box">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_to_cart">
                        <div class="buy-box-qty">
                            <label class="form-label" for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg"><?= icon('shopping-cart') ?> Add to Cart</button>
                    </form>
                <?php endif; ?>

                <ul class="product-assurances">
                    <li><?= icon('banknote') ?><div><strong>Cash on delivery</strong><span>Or pay at the counter on pickup</span></div></li>
                    <li><?= icon('truck') ?><div><strong>Pickup or delivery</strong><span>Choose at checkout</span></div></li>
                    <li><?= icon('shield-check') ?><div><strong>Workshop support</strong><span>Serviced by our certified technicians</span></div></li>
                </ul>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <div class="section-head-split" style="margin-top: 3.5rem; margin-bottom: 1.25rem;">
                <h2 style="font-size: 1.35rem;">More in <?= sanitize($product['category']) ?></h2>
                <a href="<?= BASE_URL ?>/shop/index.php?category=<?= urlencode($product['category']) ?>" class="btn btn-outline btn-sm">View all <?= icon('arrow-right') ?></a>
            </div>
            <div class="grid grid-cols-4">
                <?php foreach ($related as $p): ?>
                    <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                        <div class="product-card-image">
                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                        </div>
                        <div class="product-card-body">
                            <div class="product-card-title"><?= sanitize($p['name']) ?></div>
                            <div class="product-card-price"><?= format_currency($p['price']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
