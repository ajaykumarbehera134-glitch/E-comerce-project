<?php
/**
 * STARK TECHNOLOGIES — User Dashboard: MY STARK
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');

$db = Database::getConnection();
$user = current_user();

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!empty($name)) {
            $upStmt = $db->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $upStmt->execute([$name, $phone, $user['id']]);
            $_SESSION['user_name'] = $name;
            set_flash('success', 'Profile telemetry updated successfully.');
            header('Location: ' . BASE_URL . '/account.php');
            exit;
        }
    }
}

// Fetch User Orders
$orders = [];
if ($db) {
    $ordStmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? OR customer_email = ? ORDER BY created_at DESC");
    $ordStmt->execute([$user['id'], $user['email']]);
    $orders = $ordStmt->fetchAll();
}

// Fetch User Wishlist Products
$wishlistProducts = [];
if ($db) {
    $wishStmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $wishStmt->execute([$user['id']]);
    $wishlistProducts = $wishStmt->fetchAll();
}

$pageTitle = 'MY STARK // DASHBOARD — STARK TECHNOLOGIES';
$pageDesc = 'Manage your STARK ecosystem identity, order history, addresses, and saved gear configurations.';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <!-- Dashboard Top Bar -->
    <div style="background:#0c0d15; border:3px solid var(--border-strong); box-shadow:8px 8px 0px #000; padding:2rem 2.5rem; margin-bottom:3.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.5rem;">
        <div>
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:0.4rem;">
                <span class="stark-badge badge-lime">USER DASHBOARD</span>
                <?php if (is_admin()): ?>
                    <span class="stark-badge badge-pink">ADMIN CLEARANCE</span>
                <?php endif; ?>
            </div>
            <h1 style="font-family:var(--font-display); font-size:2.4rem; font-weight:900; line-height:1; text-transform:uppercase;">
                MY STARK // <?= e($user['name']) ?>
            </h1>
            <p style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-muted); margin-top:0.3rem;">
                IDENTITY: <?= e($user['email']) ?> // STATUS: ACTIVE
            </p>
        </div>

        <div style="display:flex; gap:1rem; flex-wrap:wrap;">
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>/admin/index.php" class="btn-stark btn-stark-cyan">
                    ⚡ ADMIN TERMINAL →
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/logout.php" class="btn-stark btn-stark-outline" style="border-color:var(--hot-pink); color:var(--hot-pink);">
                LOG OUT ✕
            </a>
        </div>
    </div>

    <!-- Dashboard Content Layout -->
    <div style="display:grid; grid-template-columns: 1fr 2fr; gap:3rem; align-items:start;">
        <!-- Left: Profile & Addresses -->
        <div style="display:flex; flex-direction:column; gap:2.5rem;">
            
            <!-- Profile Settings -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                <h3 style="font-family:var(--font-display); font-size:1.2rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem; color:var(--neon-lime);">
                    PROFILE PARAMETERS
                </h3>

                <form method="POST" action="<?= BASE_URL ?>/account.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="update_profile" value="1">

                    <div class="form-group">
                        <label class="form-label">FULL NAME</label>
                        <input type="text" name="name" required value="<?= e($user['name']) ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label class="form-label">EMAIL ADDRESS (LOCKED)</label>
                        <input type="email" value="<?= e($user['email']) ?>" disabled class="form-control" style="opacity:0.6;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">CONTACT PHONE</label>
                        <input type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" class="form-control" placeholder="+91 XXXXX XXXXX">
                    </div>

                    <button type="submit" class="btn-stark btn-stark-sm" style="width:100%;">
                        SAVE PROFILE
                    </button>
                </form>
            </div>

            <!-- Quick Saved Setups Preset Card -->
            <div style="background:#000; border:2px solid var(--cyber-cyan); padding:1.8rem;">
                <span class="stark-badge badge-cyan" style="margin-bottom:0.8rem;">SAVED SETUPS</span>
                <h4 style="font-family:var(--font-display); font-size:1.1rem; font-weight:800;">STUDY//MODE BUNDLE</h4>
                <p style="font-size:0.85rem; color:var(--text-muted); margin:0.5rem 0 1rem;">Luma Desk Lamp + Breeze Circulator + Air Fan (15% Bundle Discount).</p>
                <a href="<?= BASE_URL ?>/setup-builder.php" class="btn-stark btn-stark-sm" style="width:100%;">
                    RELOAD IN BUILDER →
                </a>
            </div>

        </div>

        <!-- Right: Order History & Wishlist Tabs -->
        <div style="display:flex; flex-direction:column; gap:3rem;">
            
            <!-- Order History -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                    <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:900; text-transform:uppercase; color:var(--cyber-cyan);">
                        ORDER HISTORY (<?= count($orders) ?>)
                    </h3>
                </div>

                <?php if (empty($orders)): ?>
                    <p style="color:var(--text-muted); font-family:var(--font-mono); font-size:0.9rem;">
                        No orders recorded yet. <a href="<?= BASE_URL ?>/shop.php" style="color:var(--neon-lime);">Explore the appliance catalog →</a>
                    </p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:1.2rem;">
                        <?php foreach ($orders as $ord): ?>
                            <div style="background:#090a10; border:1px solid var(--border-strong); padding:1.5rem;">
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:0.8rem;">
                                    <div>
                                        <span class="stark-badge badge-dark"><?= e($ord['order_number']) ?></span>
                                        <span class="status-badge status-<?= e($ord['order_status']) ?>" style="margin-left:0.5rem;"><?= e($ord['order_status']) ?></span>
                                    </div>
                                    <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--text-dim);">
                                        <?= date('M d, Y · H:i', strtotime($ord['created_at'])) ?>
                                    </div>
                                </div>

                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; border-top:1px dashed var(--border-subtle); padding-top:0.8rem;">
                                    <div style="font-family:var(--font-mono); font-size:0.9rem;">
                                        TOTAL: <strong style="color:var(--neon-lime); font-size:1.1rem;"><?= format_price($ord['total_amount']) ?></strong>
                                        <span style="color:var(--text-dim); margin-left:0.5rem;">(<?= strtoupper(e($ord['payment_method'])) ?>)</span>
                                    </div>
                                    <a href="<?= BASE_URL ?>/order-success.php?order=<?= urlencode($ord['order_number']) ?>" class="btn-action">
                                        TRACK / INVOICE →
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Wishlist Section -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem; box-shadow:6px 6px 0px #000;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                    <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:900; text-transform:uppercase; color:var(--hot-pink);">
                        SAVED HARDWARE (<?= count($wishlistProducts) ?>)
                    </h3>
                </div>

                <?php if (empty($wishlistProducts)): ?>
                    <p style="color:var(--text-muted); font-family:var(--font-mono); font-size:0.9rem;">
                        Your wishlist is empty. Tap the ♡ icon on any product to save it here.
                    </p>
                <?php else: ?>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:1.5rem;">
                        <?php foreach ($wishlistProducts as $wp): ?>
                            <div style="background:#000; border:1px solid var(--border-strong); padding:1rem; display:flex; flex-direction:column;">
                                <img src="<?= BASE_URL ?>/<?= ltrim($wp['image'], '/') ?>" alt="<?= e($wp['name']) ?>" style="height:120px; object-fit:contain; margin-bottom:0.8rem;">
                                <h4 style="font-family:var(--font-display); font-size:1rem; font-weight:800;"><?= e($wp['name']) ?></h4>
                                <div style="font-family:var(--font-mono); color:var(--neon-lime); font-size:0.95rem; font-weight:bold; margin:0.3rem 0 0.8rem;">
                                    <?= format_price($wp['discount_price'] ?? $wp['price']) ?>
                                </div>
                                <button type="button" class="btn-stark btn-stark-sm btn-add-to-cart" data-product-id="<?= $wp['id'] ?>" style="margin-top:auto;">
                                    ADD TO CART +
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
