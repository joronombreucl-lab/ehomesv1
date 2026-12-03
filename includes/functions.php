<?php
/**
 * EHome Improvement Center — shared helper functions
 */
require_once __DIR__ . '/database.php';

/* ---------- Output / URLs ---------- */

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function money(float $amount): string {
    return '₱' . number_format($amount, 2);
}

/* ---------- CSRF ---------- */

function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        die('Invalid or expired form token. Please go back and try again.');
    }
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ---------- Settings (site_settings table) ---------- */

function settings(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (query('SELECT setting_key, setting_value FROM site_settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // fall back to config defaults if table missing
        }
        $defaults = [
            'store_name'    => STORE_NAME,
            'store_phone'   => STORE_PHONE,
            'store_mobile'  => STORE_MOBILE,
            'store_email'   => STORE_EMAIL,
            'store_address' => STORE_ADDRESS,
        ];
        $cache += $defaults;
    }
    return $cache;
}

function setting(string $key, string $default = ''): string {
    $s = settings();
    return ($s[$key] ?? '') !== '' ? $s[$key] : $default;
}

/* ---------- DB helpers ---------- */

function query(string $sql, array $params = []): PDOStatement {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_all(string $sql, array $params = []): array {
    return query($sql, $params)->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array {
    $row = query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetch_value(string $sql, array $params = []) {
    $val = query($sql, $params)->fetchColumn();
    return $val === false ? null : $val;
}

/* ---------- Cart (session-based) ---------- */

function cart_items(): array {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) return [];
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = fetch_all(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.id IN ($placeholders) AND p.is_active = 1",
        $ids
    );
    $items = [];
    $subtotal = 0.0;
    foreach ($rows as $row) {
        $qty = max(1, (int)$_SESSION['cart'][$row['id']]);
        $unit = (float)$row['price'];
        $line = $unit * $qty;
        $subtotal += $line;
        $row['qty'] = $qty;
        $row['line_total'] = $line;
        $items[] = $row;
    }
    return ['items' => $items, 'subtotal' => $subtotal, 'count' => array_sum(array_map(fn($i) => $i['qty'], $items))];
}

function cart_count(): int {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) return 0;
    return array_sum(array_map('intval', $_SESSION['cart']));
}

function cart_add(int $product_id, int $qty): void {
    if ($qty < 1) $qty = 1;
    $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $qty;
}

function cart_update(int $product_id, int $qty): void {
    if ($qty <= 0) {
        cart_remove($product_id);
    } else {
        $_SESSION['cart'][$product_id] = $qty;
    }
}

function cart_remove(int $product_id): void {
    unset($_SESSION['cart'][$product_id]);
}

function cart_clear(): void {
    unset($_SESSION['cart']);
}

/* ---------- Orders ---------- */

function place_order(array $customer, array $cartData, string $paymentMethod, string $notes = ''): int {
    global $pdo;
    $pdo->beginTransaction();
    try {
        query(
            "INSERT INTO orders (customer_id, customer_name, customer_email, customer_phone, shipping_address, payment_method, notes, subtotal, delivery_fee, total, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())",
            [
                $customer['customer_id'] ?? null,
                $customer['name'], $customer['email'], $customer['phone'],
                $customer['address'], $paymentMethod, $notes,
                $cartData['subtotal'], $cartData['delivery_fee'], $cartData['total'],
            ]
        );
        $orderId = (int)$pdo->lastInsertId();

        foreach ($cartData['items'] as $item) {
            query(
                "INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$orderId, $item['id'], $item['name'], $item['price'], $item['qty'], $item['line_total']]
            );
            query(
                "UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?",
                [$item['qty'], $item['id']]
            );
        }

        query(
            "INSERT INTO order_status_history (order_id, status, note, created_at)
             VALUES (?, 'pending', 'Order placed', NOW())",
            [$orderId]
        );

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function order_statuses(): array {
    return ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
}
