<?php
/**
 * STARK TECHNOLOGIES — Shopping Cart
 */

$pageTitle = 'CART // STARK TECHNOLOGIES';
$pageDesc = 'Review your chosen electric appliances, apply drop promo codes, and finalize your setup.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();
$cartItems = [];
$subtotal = 0.0;
$totalWatts = 0;

if ($db) {
    try {
        if (!empty($_SESSION['user_id'])) {
            $stmt = $db->prepare("
                SELECT c.product_id, c.quantity, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption, cat.name as category_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                WHERE c.user_id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
        } else {
            $stmt = $db->prepare("
                SELECT c.product_id, c.quantity, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption, cat.name as category_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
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
                SELECT p.id as product_id, p.name, p.slug, p.price, p.discount_price, p.image, p.stock, p.power_consumption, cat.name as category_name
                FROM products p
                LEFT JOIN categories cat ON p.category_id = cat.id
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

foreach ($cartItems as $item) {
    $price = (float)$item['price'];
    $discountPrice = !empty($item['discount_price']) ? (float)$item['discount_price'] : null;
    $unitPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;
    $subtotal += $unitPrice * (int)$item['quantity'];
    $totalWatts += (int)$item['power_consumption'] * (int)$item['quantity'];
}

// Active coupon calculation
$discountAmount = 0.0;
$couponCode = $_SESSION['active_coupon']['code'] ?? null;
if (!empty($_SESSION['active_coupon']) && $subtotal > 0) {
    $coupon = $_SESSION['active_coupon'];
    $discountPercent = (int)$coupon['discount_percent'];
    $discountAmount = min((float)$coupon['max_discount'], ($subtotal * $discountPercent) / 100);
}

$deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || $subtotal == 0) ? 0.00 : STANDARD_DELIVERY_FEE;
$finalTotal = max(0, $subtotal - $discountAmount + $deliveryFee);
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:2.5rem; border-bottom:3px solid var(--border-subtle); padding-bottom:1.5rem;">
        <div>
            <span class="stark-badge badge-lime">ACTIVE HARDWARE MATRIX</span>
            <h1 style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                YOUR <span style="color:var(--cyber-cyan);">SETUP CART</span>
            </h1>
        </div>
        <a href="<?= BASE_URL ?>/shop.php" style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
            ← ADD MORE APPLIANCES
        </a>
    </div>

    <?php if (empty($cartItems)): ?>
        <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:5rem 2rem; text-align:center;">
            <div style="font-size:3.5rem; margin-bottom:1rem; opacity:0.7;">⚡</div>
            <h2 style="font-family:var(--font-display); font-size:2rem; margin-bottom:0.5rem;">YOUR SETUP IS EMPTY</h2>
            <p style="color:var(--text-muted); font-size:1rem; max-width:480px; margin:0 auto 2rem;">
                You haven't added any high-voltage appliances yet. Explore our designer gear and smart setups.
            </p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn-stark">EXPLORE FLEET →</a>
        </div>
    <?php else: ?>
        <div style="display:grid; grid-template-columns: 1.3fr 1fr; gap:3rem; align-items:start;">
            <!-- Left: Items Table -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); box-shadow:6px 6px 0px #000; overflow-x:auto;">
                <table class="stark-table">
                    <thead>
                        <tr>
                            <th>APPLIANCE</th>
                            <th>PRICE</th>
                            <th>QTY</th>
                            <th>TOTAL</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): 
                            $price = (float)$item['price'];
                            $discountPrice = !empty($item['discount_price']) ? (float)$item['discount_price'] : null;
                            $unitPrice = ($discountPrice !== null && $discountPrice < $price) ? $discountPrice : $price;
                            $lineTotal = $unitPrice * (int)$item['quantity'];
                        ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:1rem;">
                                        <img src="<?= BASE_URL ?>/<?= ltrim($item['image'], '/') ?>" alt="<?= e($item['name']) ?>" style="width:60px; height:60px; background:#000; padding:4px; border:1px solid var(--border-strong); object-fit:contain;">
                                        <div>
                                            <a href="<?= BASE_URL ?>/product.php?slug=<?= urlencode($item['slug']) ?>" style="font-family:var(--font-display); font-weight:800; font-size:1.05rem; display:block;">
                                                <?= e($item['name']) ?>
                                            </a>
                                            <span style="font-size:0.75rem; color:var(--cyber-cyan); font-family:var(--font-mono);"><?= e($item['category_name'] ?? 'TECH') ?> // <?= $item['power_consumption'] ?>W</span>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--neon-lime); font-weight:bold;">
                                    <?= format_price($unitPrice) ?>
                                </td>
                                <td>
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" onclick="STARK.Cart.updateQuantity(<?= $item['product_id'] ?>, <?= $item['quantity'] - 1 ?>)">-</button>
                                        <span class="qty-val"><?= $item['quantity'] ?></span>
                                        <button type="button" class="qty-btn" onclick="STARK.Cart.updateQuantity(<?= $item['product_id'] ?>, <?= $item['quantity'] + 1 ?>)">+</button>
                                    </div>
                                </td>
                                <td style="font-weight:900; font-size:1.1rem;">
                                    <?= format_price($lineTotal) ?>
                                </td>
                                <td>
                                    <button type="button" onclick="STARK.Cart.removeItem(<?= $item['product_id'] ?>)" style="background:none; border:none; color:var(--hot-pink); cursor:pointer; font-weight:bold; font-size:1.1rem;" title="Remove">✕</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Right: Order Summary & Coupon -->
            <div style="background:#0e0f18; border:3px solid var(--neon-lime); box-shadow:8px 8px 0px #000; padding:2.5rem;">
                <span class="stark-badge badge-lime" style="margin-bottom:1rem;">TELEMETRY SUMMARY</span>
                <h3 style="font-family:var(--font-display); font-size:2rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem;">
                    ORDER TOTALS
                </h3>

                <!-- Coupon Form -->
                <form id="coupon-form" style="margin-bottom:1.5rem;">
                    <label class="form-label">PROMO // DROP CODE</label>
                    <div style="display:flex; gap:0.5rem;">
                        <input type="text" name="coupon_code" class="form-control" placeholder="e.g. STARK20" value="<?= e($couponCode ?? '') ?>" style="text-transform:uppercase;">
                        <button type="submit" class="btn-stark btn-stark-sm" style="white-space:nowrap;">APPLY</button>
                    </div>
                    <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); margin-top:0.4rem;">
                        DEMO CODES: <strong style="color:var(--neon-lime);">STARK20</strong> (-20%) | <strong style="color:var(--cyber-cyan);">GENZ10</strong> (-10%)
                    </div>
                </form>

                <!-- Calculation Rows -->
                <div style="display:flex; flex-direction:column; gap:0.8rem; font-family:var(--font-mono); font-size:0.95rem; border-top:2px solid var(--border-subtle); border-bottom:2px solid var(--border-subtle); padding:1.2rem 0; margin-bottom:1.5rem;">
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">COMBINED WATTAGE:</span>
                        <strong style="color:var(--cyber-cyan);"><?= $totalWatts ?> Watts</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">SUBTOTAL:</span>
                        <span><?= format_price($subtotal) ?></span>
                    </div>
                    <?php if ($discountAmount > 0): ?>
                        <div style="display:flex; justify-content:space-between; color:var(--neon-lime);">
                            <span>PROMO DISCOUNT (<?= e($couponCode) ?>):</span>
                            <strong>-<?= format_price($discountAmount) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">EXPRESS DELIVERY:</span>
                        <span><?= $deliveryFee == 0 ? '<strong style="color:var(--neon-lime);">FREE</strong>' : format_price($deliveryFee) ?></span>
                    </div>
                </div>

                <!-- Grand Total -->
                <div style="margin-bottom:2rem;">
                    <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-dim); text-transform:uppercase;">TOTAL AMOUNT</div>
                    <div style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; color:var(--neon-lime); line-height:1;">
                        <?= format_price($finalTotal) ?>
                    </div>
                </div>

                <a href="<?= BASE_URL ?>/checkout.php" class="btn-stark" style="width:100%; font-size:1.15rem; padding:1.1rem;">
                    PROCEED TO SECURE CHECKOUT →
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
