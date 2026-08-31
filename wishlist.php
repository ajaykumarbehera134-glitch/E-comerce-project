<?php
/**
 * STARK TECHNOLOGIES — Wishlist Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'SAVED HARDWARE // WISHLIST — STARK TECHNOLOGIES';
$pageDesc = 'Your saved appliances and custom hardware wishlists.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();
$wishlistProducts = [];

if ($db) {
    if (!empty($_SESSION['user_id'])) {
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            JOIN categories c ON p.category_id = c.id
            WHERE w.user_id = ?
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $wishlistProducts = $stmt->fetchAll();
    } elseif (!empty($_SESSION['guest_wishlist'])) {
        $inClause = implode(',', array_fill(0, count($_SESSION['guest_wishlist']), '?'));
        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.id IN ($inClause)
        ");
        $stmt->execute($_SESSION['guest_wishlist']);
        $wishlistProducts = $stmt->fetchAll();
    }
}
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:2.5rem; border-bottom:3px solid var(--border-subtle); padding-bottom:1.5rem;">
        <div>
            <span class="stark-badge badge-pink">SAVED HARDWARE</span>
            <h1 style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                YOUR <span style="color:var(--hot-pink);">WISHLIST</span>
            </h1>
        </div>
        <a href="<?= BASE_URL ?>/shop.php" style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted);">
            ← EXPLORE MORE GEAR
        </a>
    </div>

    <?php if (empty($wishlistProducts)): ?>
        <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:5rem 2rem; text-align:center;">
            <div style="font-size:3.5rem; margin-bottom:1rem; color:var(--hot-pink);">♡</div>
            <h2 style="font-family:var(--font-display); font-size:2rem; margin-bottom:0.5rem;">YOUR WISHLIST IS EMPTY</h2>
            <p style="color:var(--text-muted); font-size:1rem; max-width:480px; margin:0 auto 2rem;">
                Tap the heart icon on any appliance in the catalog to pin it here for later.
            </p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn-stark">EXPLORE FLEET →</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($wishlistProducts as $p): ?>
                <?= render_product_card($p) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
