<?php
/**
 * STARK TECHNOLOGIES — Shop & Advanced Filter Catalog
 */

$pageTitle = 'SHOP APPLIANCES // STARK TECHNOLOGIES';
$pageDesc = 'Explore the complete fleet of STARK//HOME high-efficiency appliances and smart living hardware.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();

// Query Parameters
$categorySlug = trim($_GET['category'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 10000;
$minEnergy = isset($_GET['energy']) ? (int)$_GET['energy'] : 0;
$minRating = isset($_GET['rating']) ? (float)$_GET['rating'] : 0;
$discountOnly = !empty($_GET['discount']);
$inStockOnly = !empty($_GET['stock']);
$sort = $_GET['sort'] ?? 'featured';

// Fetch Categories
$categories = [];
if ($db) {
    $catStmt = $db->query("SELECT * FROM categories ORDER BY sort_order ASC");
    $categories = $catStmt->fetchAll();
}

// Build Filter Query
$products = [];
$totalProducts = 0;

if ($db) {
    $whereConditions = ["1=1"];
    $params = [];

    if (!empty($categorySlug)) {
        $whereConditions[] = "c.slug = ?";
        $params[] = $categorySlug;
    }

    if (!empty($searchQuery)) {
        $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.short_desc LIKE ? OR p.features LIKE ?)";
        $wildcard = '%' . $searchQuery . '%';
        $params = array_merge($params, [$wildcard, $wildcard, $wildcard, $wildcard]);
    }

    if ($minPrice > 0) {
        $whereConditions[] = "COALESCE(p.discount_price, p.price) >= ?";
        $params[] = $minPrice;
    }

    if ($maxPrice < 10000) {
        $whereConditions[] = "COALESCE(p.discount_price, p.price) <= ?";
        $params[] = $maxPrice;
    }

    if ($minEnergy > 0) {
        $whereConditions[] = "p.energy_score >= ?";
        $params[] = $minEnergy;
    }

    if ($minRating > 0) {
        $whereConditions[] = "p.rating >= ?";
        $params[] = $minRating;
    }

    if ($discountOnly) {
        $whereConditions[] = "p.discount_price IS NOT NULL AND p.discount_price < p.price";
    }

    if ($inStockOnly) {
        $whereConditions[] = "p.stock > 0";
    }

    // Sorting
    $orderBy = match ($sort) {
        'newest' => "p.created_at DESC",
        'price_low' => "COALESCE(p.discount_price, p.price) ASC",
        'price_high' => "COALESCE(p.discount_price, p.price) DESC",
        'rating' => "p.rating DESC",
        'energy_high' => "p.energy_score DESC",
        default => "p.is_featured DESC, p.rating DESC"
    };

    $whereClause = implode(" AND ", $whereConditions);
    $sql = "
        SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE $whereClause
        ORDER BY $orderBy
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    $totalProducts = count($products);
}
?>

<div style="max-width:1440px; margin:2rem auto 4rem; padding:0 1.5rem;">
    <!-- Catalog Header -->
    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1.5rem; border-bottom:3px solid var(--border-subtle); padding-bottom:1.5rem; margin-bottom:2.5rem;">
        <div>
            <span class="stark-badge badge-lime">STARK//HOME FLEET</span>
            <h1 style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                APPLIANCE <span style="color:var(--cyber-cyan);">CATALOG</span>
            </h1>
            <p style="color:var(--text-muted); font-size:0.95rem;">
                Showing <strong><?= $totalProducts ?></strong> high-efficiency appliances engineered for modern spaces.
            </p>
        </div>

        <!-- Sorting Form -->
        <form method="GET" style="display:flex; align-items:center; gap:0.6rem;">
            <?php foreach ($_GET as $k => $v): if ($k !== 'sort'): ?>
                <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
            <?php endif; endforeach; ?>
            <label style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-muted);">SORT BY:</label>
            <select name="sort" onchange="this.form.submit()" class="form-control" style="width:auto; padding:0.5rem 1rem; font-weight:bold;">
                <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>FEATURED // POPULAR</option>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>NEWEST DROPS</option>
                <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>PRICE: LOW → HIGH</option>
                <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>PRICE: HIGH → LOW</option>
                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>TOP RATED (5★)</option>
                <option value="energy_high" <?= $sort === 'energy_high' ? 'selected' : '' ?>>ENERGY SCORE (HIGH)</option>
            </select>
        </form>
    </div>

    <!-- Catalog Main Layout: Sidebar Filters + Product Grid -->
    <div style="display:grid; grid-template-columns: 280px 1fr; gap:2.5rem; align-items:start;">
        <!-- Left Column: Filters Sidebar -->
        <aside style="background:var(--bg-card); border:3px solid var(--border-strong); box-shadow:6px 6px 0px #000; padding:1.8rem; position:sticky; top:100px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:2px solid var(--border-subtle); padding-bottom:0.8rem;">
                <h3 style="font-family:var(--font-display); font-size:1.1rem; font-weight:900; text-transform:uppercase;">FILTERS</h3>
                <a href="<?= BASE_URL ?>/shop.php" style="font-family:var(--font-mono); font-size:0.75rem; color:var(--hot-pink);">RESET ✕</a>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/shop.php">
                <?php if (!empty($sort)): ?>
                    <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <?php endif; ?>

                <!-- 1. Categories Filter -->
                <div style="margin-bottom:1.5rem;">
                    <label class="form-label">CATEGORY</label>
                    <div style="display:flex; flex-direction:column; gap:0.4rem;">
                        <label style="font-family:var(--font-mono); font-size:0.85rem; display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                            <input type="radio" name="category" value="" <?= empty($categorySlug) ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span>ALL SECTORS</span>
                        </label>
                        <?php foreach ($categories as $cat): ?>
                            <label style="font-family:var(--font-mono); font-size:0.85rem; display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                <input type="radio" name="category" value="<?= e($cat['slug']) ?>" <?= $categorySlug === $cat['slug'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                <span><?= e($cat['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 2. Energy Score Filter -->
                <div style="margin-bottom:1.5rem;">
                    <label class="form-label">MIN ENERGY SCORE</label>
                    <select name="energy" onchange="this.form.submit()" class="form-control">
                        <option value="0" <?= $minEnergy == 0 ? 'selected' : '' ?>>ALL EFFICIENCIES</option>
                        <option value="80" <?= $minEnergy == 80 ? 'selected' : '' ?>>⚡ 80+ SCORE (HIGH)</option>
                        <option value="90" <?= $minEnergy == 90 ? 'selected' : '' ?>>⚡ 90+ SCORE (ULTRA)</option>
                        <option value="95" <?= $minEnergy == 95 ? 'selected' : '' ?>>⚡ 95+ SCORE (SUPREME)</option>
                    </select>
                </div>

                <!-- 3. Rating Filter -->
                <div style="margin-bottom:1.5rem;">
                    <label class="form-label">MINIMUM RATING</label>
                    <select name="rating" onchange="this.form.submit()" class="form-control">
                        <option value="0" <?= $minRating == 0 ? 'selected' : '' ?>>ANY RATING</option>
                        <option value="4.5" <?= $minRating == 4.5 ? 'selected' : '' ?>>★ 4.5+ STARS</option>
                        <option value="4.8" <?= $minRating == 4.8 ? 'selected' : '' ?>>★ 4.8+ STARS</option>
                        <option value="4.9" <?= $minRating == 4.9 ? 'selected' : '' ?>>★ 4.9+ STARS</option>
                    </select>
                </div>

                <!-- 4. Quick Checkboxes -->
                <div style="display:flex; flex-direction:column; gap:0.6rem; margin-bottom:1.5rem;">
                    <label style="font-family:var(--font-mono); font-size:0.8rem; display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                        <input type="checkbox" name="discount" value="1" <?= $discountOnly ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span style="color:var(--neon-lime);">ON SALE / DISCOUNTED</span>
                    </label>
                    <label style="font-family:var(--font-mono); font-size:0.8rem; display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                        <input type="checkbox" name="stock" value="1" <?= $inStockOnly ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span>IN STOCK ONLY</span>
                    </label>
                </div>

                <button type="submit" class="btn-stark btn-stark-sm" style="width:100%;">
                    APPLY FILTERS
                </button>
            </form>
        </aside>

        <!-- Right Column: Products Grid -->
        <main>
            <?php if (empty($products)): ?>
                <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:4rem 2rem; text-align:center;">
                    <div style="font-size:3rem; margin-bottom:1rem;">⚡</div>
                    <h3 style="font-family:var(--font-display); font-size:1.8rem; margin-bottom:0.5rem;">NO APPLIANCES FOUND</h3>
                    <p style="color:var(--text-muted); margin-bottom:1.5rem;">No products match your active filter criteria. Try adjusting or clearing your filters.</p>
                    <a href="<?= BASE_URL ?>/shop.php" class="btn-stark btn-stark-cyan">RESET ALL FILTERS</a>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $p): ?>
                        <?= render_product_card($p) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
