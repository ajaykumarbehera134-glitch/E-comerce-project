<?php
/**
 * STARK TECHNOLOGIES — Quick View Product Data API
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);
if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product id']);
    exit;
}

$db = Database::getConnection();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit;
}

try {
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmt->execute([$productId]);
    $p = $stmt->fetch();

    if (!$p) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $price = (float)$p['price'];
    $discountPrice = !empty($p['discount_price']) ? (float)$p['discount_price'] : null;
    $currentPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;

    echo json_encode([
        'success' => true,
        'product' => [
            'id' => $p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'tagline' => $p['tagline'],
            'description' => $p['description'],
            'short_desc' => $p['short_desc'],
            'category_name' => $p['category_name'],
            'price' => $price,
            'discount_price' => $discountPrice,
            'current_price' => $currentPrice,
            'formatted_price' => format_price($currentPrice),
            'formatted_original_price' => format_price($price),
            'stock' => (int)$p['stock'],
            'rating' => (float)$p['rating'],
            'review_count' => (int)$p['review_count'],
            'power_consumption' => (int)$p['power_consumption'],
            'energy_score' => (int)$p['energy_score'],
            'voltage' => $p['voltage'],
            'badge_text' => $p['badge_text'],
            'badge_color' => $p['badge_color'],
            'image' => BASE_URL . '/' . ltrim($p['image'], '/'),
            'url' => BASE_URL . '/product.php?slug=' . urlencode($p['slug'])
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
