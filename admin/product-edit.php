<?php
/**
 * STARK TECHNOLOGIES — Admin Edit Product
 * Form: High Contrast, White Inputs -> Black Text, Server-side validated
 */

require_once __DIR__ . '/header.php';

$db = Database::getConnection();
$error = null;
$productId = (int)($_GET['id'] ?? 0);

if (!$db || $productId <= 0) {
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Fetch single product for editing
$stmt = $db->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', "Appliance #{$productId} not found in fleet.");
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Fetch categories for select dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY sort_order ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please reload and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        }
        $sku = trim($_POST['sku'] ?? $product['sku']);
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $tagline = trim($_POST['tagline'] ?? '');
        $shortDesc = trim($_POST['short_desc'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
        $stock = (int)($_POST['stock'] ?? 10);
        $power = (int)($_POST['power_consumption'] ?? 15);
        $energyScore = (int)($_POST['energy_score'] ?? 85);
        $features = trim($_POST['features'] ?? '');
        $vibes = trim($_POST['vibes'] ?? 'GAMER,STUDY MODE');
        $image = trim($_POST['image'] ?? $product['image']);
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $isDrop = !empty($_POST['is_drop']) ? 1 : 0;
        $badgeText = trim($_POST['badge_text'] ?? 'NEW DROP');
        $badgeColor = trim($_POST['badge_color'] ?? 'lime');

        if (empty($name)) {
            $error = 'Product name cannot be empty.';
        } elseif ($price <= 0) {
            $error = 'Price must be a positive number.';
        } else {
            try {
                $upStmt = $db->prepare("
                    UPDATE products SET 
                    name = ?, slug = ?, sku = ?, category_id = ?, tagline = ?, 
                    short_desc = ?, description = ?, price = ?, discount_price = ?, 
                    stock = ?, power_consumption = ?, energy_score = ?, 
                    features = ?, vibes = ?, image = ?, is_featured = ?, is_drop = ?, 
                    badge_text = ?, badge_color = ?
                    WHERE id = ?
                ");
                $upStmt->execute([
                    $name, $slug, $sku, $categoryId, $tagline,
                    $shortDesc, $description, $price, $discountPrice,
                    $stock, $power, $energyScore,
                    $features, $vibes, $image, $isFeatured, $isDrop,
                    $badgeText, $badgeColor,
                    $productId
                ]);

                set_flash('success', "Appliance '{$name}' specifications updated successfully.");
                header('Location: ' . BASE_URL . '/admin/products.php');
                exit;
            } catch (Exception $e) {
                $error = 'Failed to update appliance: ' . $e->getMessage();
            }
        }
    }
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
    <h2 style="font-family:'Orbitron', Arial, sans-serif; font-size:2rem; font-weight:900; text-transform:uppercase; color:#ffffff;">
        MODIFY <span style="color:var(--stark-cyan);"><?= e($product['name']) ?></span>
    </h2>
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn-stark btn-stark-outline">
        ← BACK TO FLEET LIST
    </a>
</div>

<?php if ($error): ?>
    <div class="stark-alert stark-alert-error" style="margin-bottom:2rem;">
        <span class="alert-badge">ERROR</span>
        <span class="alert-msg"><?= e($error) ?></span>
    </div>
<?php endif; ?>

<div class="admin-form-card">
    <form method="POST" action="<?= BASE_URL ?>/admin/product-edit.php?id=<?= $productId ?>">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="prod-name">PRODUCT NAME *</label>
                <input type="text" name="name" id="prod-name" required class="form-control" value="<?= e($product['name']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-slug">SLUG (URL KEY)</label>
                <input type="text" name="slug" id="prod-slug" class="form-control" value="<?= e($product['slug']) ?>">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label class="form-label" for="prod-category">CATEGORY SECTOR *</label>
                <select name="category_id" id="prod-category" required class="form-control">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-sku">SKU IDENTIFIER</label>
                <input type="text" name="sku" id="prod-sku" required class="form-control" value="<?= e($product['sku']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-tagline">BRAND TAGLINE</label>
                <input type="text" name="tagline" id="prod-tagline" class="form-control" value="<?= e($product['tagline'] ?? '') ?>">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label class="form-label" for="prod-price">RETAIL PRICE (₹) *</label>
                <input type="number" step="0.01" name="price" id="prod-price" required class="form-control" value="<?= $product['price'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-discount">DISCOUNT PRICE (₹)</label>
                <input type="number" step="0.01" name="discount_price" id="prod-discount" class="form-control" value="<?= $product['discount_price'] ?? '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-stock">STOCK INVENTORY *</label>
                <input type="number" name="stock" id="prod-stock" required class="form-control" value="<?= $product['stock'] ?>">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label class="form-label" for="prod-power">POWER CONSUMPTION (WATTS) *</label>
                <input type="number" name="power_consumption" id="prod-power" required class="form-control" value="<?= $product['power_consumption'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-energy">ENERGY SCORE (0-100) *</label>
                <input type="number" min="1" max="100" name="energy_score" id="prod-energy" required class="form-control" value="<?= $product['energy_score'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-image">PRODUCT IMAGE PATH *</label>
                <input type="text" name="image" id="prod-image" required class="form-control" value="<?= e($product['image']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="prod-short-desc">SHORT CARD DESCRIPTION *</label>
            <input type="text" name="short_desc" id="prod-short-desc" required class="form-control" value="<?= e($product['short_desc']) ?>">
        </div>

        <div class="form-group">
            <label class="form-label" for="prod-desc">FULL PRODUCT DESCRIPTION *</label>
            <textarea name="description" id="prod-desc" required class="form-control"><?= e($product['description']) ?></textarea>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="prod-features">FEATURES (NEWLINE SEPARATED)</label>
                <textarea name="features" id="prod-features" class="form-control" style="min-height:90px;"><?= e($product['features'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="prod-vibes">VIBES (COMMA SEPARATED)</label>
                <input type="text" name="vibes" id="prod-vibes" class="form-control" value="<?= e($product['vibes'] ?? '') ?>">
                <div style="margin-top:1.5rem;">
                    <label class="form-label" for="prod-badge">BADGE LABEL & COLOR</label>
                    <div style="display:flex; gap:0.5rem;">
                        <input type="text" name="badge_text" id="prod-badge" class="form-control" style="flex:1;" value="<?= e($product['badge_text'] ?? 'NEW DROP') ?>">
                        <select name="badge_color" class="form-control" style="width:140px;">
                            <option value="lime" <?= ($product['badge_color'] ?? '') === 'lime' ? 'selected' : '' ?>>Lime</option>
                            <option value="cyan" <?= ($product['badge_color'] ?? '') === 'cyan' ? 'selected' : '' ?>>Cyan</option>
                            <option value="pink" <?= ($product['badge_color'] ?? '') === 'pink' ? 'selected' : '' ?>>Pink</option>
                            <option value="yellow" <?= ($product['badge_color'] ?? '') === 'yellow' ? 'selected' : '' ?>>Yellow</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:2.5rem; margin:1.5rem 0 2rem; flex-wrap:wrap;">
            <label style="color:#ffffff; font-family:Arial, sans-serif; font-size:0.95rem; font-weight:700; display:flex; align-items:center; gap:0.6rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?> style="width:20px; height:20px; margin:0;">
                FEATURED ON HOMEPAGE
            </label>
            <label style="color:#ffffff; font-family:Arial, sans-serif; font-size:0.95rem; font-weight:700; display:flex; align-items:center; gap:0.6rem; cursor:pointer;">
                <input type="checkbox" name="is_drop" value="1" <?= !empty($product['is_drop']) ? 'checked' : '' ?> style="width:20px; height:20px; margin:0;">
                INCLUDE IN FLASH DROPS
            </label>
        </div>

        <button type="submit" class="btn-stark" style="width:100%; font-size:1.2rem; padding:1.1rem;">
            COMMIT SPECIFICATION UPDATES ⚡
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
