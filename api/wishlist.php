<?php
/**
 * STARK TECHNOLOGIES — Wishlist API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = (int)($input['product_id'] ?? 0);

if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product identifier.']);
    exit;
}

$db = Database::getConnection();

if (!isset($_SESSION['guest_wishlist'])) {
    $_SESSION['guest_wishlist'] = [];
}

try {
    if (!empty($_SESSION['user_id']) && $db) {
        $userId = (int)$_SESSION['user_id'];
        $checkStmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $checkStmt->execute([$userId, $productId]);
        $exists = $checkStmt->fetch();

        if ($exists) {
            $del = $db->prepare("DELETE FROM wishlist WHERE id = ?");
            $del->execute([$exists['id']]);
            $action = 'removed';
        } else {
            $ins = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
            $ins->execute([$userId, $productId]);
            $action = 'added';
        }

        $cntStmt = $db->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
        $cntStmt->execute([$userId]);
        $count = (int)($cntStmt->fetch()['total'] ?? 0);
    } else {
        // Guest mode in session
        if (in_array($productId, $_SESSION['guest_wishlist'])) {
            $_SESSION['guest_wishlist'] = array_values(array_diff($_SESSION['guest_wishlist'], [$productId]));
            $action = 'removed';
        } else {
            $_SESSION['guest_wishlist'][] = $productId;
            $action = 'added';
        }
        $count = count($_SESSION['guest_wishlist']);
    }

    echo json_encode([
        'success' => true,
        'action' => $action,
        'count' => $count
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
