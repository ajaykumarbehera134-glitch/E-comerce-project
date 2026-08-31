<?php
/**
 * STARK TECHNOLOGIES — Admin Analytics Suite
 * MySQL Data Telemetry, Revenue, Top Products & Sector Breakdown
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

$totalRevenue = 0.0;
$totalOrders = 0;
$totalItemsSold = 0;
$topProducts = [];
$categoryStats = [];

if ($db) {
    // Total Revenue
    $revStmt = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'completed' OR order_status != 'CANCELLED'");
    $totalRevenue = (float)($revStmt->fetch()['total'] ?? 0);

    // Total Orders
    $ordStmt = $db->query("SELECT COUNT(*) as total FROM orders");
    $totalOrders = (int)($ordStmt->fetch()['total'] ?? 0);

    // Total Products Sold
    $soldStmt = $db->query("SELECT SUM(quantity) as total FROM order_items");
    $totalItemsSold = (int)($soldStmt->fetch()['total'] ?? 0);

    // Top Products by Revenue/Quantity
    $topStmt = $db->query("
        SELECT oi.product_name, SUM(oi.quantity) as units_sold, SUM(oi.total) as total_revenue
        FROM order_items oi
        GROUP BY oi.product_name
        ORDER BY units_sold DESC
        LIMIT 5
    ");
    $topProducts = $topStmt->fetchAll();

    // Category Performance
    $catStmt = $db->query("
        SELECT c.name, COUNT(p.id) as product_count, COALESCE(SUM(p.stock), 0) as total_stock, AVG(p.price) as avg_price
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id
        ORDER BY product_count DESC
    ");
    $categoryStats = $catStmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <div>
        <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
            FLEET <span style="color:var(--stark-lime);">ANALYTICS & TELEMETRY</span>
        </h2>
    </div>
</div>

<!-- KPI Cards -->
<div class="stats-grid">
    <div class="stat-card stat-lime">
        <div class="stat-label">GROSS REVENUE</div>
        <div class="stat-value"><?= format_price($totalRevenue) ?></div>
    </div>
    <div class="stat-card stat-cyan">
        <div class="stat-label">COMPLETED DISPATCHES</div>
        <div class="stat-value"><?= $totalOrders ?></div>
    </div>
    <div class="stat-card stat-pink">
        <div class="stat-label">HARDWARE UNITS SOLD</div>
        <div class="stat-value"><?= $totalItemsSold ?></div>
    </div>
</div>

<!-- 2-Column Analytics Visual Grid -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:2.5rem; margin-bottom:2.5rem;">
    <!-- Top Products Performance Chart Card -->
    <div style="background:var(--stark-panel); border:3px solid var(--stark-border); box-shadow:6px 6px 0px #000; padding:2rem;">
        <h3 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.15rem; font-weight:900; color:var(--stark-cyan); text-transform:uppercase; margin-bottom:1.5rem; border-bottom:2px solid var(--stark-border); padding-bottom:0.8rem;">
            TOP PERFORMING HARDWARE
        </h3>

        <?php if (empty($topProducts)): ?>
            <p style="color:var(--stark-text-muted); font-size:0.9rem;">No hardware units dispatched yet.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:1.2rem;">
                <?php 
                $maxUnits = max(array_column($topProducts, 'units_sold') ?: [1]);
                foreach ($topProducts as $tp): 
                    $percent = ($tp['units_sold'] / $maxUnits) * 100;
                ?>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:0.9rem; margin-bottom:0.4rem;">
                            <strong style="color:#ffffff;"><?= e($tp['product_name']) ?></strong>
                            <span style="color:var(--stark-lime); font-weight:bold;"><?= $tp['units_sold'] ?> Units (<?= format_price($tp['total_revenue']) ?>)</span>
                        </div>
                        <div style="height:12px; background:#000; border:1px solid var(--stark-border);">
                            <div style="height:100%; width:<?= $percent ?>%; background:var(--stark-cyan);"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Category Sector Breakdown Card -->
    <div style="background:var(--stark-panel); border:3px solid var(--stark-border); box-shadow:6px 6px 0px #000; padding:2rem;">
        <h3 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.15rem; font-weight:900; color:var(--stark-lime); text-transform:uppercase; margin-bottom:1.5rem; border-bottom:2px solid var(--stark-border); padding-bottom:0.8rem;">
            SECTOR INVENTORY VOLUME
        </h3>

        <div style="display:flex; flex-direction:column; gap:1.2rem;">
            <?php foreach ($categoryStats as $cs): ?>
                <div>
                    <div style="display:flex; justify-content:space-between; font-size:0.9rem; margin-bottom:0.4rem;">
                        <strong style="color:#ffffff;"><?= e($cs['name']) ?></strong>
                        <span style="color:var(--stark-yellow); font-size:0.85rem; font-weight:bold;">
                            <?= $cs['product_count'] ?> Models / <?= $cs['total_stock'] ?> Units in Stock
                        </span>
                    </div>
                    <div style="height:12px; background:#000; border:1px solid var(--stark-border);">
                        <div style="height:100%; width:<?= min(100, $cs['total_stock'] * 1.5) ?>%; background:var(--stark-lime);"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
