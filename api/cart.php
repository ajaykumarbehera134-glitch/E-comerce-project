<?php
/**
 * STARK TECHNOLOGIES — Cart REST API Endpoint
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? 'get';
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$db = Database::getConnection();

// Session Cart Helper for when DB is offline or guest mode
if (!isset($_SESSION['guest_cart'])) {
    $_SESSION['guest_cart'] = [];
}

try {
    switch ($action) {
        case 'add':
            $productId = (int)($input['product_id'] ?? 0);
            $quantity = max(1, (int)($input['quantity'] ?? 1));

            if ($productId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product identifier.']);
                exit;
            }

            // Verify product exists and check stock server-side
            if ($db) {
                $stmt = $db->prepare("SELECT id, name, price, discount_price, stock FROM products WHERE id = ? LIMIT 1");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();

                if (!$product) {
                    echo json_encode(['success' => false, 'message' => 'Product not found.']);
                    exit;
                }

                if ((int)$product['stock'] < 1) {
                    echo json_encode(['success' => false, 'message' => 'Product is currently sold out.']);
                    exit;
                }

                if (!empty($_SESSION['user_id'])) {
                    $userId = (int)$_SESSION['user_id'];
                    $checkStmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                    $checkStmt->execute([$userId, $productId]);
                    $existing = $checkStmt->fetch();

                    if ($existing) {
                        $newQty = min((int)$product['stock'], $existing['quantity'] + $quantity);
                        $upStmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                        $upStmt->execute([$newQty, $existing['id']]);
                    } else {
                        $inStmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                        $inStmt->execute([$userId, $productId, min((int)$product['stock'], $quantity)]);
                    }
                } else {
                    $sessionId = session_id();
                    $checkStmt = $db->prepare("SELECT id, quantity FROM cart WHERE session_id = ? AND product_id = ? AND user_id IS NULL");
                    $checkStmt->execute([$sessionId, $productId]);
                    $existing = $checkStmt->fetch();

                    if ($existing) {
                        $newQty = min((int)$product['stock'], $existing['quantity'] + $quantity);
                        $upStmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                        $upStmt->execute([$newQty, $existing['id']]);
                    } else {
                        $inStmt = $db->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
                        $inStmt->execute([$sessionId, $productId, min((int)$product['stock'], $quantity)]);
                    }
                }

                // Also sync session memory cart
                if (isset($_SESSION['guest_cart'][$productId])) {
                    $_SESSION['guest_cart'][$productId]['quantity'] += $quantity;
                } else {
                    $_SESSION['guest_cart'][$productId] = ['product_id' => $productId, 'quantity' => $quantity];
                }
            } else {
                // Fallback to pure session
                if (isset($_SESSION['guest_cart'][$productId])) {
                    $_SESSION['guest_cart'][$productId]['quantity'] += $quantity;
                } else {
                    $_SESSION['guest_cart'][$productId] = ['product_id' => $productId, 'quantity' => $quantity];
                }
            }

            echo json_encode([
                'success' => true,
                'message' => 'Added to setup',
                'total_count' => get_cart_count()
            ]);
            break;

        case 'update':
            $productId = (int)($input['product_id'] ?? 0);
            $quantity = (int)($input['quantity'] ?? 1);

            if ($productId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid product.']);
                exit;
            }

            if ($db) {
                if ($quantity <= 0) {
                    if (!empty($_SESSION['user_id'])) {
                        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$_SESSION['user_id'], $productId]);
                    } else {
                        $stmt = $db->prepare("DELETE FROM cart WHERE session_id = ? AND product_id = ? AND user_id IS NULL");
                        $stmt->execute([session_id(), $productId]);
                    }
                } else {
                    // Check stock limit
                    $stockStmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
                    $stockStmt->execute([$productId]);
                    $stock = (int)($stockStmt->fetch()['stock'] ?? 10);
                    $quantity = min($quantity, $stock);

                    if (!empty($_SESSION['user_id'])) {
                        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$quantity, $_SESSION['user_id'], $productId]);
                    } else {
                        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE session_id = ? AND product_id = ? AND user_id IS NULL");
                        $stmt->execute([$quantity, session_id(), $productId]);
                    }
                }
            }

            if (isset($_SESSION['guest_cart'][$productId])) {
                if ($quantity <= 0) {
                    unset($_SESSION['guest_cart'][$productId]);
                } else {
                    $_SESSION['guest_cart'][$productId]['quantity'] = $quantity;
                }
            }

            echo json_encode([
                'success' => true,
                'total_count' => get_cart_count()
            ]);
            break;

        case 'remove':
            $productId = (int)($input['product_id'] ?? 0);
            if ($productId > 0) {
                if ($db) {
                    if (!empty($_SESSION['user_id'])) {
                        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                        $stmt->execute([$_SESSION['user_id'], $productId]);
                    } else {
                        $stmt = $db->prepare("DELETE FROM cart WHERE session_id = ? AND product_id = ? AND user_id IS NULL");
                        $stmt->execute([session_id(), $productId]);
                    }
                }
                unset($_SESSION['guest_cart'][$productId]);
            }

            echo json_encode([
                'success' => true,
                'total_count' => get_cart_count()
            ]);
            break;

        case 'get':
            $items = [];
            $subtotal = 0.0;
            $totalCount = 0;

            if ($db) {
                if (!empty($_SESSION['user_id'])) {
                    $stmt = $db->prepare("
                        SELECT c.product_id, c.quantity, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption
                        FROM cart c
                        JOIN products p ON c.product_id = p.id
                        WHERE c.user_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                } else {
                    $stmt = $db->prepare("
                        SELECT c.product_id, c.quantity, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption
                        FROM cart c
                        JOIN products p ON c.product_id = p.id
                        WHERE c.session_id = ? AND c.user_id IS NULL
                    ");
                    $stmt->execute([session_id()]);
                }
                $dbItems = $stmt->fetchAll();

                foreach ($dbItems as $row) {
                    $price = (float)$row['price'];
                    $discountPrice = !empty($row['discount_price']) ? (float)$row['discount_price'] : null;
                    $unitPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;
                    $lineTotal = $unitPrice * (int)$row['quantity'];
                    $subtotal += $lineTotal;
                    $totalCount += (int)$row['quantity'];

                    $items[] = [
                        'product_id' => $row['product_id'],
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'price' => $unitPrice,
                        'formatted_price' => format_price($unitPrice),
                        'quantity' => (int)$row['quantity'],
                        'stock' => (int)$row['stock'],
                        'line_total' => $lineTotal,
                        'formatted_line_total' => format_price($lineTotal),
                        'image' => BASE_URL . '/' . ltrim($row['image'], '/'),
                        'power_consumption' => (int)$row['power_consumption']
                    ];
                }
            }

            // Calculate active coupon discount if any
            $discountAmount = 0.0;
            $couponCode = $_SESSION['active_coupon']['code'] ?? null;
            if (!empty($_SESSION['active_coupon'])) {
                $coupon = $_SESSION['active_coupon'];
                $discountPercent = (int)$coupon['discount_percent'];
                $discountAmount = min((float)$coupon['max_discount'], ($subtotal * $discountPercent) / 100);
            }

            $deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || $subtotal == 0) ? 0.00 : STANDARD_DELIVERY_FEE;
            $finalTotal = max(0, $subtotal - $discountAmount + $deliveryFee);

            echo json_encode([
                'success' => true,
                'items' => $items,
                'total_count' => $totalCount,
                'subtotal' => $subtotal,
                'formatted_subtotal' => format_price($subtotal),
                'discount' => $discountAmount,
                'formatted_discount' => format_price($discountAmount),
                'delivery_fee' => $deliveryFee,
                'formatted_delivery' => $deliveryFee == 0 ? 'FREE' : format_price($deliveryFee),
                'total' => $finalTotal,
                'formatted_total' => format_price($finalTotal),
                'coupon' => $couponCode
            ]);
            break;

        case 'coupon':
            $code = strtoupper(trim($input['code'] ?? ''));
            if (empty($code)) {
                unset($_SESSION['active_coupon']);
                echo json_encode(['success' => true, 'message' => 'Coupon removed.']);
                exit;
            }

            if ($db) {
                $stmt = $db->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1");
                $stmt->execute([$code]);
                $coupon = $stmt->fetch();

                if ($coupon) {
                    $_SESSION['active_coupon'] = [
                        'code' => $coupon['code'],
                        'discount_percent' => (int)$coupon['discount_percent'],
                        'max_discount' => (float)$coupon['max_discount'],
                        'min_order' => (float)$coupon['min_order']
                    ];
                    echo json_encode([
                        'success' => true,
                        'code' => $coupon['code'],
                        'discount_percent' => (int)$coupon['discount_percent']
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid or expired promo code.']);
                }
            } else {
                // Demo fallback coupons
                if ($code === 'STARK20') {
                    $_SESSION['active_coupon'] = ['code' => 'STARK20', 'discount_percent' => 20, 'max_discount' => 1500, 'min_order' => 1000];
                    echo json_encode(['success' => true, 'code' => 'STARK20', 'discount_percent' => 20]);
                } elseif ($code === 'GENZ10') {
                    $_SESSION['active_coupon'] = ['code' => 'GENZ10', 'discount_percent' => 10, 'max_discount' => 800, 'min_order' => 500];
                    echo json_encode(['success' => true, 'code' => 'GENZ10', 'discount_percent' => 10]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid promo code.']);
                }
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
