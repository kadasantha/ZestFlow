<?php
/**
 * ZestFlow - Session-based Shopping Cart Helpers
 *
 * Cart is stored as $_SESSION['cart'][product_id] = quantity so guests
 * can browse and build a cart before an account is required at checkout.
 */

require_once __DIR__ . '/../config/config.php';

function cart_get(): array {
    return $_SESSION['cart'] ?? [];
}

function cart_add(int $productId, int $quantity = 1): void {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $current = $_SESSION['cart'][$productId] ?? 0;
    $_SESSION['cart'][$productId] = $current + max(1, $quantity);
}

function cart_set_quantity(int $productId, int $quantity): void {
    if ($quantity <= 0) {
        cart_remove($productId);
        return;
    }
    $_SESSION['cart'][$productId] = $quantity;
}

function cart_remove(int $productId): void {
    unset($_SESSION['cart'][$productId]);
}

function cart_clear(): void {
    $_SESSION['cart'] = [];
}

function cart_count(): int {
    return array_sum(cart_get());
}

/**
 * Fetch cart line items joined against live product data (price, stock, name).
 * Silently drops any product that has since been deactivated/deleted.
 */
function cart_line_items(PDO $db): array {
    $cart = cart_get();
    if (empty($cart)) return [];

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE product_id IN ($placeholders) AND is_active = 1");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $product) {
        $qty = $cart[$product['product_id']] ?? 0;
        if ($qty <= 0) continue;
        $items[] = [
            'product'  => $product,
            'quantity' => $qty,
            'subtotal' => $qty * (float)$product['price']
        ];
    }
    return $items;
}

function cart_total(PDO $db): float {
    $total = 0.0;
    foreach (cart_line_items($db) as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}
