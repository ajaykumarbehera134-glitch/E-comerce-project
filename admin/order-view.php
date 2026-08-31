<?php
/**
 * STARK TECHNOLOGIES — Admin Order Manifest Details
 * URL: /admin/order-view.php?id=X
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();
$orderId = (int)($_GET['id'] ?? 0);

if (!$db || $orderId <= 0) {
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $status = trim($_POST['order_status'] ?? '');
        $validStatuses = ['PROCESSING', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'];

        if (in_array($status, $validStatuses)) {
            $stmt = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            set_flash('success', "Order #{$orderId} status set to {$status}.");
            header('Location: ' . BASE_URL . '/admin/order-view.php?id=' . $orderId);
            exit;
        }
    }
}

// Fetch Order
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', "Order #{$orderId} not found in database.");
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

// Fetch Order Items
$itemStmt = $db->prepare("
    SELECT oi.*, p.slug, p.image, p.sku
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll();
?>

<div class="order-header-wrap">
    <div class="order-header-title">
        <span class="stark-badge badge-cyan">ORDER DISPATCH MANIFEST</span>
        <h2 class="order-title">
            <?= e($order['order_number']) ?>
        </h2>
    </div>
    <a href="<?= BASE_URL ?>/admin/orders.php" class="btn-stark btn-stark-outline" style="flex-shrink:0;">
        ← BACK TO ORDERS
    </a>
</div>

<div class="content-grid order-content-grid">
    <!-- Left: Order Items Manifest & Breakdown -->
    <div style="background:var(--stark-panel); border:3px solid var(--stark-border); box-shadow:8px 8px 0px #000; padding:2.5rem; min-width:0;">
        <h3 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.3rem; font-weight:900; text-transform:uppercase; color:var(--stark-lime); margin-bottom:1.5rem; border-bottom:2px solid var(--stark-border); padding-bottom:0.8rem; word-break:break-word;">
            HARDWARE MANIFEST ITEMS (<?= count($items) ?>)
        </h3>

        <div style="display:flex; flex-direction:column; gap:1.2rem; margin-bottom:2.5rem;">
            <?php foreach ($items as $item): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px dashed var(--stark-border); padding-bottom:1.2rem; gap:1rem; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:1rem; min-width:0; flex:1 1 200px;">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= BASE_URL ?>/<?= ltrim($item['image'], '/') ?>" alt="<?= e($item['product_name']) ?>" style="width:50px; height:50px; background:#000; border:1px solid var(--stark-border); padding:3px; object-fit:contain; flex-shrink:0;">
                        <?php endif; ?>
                        <div style="min-width:0;">
                            <strong style="color:#ffffff; font-size:1.05rem; display:block; word-break:break-word;"><?= e($item['product_name']) ?></strong>
                            <span style="display:block; font-size:0.75rem; color:var(--stark-text-muted);">
                                UNIT PRICE: <?= format_price($item['price']) ?> × <?= $item['quantity'] ?>
                            </span>
                        </div>
                    </div>
                    <div style="text-align:right; flex-shrink:0;">
                        <strong style="color:var(--stark-lime); font-size:1.1rem; white-space:nowrap;">
                            <?= format_price($item['total']) ?>
                        </strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Receipt Financials -->
        <div style="display:flex; flex-direction:column; gap:0.6rem; font-family:Arial, sans-serif; font-size:0.95rem; border-top:2px solid var(--stark-border); padding-top:1.5rem;">
            <div style="display:flex; justify-content:space-between; color:var(--stark-text-muted); gap:1rem;">
                <span>SUBTOTAL:</span>
                <strong style="color:#ffffff; white-space:nowrap;"><?= format_price($order['subtotal']) ?></strong>
            </div>
            <?php if ((float)$order['discount'] > 0): ?>
                <div style="display:flex; justify-content:space-between; color:var(--stark-lime); gap:1rem;">
                    <span>PROMO DISCOUNT:</span>
                    <strong style="white-space:nowrap;">-<?= format_price($order['discount']) ?></strong>
                </div>
            <?php endif; ?>
            <div style="display:flex; justify-content:space-between; color:var(--stark-text-muted); gap:1rem;">
                <span>DELIVERY FEE:</span>
                <strong style="color:#ffffff; white-space:nowrap;"><?= (float)$order['delivery_fee'] == 0 ? 'FREE' : format_price($order['delivery_fee']) ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:1.4rem; font-weight:900; color:var(--stark-lime); border-top:2px solid var(--stark-border); padding-top:1rem; margin-top:0.5rem; font-family:'Orbitron', Arial, sans-serif; gap:1rem; flex-wrap:wrap;">
                <span>TOTAL CHARGED:</span>
                <span style="white-space:nowrap;"><?= format_price($order['total_amount']) ?></span>
            </div>
        </div>
    </div>

    <!-- Right: Customer, Delivery, Payment & Status Controls -->
    <div style="display:flex; flex-direction:column; gap:2rem; min-width:0;">
        
        <!-- Status Control Box -->
        <div style="background:var(--stark-panel); border:3px solid var(--stark-lime); box-shadow:6px 6px 0px #000; padding:1.8rem; min-width:0;">
            <h4 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.1rem; font-weight:900; color:#ffffff; margin-bottom:1rem; word-break:break-word;">
                DISPATCH TELEMETRY
            </h4>

            <div style="margin-bottom:1.2rem;">
                <span style="font-size:0.75rem; color:var(--stark-text-muted); text-transform:uppercase;">CURRENT STATUS:</span>
                <div style="margin-top:4px;">
                    <span class="status-badge status-<?= e($order['order_status']) ?>"><?= e($order['order_status']) ?></span>
                </div>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/admin/order-view.php?id=<?= $orderId ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="update_order_status" value="1">
                <label class="form-label" for="order-status-select">UPDATE DISPATCH STAGE</label>
                <select name="order_status" id="order-status-select" class="form-control" style="margin-bottom:1rem;">
                    <option value="PROCESSING" <?= $order['order_status'] === 'PROCESSING' ? 'selected' : '' ?>>PROCESSING</option>
                    <option value="CONFIRMED" <?= $order['order_status'] === 'CONFIRMED' ? 'selected' : '' ?>>CONFIRMED</option>
                    <option value="SHIPPED" <?= $order['order_status'] === 'SHIPPED' ? 'selected' : '' ?>>SHIPPED</option>
                    <option value="DELIVERED" <?= $order['order_status'] === 'DELIVERED' ? 'selected' : '' ?>>DELIVERED</option>
                    <option value="CANCELLED" <?= $order['order_status'] === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
                </select>

                <button type="submit" class="btn-stark btn-stark-sm" style="width:100%;">
                    COMMIT STATUS CHANGE
                </button>
            </form>
        </div>

        <!-- Customer & Destination Details -->
        <div style="background:var(--stark-panel); border:3px solid var(--stark-border); box-shadow:6px 6px 0px #000; padding:1.8rem; min-width:0;">
            <h4 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.1rem; font-weight:900; color:var(--stark-cyan); margin-bottom:1rem; word-break:break-word;">
                CUSTOMER PROFILE
            </h4>

            <div style="font-size:0.9rem; line-height:1.6; margin-bottom:1.5rem; word-break:break-word;">
                <strong style="color:#ffffff; font-size:1.05rem;"><?= e($order['customer_name']) ?></strong><br>
                <span style="color:var(--stark-text-muted);">Email: <?= e($order['customer_email']) ?></span><br>
                <span style="color:var(--stark-text-muted);">Phone: <?= e($order['customer_phone']) ?></span>
            </div>

            <div style="border-top:1px dashed var(--stark-border); padding-top:1rem; margin-bottom:1.5rem;">
                <span style="font-size:0.75rem; color:var(--stark-text-muted); text-transform:uppercase; font-weight:bold;">SHIPPING DESTINATION:</span>
                <p style="color:#ffffff; font-size:0.9rem; margin-top:4px; line-height:1.5; word-break:break-word;">
                    <?= nl2br(e($order['shipping_address'])) ?>
                </p>
            </div>

            <div style="border-top:1px dashed var(--stark-border); padding-top:1rem;">
                <span style="font-size:0.75rem; color:var(--stark-text-muted); text-transform:uppercase; font-weight:bold;">PAYMENT PROTOCOL:</span>
                <p style="color:var(--stark-cyan); font-weight:bold; font-size:0.95rem; margin-top:4px; word-break:break-word;">
                    <?= strtoupper(e($order['payment_method'])) ?> (<?= strtoupper(e($order['payment_status'])) ?>)
                </p>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
