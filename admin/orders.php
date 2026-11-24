<?php
/**
 * ZestFlow - Admin Shop Orders Management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role(ROLE_ADMIN);
$db = Database::getConnection();

const ORDER_STATUSES = ['Pending', 'Processing', 'Ready for Pickup', 'Shipped', 'Delivered', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order') {
    require_csrf();
    $orderId = trim($_POST['order_id'] ?? '');
    $status  = $_POST['status'] ?? '';
    $markPaid = isset($_POST['mark_paid']);

    if (!in_array($status, ORDER_STATUSES, true)) {
        set_flash_message('danger', 'Invalid order status.');
        redirect('/admin/orders.php');
    }

    $db->beginTransaction();
    try {
        // Lock the order so a double-submit can't restock it twice
        $lock = $db->prepare("SELECT status FROM orders WHERE order_id = :id FOR UPDATE");
        $lock->execute([':id' => $orderId]);
        $currentStatus = $lock->fetchColumn();

        if ($currentStatus === false) {
            throw new RuntimeException('Order not found.');
        }
        if ($currentStatus === 'Cancelled') {
            throw new RuntimeException('Order ' . $orderId . ' is cancelled and can no longer be changed.');
        }

        // Cancelling returns the order's items to shop stock
        if ($status === 'Cancelled') {
            $db->prepare("
                UPDATE products p
                JOIN order_items oi ON oi.product_id = p.product_id
                SET p.stock_quantity = p.stock_quantity + oi.quantity
                WHERE oi.order_id = :id
            ")->execute([':id' => $orderId]);
        }

        if ($markPaid && $status !== 'Cancelled') {
            $stmt = $db->prepare("UPDATE orders SET status = :status, payment_status = 'Paid', paid_at = COALESCE(paid_at, NOW()) WHERE order_id = :id");
        } else {
            $stmt = $db->prepare("UPDATE orders SET status = :status WHERE order_id = :id");
        }
        $stmt->execute([':status' => $status, ':id' => $orderId]);
        $db->commit();

        set_flash_message('success', "Order <strong>" . sanitize($orderId) . "</strong> updated" . ($status === 'Cancelled' ? ' and its items returned to stock' : '') . '.');
    } catch (PDOException $e) { // must precede RuntimeException: PDOException extends it
        $db->rollBack();
        set_flash_message('danger', 'Failed to update order: ' . $e->getMessage());
    } catch (RuntimeException $e) {
        $db->rollBack();
        set_flash_message('warning', $e->getMessage());
    }
    redirect('/admin/orders.php');
}

$orders = $db->query("
    SELECT o.*, u.full_name AS customer_name, u.phone AS customer_phone,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) AS item_count
    FROM orders o
    LEFT JOIN users u ON o.customer_id = u.user_id
    ORDER BY o.created_at DESC
")->fetchAll();

$pageTitle = "Shop Orders";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= icon('package') ?> Shop Orders (<?= count($orders) ?>)</h3>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Order ID</th><th>Channel</th><th>Customer</th><th>Items</th><th>Total</th><th>Fulfillment</th><th>Status</th><th>Payment</th><th>Update</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong class="font-mono"><?= sanitize($o['order_id']) ?></strong><br><span style="font-size: 0.75rem; color: var(--text-muted);"><?= format_date($o['created_at']) ?></span></td>
                                <td><span class="badge <?= $o['channel'] === 'POS' ? 'badge-warning' : 'badge-info' ?>"><?= sanitize($o['channel']) ?></span></td>
                                <td><?= $o['customer_name'] ? sanitize($o['customer_name']) : '<span style="color: var(--text-muted);">Walk-in</span>' ?></td>
                                <td><?= (int)$o['item_count'] ?></td>
                                <td><strong><?= format_currency($o['total_amount']) ?></strong></td>
                                <td><?= sanitize($o['fulfillment_type']) ?></td>
                                <td><?= get_order_status_badge($o['status']) ?></td>
                                <td><?= get_invoice_status_badge($o['payment_status']) ?></td>
                                <td>
                                    <?php if ($o['status'] === 'Cancelled'): ?>
                                        <span style="font-size: 0.8125rem; color: var(--text-muted);">Closed</span>
                                    <?php else: ?>
                                    <form action="<?= BASE_URL ?>/admin/orders.php" method="POST" style="display: flex; gap: 0.4rem; align-items: center;" onsubmit="return this.status.value !== 'Cancelled' || confirm('Cancel this order? Its items will be returned to stock and the order can no longer be changed.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_order">
                                        <input type="hidden" name="order_id" value="<?= sanitize($o['order_id']) ?>">
                                        <select name="status" class="form-control" style="width: 150px; padding: 0.4rem 0.6rem;">
                                            <?php foreach (ORDER_STATUSES as $s): ?>
                                                <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($o['payment_status'] !== 'Paid'): ?>
                                            <label style="display: flex; align-items: center; gap: 0.3rem; font-size: 0.78rem; color: var(--text-secondary); white-space: nowrap;">
                                                <input type="checkbox" name="mark_paid" value="1"> Mark Paid
                                            </label>
                                        <?php endif; ?>
                                        <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                                    </form>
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
