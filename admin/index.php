<?php
/**
 * STARK TECHNOLOGIES — Admin Control Room Dashboard
 * Title: STARK CONTROL ROOM | Subtitle: SYSTEM OVERVIEW
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

$totalRevenue = 0.0;
$totalOrders = 0;
$totalCustomers = 0;
$totalProducts = 0;
$lowStockCount = 0;
$pendingOrdersCount = 0;
$recentOrders = [];

if ($db) {
    // 1. Total Revenue (all orders or completed)
    $revStmt = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'completed' OR order_status != 'CANCELLED'");
    $totalRevenue = (float)($revStmt->fetch()['total'] ?? 0);

    // 2. Total Orders
    $orderCountStmt = $db->query("SELECT COUNT(*) as total FROM orders");
    $totalOrders = (int)($orderCountStmt->fetch()['total'] ?? 0);

    // 3. Total Customers
    $userCountStmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $totalCustomers = (int)($userCountStmt->fetch()['total'] ?? 0);

    // 4. Total Products
    $prodCountStmt = $db->query("SELECT COUNT(*) as total FROM products");
    $totalProducts = (int)($prodCountStmt->fetch()['total'] ?? 0);

    // 5. Low Stock (< 15 units)
    $lowStockStmt = $db->query("SELECT COUNT(*) as total FROM products WHERE stock < 15");
    $lowStockCount = (int)($lowStockStmt->fetch()['total'] ?? 0);

    // 6. Pending Orders
    $pendingStmt = $db->query("SELECT COUNT(*) as total FROM orders WHERE order_status IN ('PROCESSING', 'CONFIRMED')");
    $pendingOrdersCount = (int)($pendingStmt->fetch()['total'] ?? 0);

    // Recent Orders
    $recStmt = $db->query("
        SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count 
        FROM orders o 
        ORDER BY o.created_at DESC 
        LIMIT 6
    ");
    $recentOrders = $recStmt->fetchAll();
}

// Handle Instant Status Update from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['order_status'] ?? 'PROCESSING');
        $validStatuses = ['PROCESSING', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'];

        if ($orderId > 0 && in_array($newStatus, $validStatuses)) {
            $up = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $up->execute([$newStatus, $orderId]);
            set_flash('success', "Order #{$orderId} telemetry status set to {$newStatus}.");
            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        }
    }
}
?>

<!-- 6 KPI Dashboard Cards -->
<div class="stats-grid">
    <div class="stat-card stat-lime">
        <div class="stat-label">TOTAL REVENUE</div>
        <div class="stat-value"><?= format_price($totalRevenue) ?></div>
    </div>

    <div class="stat-card stat-cyan">
        <div class="stat-label">TOTAL ORDERS</div>
        <div class="stat-value"><?= $totalOrders ?></div>
    </div>

    <div class="stat-card stat-yellow">
        <div class="stat-label">TOTAL CUSTOMERS</div>
        <div class="stat-value"><?= $totalCustomers ?></div>
    </div>

    <div class="stat-card stat-pink">
        <div class="stat-label">TOTAL PRODUCTS</div>
        <div class="stat-value"><?= $totalProducts ?></div>
    </div>

    <div class="stat-card stat-danger">
        <div class="stat-label">LOW STOCK</div>
        <div class="stat-value"><?= $lowStockCount ?></div>
    </div>

    <div class="stat-card stat-cyan">
        <div class="stat-label">PENDING ORDERS</div>
        <div class="stat-value"><?= $pendingOrdersCount ?></div>
    </div>
</div>

<!-- Recent Orders Table Container -->
<div class="admin-table-container">
    <div class="admin-table-header">
        <div class="admin-table-title">RECENT DISPATCH PIPELINE</div>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn-stark btn-stark-sm">VIEW ALL ORDERS →</a>
    </div>

    <table class="stark-table">
        <thead>
            <tr>
                <th>ORDER ID</th>
                <th>CUSTOMER</th>
                <th>DATE</th>
                <th>ITEMS</th>
                <th>TOTAL</th>
                <th>PAYMENT</th>
                <th>STATUS</th>
                <th>ACTION</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recentOrders)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:2rem; color:var(--stark-text-muted);">
                        No orders recorded in system yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($recentOrders as $ro): ?>
                    <tr>
                        <td>
                            <strong style="color:var(--stark-cyan);"><?= e($ro['order_number']) ?></strong>
                        </td>
                        <td>
                            <strong style="color:#ffffff;"><?= e($ro['customer_name']) ?></strong><br>
                            <span style="font-size:0.75rem; color:var(--stark-text-muted);"><?= e($ro['customer_email']) ?></span>
                        </td>
                        <td style="font-size:0.8rem; color:var(--stark-text-muted);">
                            <?= date('M d, Y', strtotime($ro['created_at'])) ?>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= (int)$ro['item_count'] ?> Units</span>
                        </td>
                        <td>
                            <strong style="color:var(--stark-lime); font-size:1.05rem;"><?= format_price($ro['total_amount']) ?></strong>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= strtoupper(e($ro['payment_method'])) ?></span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= e($ro['order_status']) ?>"><?= e($ro['order_status']) ?></span>
                        </td>
                        <td>
                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                <a href="<?= BASE_URL ?>/admin/order-view.php?id=<?= $ro['id'] ?>" class="btn-action">
                                    VIEW MANIFEST
                                </a>
                                <form method="POST" action="<?= BASE_URL ?>/admin/index.php" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="update_order_status" value="1">
                                    <input type="hidden" name="order_id" value="<?= $ro['id'] ?>">
                                    <select name="order_status" class="form-control" style="padding:0.35rem 0.5rem; font-size:0.75rem; width:auto; display:inline-block;" onchange="this.form.submit()">
                                        <option value="PROCESSING" <?= $ro['order_status'] === 'PROCESSING' ? 'selected' : '' ?>>PROCESSING</option>
                                        <option value="CONFIRMED" <?= $ro['order_status'] === 'CONFIRMED' ? 'selected' : '' ?>>CONFIRMED</option>
                                        <option value="SHIPPED" <?= $ro['order_status'] === 'SHIPPED' ? 'selected' : '' ?>>SHIPPED</option>
                                        <option value="DELIVERED" <?= $ro['order_status'] === 'DELIVERED' ? 'selected' : '' ?>>DELIVERED</option>
                                        <option value="CANCELLED" <?= $ro['order_status'] === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
                                    </select>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Quick Navigation Matrix -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.5rem;">
    <div style="background:var(--stark-panel); border:2px solid var(--stark-lime); padding:1.5rem; box-shadow:6px 6px 0px #000;">
        <h4 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.1rem; font-weight:900; color:#ffffff; margin-bottom:0.5rem;">+ NEW APPLIANCE</h4>
        <p style="font-size:0.85rem; color:var(--stark-text-muted); margin-bottom:1.2rem;">Deploy high-voltage appliance hardware into the fleet catalog.</p>
        <a href="<?= BASE_URL ?>/admin/product-add.php" class="btn-stark btn-stark-sm" style="width:100%;">+ ADD PRODUCT</a>
    </div>

    <div style="background:var(--stark-panel); border:2px solid var(--stark-cyan); padding:1.5rem; box-shadow:6px 6px 0px #000;">
        <h4 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.1rem; font-weight:900; color:#ffffff; margin-bottom:0.5rem;">ORDER DISPATCH</h4>
        <p style="font-size:0.85rem; color:var(--stark-text-muted); margin-bottom:1.2rem;">Manage customer dispatches, invoices, and fulfillment telemetry.</p>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn-stark btn-stark-cyan btn-stark-sm" style="width:100%;">MANAGE ORDERS →</a>
    </div>

    <div style="background:var(--stark-panel); border:2px solid var(--stark-pink); padding:1.5rem; box-shadow:6px 6px 0px #000;">
        <h4 style="font-family:'Orbitron', Arial, sans-serif; font-size:1.1rem; font-weight:900; color:#ffffff; margin-bottom:0.5rem;">FLEET ANALYTICS</h4>
        <p style="font-size:0.85rem; color:var(--stark-text-muted); margin-bottom:1.2rem;">Analyze product performance, energy scores, and revenue trends.</p>
        <a href="<?= BASE_URL ?>/admin/analytics.php" class="btn-stark btn-stark-pink btn-stark-sm" style="width:100%;">VIEW ANALYTICS →</a>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
