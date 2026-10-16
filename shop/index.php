<?php
/**
 * ZestFlow - Public Shop: Product Catalog (browsable without login)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$db = Database::getConnection();

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM products WHERE is_active = 1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (name LIKE :search OR brand LIKE :search OR description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if (!empty($category)) {
    $sql .= " AND category = :category";
    $params[':category'] = $category;
}
$sql .= " ORDER BY name ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query("SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "Shop Laptops, Desktops & Accessories";
require_once __DIR__ . '/../includes/header.php';
?>

<section class="shop-hero">
    <div class="container">
        <span class="eyebrow">ZestFlow Store</span>
        <h1>Laptops, desktops &amp; accessories</h1>
        <p>Browse freely and create a free account only when you're ready to check out. Every order is cash on delivery or pay at pickup.</p>
    </div>
</section>

<section class="shop-page" style="padding-top: 1.75rem;">
    <div class="container">
        <!-- Toolbar: search + category chips -->
        <div class="shop-toolbar">
            <form action="<?= BASE_URL ?>/shop/index.php" method="GET" class="shop-search">
                <?php if ($category): ?><input type="hidden" name="category" value="<?= sanitize($category) ?>"><?php endif; ?>
                <div class="input-icon-wrap">
                    <?= icon('search') ?>
                    <input type="text" name="q" class="form-control" placeholder="Search by name, brand or spec..." value="<?= sanitize($search) ?>" aria-label="Search products">
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
            </form>

            <div class="chip-row" role="navigation" aria-label="Categories">
                <a href="<?= BASE_URL ?>/shop/index.php<?= $search ? '?q=' . urlencode($search) : '' ?>" class="chip <?= $category === '' ? 'active' : '' ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= BASE_URL ?>/shop/index.php?category=<?= urlencode($cat) ?><?= $search ? '&q=' . urlencode($search) : '' ?>" class="chip <?= $category === $cat ? 'active' : '' ?>"><?= sanitize($cat) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="shop-results-meta">
            <span><strong><?= count($products) ?></strong> product<?= count($products) === 1 ? '' : 's' ?><?= $category ? ' in ' . sanitize($category) : '' ?><?= $search ? ' matching &ldquo;' . sanitize($search) . '&rdquo;' : '' ?></span>
            <?php if ($search || $category): ?>
                <a href="<?= BASE_URL ?>/shop/index.php"><?= icon('x', 14) ?> Clear filters</a>
            <?php endif; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="card">
                <?= empty_state('search', 'No products match your search', 'Try a different keyword or browse another category.') ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-4">
                <?php foreach ($products as $p): ?>
                    <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                        <div class="product-card-image">
                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                            <?php if ($p['stock_quantity'] <= 0): ?>
                                <span class="product-card-flag product-card-flag-out">Out of stock</span>
                            <?php elseif ($p['stock_quantity'] <= 5): ?>
                                <span class="product-card-flag">Only <?= (int)$p['stock_quantity'] ?> left</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-card-body">
                            <span class="product-card-brand"><?= sanitize($p['brand']) ?> &middot; <?= sanitize($p['category']) ?></span>
                            <div class="product-card-title"><?= sanitize($p['name']) ?></div>
                            <div class="product-card-foot">
                                <div class="product-card-price"><?= format_currency($p['price']) ?></div>
                                <span class="product-card-cta"><?= icon('arrow-right', 16) ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
