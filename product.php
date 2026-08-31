<?php
/**
 * STARK TECHNOLOGIES — Product Detail Experience
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$slug = trim($_GET['slug'] ?? '');
$db = Database::getConnection();

if (!$db || empty($slug)) {
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

// Fetch Product Details
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.slug = ? OR p.id = ?
    LIMIT 1
");
$stmt->execute([$slug, (int)$slug]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: ' . BASE_URL . '/shop.php');
    exit;
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Security token mismatch. Please try again.');
    } else {
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $title = trim($_POST['title'] ?? '');
        $comment = trim($_POST['comment'] ?? '');
        $userName = trim($_POST['user_name'] ?? (current_user()['name'] ?? 'Verified Customer'));
        $userId = $_SESSION['user_id'] ?? null;

        if (empty($title) || empty($comment)) {
            set_flash('error', 'Please provide both review headline and comments.');
        } else {
            $revStmt = $db->prepare("
                INSERT INTO reviews (product_id, user_id, user_name, rating, title, comment, status)
                VALUES (?, ?, ?, ?, ?, ?, 'approved')
            ");
            $revStmt->execute([$product['id'], $userId, $userName, $rating, $title, $comment]);

            // Recalculate average rating & review count
            $avgStmt = $db->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM reviews WHERE product_id = ? AND status = 'approved'");
            $avgStmt->execute([$product['id']]);
            $stats = $avgStmt->fetch();
            
            $upProd = $db->prepare("UPDATE products SET rating = ?, review_count = ? WHERE id = ?");
            $upProd->execute([round((float)$stats['avg_r'], 2), (int)$stats['cnt'], $product['id']]);

            set_flash('success', 'Review verified and published to neural ledger!');
            header("Location: " . BASE_URL . "/product.php?slug=" . urlencode($product['slug']) . "#reviews");
            exit;
        }
    }
}

// Fetch Reviews
$revStmt = $db->prepare("SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC");
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();

// Fetch Related Products in same category
$relStmt = $db->prepare("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ?
    LIMIT 3
");
$relStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relStmt->fetchAll();

$pageTitle = $product['name'] . ' — ' . ($product['tagline'] ?? APP_NAME);
$pageDesc = $product['short_desc'];

require_once __DIR__ . '/includes/header.php';

$price = (float)$product['price'];
$discountPrice = !empty($product['discount_price']) ? (float)$product['discount_price'] : null;
$hasDiscount = $discountPrice !== null && $discountPrice < $price;
$currentPrice = $hasDiscount ? $discountPrice : $price;
$savings = $hasDiscount ? ($price - $discountPrice) : 0;
$discountPercent = $hasDiscount ? calculate_discount_percent($price, $discountPrice) : 0;

$specs = json_decode($product['specs'] ?? '{}', true) ?: [];
$featuresList = array_filter(array_map('trim', explode("\n", $product['features'] ?? '')));
$watts = (int)$product['power_consumption'];
$energyScore = (int)$product['energy_score'];
?>

<div style="max-width:1440px; margin:2.5rem auto 5rem; padding:0 1.5rem;">
    <!-- Breadcrumb -->
    <nav style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-dim); margin-bottom:2rem;">
        <a href="<?= BASE_URL ?>/index.php" style="color:var(--text-muted);">HOME</a>
        <span style="margin:0 0.5rem;">/</span>
        <a href="<?= BASE_URL ?>/shop.php?category=<?= e($product['category_slug']) ?>" style="color:var(--text-muted);"><?= e($product['category_name']) ?></a>
        <span style="margin:0 0.5rem;">/</span>
        <span style="color:var(--neon-lime);"><?= e($product['name']) ?></span>
    </nav>

    <!-- Product Top Stage (Image + Details) -->
    <div style="display:grid; grid-template-columns: 1fr 1.15fr; gap:3.5rem; align-items:start; margin-bottom:4.5rem;">
        <!-- Left: Product Media Gallery -->
        <div style="background:#090a10; border:3px solid var(--border-strong); box-shadow:8px 8px 0px #000; padding:3rem; position:relative; text-align:center;">
            <div style="position:absolute; top:20px; left:20px; display:flex; gap:0.5rem;">
                <span class="stark-badge badge-<?= e($product['badge_color'] ?? 'lime') ?>"><?= e($product['badge_text'] ?? 'NEW DROP') ?></span>
                <?= render_energy_badge($energyScore, $watts) ?>
            </div>
            
            <img src="<?= BASE_URL ?>/<?= ltrim($product['image'], '/') ?>" alt="<?= e($product['name']) ?>" style="max-height:420px; margin:2rem auto; filter:drop-shadow(0 20px 25px rgba(0,0,0,0.8));">

            <div style="display:flex; justify-content:center; gap:1rem; margin-top:2rem;">
                <div style="border:2px solid var(--neon-lime); padding:0.4rem; background:#000; width:64px; height:64px;">
                    <img src="<?= BASE_URL ?>/<?= ltrim($product['image'], '/') ?>" alt="Thumbnail 1" style="height:100%; object-fit:contain; margin:0 auto;">
                </div>
            </div>
        </div>

        <!-- Right: Purchasing Panel & Tech Data -->
        <div>
            <div style="font-family:var(--font-mono); font-size:0.85rem; color:var(--cyber-cyan); text-transform:uppercase; margin-bottom:0.4rem;">
                <?= e($product['category_name']) ?> // SKU: <?= e($product['sku']) ?>
            </div>
            <h1 style="font-family:var(--font-display); font-size:3.2rem; font-weight:900; line-height:1; text-transform:uppercase; margin-bottom:0.5rem;">
                <?= e($product['name']) ?>
            </h1>
            <?php if (!empty($product['tagline'])): ?>
                <div style="font-family:var(--font-mono); font-size:1.1rem; color:var(--neon-lime); font-weight:bold; letter-spacing:1px; margin-bottom:1.2rem;">
                    <?= e($product['tagline']) ?>
                </div>
            <?php endif; ?>

            <!-- Rating Stars -->
            <div style="margin-bottom:1.5rem;">
                <?= render_stars((float)$product['rating'], (int)$product['review_count']) ?>
            </div>

            <!-- Price Block -->
            <div style="background:#0e0f18; border:2px solid var(--border-strong); padding:1.5rem; margin-bottom:2rem; display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-family:var(--font-display); font-size:2.6rem; font-weight:900; color:var(--neon-lime); line-height:1;">
                        <?= format_price($currentPrice) ?>
                    </div>
                    <?php if ($hasDiscount): ?>
                        <div style="font-family:var(--font-mono); font-size:0.9rem; color:var(--text-dim); margin-top:4px;">
                            ORIGINAL: <span style="text-decoration:line-through;"><?= format_price($price) ?></span> 
                            <span style="color:var(--hot-pink); font-weight:bold; margin-left:0.5rem;">SAVE <?= format_price($savings) ?> (-<?= $discountPercent ?>%)</span>
                        </div>
                    <?php endif; ?>
                </div>
                <div style="text-align:right;">
                    <?php if ((int)$product['stock'] > 0): ?>
                        <span class="stark-badge badge-lime">IN STOCK (<?= $product['stock'] ?> UNITS)</span>
                    <?php else: ?>
                        <span class="stark-badge badge-pink">SOLD OUT</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Description -->
            <p style="color:var(--text-muted); font-size:1.05rem; line-height:1.6; margin-bottom:2rem;">
                <?= nl2br(e($product['description'])) ?>
            </p>

            <!-- Specs Grid Matrix Preview -->
            <div style="background:#000; border:2px solid var(--border-strong); padding:1.2rem; margin-bottom:2rem;">
                <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:0.8rem; font-family:var(--font-mono); font-size:0.85rem;">
                    <div><span style="color:var(--text-dim);">POWER:</span> <strong style="color:var(--neon-lime);"><?= $watts ?>W</strong></div>
                    <div><span style="color:var(--text-dim);">VOLTAGE:</span> <strong><?= e($product['voltage']) ?></strong></div>
                    <div><span style="color:var(--text-dim);">ENERGY SCORE:</span> <strong style="color:var(--cyber-cyan);"><?= $energyScore ?>/100</strong></div>
                    <div><span style="color:var(--text-dim);">WEIGHT:</span> <strong><?= e($product['weight']) ?></strong></div>
                </div>
            </div>

            <!-- Action Controls -->
            <?php if ((int)$product['stock'] > 0): ?>
                <div style="display:flex; gap:1rem; align-items:center; flex-wrap:wrap; margin-bottom:1.5rem;">
                    <!-- Quantity Input -->
                    <div class="qty-control" style="border:3px solid #000; height:52px; padding:0 0.5rem;">
                        <button type="button" class="qty-btn" onclick="let q=document.querySelector('.product-qty-input'); q.value=Math.max(1, parseInt(q.value)-1)">-</button>
                        <input type="number" class="product-qty-input" value="1" min="1" max="<?= $product['stock'] ?>" style="width:45px; background:transparent; border:none; text-align:center; font-family:var(--font-mono); font-weight:bold; font-size:1.1rem;" readonly>
                        <button type="button" class="qty-btn" onclick="let q=document.querySelector('.product-qty-input'); q.value=Math.min(<?= $product['stock'] ?>, parseInt(q.value)+1)">+</button>
                    </div>

                    <!-- Add to Cart Button -->
                    <button type="button" class="btn-stark btn-add-to-cart" data-product-id="<?= $product['id'] ?>" style="flex:1; height:52px;">
                        ADD TO SETUP +
                    </button>

                    <!-- Direct Buy Button -->
                    <button type="button" class="btn-stark btn-stark-cyan" style="flex:1; height:52px;" onclick="STARK.Cart.addItem(<?= $product['id'] ?>, parseInt(document.querySelector('.product-qty-input').value), this); setTimeout(() => window.location.href='<?= BASE_URL ?>/checkout.php', 300);">
                        BUY NOW ⚡
                    </button>

                    <!-- Wishlist Button -->
                    <button type="button" class="btn-action btn-wishlist-toggle" data-product-id="<?= $product['id'] ?>" style="height:52px; width:52px; font-size:1.4rem;" title="Add to Wishlist">
                        ♡
                    </button>
                </div>
            <?php else: ?>
                <button type="button" class="btn-stark btn-disabled" style="width:100%; height:52px;" disabled>
                    OUT OF STOCK // NEXT DROP COMING SOON
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- ==========================================================================
         INTERACTIVE ENERGY SCORE CALCULATOR (PRODUCT SPECIFIC)
         ========================================================================== -->
    <div style="margin-bottom:4.5rem;">
        <div class="energy-calc-card" data-watts="<?= $watts ?>">
            <div class="energy-calc-header">
                <div>
                    <span class="stark-badge badge-lime">TELEMETRY & USAGE ESTIMATOR</span>
                    <h3 style="font-family:var(--font-display); font-size:2rem; font-weight:900; margin-top:0.3rem;">
                        <?= e($product['name']) ?> // ENERGY SCORE: <?= $energyScore ?>/100
                    </h3>
                </div>
                <div class="energy-score-circle">
                    <span class="score-val"><?= $energyScore ?></span>
                    <span class="score-label">SCORE</span>
                </div>
            </div>

            <!-- Slider for hours -->
            <div class="slider-container">
                <div class="slider-label">
                    <span>ESTIMATED DAILY USAGE:</span>
                    <strong class="slider-hours-val">4 hrs/day</strong>
                </div>
                <input type="range" min="0.5" max="24" step="0.5" value="4" class="stark-slider energy-usage-slider" data-watts="<?= $watts ?>">
            </div>

            <!-- Metrics Matrix -->
            <div class="energy-metrics-grid">
                <div class="metric-box">
                    <div class="metric-val"><?= $watts ?>W</div>
                    <div class="metric-title">RATED WATTAGE</div>
                </div>
                <div class="metric-box">
                    <div class="metric-val metric-daily-kwh"><?= number_format(($watts * 4) / 1000, 3) ?> kWh</div>
                    <div class="metric-title">EST. DAILY CONSUMPTION</div>
                </div>
                <div class="metric-box">
                    <div class="metric-val metric-monthly-cost" style="color:var(--neon-lime);">₹<?= round((($watts * 4) / 1000) * 30 * DEFAULT_ELECTRICITY_TARIFF) ?></div>
                    <div class="metric-title">EST. MONTHLY COST (@ ₹8/kWh)</div>
                </div>
            </div>

            <div class="calc-disclaimer">
                ⚡ ESTIMATED USAGE: Calculation based on 30-day billing cycle. Actual electricity cost may vary by regional tariff.
            </div>
        </div>
    </div>

    <!-- ==========================================================================
         SPECIFICATIONS & FEATURES TABS
         ========================================================================== -->
    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:3rem; margin-bottom:4.5rem;">
        <!-- Features List -->
        <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem;">
            <h3 style="font-family:var(--font-display); font-size:1.4rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem; color:var(--neon-lime);">
                ENGINEERING HIGHLIGHTS
            </h3>
            <ul style="list-style:none; display:flex; flex-direction:column; gap:0.8rem;">
                <?php foreach ($featuresList as $feat): ?>
                    <li style="display:flex; align-items:flex-start; gap:0.8rem; font-size:0.95rem;">
                        <span style="color:var(--cyber-cyan); font-weight:bold;">⚡</span>
                        <span><?= e($feat) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Full Specs Table -->
        <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:2rem;">
            <h3 style="font-family:var(--font-display); font-size:1.4rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem; color:var(--cyber-cyan);">
                TECHNICAL SPECIFICATIONS
            </h3>
            <table class="stark-table">
                <tbody>
                    <?php foreach ($specs as $specKey => $specVal): ?>
                        <tr>
                            <td style="color:var(--text-muted); width:40%;"><?= e($specKey) ?></td>
                            <td style="color:var(--text-main); font-weight:bold;"><?= e($specVal) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================================================
         REVIEWS & VERIFIED FEEDBACK SECTION
         ========================================================================== -->
    <section id="reviews" style="background:#090a10; border:3px solid var(--border-strong); padding:2.5rem; margin-bottom:4.5rem;">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem; margin-bottom:2rem; border-bottom:2px solid var(--border-subtle); padding-bottom:1.5rem;">
            <div>
                <span class="stark-badge badge-lime">VERIFIED BUYER FEEDBACK</span>
                <h3 style="font-family:var(--font-display); font-size:2rem; font-weight:900; text-transform:uppercase; margin-top:0.3rem;">
                    CUSTOMER REVIEWS (<?= count($reviews) ?>)
                </h3>
            </div>
            <div>
                <?= render_stars((float)$product['rating'], count($reviews)) ?>
            </div>
        </div>

        <!-- Review Submission Form -->
        <div style="background:#000; border:2px solid var(--border-subtle); padding:1.5rem; margin-bottom:2.5rem;">
            <h4 style="font-family:var(--font-display); font-size:1.1rem; font-weight:800; text-transform:uppercase; margin-bottom:1rem; color:var(--cyber-cyan);">
                SUBMIT YOUR VERIFIED REVIEW
            </h4>
            <form method="POST" action="<?= BASE_URL ?>/product.php?slug=<?= urlencode($product['slug']) ?>#reviews">
                <?= csrf_field() ?>
                <input type="hidden" name="submit_review" value="1">

                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label">YOUR NAME</label>
                        <input type="text" name="user_name" required value="<?= e($user['name'] ?? '') ?>" class="form-control" placeholder="e.g. Alex Rivera">
                    </div>
                    <div class="form-group">
                        <label class="form-label">RATING (1-5 STARS)</label>
                        <select name="rating" class="form-control" style="font-weight:bold;">
                            <option value="5">★★★★★ (5 Stars - Exceptional)</option>
                            <option value="4">★★★★☆ (4 Stars - Solid)</option>
                            <option value="3">★★★☆☆ (3 Stars - Average)</option>
                            <option value="2">★★☆☆☆ (2 Stars - Needs Improvement)</option>
                            <option value="1">★☆☆☆☆ (1 Star - Poor)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">REVIEW HEADLINE</label>
                        <input type="text" name="title" required class="form-control" placeholder="e.g. Insane build quality!">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">DETAILED COMMENTS</label>
                    <textarea name="comment" required class="form-control" placeholder="Share your real-world experience with this appliance..."></textarea>
                </div>

                <button type="submit" class="btn-stark btn-stark-sm">
                    TRANSMIT REVIEW →
                </button>
            </form>
        </div>

        <!-- Reviews List -->
        <div style="display:flex; flex-direction:column; gap:1.2rem;">
            <?php if (empty($reviews)): ?>
                <p style="color:var(--text-muted); font-family:var(--font-mono);">No reviews yet. Be the first to verify this appliance!</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <div style="background:#0e0f18; border:1px solid var(--border-subtle); padding:1.5rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                            <div style="display:flex; align-items:center; gap:0.6rem;">
                                <strong style="font-family:var(--font-display); font-size:1.05rem;"><?= e($rev['title']) ?></strong>
                                <span style="color:var(--acid-yellow); font-size:0.9rem;">
                                    <?= str_repeat('★', (int)$rev['rating']) ?><?= str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                </span>
                            </div>
                            <span style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim);"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
                        </div>
                        <p style="color:var(--text-muted); font-size:0.95rem; line-height:1.5;"><?= nl2br(e($rev['comment'])) ?></p>
                        <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--neon-lime); margin-top:0.8rem;">
                            — <?= e($rev['user_name']) ?> // VERIFIED USER
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- ==========================================================================
         RELATED APPLIANCES
         ========================================================================== -->
    <?php if (!empty($relatedProducts)): ?>
        <div>
            <div class="section-header" style="text-align:left; margin-bottom:2rem;">
                <span class="section-badge">SECTOR COMPATIBILITY</span>
                <h3 class="section-title" style="font-size:2rem;">RELATED <span class="accent-lime">GEAR</span></h3>
            </div>
            <div class="products-grid">
                <?php foreach ($relatedProducts as $rel): ?>
                    <?= render_product_card($rel) ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
