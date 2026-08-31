<?php
/**
 * STARK TECHNOLOGIES — Admin Products List
 * Columns: IMAGE, PRODUCT, CATEGORY, PRICE, STOCK, RATING, STATUS, ACTIONS
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();

// Handle Secure Deletion (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['product_id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', "Appliance #{$id} safely decommissioned from catalog.");
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }
    } else {
        set_flash('error', 'Security token mismatch. Deletion rejected.');
    }
}

// Handle Fast Stock Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_stock'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['product_id'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        if ($id > 0) {
            $up = $db->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $up->execute([$stock, $id]);
            set_flash('success', "Stock inventory updated for appliance #{$id}.");
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }
    }
}

// Fetch all products
$products = [];
if ($db) {
    $stmt = $db->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY p.id ASC
    ");
    $products = $stmt->fetchAll();
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:2rem;">
    <div>
        <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
            APPLIANCE <span style="color:var(--stark-lime);">FLEET (<?= count($products) ?>)</span>
        </h2>
    </div>
    <a href="<?= BASE_URL ?>/admin/product-add.php" class="btn-stark">
        + ADD PRODUCT
    </a>
</div>

<div class="admin-table-container">
    <table class="stark-table">
        <thead>
            <tr>
                <th>IMAGE</th>
                <th>PRODUCT</th>
                <th>CATEGORY</th>
                <th>PRICE</th>
                <th>STOCK</th>
                <th>RATING</th>
                <th>STATUS</th>
                <th>ACTIONS</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:3rem; color:var(--stark-text-muted);">
                        No appliances registered in fleet. Click "+ ADD PRODUCT" to create your first item.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td style="width:70px;">
                            <img src="<?= BASE_URL ?>/<?= ltrim($p['image'], '/') ?>" alt="<?= e($p['name']) ?>" style="width:52px; height:52px; background:#000000; padding:4px; border:2px solid var(--stark-border); object-fit:contain;">
                        </td>
                        <td>
                            <strong style="color:#ffffff; font-size:1rem; display:block;"><?= e($p['name']) ?></strong>
                            <span style="font-size:0.75rem; color:var(--stark-text-muted); font-family:Arial, sans-serif;"><?= e($p['sku']) ?></span>
                        </td>
                        <td>
                            <span class="stark-badge badge-dark"><?= e($p['category_name']) ?></span>
                        </td>
                        <td>
                            <strong style="color:var(--stark-lime); font-size:1.05rem;">
                                <?= format_price($p['discount_price'] ?? $p['price']) ?>
                            </strong>
                            <?php if (!empty($p['discount_price'])): ?>
                                <span style="font-size:0.75rem; color:var(--stark-text-muted); text-decoration:line-through; display:block;">
                                    <?= format_price($p['price']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="<?= BASE_URL ?>/admin/products.php" style="display:flex; align-items:center; gap:0.4rem;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="quick_stock" value="1">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="number" name="stock" value="<?= $p['stock'] ?>" class="form-control" style="width:70px; padding:0.3rem 0.5rem !important; text-align:center; font-size:0.85rem !important;">
                                <button type="submit" class="btn-action" style="padding:0.3rem 0.5rem; font-size:0.7rem;">SET</button>
                            </form>
                        </td>
                        <td>
                            <span style="color:var(--stark-yellow); font-weight:bold;">★ <?= number_format((float)$p['rating'], 1) ?></span>
                            <span style="font-size:0.75rem; color:var(--stark-text-muted);">(<?= $p['review_count'] ?>)</span>
                        </td>
                        <td>
                            <?php if ($p['stock'] <= 0): ?>
                                <span class="stark-badge badge-pink">OUT OF STOCK</span>
                            <?php elseif ($p['stock'] < 15): ?>
                                <span class="stark-badge badge-yellow">LOW STOCK</span>
                            <?php else: ?>
                                <span class="stark-badge badge-lime">ACTIVE</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:0.5rem;">
                                <a href="<?= BASE_URL ?>/admin/product-edit.php?id=<?= $p['id'] ?>" class="btn-action" style="color:var(--stark-cyan); border-color:var(--stark-cyan);">
                                    EDIT
                                </a>
                                <form method="POST" action="<?= BASE_URL ?>/admin/products.php" onsubmit="return confirm('Are you sure you want to delete appliance: <?= e(addslashes($p['name'])) ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_product" value="1">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-action btn-action-danger">
                                        DELETE
                                    </button>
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
