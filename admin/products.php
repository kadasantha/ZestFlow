<?php
/**
 * ZestFlow - Admin Shop Product Catalog CRUD
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$uploadDir = ASSETS_PATH . '/images/products';
$allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

function handle_product_image_upload(?array $file, ?string $existingPath, array $allowedExt, string $uploadDir): array {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [$existingPath, ''];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [$existingPath, 'Image upload failed. Please try again.'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return [$existingPath, 'Image must be smaller than 5MB.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return [$existingPath, 'Image must be JPG, PNG, GIF, or WEBP.'];
    }
    // Check the actual file content, not just the name: a renamed non-image is rejected
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
        return [$existingPath, 'The uploaded file is not a valid image.'];
    }
    $filename = 'p' . uniqid() . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
        return [$existingPath, 'Failed to save uploaded image.'];
    }
    return ['products/' . $filename, ''];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $sku       = trim($_POST['sku'] ?? '');
        $name      = trim($_POST['name'] ?? '');
        $category  = trim($_POST['category'] ?? '');
        $brand     = trim($_POST['brand'] ?? '');
        $desc      = trim($_POST['description'] ?? '');
        $price     = (float)($_POST['price'] ?? 0);
        $stock     = (int)($_POST['stock_quantity'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if (empty($sku) || empty($name) || empty($category) || empty($brand)) {
            $error = 'Please fill out SKU, name, category, and brand.';
        } elseif ($price < 0 || $stock < 0) {
            $error = 'Price and stock quantity cannot be negative.';
        } else {
            $existingImage = null;
            if ($productId > 0) {
                $existingStmt = $db->prepare("SELECT image_path FROM products WHERE product_id = :id");
                $existingStmt->execute([':id' => $productId]);
                $existingImage = $existingStmt->fetchColumn() ?: null;
            }

            [$imagePath, $uploadError] = handle_product_image_upload($_FILES['image'] ?? null, $existingImage, $allowedExt, $uploadDir);

            if (!empty($uploadError)) {
                $error = $uploadError;
            } else {
                try {
                    if ($productId > 0) {
                        $stmt = $db->prepare("
                            UPDATE products SET sku = :sku, name = :name, category = :cat, brand = :brand,
                                description = :desc, price = :price, stock_quantity = :stock, image_path = :image, is_active = :active
                            WHERE product_id = :id
                        ");
                        $stmt->execute([
                            ':sku' => $sku, ':name' => $name, ':cat' => $category, ':brand' => $brand,
                            ':desc' => $desc, ':price' => $price, ':stock' => $stock, ':image' => $imagePath,
                            ':active' => $isActive, ':id' => $productId
                        ]);
                        set_flash_message('success', "Product <strong>" . sanitize($name) . "</strong> updated.");
                    } else {
                        $stmt = $db->prepare("
                            INSERT INTO products (sku, name, category, brand, description, price, stock_quantity, image_path, is_active)
                            VALUES (:sku, :name, :cat, :brand, :desc, :price, :stock, :image, :active)
                        ");
                        $stmt->execute([
                            ':sku' => $sku, ':name' => $name, ':cat' => $category, ':brand' => $brand,
                            ':desc' => $desc, ':price' => $price, ':stock' => $stock,
                            ':image' => $imagePath ?: 'products/accessory.jpg', ':active' => $isActive
                        ]);
                        set_flash_message('success', "Product <strong>" . sanitize($name) . "</strong> added to the shop.");
                    }
                    redirect('/admin/products.php');
                } catch (PDOException $e) {
                    $error = str_contains($e->getMessage(), 'Duplicate entry')
                        ? 'A product with that SKU already exists.'
                        : 'Failed to save product: ' . $e->getMessage();
                }
            }
        }
    }

    if ($action === 'toggle_active') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $db->prepare("UPDATE products SET is_active = NOT is_active WHERE product_id = :id")->execute([':id' => $productId]);
        redirect('/admin/products.php');
    }

    if ($action === 'delete_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        try {
            $db->prepare("DELETE FROM products WHERE product_id = :id")->execute([':id' => $productId]);
            set_flash_message('success', 'Product deleted.');
        } catch (PDOException $e) {
            set_flash_message('danger', 'Cannot delete a product that has existing orders. Deactivate it instead.');
        }
        redirect('/admin/products.php');
    }
}

// Load product to edit, if requested
$editProduct = null;
if (isset($_GET['edit'])) {
    $editStmt = $db->prepare("SELECT * FROM products WHERE product_id = :id");
    $editStmt->execute([':id' => (int)$_GET['edit']]);
    $editProduct = $editStmt->fetch();
}

$products = $db->query("SELECT * FROM products ORDER BY category ASC, name ASC")->fetchAll();

$pageTitle = "Shop Product Catalog";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon"><?= icon('x-circle') ?></span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid split-main-aside" style="gap: 1.5rem; align-items: start;">
            <div style="min-width: 0;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('shopping-cart') ?> Shop Products (<?= count($products) ?>)</h3>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr><th>Image</th><th>SKU</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td><img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; background: var(--bg-surface-elevated); border-radius: 6px; padding: 3px;"></td>
                                        <td><strong class="font-mono"><?= sanitize($p['sku']) ?></strong></td>
                                        <td style="min-width: 180px;"><?= sanitize($p['name']) ?></td>
                                        <td><span class="badge badge-secondary"><?= sanitize($p['category']) ?></span></td>
                                        <td><?= format_currency($p['price']) ?></td>
                                        <td style="color: <?= $p['stock_quantity'] <= 0 ? 'var(--status-danger)' : 'var(--text-primary)' ?>;"><?= (int)$p['stock_quantity'] ?></td>
                                        <td><?= $p['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-dark">Hidden</span>' ?></td>
                                        <td><div class="row-actions">
                                            <a href="<?= BASE_URL ?>/admin/products.php?edit=<?= $p['product_id'] ?>#product-form" class="btn btn-secondary btn-sm">Edit</a>
                                            <form action="<?= BASE_URL ?>/admin/products.php" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button>
                                            </form>
                                            <form action="<?= BASE_URL ?>/admin/products.php" method="POST" onsubmit="return confirm('Delete this product permanently?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="product-form">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= $editProduct ? icon('pencil') . ' Edit Product' : icon('plus') . ' Add Product' ?></h3>
                        <?php if ($editProduct): ?>
                            <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary btn-sm">Cancel</a>
                        <?php endif; ?>
                    </div>

                    <form action="<?= BASE_URL ?>/admin/products.php" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_product">
                        <input type="hidden" name="product_id" value="<?= $editProduct['product_id'] ?? 0 ?>">

                        <div class="form-group">
                            <label class="form-label" for="sku">SKU *</label>
                            <input type="text" id="sku" name="sku" class="form-control" required value="<?= sanitize($editProduct['sku'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required value="<?= sanitize($editProduct['name'] ?? '') ?>">
                        </div>
                        <div class="grid grid-cols-2" style="gap: 0.75rem;">
                            <div class="form-group">
                                <label class="form-label" for="category">Category *</label>
                                <input type="text" id="category" name="category" class="form-control" required placeholder="Laptop, Desktop, Accessory..." value="<?= sanitize($editProduct['category'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="brand">Brand *</label>
                                <input type="text" id="brand" name="brand" class="form-control" required value="<?= sanitize($editProduct['brand'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="description">Description</label>
                            <textarea id="description" name="description" class="form-control"><?= sanitize($editProduct['description'] ?? '') ?></textarea>
                        </div>
                        <div class="grid grid-cols-2" style="gap: 0.75rem;">
                            <div class="form-group">
                                <label class="form-label" for="price">Price (Rs.) *</label>
                                <input type="number" step="0.01" id="price" name="price" class="form-control" required value="<?= sanitize((string)($editProduct['price'] ?? '')) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="stock_quantity">Stock Qty *</label>
                                <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" required value="<?= sanitize((string)($editProduct['stock_quantity'] ?? 10)) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="image">Product Image <?= $editProduct ? '(leave empty to keep current)' : '' ?></label>
                            <input type="file" id="image" name="image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                            <input type="checkbox" name="is_active" value="1" <?= (!$editProduct || $editProduct['is_active']) ? 'checked' : '' ?>>
                            Visible in shop
                        </label>

                        <button type="submit" class="btn btn-primary btn-block"><?= $editProduct ? 'Save Changes' : 'Add Product' ?></button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
