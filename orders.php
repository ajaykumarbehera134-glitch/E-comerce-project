<?php
/**
 * STARK TECHNOLOGIES — Order History & Live Tracker
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');

$db = Database::getConnection();
$user = current_user();

$orders = [];
if ($db) {
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? OR customer_email = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id'], $user['email']]);
    $orders = $stmt->fetchAll();
}

$pageTitle = 'ORDER TRACKER // MY STARK — STARK TECHNOLOGIES';
$pageDesc = 'Track real-time order dispatch telemetry, invoices, and fulfillment stages.';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:2.5rem; border-bottom:3px solid var(--border-subtle); padding-bottom:1.5rem;">
        <div>
            <span class="stark-badge badge-cyan">TELEMETRY TRACKER</span>
            <h1 style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                YOUR <span style="color:var(--neon-lime);">ORDERS</span>
            </h1>
        </div>
        <a href="<?= BASE_URL ?>/account.php" style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
            ← BACK TO DASHBOARD
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:5rem 2rem; text-align:center;">
            <div style="font-size:3.5rem; margin-bottom:1rem; opacity:0.6;">📦</div>
            <h2 style="font-family:var(--font-display); font-size:2rem; margin-bottom:0.5rem;">NO ACTIVE DISPATCHES</h2>
            <p style="color:var(--text-muted); font-size:1rem; max-width:480px; margin:0 auto 2rem;">
                You have not placed any hardware orders yet.
            </p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn-stark">START YOUR FIRST SETUP →</a>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:2rem;">
            <?php foreach ($orders as $ord): ?>
                <div style="background:var(--bg-card); border:3px solid var(--border-strong); box-shadow:6px 6px 0px #000; padding:2rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; border-bottom:2px solid var(--border-subtle); padding-bottom:1rem; margin-bottom:1.5rem;">
                        <div>
                            <span class="stark-badge badge-lime"><?= e($ord['order_number']) ?></span>
                            <span class="status-badge status-<?= e($ord['order_status']) ?>" style="margin-left:0.5rem;"><?= e($ord['order_status']) ?></span>
                        </div>
                        <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-dim);">
                            LOGGED ON: <?= date('M d, Y · H:i', strtotime($ord['created_at'])) ?>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns: 2fr 1fr; gap:2rem; align-items:center;">
                        <div>
                            <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted); margin-bottom:0.4rem;">
                                DESTINATION: <span style="color:var(--text-main);"><?= e($ord['shipping_address']) ?></span>
                            </div>
                            <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
                                PAYMENT: <span style="color:var(--cyber-cyan); font-weight:bold;"><?= strtoupper(e($ord['payment_method'])) ?></span>
                            </div>
                        </div>

                        <div style="text-align:right;">
                            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); text-transform:uppercase;">TOTAL AMOUNT</div>
                            <div style="font-family:var(--font-display); font-size:1.8rem; font-weight:900; color:var(--neon-lime); margin-bottom:0.8rem;">
                                <?= format_price($ord['total_amount']) ?>
                            </div>
                            <a href="<?= BASE_URL ?>/order-success.php?order=<?= urlencode($ord['order_number']) ?>" class="btn-stark btn-stark-sm">
                                VIEW TRACKER & INVOICE →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
