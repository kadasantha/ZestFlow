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

<section style="padding: 2.5rem 0 1rem 0;">
    <div class="container">
        <div style="text-align: center; max-width: 720px; margin: 0 auto 2rem auto;">
            <h1 style="font-size: 2.4rem; margin-bottom: 0.75rem;">Shop <span class="gradient-text">Laptops, Desktops &amp; Accessories</span></h1>
            <p style="color: var(--text-secondary);">Browse freely — create a free account only when you're ready to check out.</p>
        </div>

        <!-- Search & Category Filter -->
        <form action="<?= BASE_URL ?>/shop/index.php" method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 2rem; justify-content: center;">
            <input type="text" name="q" class="form-control" style="max-width: 340px;" placeholder="Search products..." value="<?= sanitize($search) ?>">
            <select name="category" class="form-control" style="max-width: 220px;" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= sanitize($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= sanitize($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search || $category): ?>
                <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>

        <?php if (empty($products)): ?>
            <div style="text-align: center; padding: 3rem 0; color: var(--text-muted);">
                No products match your search. Try a different keyword or category.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-4">
                <?php foreach ($products as $p): ?>
                    <a href="<?= BASE_URL ?>/shop/product.php?id=<?= $p['product_id'] ?>" class="product-card">
                        <div class="product-card-image">
                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="<?= sanitize($p['name']) ?>">
                        </div>
                        <div class="product-card-body">
                            <span class="badge badge-secondary" style="align-self: flex-start;"><?= sanitize($p['category']) ?></span>
                            <div class="product-card-title"><?= sanitize($p['name']) ?></div>
                            <div class="product-card-price"><?= format_currency($p['price']) ?></div>
                            <?php if ($p['stock_quantity'] <= 0): ?>
                                <span class="badge badge-danger" style="align-self: flex-start;">Out of Stock</span>
                            <?php else: ?>
                                <span style="font-size: 0.8rem; color: var(--text-muted);"><?= (int)$p['stock_quantity'] ?> in stock</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
