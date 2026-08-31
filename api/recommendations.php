<?php
/**
 * STARK TECHNOLOGIES — STARK SMART MATCH ⚡ Rule-Based Recommendation Engine
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$budget = (int)($input['budget'] ?? 5000);
$purpose = trim($input['purpose'] ?? 'Gaming');
$style = trim($input['style'] ?? 'Neon');

$db = Database::getConnection();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database offline.']);
    exit;
}

try {
    // 1. Map Purpose to Target Categories & Vibes
    $categoryFilter = [];
    $vibeKeywords = [];

    switch (strtolower($purpose)) {
        case 'gaming':
            $categoryFilter = [1, 3, 5]; // DESK//TECH, ROOM//ENERGY, SMART//LIFE
            $vibeKeywords = ['GAMER', 'PARTY MODE', 'NIGHT OWL'];
            break;
        case 'study':
            $categoryFilter = [1, 3, 5]; // DESK//TECH, ROOM//ENERGY, SMART//LIFE
            $vibeKeywords = ['STUDY MODE', 'MINIMAL', 'NIGHT OWL'];
            break;
        case 'kitchen':
            $categoryFilter = [2]; // KITCHEN//TECH
            $vibeKeywords = ['COFFEE CORE', 'KITCHEN'];
            break;
        case 'coffee':
            $categoryFilter = [2]; // KITCHEN//TECH
            $vibeKeywords = ['COFFEE CORE', 'MINIMAL'];
            break;
        case 'relaxation':
            $categoryFilter = [3, 4]; // ROOM//ENERGY, COMFORT//TECH
            $vibeKeywords = ['MINIMAL', 'NIGHT OWL', 'COMFORT'];
            break;
        case 'room setup':
        default:
            $categoryFilter = [1, 3, 5];
            $vibeKeywords = ['ROOM SETUP', 'GAMER', 'MINIMAL'];
            break;
    }

    // 2. Fetch candidate appliances
    $inClause = implode(',', array_fill(0, count($categoryFilter), '?'));
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.category_id IN ($inClause)
        ORDER BY p.rating DESC, p.energy_score DESC
    ");
    $stmt->execute($categoryFilter);
    $candidates = $stmt->fetchAll();

    // 3. Rule-based scoring and bundle selection according to budget
    $selectedProducts = [];
    $currentSum = 0;
    $maxSpend = $budget > 10000 ? 25000 : ($budget * 1.35); // Allow flexible sweet spot

    // Helper match reasons based on style & purpose
    $reasonTemplates = [
        'Gaming' => [
            'RGB Backlight with zero lag sync',
            'Immersive dual-driver acoustics',
            'Ultra-high lumen desk illumination',
            'High-voltage GaN power delivery'
        ],
        'Study' => [
            'Zero-flicker CRI>95 eye protection',
            'Whisper-quiet <22dB aerodynamic cooling',
            'PID thermal coffee extraction for focus',
            'Focused directional air throw'
        ],
        'Kitchen' => [
            '360° vortex oil-free heating',
            'Ultra-slim 23mm electromagnetic induction',
            'High-RPM titanium 6-blade blending'
        ],
        'Coffee' => [
            'PID micro-temp 93°C extraction',
            '3-speed velvet microfoam frother',
            'Strix 1°C precision gooseneck flow'
        ],
        'Relaxation' => [
            'Atmospheric ambient sound wash',
            'Supersonic negative-ion comfort',
            'Thermoelectric silent climate control'
        ],
        'Room Setup' => [
            'Core multi-device GaN telemetry',
            '360° dynamic neon audio aura',
            'Architectural dual-zone workspace glow'
        ]
    ];

    $reasons = $reasonTemplates[$purpose] ?? ['Engineered for maximum power efficiency'];
    $reasonIdx = 0;

    foreach ($candidates as $candidate) {
        $price = (float)($candidate['discount_price'] ?? $candidate['price']);
        
        // Match style check
        $matchesStyle = true;
        if ($style === 'Compact' && stripos($candidate['dimensions'], 'Compact') === false && (float)$candidate['weight'] > 2.0) {
            $matchesStyle = false;
        }

        if ($currentSum + $price <= $maxSpend || count($selectedProducts) === 0) {
            $candidate['effective_price'] = $price;
            $candidate['formatted_price'] = format_price($price);
            $candidate['image'] = BASE_URL . '/' . ltrim($candidate['image'], '/');
            $candidate['url'] = BASE_URL . '/product.php?slug=' . urlencode($candidate['slug']);
            $candidate['match_reason'] = $reasons[$reasonIdx % count($reasons)];
            $reasonIdx++;

            $selectedProducts[] = $candidate;
            $currentSum += $price;

            if (count($selectedProducts) >= 3 && $currentSum >= ($budget * 0.7)) {
                break;
            }
        }
    }

    // Calculate totals, bundle discounts (-15% on matched bundle)
    $bundleDiscountPercent = 15;
    $bundleDiscountAmount = round(($currentSum * $bundleDiscountPercent) / 100);
    $finalBundleTotal = $currentSum - $bundleDiscountAmount;

    $totalWatts = 0;
    $totalEnergyScore = 0;
    foreach ($selectedProducts as $p) {
        $totalWatts += (int)$p['power_consumption'];
        $totalEnergyScore += (int)$p['energy_score'];
    }
    $avgEnergyScore = count($selectedProducts) > 0 ? round($totalEnergyScore / count($selectedProducts)) : 90;

    echo json_encode([
        'success' => true,
        'criteria' => [
            'budget' => $budget,
            'purpose' => $purpose,
            'style' => $style
        ],
        'products' => $selectedProducts,
        'count' => count($selectedProducts),
        'subtotal' => $currentSum,
        'discount_amount' => $bundleDiscountAmount,
        'total' => $finalBundleTotal,
        'formatted_total' => format_price($finalBundleTotal),
        'formatted_savings' => format_price($bundleDiscountAmount),
        'total_watts' => $totalWatts,
        'avg_energy_score' => $avgEnergyScore
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
