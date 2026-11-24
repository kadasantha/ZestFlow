<?php
/**
 * ZestFlow - Admin Hardware Inventory Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

$error = '';

// Handle Adding New Inventory Part
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_item') {
    require_csrf();

    $sku      = trim($_POST['part_sku'] ?? '');
    $name     = trim($_POST['part_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $cost     = (float)($_POST['cost_price'] ?? 0);
    $price    = (float)($_POST['selling_price'] ?? 0);
    $qty      = (int)($_POST['quantity'] ?? 0);
    $thresh   = (int)($_POST['min_threshold'] ?? 5);

    if (empty($sku) || empty($name) || empty($category)) {
        $error = 'Please provide SKU, part name, and category.';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO inventory (part_sku, part_name, category, cost_price, selling_price, quantity, min_threshold)
                VALUES (:sku, :name, :cat, :cost, :price, :qty, :thresh)
            ");
            $stmt->execute([
                ':sku'    => $sku,
                ':name'   => $name,
                ':cat'    => $category,
                ':cost'   => $cost,
                ':price'  => $price,
                ':qty'    => $qty,
                ':thresh' => $thresh
            ]);
            set_flash_message('success', "Part <strong>" . sanitize($name) . "</strong> added to inventory.");
            redirect('/admin/inventory.php');
        } catch (PDOException $e) {
            $error = 'Failed to add item: ' . $e->getMessage();
        }
    }
}

$items = $db->query("SELECT * FROM inventory ORDER BY category ASC, part_name ASC")->fetchAll();

$pageTitle = "Inventory Management";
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

        <div class="grid split-main-aside" style="gap: 1.5rem; margin-bottom: 2rem; align-items: start;">
            <!-- Inventory Table (2 cols) -->
            <div style="min-width: 0;">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('package') ?> Parts &amp; Hardware Inventory (<?= count($items) ?> Items)</h3>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Cost</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><strong class="font-mono"><?= sanitize($item['part_sku']) ?></strong></td>
                                        <td><strong><?= sanitize($item['part_name']) ?></strong></td>
                                        <td><span class="badge badge-secondary"><?= sanitize($item['category']) ?></span></td>
                                        <td><?= format_currency($item['cost_price']) ?></td>
                                        <td><?= format_currency($item['selling_price']) ?></td>
                                        <td>
                                            <strong style="color: <?= $item['quantity'] <= $item['min_threshold'] ? 'var(--status-danger)' : 'var(--status-success)' ?>;">
                                                <?= (int)$item['quantity'] ?>
                                            </strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add Item Form (1 col) -->
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?= icon('plus') ?> Add New Part</h3>
                    </div>

                    <form action="<?= BASE_URL ?>/admin/inventory.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_item">

                        <div class="form-group">
                            <label class="form-label" for="part_sku">Part SKU *</label>
                            <input type="text" id="part_sku" name="part_sku" class="form-control" placeholder="e.g. SSD-NVME-2TB" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="part_name">Part Name / Model *</label>
                            <input type="text" id="part_name" name="part_name" class="form-control" placeholder="e.g. Crucial P3 Plus 2TB NVMe" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="category">Category *</label>
                            <input type="text" id="category" name="category" class="form-control" placeholder="e.g. Storage, RAM, Display" required>
                        </div>

                        <div class="grid grid-cols-2" style="gap: 0.75rem;">
                            <div class="form-group">
                                <label class="form-label" for="cost_price">Cost (Rs.)</label>
                                <input type="number" step="0.01" id="cost_price" name="cost_price" class="form-control" required placeholder="0.00">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="selling_price">Selling (Rs.)</label>
                                <input type="number" step="0.01" id="selling_price" name="selling_price" class="form-control" required placeholder="0.00">
                            </div>
                        </div>

                        <div class="grid grid-cols-2" style="gap: 0.75rem;">
                            <div class="form-group">
                                <label class="form-label" for="quantity">Quantity</label>
                                <input type="number" id="quantity" name="quantity" class="form-control" value="10" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="min_threshold">Low Alert</label>
                                <input type="number" id="min_threshold" name="min_threshold" class="form-control" value="5" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">
                            Save to Inventory
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
