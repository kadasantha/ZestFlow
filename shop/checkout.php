<?php
/**
 * ZestFlow - Checkout (Cash on Delivery / Pay at Pickup)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

require_role(ROLE_CUSTOMER, "Please sign in with a customer account to check out.");
$user = current_user();
$db = Database::getConnection();

$items = cart_line_items($db);
if (empty($items)) {
    set_flash_message('warning', 'Your cart is empty.');
    redirect('/shop/cart.php');
}

$userAddressStmt = $db->prepare("SELECT address FROM users WHERE user_id = :id");
$userAddressStmt->execute([':id' => $user['id']]);
$defaultAddress = $userAddressStmt->fetchColumn() ?: '';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $fulfillment = ($_POST['fulfillment_type'] ?? 'Pickup') === 'Delivery' ? 'Delivery' : 'Pickup';
    $shippingAddress = trim($_POST['shipping_address'] ?? '');

    if ($fulfillment === 'Delivery' && empty($shippingAddress)) {
        $error = 'Please provide a delivery address.';
    } else {
        // Re-validate stock against live data just before committing the order
        $items = cart_line_items($db);
        if (empty($items)) {
            $error = 'Your cart is empty.';
        } else {
            $insufficient = [];
            foreach ($items as $item) {
                if ($item['quantity'] > (int)$item['product']['stock_quantity']) {
                    $insufficient[] = $item['product']['name'];
                }
            }

            if (!empty($insufficient)) {
                $error = 'Insufficient stock for: ' . implode(', ', $insufficient) . '. Please update your cart.';
            } else {
                $taxRateStmt = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'tax_rate'");
                $taxRate = (float)($taxRateStmt->fetchColumn() ?: 0);

                $subtotal = 0;
                foreach ($items as $item) { $subtotal += $item['subtotal']; }
                $taxAmount = round($subtotal * ($taxRate / 100), 2);
                $total = $subtotal + $taxAmount;

                $orderId = generate_reference_id('ORD');

                $db->beginTransaction();
                try {
                    $insertOrder = $db->prepare("
                        INSERT INTO orders (order_id, customer_id, channel, fulfillment_type, shipping_address, subtotal, tax_amount, discount_amount, total_amount, status, payment_status, payment_method)
                        VALUES (:order_id, :cust_id, 'Online', :fulfillment, :address, :subtotal, :tax, 0.00, :total, 'Pending', 'Unpaid', 'Cash on Delivery')
                    ");
                    $insertOrder->execute([
                        ':order_id'    => $orderId,
                        ':cust_id'     => $user['id'],
                        ':fulfillment' => $fulfillment,
                        ':address'     => $fulfillment === 'Delivery' ? $shippingAddress : null,
                        ':subtotal'    => $subtotal,
                        ':tax'         => $taxAmount,
                        ':total'       => $total
                    ]);

                    $insertItem = $db->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                        VALUES (:order_id, :product_id, :qty, :price)
                    ");
                    $decrementStock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :id");

                    foreach ($items as $item) {
                        $insertItem->execute([
                            ':order_id'   => $orderId,
                            ':product_id' => $item['product']['product_id'],
                            ':qty'        => $item['quantity'],
                            ':price'      => $item['product']['price']
                        ]);
                        $decrementStock->execute([':qty' => $item['quantity'], ':id' => $item['product']['product_id']]);
                    }

                    $db->commit();
                    cart_clear();
                    set_flash_message('success', "Order <strong>$orderId</strong> placed! Pay by cash on " . ($fulfillment === 'Delivery' ? 'delivery' : 'pickup') . ".");
                    redirect('/customer/orders.php');
                } catch (PDOException $e) {
                    $db->rollBack();
                    $error = 'Failed to place order: ' . $e->getMessage();
                }
            }
        }
    }
}

$subtotal = 0;
foreach ($items as $item) { $subtotal += $item['subtotal']; }
$displayTaxRateStmt = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'tax_rate'");
$displayTaxRate = (float)($displayTaxRateStmt->fetchColumn() ?: 0);
$displayTax = round($subtotal * ($displayTaxRate / 100), 2);
$displayTotal = $subtotal + $displayTax;

$pageTitle = "Checkout";
require_once __DIR__ . '/../includes/header.php';
?>

<section style="padding: 2.5rem 0 4rem 0;">
    <div class="container" style="max-width: 960px;">
        <h1 style="margin-bottom: 1.5rem;">Checkout 🧾</h1>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon">✕</span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-2" style="gap: 1.5rem; align-items: start;">
            <div class="card">
                <div class="card-header"><h3 class="card-title">🚚 Fulfillment</h3></div>
                <form action="<?= BASE_URL ?>/shop/checkout.php" method="POST" id="checkout-form">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label">How would you like to receive your order? *</label>
                        <div style="display: flex; gap: 1rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; flex: 1; padding: 0.85rem; border: 1px solid var(--border-glass); border-radius: var(--radius-sm); cursor: pointer;">
                                <input type="radio" name="fulfillment_type" value="Pickup" checked onchange="document.getElementById('address-group').style.display='none'">
                                Pickup at Store
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; flex: 1; padding: 0.85rem; border: 1px solid var(--border-glass); border-radius: var(--radius-sm); cursor: pointer;">
                                <input type="radio" name="fulfillment_type" value="Delivery" onchange="document.getElementById('address-group').style.display='block'">
                                Home Delivery
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="address-group" style="display: none;">
                        <label class="form-label" for="shipping_address">Delivery Address *</label>
                        <textarea id="shipping_address" name="shipping_address" class="form-control" placeholder="Street, City, State, ZIP"><?= sanitize($defaultAddress) ?></textarea>
                    </div>

                    <div class="alert alert-info">
                        <span class="alert-icon">ℹ</span>
                        <span class="alert-text">Payment is <strong>Cash on Delivery / Pay at Pickup</strong> — no online payment required.</span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">Place Order</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">🛒 Order Summary</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <tbody>
                            <?php foreach ($items as $item): $p = $item['product']; ?>
                                <tr>
                                    <td><?= sanitize($p['name']) ?> &times; <?= $item['quantity'] ?></td>
                                    <td style="text-align: right;"><?= format_currency($item['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td>Subtotal</td><td style="text-align: right;"><?= format_currency($subtotal) ?></td></tr>
                            <?php if ($displayTaxRate > 0): ?>
                                <tr><td>Tax (<?= sanitize((string)$displayTaxRate) ?>%)</td><td style="text-align: right;"><?= format_currency($displayTax) ?></td></tr>
                            <?php endif; ?>
                        </tfoot>
                    </table>
                </div>
                <div class="card-footer">
                    <span>Total Due</span>
                    <strong style="font-size: 1.4rem; color: var(--primary);"><?= format_currency($displayTotal) ?></strong>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
