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

<section style="padding: 2.5rem 0;">
    <div class="container">
        <a href="<?= BASE_URL ?>/shop/index.php" style="font-size: 0.9rem; color: var(--text-secondary); display: inline-block; margin-bottom: 1.5rem;">← Back to Shop</a>

        <?= render_flash_messages() ?>

        <div class="grid grid-cols-2" style="gap: 2.5rem; align-items: start;">
            <div class="card" style="padding: 0; overflow: hidden;">
                <div class="product-card-image" style="aspect-ratio: 4/3;">
                    <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($product['image_path'] ?: 'products/accessory.svg') ?>" alt="<?= sanitize($product['name']) ?>">
                </div>
            </div>

            <div>
                <span class="badge badge-secondary"><?= sanitize($product['category']) ?></span>
                <h1 style="margin: 0.75rem 0 0.25rem 0; font-size: 2rem;"><?= sanitize($product['name']) ?></h1>
                <p style="color: var(--text-secondary); margin-bottom: 1rem;">by <strong><?= sanitize($product['brand']) ?></strong></p>

                <div class="product-card-price" style="font-size: 2rem; margin-bottom: 1rem;"><?= format_currency($product['price']) ?></div>

                <p style="color: var(--text-secondary); line-height: 1.7; margin-bottom: 1.5rem;">
                    <?= nl2br(sanitize($product['description'] ?: 'No description available for this product.')) ?>
                </p>

                <?php if ($product['stock_quantity'] <= 0): ?>
                    <div class="alert alert-danger" style="max-width: 400px;">
                        <span class="alert-icon">✕</span>
                        <span class="alert-text">Currently out of stock.</span>
                    </div>
                <?php else: ?>
                    <form action="<?= BASE_URL ?>/shop/product.php?id=<?= $productId ?>" method="POST" style="display: flex; gap: 0.75rem; align-items: flex-end; max-width: 400px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_to_cart">
                        <div class="form-group" style="width: 100px; margin-bottom: 0;">
                            <label class="form-label" for="quantity">Qty</label>
                            <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">🛒 Add to Cart</button>
                    </form>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.75rem;"><?= (int)$product['stock_quantity'] ?> units in stock &middot; Cash on delivery / pay at pickup</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <h3 style="margin: 3rem 0 1.25rem 0;">More in <span class="gradient-text"><?= sanitize($product['category']) ?></span></h3>
            <div class="grid grid-cols-4">
                <?php foreach ($related as $p): ?>
                    <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                        <div class="product-card-image">
                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.svg') ?>" alt="<?= sanitize($p['name']) ?>">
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
