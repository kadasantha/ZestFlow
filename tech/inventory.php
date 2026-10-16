<?php
/**
 * ZestFlow - Technician Inventory Lookup
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role([ROLE_ADMIN, ROLE_TECHNICIAN]);

$db = Database::getConnection();
$items = $db->query("SELECT * FROM inventory ORDER BY quantity ASC, part_name ASC")->fetchAll();

$pageTitle = "Hardware Parts Lookup";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('package') ?> Replacement Hardware Inventory</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Part Description</th>
                            <th>Category</th>
                            <th>In Stock</th>
                            <th>Selling Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><strong class="font-mono"><?= sanitize($item['part_sku']) ?></strong></td>
                                <td><strong><?= sanitize($item['part_name']) ?></strong></td>
                                <td><span class="badge badge-secondary"><?= sanitize($item['category']) ?></span></td>
                                <td>
                                    <strong style="font-size: 1.1rem; color: <?= $item['quantity'] <= $item['min_threshold'] ? 'var(--status-danger)' : 'var(--text-primary)' ?>;">
                                        <?= (int)$item['quantity'] ?>
                                    </strong>
                                </td>
                                <td><?= format_currency($item['selling_price']) ?></td>
                                <td>
                                    <?php if ($item['quantity'] <= 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php elseif ($item['quantity'] <= $item['min_threshold']): ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Available</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
