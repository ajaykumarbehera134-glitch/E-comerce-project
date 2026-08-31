<?php
/**
 * STARK TECHNOLOGIES — Live Search API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

$db = Database::getConnection();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database offline']);
    exit;
}

try {
    $searchWildcard = '%' . $query . '%';
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.slug, p.price, p.discount_price, p.power_consumption, p.energy_score, p.image, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.name LIKE ? OR p.description LIKE ? OR p.short_desc LIKE ? OR c.name LIKE ? OR p.features LIKE ?
        LIMIT 6
    ");
    $stmt->execute([$searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard]);
    $products = $stmt->fetchAll();

    $results = [];
    foreach ($products as $p) {
        $price = (float)$p['price'];
        $discountPrice = !empty($p['discount_price']) ? (float)$p['discount_price'] : null;
        $currentPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;

        $results[] = [
            'id' => $p['id'],
            'name' => $p['name'],
            'category' => $p['category_name'],
            'price' => $currentPrice,
            'formatted_price' => format_price($currentPrice),
            'power_consumption' => $p['power_consumption'],
            'energy_score' => $p['energy_score'],
            'image' => BASE_URL . '/' . ltrim($p['image'], '/'),
            'url' => BASE_URL . '/product.php?slug=' . urlencode($p['slug'])
        ];
    }

    echo json_encode(['success' => true, 'results' => $results]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
