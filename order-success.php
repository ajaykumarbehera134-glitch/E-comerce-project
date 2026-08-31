<?php
/**
 * STARK TECHNOLOGIES — Order Confirmation Screen
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$orderNumber = trim($_GET['order'] ?? '');
$db = Database::getConnection();

if (!$db || empty($orderNumber)) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Fetch Order
$stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Fetch Order Items
$itemStmt = $db->prepare("
    SELECT oi.*, p.slug, p.image
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$order['id']]);
$items = $itemStmt->fetchAll();

$pageTitle = 'ORDER CONFIRMED // ' . $order['order_number'];
$pageDesc = 'Your STARK//HOME order has been verified and logged into our fulfillment queue.';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:960px; margin:4rem auto 6rem; padding:0 1.5rem;">
    <!-- Confirmation Banner Card -->
    <div style="background:#0c0e18; border:3px solid var(--neon-lime); box-shadow:10px 10px 0px #000; padding:3rem; text-align:center; margin-bottom:3rem;">
        <span class="stark-badge badge-lime" style="margin-bottom:1rem;">NEURAL LEDGER VERIFIED // 200 OK</span>
        <h1 style="font-family:var(--font-display); font-size:3rem; font-weight:900; line-height:1; text-transform:uppercase; margin-bottom:0.5rem; color:var(--neon-lime);">
            ORDER CONFIRMED
        </h1>
        <p style="color:var(--text-muted); font-size:1.1rem; max-width:560px; margin:0 auto 1.5rem;">
            Thank you, <strong><?= e($order['customer_name']) ?></strong>. Your electric hardware allocation is locked and moving to high-speed staging.
        </p>

        <div style="display:inline-block; background:#000; border:2px dashed var(--cyber-cyan); padding:0.8rem 1.8rem; font-family:var(--font-mono); font-size:1.2rem; font-weight:800; color:var(--cyber-cyan);">
            ORDER ID: <?= e($order['order_number']) ?>
        </div>
    </div>

    <!-- Live Order Progress Stepper -->
    <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; margin-bottom:3rem; box-shadow:6px 6px 0px #000;">
        <h3 style="font-family:var(--font-display); font-size:1.2rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem; color:var(--cyber-cyan);">
            DISPATCH TRACKER TELEMETRY
        </h3>

        <?php
        $statuses = ['PROCESSING', 'CONFIRMED', 'SHIPPED', 'DELIVERED'];
        $currentStatus = $order['order_status'];
        $currentIndex = array_search($currentStatus, $statuses);
        if ($currentIndex === false) $currentIndex = 1;
        ?>

        <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:0.5rem; text-align:center;">
            <?php foreach ($statuses as $idx => $st): 
                $isCompleted = $idx <= $currentIndex;
                $isCurrent = $idx === $currentIndex;
            ?>
                <div style="display:flex; flex-direction:column; align-items:center;">
                    <div style="width:36px; height:36px; border-radius:50%; background:<?= $isCompleted ? 'var(--neon-lime)' : '#1a1a24' ?>; color:#000; font-family:var(--font-mono); font-weight:900; display:flex; align-items:center; justify-content:center; border:2px solid #000; box-shadow:<?= $isCurrent ? '0 0 12px var(--neon-lime-glow)' : 'none' ?>;">
                        <?= $isCompleted ? '✓' : ($idx + 1) ?>
                    </div>
                    <div style="font-family:var(--font-mono); font-size:0.75rem; font-weight:800; margin-top:0.5rem; color:<?= $isCompleted ? 'var(--text-main)' : 'var(--text-dim)' ?>;">
                        <?= $st ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Order Items & Invoice Details -->
    <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2.5rem; margin-bottom:3rem; box-shadow:6px 6px 0px #000;">
        <h3 style="font-family:var(--font-display); font-size:1.4rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
            HARDWARE MANIFEST
        </h3>

        <div style="display:flex; flex-direction:column; gap:1rem; margin-bottom:2rem;">
            <?php foreach ($items as $item): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; font-family:var(--font-mono); font-size:0.95rem; border-bottom:1px dashed var(--border-subtle); padding-bottom:0.8rem;">
                    <div>
                        <strong style="color:var(--text-main); font-size:1rem;"><?= e($item['product_name']) ?></strong>
                        <span style="color:var(--text-dim); margin-left:0.5rem;">× <?= $item['quantity'] ?></span>
                    </div>
                    <div style="color:var(--neon-lime); font-weight:bold;">
                        <?= format_price($item['total']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Receipt Financials -->
        <div style="display:flex; flex-direction:column; gap:0.5rem; font-family:var(--font-mono); font-size:0.9rem; border-top:2px solid var(--border-strong); padding-top:1rem;">
            <div style="display:flex; justify-content:space-between;">
                <span style="color:var(--text-muted);">SUBTOTAL:</span>
                <span><?= format_price($order['subtotal']) ?></span>
            </div>
            <?php if ((float)$order['discount'] > 0): ?>
                <div style="display:flex; justify-content:space-between; color:var(--neon-lime);">
                    <span>PROMO SAVINGS:</span>
                    <strong>-<?= format_price($order['discount']) ?></strong>
                </div>
            <?php endif; ?>
            <div style="display:flex; justify-content:space-between;">
                <span style="color:var(--text-muted);">EXPRESS SHIPPING:</span>
                <span><?= (float)$order['delivery_fee'] == 0 ? '<strong style="color:var(--neon-lime);">FREE</strong>' : format_price($order['delivery_fee']) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:1.3rem; font-weight:900; color:var(--neon-lime); border-top:1px solid var(--border-subtle); padding-top:0.8rem; margin-top:0.4rem;">
                <span>TOTAL PAID:</span>
                <span><?= format_price($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Shipping & Payment Method Meta -->
        <div style="margin-top:2rem; padding-top:1.5rem; border-top:1px dashed var(--border-subtle); display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; font-family:var(--font-mono); font-size:0.85rem;">
            <div>
                <span style="color:var(--text-dim); text-transform:uppercase;">DELIVERY DESTINATION:</span>
                <p style="color:var(--text-muted); margin-top:4px;"><?= nl2br(e($order['shipping_address'])) ?></p>
            </div>
            <div>
                <span style="color:var(--text-dim); text-transform:uppercase;">PAYMENT PROTOCOL:</span>
                <p style="color:var(--cyber-cyan); font-weight:bold; margin-top:4px;"><?= strtoupper(e($order['payment_method'])) ?> (VERIFIED)</p>
            </div>
        </div>
    </div>

    <!-- Next Action CTAs -->
    <div style="display:flex; justify-content:center; gap:1.5rem; flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/account.php" class="btn-stark">
            VIEW IN MY STARK DASHBOARD →
        </a>
        <a href="<?= BASE_URL ?>/shop.php" class="btn-stark btn-stark-outline">
            CONTINUE SHOPPING
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
