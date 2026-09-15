<?php
/**
 * ZestFlow - Customer Shop Order History
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(ROLE_CUSTOMER);
$user = current_user();
$db = Database::getConnection();

$stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = :id ORDER BY created_at DESC");
$stmt->execute([':id' => $user['id']]);
$orders = $stmt->fetchAll();

$itemsStmt = $db->prepare("
    SELECT oi.*, p.name, p.image_path
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = :order_id
");

$pageTitle = "My Orders";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <h2>My <span class="gradient-text">Shop Orders</span> 📦</h2>
            <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-primary">🛍️ Continue Shopping</a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <p style="color: var(--text-muted); margin-bottom: 1.25rem;">You haven't placed any shop orders yet.</p>
                <a href="<?= BASE_URL ?>/shop/index.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): $itemsStmt->execute([':order_id' => $order['order_id']]); $items = $itemsStmt->fetchAll(); ?>
                <div class="card" style="margin-bottom: 1.5rem;">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title font-mono"><?= sanitize($order['order_id']) ?></h3>
                            <span style="font-size: 0.8rem; color: var(--text-muted);"><?= format_datetime($order['created_at']) ?> &middot; <?= sanitize($order['fulfillment_type']) ?></span>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <?= get_order_status_badge($order['status']) ?>
                            <?= get_invoice_status_badge($order['payment_status']) ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td style="display: flex; align-items: center; gap: 0.75rem;">
                                            <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($item['image_path'] ?: 'products/accessory.svg') ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; background: var(--bg-surface-elevated); border-radius: 6px; padding: 4px;">
                                            <?= sanitize($item['name']) ?> &times; <?= (int)$item['quantity'] ?>
                                        </td>
                                        <td style="text-align: right;"><?= format_currency($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="card-footer">
                        <span style="font-size: 0.85rem; color: var(--text-secondary);">
                            <?= $order['fulfillment_type'] === 'Delivery' ? 'Delivering to: ' . sanitize($order['shipping_address']) : 'Pickup at store' ?>
                        </span>
                        <strong style="font-size: 1.2rem; color: var(--primary);"><?= format_currency($order['total_amount']) ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
