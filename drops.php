<?php
/**
 * STARK TECHNOLOGIES — Flash Drops & Limited Releases
 */

$pageTitle = 'FLASH DROPS ⚡ // STARK TECHNOLOGIES';
$pageDesc = 'Time-limited experimental appliance drops with special pricing and scarce inventory batches.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();
$dropProducts = [];

if ($db) {
    $stmt = $db->query("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.is_drop = 1 OR p.discount_price IS NOT NULL
        ORDER BY p.is_drop DESC, p.discount_price ASC
        LIMIT 6
    ");
    $dropProducts = $stmt->fetchAll();
}
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <!-- Drops Header Banner -->
    <div style="background:#14080e; border:3px solid var(--hot-pink); box-shadow:10px 10px 0px #000, 14px 14px 0px var(--hot-pink); padding:3rem; margin-bottom:4rem; display:grid; grid-template-columns:1.2fr 1fr; gap:3rem; align-items:center;">
        <div>
            <div style="display:flex; gap:0.6rem; margin-bottom:1rem;">
                <span class="stark-badge badge-pink">STARK DROP 001</span>
                <span class="stark-badge badge-yellow">EXPERIMENTAL HARDWARE</span>
            </div>
            <h1 style="font-family:var(--font-display); font-size:3.2rem; font-weight:900; line-height:1; text-transform:uppercase; margin-bottom:1rem;">
                LIMITED DROP <span style="color:var(--hot-pink);">PROTOCOL</span>
            </h1>
            <p style="color:var(--text-muted); font-size:1.1rem; line-height:1.5;">
                Every drop features a micro-batch of future-grade appliances allocated with steep drop pricing. Once the timer reaches zero, inventory reverts to standard retail.
            </p>
        </div>

        <!-- Master Countdown Box -->
        <div style="background:#000; border:2px solid var(--neon-lime); padding:2rem; text-align:center;">
            <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--cyber-cyan); text-transform:uppercase; margin-bottom:0.8rem;">
                ACTIVE DROP CYCLE CLOSING IN:
            </div>
            <div class="countdown-timer-box" style="justify-content:center;" data-seconds="67329">
                <div class="timer-unit">
                    <span class="timer-num timer-days">00</span>
                    <span class="timer-label">DAYS</span>
                </div>
                <div class="timer-unit">
                    <span class="timer-num timer-hours">18</span>
                    <span class="timer-label">HRS</span>
                </div>
                <div class="timer-unit">
                    <span class="timer-num timer-mins">42</span>
                    <span class="timer-label">MINS</span>
                </div>
                <div class="timer-unit">
                    <span class="timer-num timer-secs">09</span>
                    <span class="timer-label">SECS</span>
                </div>
            </div>
            <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--neon-lime); font-weight:bold;">
                ⚡ GUARANTEED ZERO-WAIT IMMEDIATE DISPATCH
            </div>
        </div>
    </div>

    <!-- Active Drop Items Grid -->
    <div class="section-header" style="text-align:left; margin-bottom:2.5rem;">
        <span class="section-badge" style="background:var(--hot-pink); color:#fff;">SCARCE BATCHES</span>
        <h2 class="section-title">ACTIVE <span class="accent-pink">DROPS FLEET</span></h2>
    </div>

    <div class="products-grid">
        <?php foreach ($dropProducts as $p): ?>
            <?= render_product_card($p) ?>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
