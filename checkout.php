<?php
/**
 * STARK TECHNOLOGIES — Secure Checkout Terminal
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = Database::getConnection();
$user = current_user();

// Fetch Cart Items
$cartItems = [];
$subtotal = 0.0;

if ($db) {
    try {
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
        $cartItems = $stmt->fetchAll();
    } catch (Exception $e) {
        $cartItems = [];
    }
}

// Session cart fallback
if (empty($cartItems) && !empty($_SESSION['guest_cart']) && $db) {
    foreach ($_SESSION['guest_cart'] as $pId => $gItem) {
        try {
            $pStmt = $db->prepare("
                SELECT p.id as product_id, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption
                FROM products p
                WHERE p.id = ?
            ");
            $pStmt->execute([(int)$pId]);
            $pRow = $pStmt->fetch();
            if ($pRow) {
                $pRow['quantity'] = (int)($gItem['quantity'] ?? 1);
                $cartItems[] = $pRow;
            }
        } catch (Exception $e) {}
    }
}

if (empty($cartItems)) {
    set_flash('warning', 'Your setup cart is currently empty.');
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

foreach ($cartItems as $item) {
    $price = (float)$item['price'];
    $discountPrice = !empty($item['discount_price']) ? (float)$item['discount_price'] : null;
    $unitPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;
    $subtotal += $unitPrice * (int)$item['quantity'];
}

// Promo Coupon
$discountAmount = 0.0;
$couponCode = $_SESSION['active_coupon']['code'] ?? null;
if (!empty($_SESSION['active_coupon']) && $subtotal > 0) {
    $coupon = $_SESSION['active_coupon'];
    $discountPercent = (int)$coupon['discount_percent'];
    $discountAmount = min((float)$coupon['max_discount'], ($subtotal * $discountPercent) / 100);
}

$deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || $subtotal == 0) ? 0.00 : STANDARD_DELIVERY_FEE;
$finalTotal = max(0, $subtotal - $discountAmount + $deliveryFee);

// Handle Checkout Form Submission
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch. Please resubmit.';
    } else {
        $name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['customer_email'] ?? '');
        $phone = trim($_POST['customer_phone'] ?? '');
        $address1 = trim($_POST['address_line1'] ?? '');
        $address2 = trim($_POST['address_line2'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postalCode = trim($_POST['postal_code'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'upi_demo');

        if (empty($name) || empty($email) || empty($phone) || empty($address1) || empty($city) || empty($postalCode)) {
            $error = 'Please fill in all mandatory customer and delivery details.';
        } else {
            try {
                // Generate Unique Order Code: STK-2026-XXXXX
                $randomNum = str_pad(mt_rand(100, 99999), 5, '0', STR_PAD_LEFT);
                $orderNumber = "STK-2026-" . $randomNum;

                $fullShippingAddress = $address1 . ($address2 ? ", " . $address2 : "") . ", " . $city . ", " . $state . " - " . $postalCode;
                $userId = $_SESSION['user_id'] ?? null;

                // Begin Transaction
                $db->beginTransaction();

                // 1. Insert Order
                $orderStmt = $db->prepare("
                    INSERT INTO orders (
                        order_number, user_id, customer_name, customer_email, customer_phone,
                        shipping_address, payment_method, payment_status, order_status,
                        subtotal, discount, delivery_fee, total_amount
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', 'CONFIRMED', ?, ?, ?, ?)
                ");
                $orderStmt->execute([
                    $orderNumber, $userId, $name, $email, $phone,
                    $fullShippingAddress, $paymentMethod,
                    $subtotal, $discountAmount, $deliveryFee, $finalTotal
                ]);
                $orderId = (int)$db->lastInsertId();

                // 2. Insert Order Items & Decrement Stock
                $itemStmt = $db->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, price, quantity, total)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stockStmt = $db->prepare("UPDATE products SET stock = CASE WHEN stock >= ? THEN stock - ? ELSE 0 END WHERE id = ?");

                foreach ($cartItems as $cItem) {
                    $itemPrice = (float)($cItem['discount_price'] ?? $cItem['price']);
                    $itemTotal = $itemPrice * (int)$cItem['quantity'];

                    $itemStmt->execute([
                        $orderId, $cItem['product_id'], $cItem['name'], $itemPrice, $cItem['quantity'], $itemTotal
                    ]);
                    $stockStmt->execute([(int)$cItem['quantity'], (int)$cItem['quantity'], $cItem['product_id']]);
                }

                // 3. Clear Cart
                if ($userId) {
                    $delCart = $db->prepare("DELETE FROM cart WHERE user_id = ?");
                    $delCart->execute([$userId]);
                } else {
                    $delCart = $db->prepare("DELETE FROM cart WHERE session_id = ? AND user_id IS NULL");
                    $delCart->execute([session_id()]);
                }
                unset($_SESSION['guest_cart']);
                unset($_SESSION['active_coupon']);

                $db->commit();

                // Redirect to success page
                header("Location: " . BASE_URL . "/order-success.php?order=" . urlencode($orderNumber));
                exit;
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $error = 'Failed to generate order: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'CHECKOUT TERMINAL // STARK TECHNOLOGIES';
$pageDesc = 'Secure checkout with simulated UPI, Card preview, and Cash on Delivery.';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <!-- Header -->
    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:2.5rem; border-bottom:3px solid var(--border-subtle); padding-bottom:1.5rem;">
        <div>
            <span class="stark-badge badge-cyan">ENCRYPTED CHECKOUT TERMINAL</span>
            <h1 style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                SECURE <span style="color:var(--neon-lime);">CHECKOUT</span>
            </h1>
        </div>
        <a href="<?= BASE_URL ?>/cart.php" style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
            ← EDIT SETUP CART
        </a>
    </div>

    <?php if ($error): ?>
        <div class="stark-alert stark-alert-error">
            <span class="alert-badge">CHECKOUT ERROR</span>
            <span class="alert-msg"><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/checkout.php">
        <?= csrf_field() ?>
        <input type="hidden" name="place_order" value="1">

        <div style="display:grid; grid-template-columns: 1.4fr 1fr; gap:3rem; align-items:start;">
            <!-- Left: Checkout Sections Form -->
            <div style="display:flex; flex-direction:column; gap:2.5rem;">
                
                <!-- Section 1: Customer Information -->
                <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                    <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                        <span class="stark-badge badge-lime">01</span>
                        <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:900; text-transform:uppercase;">CUSTOMER INFORMATION</h3>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">FULL NAME *</label>
                            <input type="text" name="customer_name" required value="<?= e($user['name'] ?? '') ?>" class="form-control" placeholder="e.g. Alex Rivera">
                        </div>
                        <div class="form-group">
                            <label class="form-label">EMAIL ADDRESS *</label>
                            <input type="email" name="customer_email" required value="<?= e($user['email'] ?? '') ?>" class="form-control" placeholder="e.g. alex@example.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">PHONE NUMBER *</label>
                        <input type="tel" name="customer_phone" required value="<?= e($user['phone'] ?? '+91 98765 12345') ?>" class="form-control" placeholder="+91 98765 XXXXX">
                    </div>
                </div>

                <!-- Section 2: Shipping Address -->
                <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                    <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                        <span class="stark-badge badge-cyan">02</span>
                        <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:900; text-transform:uppercase;">DELIVERY ADDRESS</h3>
                    </div>

                    <div class="form-group">
                        <label class="form-label">STREET ADDRESS (LINE 1) *</label>
                        <input type="text" name="address_line1" required value="Flat 402, Cyber Tower A, Hitech City" class="form-control" placeholder="Building, Street, Area">
                    </div>

                    <div class="form-group">
                        <label class="form-label">APARTMENT / SUITE / LANDMARK (LINE 2)</label>
                        <input type="text" name="address_line2" value="Near Tech Park Gate 3" class="form-control" placeholder="Optional landmark">
                    </div>

                    <div class="form-grid-3">
                        <div class="form-group">
                            <label class="form-label">CITY *</label>
                            <input type="text" name="city" required value="Hyderabad" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">STATE *</label>
                            <input type="text" name="state" required value="Telangana" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">POSTAL CODE *</label>
                            <input type="text" name="postal_code" required value="500081" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Payment Method -->
                <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                    <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                        <span class="stark-badge badge-pink">03</span>
                        <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:900; text-transform:uppercase;">PAYMENT PROTOCOL (DEMO)</h3>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:1rem; margin-bottom:1.5rem;">
                        <!-- UPI Demo -->
                        <label style="background:#000; border:2px solid var(--neon-lime); padding:1.2rem; display:flex; align-items:flex-start; gap:1rem; cursor:pointer;">
                            <input type="radio" name="payment_method" value="upi_demo" checked style="margin-top:4px;">
                            <div style="flex-grow:1;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <strong style="font-family:var(--font-display); font-size:1.1rem; color:var(--neon-lime);">UPI FAST PAY (DEMO)</strong>
                                    <span class="stark-badge badge-lime">INSTANT</span>
                                </div>
                                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:0.3rem;">Pay via Google Pay, PhonePe, Paytm, or BHIM.</p>
                                <div style="background:#090a10; border:1px dashed var(--neon-lime); padding:0.6rem; margin-top:0.8rem; font-family:var(--font-mono); font-size:0.8rem;">
                                    UPI ID: <strong style="color:var(--cyber-cyan);">starktech@upi</strong> (Auto-Simulated)
                                </div>
                            </div>
                        </label>

                        <!-- Card Demo -->
                        <label style="background:#000; border:2px solid var(--border-strong); padding:1.2rem; display:flex; align-items:flex-start; gap:1rem; cursor:pointer;">
                            <input type="radio" name="payment_method" value="card_demo" style="margin-top:4px;">
                            <div style="flex-grow:1;">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <strong style="font-family:var(--font-display); font-size:1.1rem;">CREDIT / DEBIT CARD (DEMO)</strong>
                                    <span class="stark-badge badge-cyan">CYBER SECURE</span>
                                </div>
                                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:0.3rem;">Simulated 256-Bit TLS Transaction.</p>
                            </div>
                        </label>

                        <!-- COD -->
                        <label style="background:#000; border:2px solid var(--border-strong); padding:1.2rem; display:flex; align-items:flex-start; gap:1rem; cursor:pointer;">
                            <input type="radio" name="payment_method" value="cod" style="margin-top:4px;">
                            <div style="flex-grow:1;">
                                <strong style="font-family:var(--font-display); font-size:1.1rem;">CASH ON DELIVERY (COD)</strong>
                                <p style="font-size:0.85rem; color:var(--text-muted); margin-top:0.3rem;">Pay upon appliance arrival at your doorstep.</p>
                            </div>
                        </label>
                    </div>

                    <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); background:#000; padding:0.8rem; border:1px solid #1a1a24;">
                        ⚡ NOTICE: This is a hackathon production demo environment. No real funds or banking information will be processed.
                    </div>
                </div>

            </div>

            <!-- Right: Order Summary -->
            <div style="background:#0e0f18; border:3px solid var(--neon-lime); box-shadow:8px 8px 0px #000; padding:2.5rem; position:sticky; top:100px;">
                <span class="stark-badge badge-lime" style="margin-bottom:1rem;">ORDER REVIEW</span>
                <h3 style="font-family:var(--font-display); font-size:1.8rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem;">
                    CART SUMMARY (<?= count($cartItems) ?>)
                </h3>

                <div style="display:flex; flex-direction:column; gap:0.8rem; margin-bottom:1.5rem; max-height:220px; overflow-y:auto;">
                    <?php foreach ($cartItems as $c): 
                        $pPrice = (float)($c['discount_price'] ?? $c['price']);
                    ?>
                        <div style="display:flex; justify-content:space-between; font-size:0.85rem; font-family:var(--font-mono);">
                            <span><?= e($c['name']) ?> × <?= $c['quantity'] ?></span>
                            <span style="color:var(--neon-lime); font-weight:bold;"><?= format_price($pPrice * (int)$c['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; flex-direction:column; gap:0.6rem; font-family:var(--font-mono); font-size:0.9rem; border-top:2px solid var(--border-subtle); border-bottom:2px solid var(--border-subtle); padding:1rem 0; margin-bottom:1.5rem;">
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">SUBTOTAL:</span>
                        <span><?= format_price($subtotal) ?></span>
                    </div>
                    <?php if ($discountAmount > 0): ?>
                        <div style="display:flex; justify-content:space-between; color:var(--neon-lime);">
                            <span>DISCOUNT:</span>
                            <strong>-<?= format_price($discountAmount) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">EXPRESS SHIPPING:</span>
                        <span><?= $deliveryFee == 0 ? '<strong style="color:var(--neon-lime);">FREE</strong>' : format_price($deliveryFee) ?></span>
                    </div>
                </div>

                <div style="margin-bottom:2rem;">
                    <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-dim); text-transform:uppercase;">AMOUNT TO PAY</div>
                    <div style="font-family:var(--font-display); font-size:2.6rem; font-weight:900; color:var(--neon-lime); line-height:1;">
                        <?= format_price($finalTotal) ?>
                    </div>
                </div>

                <button type="submit" class="btn-stark" style="width:100%; font-size:1.15rem; padding:1.1rem;">
                    CONFIRM & PLACE ORDER ⚡
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
