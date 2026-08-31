<?php
/**
 * STARK TECHNOLOGIES — Vibe Selector Products API
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$vibe = trim($_GET['vibe'] ?? 'GAMER');
$db = Database::getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit;
}

try {
    $wildcard = '%' . $vibe . '%';
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.vibes LIKE ?
        ORDER BY p.is_featured DESC, p.rating DESC
        LIMIT 6
    ");
    $stmt->execute([$wildcard]);
    $products = $stmt->fetchAll();

    $results = [];
    foreach ($products as $p) {
        $price = (float)$p['price'];
        $discountPrice = !empty($p['discount_price']) ? (float)$p['discount_price'] : null;
        $currentPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;

        $results[] = [
            'id' => $p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'category_name' => $p['category_name'],
            'short_desc' => $p['short_desc'],
            'price' => $price,
            'discount_price' => $discountPrice,
            'current_price' => $currentPrice,
            'formatted_price' => format_price($currentPrice),
            'stock' => (int)$p['stock'],
            'rating' => (float)$p['rating'],
            'review_count' => (int)$p['review_count'],
            'power_consumption' => (int)$p['power_consumption'],
            'energy_score' => (int)$p['energy_score'],
            'badge_text' => $p['badge_text'],
            'badge_color' => $p['badge_color'],
            'image' => BASE_URL . '/' . ltrim($p['image'], '/'),
            'url' => BASE_URL . '/product.php?slug=' . urlencode($p['slug'])
        ];
    }

    echo json_encode([
        'success' => true,
        'vibe' => $vibe,
        'count' => count($results),
        'products' => $results
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
