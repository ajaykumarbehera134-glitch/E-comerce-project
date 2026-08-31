<?php
/**
 * STARK TECHNOLOGIES — Admin Orders & Dispatch Management
 * Columns: ORDER ID, CUSTOMER, DATE, ITEMS, TOTAL, PAYMENT, STATUS, ACTION
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $status = trim($_POST['order_status'] ?? '');
        $validStatuses = ['PROCESSING', 'CONFIRMED', 'SHIPPED', 'DELIVERED', 'CANCELLED'];

        if ($orderId > 0 && in_array($status, $validStatuses)) {
            $stmt = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            set_flash('success', "Order #{$orderId} telemetry status set to {$status}.");
            header('Location: ' . BASE_URL . '/admin/orders.php');
            exit;
        }
    }
}

// Fetch all orders
$orders = [];
if ($db) {
    $stmt = $db->query("
        SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
        FROM orders o 
        ORDER BY o.created_at DESC
    ");
    $orders = $stmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:2rem;">
    <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
        DISPATCH <span style="color:var(--stark-cyan);">PIPELINE (<?= count($orders) ?>)</span>
    </h2>
</div>

<div class="admin-table-container">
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
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:3rem; color:var(--stark-text-muted);">
                        No orders recorded in database. Place a test checkout order from the store.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                    <tr>
                        <td>
                            <strong style="color:var(--stark-cyan); font-size:1rem;"><?= e($ord['order_number']) ?></strong>
                        </td>
                        <td>
                            <strong style="color:#ffffff;"><?= e($ord['customer_name']) ?></strong><br>
                            <span style="font-size:0.78rem; color:var(--stark-text-muted);"><?= e($ord['customer_email']) ?></span><br>
                            <span style="font-size:0.75rem; color:var(--stark-text-muted);"><?= e($ord['customer_phone']) ?></span>
                        </td>
                        <td style="font-size:0.8rem; color:var(--stark-text-muted);">
                            <?= date('M d, Y', strtotime($ord['created_at'])) ?><br>
                            <span style="font-size:0.72rem;"><?= date('H:i', strtotime($ord['created_at'])) ?></span>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= (int)$ord['item_count'] ?> Units</span>
                        </td>
                        <td>
                            <strong style="color:var(--stark-lime); font-size:1.1rem;"><?= format_price($ord['total_amount']) ?></strong>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= strtoupper(e($ord['payment_method'])) ?></span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= e($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span>
                        </td>
                        <td>
                            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                                <a href="<?= BASE_URL ?>/admin/order-view.php?id=<?= $ord['id'] ?>" class="btn-action" style="color:var(--stark-lime); border-color:var(--stark-lime);">
                                    VIEW MANIFEST
                                </a>
                                <form method="POST" action="<?= BASE_URL ?>/admin/orders.php" style="display:inline-block;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="update_order_status" value="1">
                                    <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                    <select name="order_status" class="form-control" style="padding:0.35rem 0.5rem !important; font-size:0.75rem !important; width:auto; display:inline-block;" onchange="this.form.submit()">
                                        <option value="PROCESSING" <?= $ord['order_status'] === 'PROCESSING' ? 'selected' : '' ?>>PROCESSING</option>
                                        <option value="CONFIRMED" <?= $ord['order_status'] === 'CONFIRMED' ? 'selected' : '' ?>>CONFIRMED</option>
                                        <option value="SHIPPED" <?= $ord['order_status'] === 'SHIPPED' ? 'selected' : '' ?>>SHIPPED</option>
                                        <option value="DELIVERED" <?= $ord['order_status'] === 'DELIVERED' ? 'selected' : '' ?>>DELIVERED</option>
                                        <option value="CANCELLED" <?= $ord['order_status'] === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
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

<?php require_once __DIR__ . '/footer.php'; ?>
