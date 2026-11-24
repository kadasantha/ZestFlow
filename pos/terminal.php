<?php
/**
 * ZestFlow - POS Terminal (In-Store Shop Sales + Repair Invoice Payments)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role([ROLE_ADMIN, ROLE_TECHNICIAN]);
$user = current_user();
$db = Database::getConnection();

$mode = ($_GET['mode'] ?? 'shop') === 'repair' ? 'repair' : 'shop';
$error = '';
$success = '';
$foundInvoice = null;

// ---- POS Shop Cart (separate from the public customer cart) ----
if (!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'pos_add_item') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        if ($productId > 0) {
            $_SESSION['pos_cart'][$productId] = ($_SESSION['pos_cart'][$productId] ?? 0) + $qty;
        }
        redirect('/pos/terminal.php?mode=shop');
    }

    if ($action === 'pos_remove_item') {
        unset($_SESSION['pos_cart'][(int)($_POST['product_id'] ?? 0)]);
        redirect('/pos/terminal.php?mode=shop');
    }

    if ($action === 'pos_clear_cart') {
        $_SESSION['pos_cart'] = [];
        redirect('/pos/terminal.php?mode=shop');
    }

    if ($action === 'pos_complete_sale') {
        $customerId = (int)($_POST['customer_id'] ?? 0) ?: null;

        if (empty($_SESSION['pos_cart'])) {
            $error = 'Cart is empty.';
        } else {
            $ids = array_map('intval', array_keys($_SESSION['pos_cart']));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare("SELECT * FROM products WHERE product_id IN ($placeholders) AND is_active = 1");
            $stmt->execute($ids);
            $lineProducts = $stmt->fetchAll();

            $insufficient = [];
            $subtotal = 0;
            foreach ($lineProducts as $p) {
                $qty = $_SESSION['pos_cart'][$p['product_id']];
                if ($qty > (int)$p['stock_quantity']) {
                    $insufficient[] = $p['name'];
                }
                $subtotal += $qty * (float)$p['price'];
            }

            if (!empty($insufficient)) {
                $error = 'Insufficient stock for: ' . implode(', ', $insufficient);
            } else {
                $orderId = generate_reference_id('ORD');
                $db->beginTransaction();
                try {
                    $insertOrder = $db->prepare("
                        INSERT INTO orders (order_id, customer_id, channel, fulfillment_type, subtotal, tax_amount, discount_amount, total_amount, status, payment_status, payment_method, paid_at)
                        VALUES (:order_id, :cust_id, 'POS', 'Pickup', :subtotal, 0.00, 0.00, :total, 'Completed', 'Paid', 'Cash', NOW())
                    ");
                    $insertOrder->execute([
                        ':order_id' => $orderId, ':cust_id' => $customerId, ':subtotal' => $subtotal, ':total' => $subtotal
                    ]);

                    $insertItem = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (:order_id, :pid, :qty, :price)");
                    // Guarded decrement: never sells stock that an online order just took
                    $decrementStock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :id AND stock_quantity >= :qty_check");

                    foreach ($lineProducts as $p) {
                        $qty = $_SESSION['pos_cart'][$p['product_id']];
                        $insertItem->execute([':order_id' => $orderId, ':pid' => $p['product_id'], ':qty' => $qty, ':price' => $p['price']]);
                        $decrementStock->execute([':qty' => $qty, ':id' => $p['product_id'], ':qty_check' => $qty]);
                        if ($decrementStock->rowCount() === 0) {
                            throw new RuntimeException('Insufficient stock for: ' . $p['name'] . ' (it was just sold elsewhere).');
                        }
                    }

                    $db->commit();
                    $_SESSION['pos_cart'] = [];
                    set_flash_message('success', "Sale completed! Receipt: <strong>$orderId</strong> &mdash; Total " . format_currency($subtotal));
                    redirect('/pos/terminal.php?mode=shop');
                } catch (PDOException $e) { // must precede RuntimeException: PDOException extends it
                    $db->rollBack();
                    $error = 'Failed to complete sale: ' . $e->getMessage();
                } catch (RuntimeException $e) {
                    $db->rollBack();
                    $error = $e->getMessage();
                }
            }
        }
    }

    if ($action === 'pos_pay_invoice') {
        $invoiceNumber = trim($_POST['invoice_number'] ?? '');
        $stmt = $db->prepare("
            UPDATE invoices SET payment_status = 'Paid', payment_method = 'Cash', paid_at = NOW()
            WHERE invoice_number = :num AND payment_status != 'Paid'
        ");
        $stmt->execute([':num' => $invoiceNumber]);

        if ($stmt->rowCount() > 0) {
            set_flash_message('success', "Invoice <strong>" . sanitize($invoiceNumber) . "</strong> marked as paid.");
        } else {
            set_flash_message('warning', 'Invoice not found or already paid.');
        }
        redirect('/pos/terminal.php?mode=repair');
    }
}

if ($mode === 'shop') {
    $products = $db->query("SELECT * FROM products WHERE is_active = 1 AND stock_quantity > 0 ORDER BY name ASC")->fetchAll();
    $customers = $db->query("SELECT user_id, full_name, phone FROM users WHERE role_id = " . ROLE_CUSTOMER . " ORDER BY full_name ASC")->fetchAll();

    $cartItems = [];
    $cartTotal = 0;
    if (!empty($_SESSION['pos_cart'])) {
        $ids = array_map('intval', array_keys($_SESSION['pos_cart']));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT * FROM products WHERE product_id IN ($placeholders)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $p) {
            $qty = $_SESSION['pos_cart'][$p['product_id']];
            $lineSubtotal = $qty * (float)$p['price'];
            $cartTotal += $lineSubtotal;
            $cartItems[] = ['product' => $p, 'quantity' => $qty, 'subtotal' => $lineSubtotal];
        }
    }
} else {
    if (!empty($_GET['lookup'])) {
        $lookupStmt = $db->prepare("
            SELECT i.*, u.full_name AS customer_name, j.device_brand, j.device_model
            FROM invoices i
            JOIN users u ON i.customer_id = u.user_id
            JOIN job_cards j ON i.job_id = j.job_id
            WHERE i.invoice_number = :num1 OR i.job_id = :num2
            LIMIT 1
        ");
        $lookupValue = trim($_GET['lookup']);
        $lookupStmt->execute([':num1' => $lookupValue, ':num2' => $lookupValue]);
        $foundInvoice = $lookupStmt->fetch();
        if (!$foundInvoice) {
            $error = 'No invoice found for that Job ID or Invoice Number.';
        }
    }
}

$pageTitle = "POS Terminal";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="app-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <?= render_flash_messages() ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><span class="alert-icon"><?= icon('x-circle') ?></span><span class="alert-text"><?= sanitize($error) ?></span></div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <h2>POS <span class="gradient-text">Terminal</span></h2>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= BASE_URL ?>/pos/terminal.php?mode=shop" class="btn <?= $mode === 'shop' ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= icon('shopping-bag') ?> Shop Sale</a>
                <a href="<?= BASE_URL ?>/pos/terminal.php?mode=repair" class="btn <?= $mode === 'repair' ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= icon('wrench') ?> Repair Payment</a>
            </div>
        </div>

        <?php if ($mode === 'shop'): ?>
            <div class="grid grid-cols-3" style="gap: 1.5rem; align-items: start;">
                <div style="grid-column: span 2;">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title"><?= icon('shopping-cart') ?> Add Product</h3></div>
                        <form action="<?= BASE_URL ?>/pos/terminal.php?mode=shop" method="POST" style="display: flex; gap: 0.75rem; align-items: flex-end; margin-bottom: 1.5rem;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="pos_add_item">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label class="form-label" for="product_id">Product</label>
                                <select id="product_id" name="product_id" class="form-control" required>
                                    <option value="">-- Select Product --</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= $p['product_id'] ?>"><?= sanitize($p['name']) ?> (<?= format_currency($p['price']) ?> &middot; <?= (int)$p['stock_quantity'] ?> in stock)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="width: 90px; margin-bottom: 0;">
                                <label class="form-label" for="quantity">Qty</label>
                                <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Add</button>
                        </form>

                        <?php if (empty($cartItems)): ?>
                            <?= empty_state('shopping-cart', 'No items added yet.', 'Select a product above to start the sale.') ?>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th><th></th></tr></thead>
                                    <tbody>
                                        <?php foreach ($cartItems as $item): $p = $item['product']; ?>
                                            <tr>
                                                <td><?= sanitize($p['name']) ?></td>
                                                <td><?= $item['quantity'] ?></td>
                                                <td><?= format_currency($p['price']) ?></td>
                                                <td><strong><?= format_currency($item['subtotal']) ?></strong></td>
                                                <td>
                                                    <form action="<?= BASE_URL ?>/pos/terminal.php?mode=shop" method="POST">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="pos_remove_item">
                                                        <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm"><?= icon('x') ?></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= icon('credit-card') ?> Checkout</h3></div>
                    <form action="<?= BASE_URL ?>/pos/terminal.php?mode=shop" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="pos_complete_sale">

                        <div class="form-group">
                            <label class="form-label" for="customer_id">Customer (optional)</label>
                            <select id="customer_id" name="customer_id" class="form-control">
                                <option value="">Walk-in / Anonymous</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['user_id'] ?>"><?= sanitize($c['full_name']) ?> (<?= sanitize($c['phone']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="text-align: center; margin: 1.5rem 0;">
                            <div style="font-size: 0.8rem; color: var(--text-secondary);">Total Due (Cash)</div>
                            <div style="font-size: 2.2rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.03em;"><?= format_currency($cartTotal) ?></div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg" <?= empty($cartItems) ? 'disabled' : '' ?>>Complete Sale</button>
                    </form>
                    <?php if (!empty($cartItems)): ?>
                        <form action="<?= BASE_URL ?>/pos/terminal.php?mode=shop" method="POST" style="margin-top: 0.75rem;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="pos_clear_cart">
                            <button type="submit" class="btn btn-secondary btn-block btn-sm">Clear Cart</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card" style="max-width: 640px; margin: 0 auto;">
                <div class="card-header"><h3 class="card-title"><?= icon('wrench') ?> Look Up Repair Invoice</h3></div>
                <form action="<?= BASE_URL ?>/pos/terminal.php" method="GET" style="display: flex; gap: 0.75rem; margin-bottom: 1.5rem;">
                    <input type="hidden" name="mode" value="repair">
                    <input type="text" name="lookup" class="form-control" placeholder="Job ID or Invoice Number" value="<?= sanitize($_GET['lookup'] ?? '') ?>" required>
                    <button type="submit" class="btn btn-primary">Look Up</button>
                </form>

                <?php if ($foundInvoice): ?>
                    <div style="padding: 1.25rem; background: var(--bg-subtle); border-radius: var(--radius-sm); border: 1px solid var(--border-glass); margin-bottom: 1.25rem;">
                        <p><strong class="font-mono"><?= sanitize($foundInvoice['invoice_number']) ?></strong> &middot; <?= sanitize($foundInvoice['job_id']) ?></p>
                        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.25rem;"><?= sanitize($foundInvoice['customer_name']) ?> &middot; <?= sanitize($foundInvoice['device_brand']) ?> <?= sanitize($foundInvoice['device_model']) ?></p>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                            <div>Status: <?= get_invoice_status_badge($foundInvoice['payment_status']) ?></div>
                            <strong style="font-size: 1.3rem; color: var(--text-primary);"><?= format_currency($foundInvoice['total_amount']) ?></strong>
                        </div>
                    </div>

                    <?php if ($foundInvoice['payment_status'] !== 'Paid'): ?>
                        <form action="<?= BASE_URL ?>/pos/terminal.php?mode=repair" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="pos_pay_invoice">
                            <input type="hidden" name="invoice_number" value="<?= sanitize($foundInvoice['invoice_number']) ?>">
                            <button type="submit" class="btn btn-primary btn-block btn-lg">Mark Paid (Cash)</button>
                        </form>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--status-success); font-weight: 600;">This invoice is already paid.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
