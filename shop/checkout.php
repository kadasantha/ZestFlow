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
                    // Guarded decrement: only succeeds if the stock is still there, so two
                    // simultaneous buyers can never push a product below zero
                    $decrementStock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :id AND stock_quantity >= :qty_check");

                    foreach ($items as $item) {
                        $insertItem->execute([
                            ':order_id'   => $orderId,
                            ':product_id' => $item['product']['product_id'],
                            ':qty'        => $item['quantity'],
                            ':price'      => $item['product']['price']
                        ]);
                        $decrementStock->execute([':qty' => $item['quantity'], ':id' => $item['product']['product_id'], ':qty_check' => $item['quantity']]);
                        if ($decrementStock->rowCount() === 0) {
                            throw new RuntimeException('Sorry, "' . $item['product']['name'] . '" just sold out. Please update your cart.');
                        }
                    }

                    $db->commit();
                    cart_clear();
                    set_flash_message('success', "Order <strong>$orderId</strong> placed! Pay by cash on " . ($fulfillment === 'Delivery' ? 'delivery' : 'pickup') . ".");
                    redirect('/customer/orders.php');
                } catch (PDOException $e) { // must precede RuntimeException: PDOException extends it
                    $db->rollBack();
                    $error = 'Failed to place order: ' . $e->getMessage();
                } catch (RuntimeException $e) {
                    $db->rollBack();
                    $error = $e->getMessage();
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

<section class="shop-page">
    <div class="container" style="max-width: 1120px;">
        <div class="shop-page-head">
            <div>
                <h1>Checkout</h1>
                <p>Choose how you'd like to receive your order.</p>
            </div>
            <?= checkout_steps(2) ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span class="alert-icon"><?= icon('x-circle') ?></span>
                <span class="alert-text"><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/shop/checkout.php" method="POST" id="checkout-form" class="split-main-aside-wide">
            <?= csrf_field() ?>

            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= icon('truck') ?> Fulfillment</h3></div>

                <div class="form-group">
                    <span class="form-label">How would you like to receive your order? *</span>
                    <div class="option-cards">
                        <label class="option-card">
                            <input type="radio" name="fulfillment_type" value="Pickup" checked onchange="document.getElementById('address-group').style.display='none'">
                            <span class="option-card-body">
                                <span class="option-card-title"><?= icon('map-pin') ?> Pickup at Store</span>
                                <span class="option-card-text">Collect from the workshop and pay at the counter.</span>
                            </span>
                        </label>
                        <label class="option-card">
                            <input type="radio" name="fulfillment_type" value="Delivery" onchange="document.getElementById('address-group').style.display='block'">
                            <span class="option-card-body">
                                <span class="option-card-title"><?= icon('truck') ?> Home Delivery</span>
                                <span class="option-card-text">Delivered to your address, cash on delivery.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="form-group" id="address-group" style="display: none;">
                    <label class="form-label" for="shipping_address">Delivery Address *</label>
                    <textarea id="shipping_address" name="shipping_address" class="form-control" placeholder="Street, City, State, ZIP"><?= sanitize($defaultAddress) ?></textarea>
                </div>

                <div class="alert alert-info" style="margin-bottom: 0;">
                    <span class="alert-icon"><?= icon('info') ?></span>
                    <span class="alert-text">Payment is <strong>Cash on Delivery / Pay at Pickup</strong>, so no online payment is required.</span>
                </div>
            </div>

            <aside class="card summary-card">
                <h3 class="summary-title">Order Summary</h3>
                <ul class="summary-items">
                    <?php foreach ($items as $item): $p = $item['product']; ?>
                        <li>
                            <span class="summary-item-thumb">
                                <img src="<?= BASE_URL ?>/assets/images/<?= sanitize($p['image_path'] ?: 'products/accessory.jpg') ?>" alt="">
                                <span class="summary-item-qty"><?= (int)$item['quantity'] ?></span>
                            </span>
                            <span class="summary-item-name"><?= sanitize($p['name']) ?></span>
                            <span class="summary-item-price"><?= format_currency($item['subtotal']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <dl class="summary-rows">
                    <div><dt>Subtotal</dt><dd><?= format_currency($subtotal) ?></dd></div>
                    <?php if ($displayTaxRate > 0): ?>
                        <div><dt>Tax (<?= sanitize((string)$displayTaxRate) ?>%)</dt><dd><?= format_currency($displayTax) ?></dd></div>
                    <?php endif; ?>
                </dl>
                <div class="summary-total"><span>Total Due</span><strong><?= format_currency($displayTotal) ?></strong></div>
                <button type="submit" class="btn btn-primary btn-lg btn-block"><?= icon('check') ?> Place Order</button>
                <a href="<?= BASE_URL ?>/shop/cart.php" class="summary-back"><?= icon('arrow-left', 14) ?> Back to cart</a>
            </aside>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
