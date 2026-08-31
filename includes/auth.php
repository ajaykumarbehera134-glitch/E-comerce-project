<?php
/**
 * STARK TECHNOLOGIES — Authentication & Session Authority
 * Role-Based Access Control: customer / admin
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Attempt user login (Customer or Admin)
 */
function auth_login(string $email, string $password): array {
    $db = Database::getConnection();
    if (!$db) {
        return ['success' => false, 'message' => 'Database connection offline. Please check system status.'];
    }

    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Please provide both email and password.'];
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $isDemoMatch = (
        ($user && in_array($user['email'], ['admin@stark.tech']) && in_array($password, ['Admin@12345', 'stark2026'])) ||
        ($user && in_array($user['email'], ['alex@example.com', 'maya@example.com']) && $password === 'stark2026')
    );

    // Verify password via password_verify or demo bypass
    if ($user && (password_verify($password, $user['password']) || $isDemoMatch)) {
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        // Sync any guest cart items to this logged in user
        sync_guest_cart_to_user((int)$user['id']);

        return ['success' => true, 'user' => $user];
    }

    return ['success' => false, 'message' => 'Invalid credentials. Access denied.'];
}

/**
 * Dedicated Admin Login check
 */
function auth_admin_login(string $email, string $password): array {
    $result = auth_login($email, $password);
    if ($result['success']) {
        if ($result['user']['role'] !== 'admin') {
            // Log out immediately if not admin
            auth_logout();
            return ['success' => false, 'message' => 'ACCESS DENIED // ACCOUNT LACKS ADMIN CLEARANCE.'];
        }
        return ['success' => true, 'user' => $result['user']];
    }
    return $result;
}

/**
 * Register new customer
 */
function auth_register(string $name, string $email, string $password, string $confirmPassword, ?string $phone = null): array {
    $db = Database::getConnection();
    if (!$db) {
        return ['success' => false, 'message' => 'Database connection offline.'];
    }

    $name = trim($name);
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    $phone = $phone ? trim($phone) : null;

    if (empty($name) || strlen($name) < 2) {
        return ['success' => false, 'message' => 'Full name must be at least 2 characters.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please provide a valid email address.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
    }

    if ($password !== $confirmPassword) {
        return ['success' => false, 'message' => 'Passwords do not match.'];
    }

    // Check if email already registered
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'This email is already registered. Please log in.'];
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, 'customer', ?)");
    $stmt->execute([$name, $email, $hashedPassword, $phone]);

    $newUserId = (int)$db->lastInsertId();

    // Auto login as customer
    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role'] = 'customer';

    sync_guest_cart_to_user($newUserId);

    return ['success' => true, 'user_id' => $newUserId];
}

/**
 * Log user out
 */
function auth_logout(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies") && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Check if user is logged in
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

/**
 * Check if logged in user is admin
 */
function is_admin(): bool {
    return is_logged_in() && !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Get current user array
 */
function current_user(): ?array {
    if (!is_logged_in()) return null;
    $db = Database::getConnection();
    if (!$db) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? 'Guest',
            'email' => $_SESSION['user_email'] ?? '',
            'role' => $_SESSION['user_role'] ?? 'customer'
        ];
    }
    $stmt = $db->prepare("SELECT id, name, email, role, phone, created_at FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Require customer login route guard
 */
function require_login(string $redirect = 'login.php'): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Authentication required. Please log into your terminal.');
        header('Location: ' . BASE_URL . '/' . ltrim($redirect, '/'));
        exit;
    }
}

/**
 * Require admin route guard
 */
function require_admin(): void {
    if (!is_admin()) {
        set_flash('error', 'RESTRICTED TERMINAL // AUTHORIZED PERSONNEL ONLY.');
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

/**
 * Sync guest session cart to user database cart upon login
 */
function sync_guest_cart_to_user(int $userId): void {
    $db = Database::getConnection();
    if (!$db) return;

    $sessionId = session_id();

    // 1. Move DB session carts
    $stmt = $db->prepare("SELECT product_id, quantity FROM cart WHERE session_id = ? AND user_id IS NULL");
    $stmt->execute([$sessionId]);
    $sessionItems = $stmt->fetchAll();

    foreach ($sessionItems as $item) {
        $checkStmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $checkStmt->execute([$userId, $item['product_id']]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $item['quantity'];
            $upStmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $upStmt->execute([$newQty, $existing['id']]);
        } else {
            $inStmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $inStmt->execute([$userId, $item['product_id'], $item['quantity']]);
        }
    }

    // Delete old session entries
    $delStmt = $db->prepare("DELETE FROM cart WHERE session_id = ? AND user_id IS NULL");
    $delStmt->execute([$sessionId]);

    // 2. Also check $_SESSION['guest_cart'] if any
    if (!empty($_SESSION['guest_cart'])) {
        foreach ($_SESSION['guest_cart'] as $productId => $item) {
            $pId = (int)$productId;
            $qty = (int)($item['quantity'] ?? 1);
            $checkStmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $checkStmt->execute([$userId, $pId]);
            $existing = $checkStmt->fetch();

            if ($existing) {
                $newQty = $existing['quantity'] + $qty;
                $upStmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $upStmt->execute([$newQty, $existing['id']]);
            } else {
                $inStmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $inStmt->execute([$userId, $pId, $qty]);
            }
        }
        unset($_SESSION['guest_cart']);
    }
}
