<?php
/**
 * EHome Improvement Center — customer & admin authentication
 */
require_once __DIR__ . '/functions.php';

/* ---------- Customer auth ---------- */

function current_customer(): ?array {
    static $customer = null;
    if ($customer !== null) return $customer;
    if (empty($_SESSION['customer_id'])) return null;
    $customer = fetch_one(
        "SELECT id, name, email, phone, address, created_at FROM customers WHERE id = ? AND is_active = 1",
        [(int)$_SESSION['customer_id']]
    );
    if (!$customer) {
        unset($_SESSION['customer_id']);
        return null;
    }
    return $customer;
}

function is_logged_in(): bool {
    return current_customer() !== null;
}

function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url('');
        flash('error', 'Please sign in to continue.');
        redirect('login.php');
    }
}

function attempt_customer_login(string $email, string $password): bool {
    $row = fetch_one("SELECT * FROM customers WHERE email = ? AND is_active = 1", [$email]);
    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$row['id'];
        return true;
    }
    return false;
}

function register_customer(string $name, string $email, string $password, string $phone = '', string $address = ''): int {
    $exists = fetch_value("SELECT id FROM customers WHERE email = ?", [$email]);
    if ($exists !== null) {
        throw new RuntimeException('An account with this email already exists.');
    }
    query(
        "INSERT INTO customers (name, email, password, phone, address, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
        [$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $address]
    );
    return (int)fetch_value("SELECT id FROM customers WHERE email = ?", [$email]);
}

function logout_customer(): void {
    unset($_SESSION['customer_id']);
    session_regenerate_id(true);
}

/* ---------- Admin auth ---------- */

function current_admin(): ?array {
    static $admin = null;
    if ($admin !== null) return $admin;
    if (empty($_SESSION['admin_id'])) return null;
    $admin = fetch_one(
        "SELECT id, username, full_name FROM admins WHERE id = ? AND is_active = 1",
        [(int)$_SESSION['admin_id']]
    );
    if (!$admin) {
        unset($_SESSION['admin_id']);
        return null;
    }
    return $admin;
}

function is_admin(): bool {
    return current_admin() !== null;
}

function require_admin(): void {
    if (!is_admin()) {
        flash('error', 'Administrator access required.');
        redirect('admin/index.php');
    }
}

function attempt_admin_login(string $username, string $password): bool {
    $row = fetch_one("SELECT * FROM admins WHERE username = ? AND is_active = 1", [$username]);
    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['id'];
        query("UPDATE admins SET last_login = NOW() WHERE id = ?", [(int)$row['id']]);
        return true;
    }
    return false;
}

function logout_admin(): void {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
