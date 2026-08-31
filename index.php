<?php
/**
 * STARK TECHNOLOGIES — Master Homepage
 * Brand: STARK TECHNOLOGIES | Store: STARK//HOME | Tagline: POWER THE FUTURE.
 */

$pageTitle = 'STARK TECHNOLOGIES — POWER THE FUTURE.';
$pageDesc = 'Smart electric living for the generation that refuses boring. Explore high-efficiency designer appliances, smart home hardware, and power setups.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();

// Fetch featured products
$featuredProducts = [];
$dropProduct = null;
if ($db) {
    $stmt = $db->query("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.is_featured = 1
        ORDER BY p.rating DESC
        LIMIT 6
    ");
    $featuredProducts = $stmt->fetchAll();

    // Fetch primary drop product
    $dropStmt = $db->query("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.is_drop = 1
        LIMIT 1
    ");
    $dropProduct = $dropStmt->fetch();
}
?>

<!-- ==========================================================================
     1. HOMEPAGE HERO SECTION
     ========================================================================== -->
<section class="hero-section">
    <div class="hero-container">
        <!-- Hero Left Column: Copy & CTAs -->
        <div class="hero-copy-block">
            <div class="hero-tag">STARK//HOME ARCHITECTURE 2026</div>
            <h1 class="hero-headline">
                POWER YOUR <span class="text-gradient">SPACE.</span>
            </h1>
            <p class="hero-subheadline">
                <strong>Smart electric living for the generation that refuses boring.</strong> High-efficiency appliances built with aerospace materials, precision thermal extraction, and zero-flicker illumination.
            </p>
            <div class="hero-cta-group">
                <a href="<?= BASE_URL ?>/shop.php" class="btn-stark">
                    SHOP STARK//HOME →
                </a>
                <a href="<?= BASE_URL ?>/vibes.php" class="btn-stark btn-stark-cyan">
                    FIND YOUR VIBE ⚡
                </a>
            </div>

            <!-- Micro Metrics -->
            <div style="display:flex; gap:2rem; margin-top:3rem; border-top:1px dashed var(--border-subtle); padding-top:1.5rem;">
                <div>
                    <div style="font-family:var(--font-mono); font-size:1.4rem; font-weight:900; color:var(--neon-lime);">92/100</div>
                    <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase;">AVG ENERGY SCORE</div>
                </div>
                <div>
                    <div style="font-family:var(--font-mono); font-size:1.4rem; font-weight:900; color:var(--cyber-cyan);">15+ DROPS</div>
                    <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase;">PRECISION APPLIANCES</div>
                </div>
                <div>
                    <div style="font-family:var(--font-mono); font-size:1.4rem; font-weight:900; color:var(--hot-pink);">0% BORING</div>
                    <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase;">GEN-Z POWERED</div>
                </div>
            </div>
        </div>

        <!-- Hero Right Column: Spectacular Featured Product Stage -->
        <div class="hero-visual-wrap">
            <div class="hero-product-stage">
                <!-- Floating Sticker Badges -->
                <span class="stark-badge badge-lime floating-badge badge-pos-1">NEW DROP</span>
                <span class="stark-badge badge-cyan floating-badge badge-pos-2">SMART</span>
                <span class="stark-badge badge-pink floating-badge badge-pos-3">TRENDING</span>
                <span class="stark-badge badge-yellow floating-badge badge-pos-4">LIMITED</span>
                <span class="stark-badge badge-violet floating-badge badge-pos-5">STARK PICK</span>

                <a href="<?= BASE_URL ?>/product.php?slug=stark-luma" style="display:block;">
                    <img src="<?= BASE_URL ?>/assets/images/products/stark-luma.svg" alt="STARK LUMA Smart RGB Desk Lamp" class="hero-product-img">
                </a>

                <!-- Animated Technical HUD Readout Box -->
                <div class="hero-hud-panel">
                    <div class="hud-row">
                        <span class="hud-label">POWER</span>
                        <span class="hud-val">12W</span>
                    </div>
                    <div class="hud-row">
                        <span class="hud-label">SMART</span>
                        <span class="hud-val cyan">YES</span>
                    </div>
                    <div class="hud-row">
                        <span class="hud-label">ENERGY</span>
                        <span class="hud-val">92/100</span>
                    </div>
                    <div class="hud-row" style="border-top:1px solid #333; margin-top:2px; padding-top:2px;">
                        <span class="hud-label">STARK//HOME</span>
                        <span class="hud-val" style="color:#fff;">SYSTEM ONLINE</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. FLASH DROPS COUNTDOWN BANNER (STARK DROP 001)
     ========================================================================== -->
<section class="drop-section">
    <div class="drop-banner">
        <div>
            <div class="drop-tag-row">
                <span class="stark-badge badge-pink">STARK DROP 001</span>
                <span class="stark-badge badge-yellow">LIMITED DROP</span>
                <span class="stark-badge badge-dark">ENDING SOON</span>
            </div>
            <h2 style="font-family:var(--font-display); font-size:2.4rem; font-weight:900; line-height:1.1; margin-bottom:0.5rem;">
                STARK BEAT // DUAL-DRIVER RGB SPECTRUM
            </h2>
            <p style="color:var(--text-muted); font-size:1rem; margin-bottom:1rem;">
                18W RMS acoustic power with 360° neo-pixel audio reactive visualizer and 24hr battery. Only 12 units remaining at drop pricing.
            </p>
            
            <div class="stock-meter-bar">
                <div class="stock-fill" style="width: 38%;"></div>
            </div>
            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-muted); margin-top:-1rem; margin-bottom:1.5rem;">
                REMAINING DROP STOCK: <strong style="color:var(--neon-lime);">62% CLAIMED</strong>
            </div>

            <div style="display:flex; gap:1rem; align-items:center; flex-wrap:wrap;">
                <button type="button" class="btn-stark btn-add-to-cart" data-product-id="5">
                    GRAB IT → <?= format_price(2299) ?>
                </button>
                <a href="<?= BASE_URL ?>/drops.php" class="btn-stark btn-stark-outline" style="border-color:var(--hot-pink); color:#fff;">
                    VIEW ALL DROPS
                </a>
            </div>
        </div>

        <!-- Live Countdown Clock -->
        <div style="background:#000; border:2px solid var(--neon-lime); padding:2rem; text-align:center;">
            <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--cyber-cyan); margin-bottom:0.5rem; text-transform:uppercase;">
                TIME REMAINING IN DROP 001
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
            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--neon-lime);">
                ⚡ INSTANT DISPATCH // 48-HR DELIVERY
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. INTERACTIVE VIBE SELECTOR WIDGET
     ========================================================================== -->
<section class="vibe-section">
    <div style="max-width:1440px; margin:0 auto;">
        <div class="section-header">
            <span class="section-badge">PERSONALIZED SETUP CONFIGURATOR</span>
            <h2 class="section-title">
                WHAT'S YOUR <span class="accent-lime">VIBE?</span>
            </h2>
            <p class="section-desc">
                Select your setup aesthetic. Our matching engine will dynamically recalibrate your recommended appliance ecosystem.
            </p>
        </div>

        <div class="vibe-pills-bar">
            <button type="button" class="vibe-pill active" data-vibe="GAMER">⚡ GAMER</button>
            <button type="button" class="vibe-pill" data-vibe="STUDY MODE">📚 STUDY MODE</button>
            <button type="button" class="vibe-pill" data-vibe="NIGHT OWL">🌙 NIGHT OWL</button>
            <button type="button" class="vibe-pill" data-vibe="COFFEE CORE">☕ COFFEE CORE</button>
            <button type="button" class="vibe-pill" data-vibe="MINIMAL">◻ MINIMAL</button>
            <button type="button" class="vibe-pill" data-vibe="PARTY MODE">🎉 PARTY MODE</button>
        </div>

        <!-- Dynamic Vibe Product Results Container -->
        <div class="products-grid vibe-results-grid">
            <?php
            // Initial seed with Gamer products
            if (!empty($featuredProducts)) {
                foreach (array_slice($featuredProducts, 0, 3) as $p) {
                    echo render_product_card($p);
                }
            }
            ?>
        </div>

        <div style="text-align:center; margin-top:3rem;">
            <a href="<?= BASE_URL ?>/vibes.php" class="btn-stark btn-stark-outline">
                EXPLORE FULL VIBE CATALOG →
            </a>
        </div>
    </div>
</section>

<!-- ==========================================================================
     4. PRODUCT CATEGORIES GRID
     ========================================================================== -->
<section style="padding:5rem 1.5rem; background:#07070a; border-bottom:3px solid var(--border-subtle);">
    <div style="max-width:1440px; margin:0 auto;">
        <div class="section-header">
            <span class="section-badge" style="background:var(--acid-yellow);">HARDWARE SECTORS</span>
            <h2 class="section-title">
                EXPLORE BY <span class="accent-cyan">CATEGORY</span>
            </h2>
            <p class="section-desc">Five high-voltage categories engineered for space optimization and peak energy efficiency.</p>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.5rem;">
            <!-- Category 1 -->
            <a href="<?= BASE_URL ?>/shop.php?category=desk-tech" class="stark-card" style="padding:2rem; background:var(--bg-card); border:3px solid var(--border-strong); text-decoration:none; transition:all 0.2s ease;">
                <span class="stark-badge badge-lime" style="margin-bottom:1rem;">DESK</span>
                <h3 style="font-family:var(--font-display); font-size:1.5rem; font-weight:900; margin-bottom:0.5rem;">DESK//TECH</h3>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">RGB Desk Lamps, Asymmetric Light Bars, Turbine Fans, USB Gadgets.</p>
                <div style="margin-top:1.5rem; font-family:var(--font-mono); font-size:0.85rem; color:var(--neon-lime); font-weight:bold;">EXPLORE SECTOR →</div>
            </a>

            <!-- Category 2 -->
            <a href="<?= BASE_URL ?>/shop.php?category=kitchen-tech" class="stark-card" style="padding:2rem; background:var(--bg-card); border:3px solid var(--border-strong); text-decoration:none; transition:all 0.2s ease;">
                <span class="stark-badge badge-yellow" style="margin-bottom:1rem;">KITCHEN</span>
                <h3 style="font-family:var(--font-display); font-size:1.5rem; font-weight:900; margin-bottom:0.5rem;">KITCHEN//TECH</h3>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">Vortex Air Fryers, PID Precision Kettles, Induction Cooktops, Frothers.</p>
                <div style="margin-top:1.5rem; font-family:var(--font-mono); font-size:0.85rem; color:var(--acid-yellow); font-weight:bold;">EXPLORE SECTOR →</div>
            </a>

            <!-- Category 3 -->
            <a href="<?= BASE_URL ?>/shop.php?category=room-energy" class="stark-card" style="padding:2rem; background:var(--bg-card); border:3px solid var(--border-strong); text-decoration:none; transition:all 0.2s ease;">
                <span class="stark-badge badge-cyan" style="margin-bottom:1rem;">ROOM</span>
                <h3 style="font-family:var(--font-display); font-size:1.5rem; font-weight:900; margin-bottom:0.5rem;">ROOM//ENERGY</h3>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">360° RGB Bluetooth Speakers, Air Circulators, Desktop Coolers.</p>
                <div style="margin-top:1.5rem; font-family:var(--font-mono); font-size:0.85rem; color:var(--cyber-cyan); font-weight:bold;">EXPLORE SECTOR →</div>
            </a>

            <!-- Category 4 -->
            <a href="<?= BASE_URL ?>/shop.php?category=comfort-tech" class="stark-card" style="padding:2rem; background:var(--bg-card); border:3px solid var(--border-strong); text-decoration:none; transition:all 0.2s ease;">
                <span class="stark-badge badge-pink" style="margin-bottom:1rem;">COMFORT</span>
                <h3 style="font-family:var(--font-display); font-size:1.5rem; font-weight:900; margin-bottom:0.5rem;">COMFORT//TECH</h3>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">Supersonic Negative-Ion Hair Dryers, Personal Micro-Climate Tech.</p>
                <div style="margin-top:1.5rem; font-family:var(--font-mono); font-size:0.85rem; color:var(--hot-pink); font-weight:bold;">EXPLORE SECTOR →</div>
            </a>

            <!-- Category 5 -->
            <a href="<?= BASE_URL ?>/shop.php?category=smart-life" class="stark-card" style="padding:2rem; background:var(--bg-card); border:3px solid var(--border-strong); text-decoration:none; transition:all 0.2s ease;">
                <span class="stark-badge badge-violet" style="margin-bottom:1rem;">SMART</span>
                <h3 style="font-family:var(--font-display); font-size:1.5rem; font-weight:900; margin-bottom:0.5rem;">SMART//LIFE</h3>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">Sonic Electric Toothbrushes, 140W GaN Charging Stations, Smart Hubs.</p>
                <div style="margin-top:1.5rem; font-family:var(--font-mono); font-size:0.85rem; color:var(--electric-violet); font-weight:bold;">EXPLORE SECTOR →</div>
            </a>
        </div>
    </div>
</section>

<!-- ==========================================================================
     5. FEATURED APPLIANCES CATALOG
     ========================================================================== -->
<section style="padding:5rem 1.5rem; background:var(--bg-surface); border-bottom:3px solid var(--border-subtle);">
    <div style="max-width:1440px; margin:0 auto;">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1.5rem; margin-bottom:3rem;">
            <div>
                <span class="section-badge">CURATED FLEET</span>
                <h2 class="section-title" style="margin-bottom:0;">FEATURED <span class="accent-lime">DROPS</span></h2>
            </div>
            <a href="<?= BASE_URL ?>/shop.php" class="btn-stark btn-stark-sm">
                VIEW ALL 15 APPLIANCES →
            </a>
        </div>

        <div class="products-grid">
            <?php
            if (!empty($featuredProducts)) {
                foreach ($featuredProducts as $p) {
                    echo render_product_card($p);
                }
            } else {
                echo "<p style='color:var(--text-muted);'>No products found. Please run install.php to seed the database.</p>";
            }
            ?>
        </div>
    </div>
</section>

<!-- ==========================================================================
     6. STARK SMART MATCH & SETUP BUILDER TEASER
     ========================================================================== -->
<section style="padding:5rem 1.5rem; background:#0a0910; border-bottom:3px solid var(--border-subtle); position:relative;">
    <div style="max-width:1440px; margin:0 auto; display:grid; grid-template-columns:1fr 1fr; gap:3rem; align-items:center;">
        <!-- Left: Smart Match Promo -->
        <div style="background:#0f0f18; border:3px solid var(--cyber-cyan); box-shadow:8px 8px 0px #000; padding:2.5rem;">
            <span class="stark-badge badge-cyan" style="margin-bottom:1rem;">RULE-BASED RECOMMENDATION ENGINE</span>
            <h3 style="font-family:var(--font-display); font-size:2.2rem; font-weight:900; margin-bottom:1rem;">
                STARK SMART MATCH ⚡
            </h3>
            <p style="color:var(--text-muted); font-size:1rem; line-height:1.5; margin-bottom:1.5rem;">
                Tell us your budget, purpose (Gaming, Study, Coffee, Kitchen), and aesthetic style. Our engine calculates the optimal gear combination, verifies wattage, and prepares a 1-click bundle with 15% savings.
            </p>
            <a href="<?= BASE_URL ?>/smart-match.php" class="btn-stark btn-stark-cyan">
                LAUNCH SMART MATCH ENGINE →
            </a>
        </div>

        <!-- Right: Setup Builder Promo -->
        <div style="background:#0f0f18; border:3px solid var(--neon-lime); box-shadow:8px 8px 0px #000; padding:2.5rem;">
            <span class="stark-badge badge-lime" style="margin-bottom:1rem;">CUSTOM BUNDLE BUILDER</span>
            <h3 style="font-family:var(--font-display); font-size:2.2rem; font-weight:900; margin-bottom:1rem;">
                BUILD YOUR SETUP
            </h3>
            <p style="color:var(--text-muted); font-size:1rem; line-height:1.5; margin-bottom:1.5rem;">
                Choose from verified bundles like <strong>STUDY//MODE</strong> or <strong>COFFEE//MODE</strong>, or customize your own slot-by-slot appliance setup with live power and bundle discount calculations.
            </p>
            <a href="<?= BASE_URL ?>/setup-builder.php" class="btn-stark">
                OPEN SETUP BUILDER →
            </a>
        </div>
    </div>
</section>

<!-- ==========================================================================
     7. LIVE ENERGY SCORE CALCULATOR SHOWCASE
     ========================================================================== -->
<section style="padding:5rem 1.5rem; background:var(--bg-void); border-bottom:3px solid var(--border-subtle);">
    <div style="max-width:1100px; margin:0 auto;">
        <div class="section-header">
            <span class="section-badge" style="background:var(--neon-lime);">TELEMETRY & EFFICIENCY</span>
            <h2 class="section-title">
                TRANSPARENT <span class="accent-lime">ENERGY SCORES</span>
            </h2>
            <p class="section-desc">
                Every STARK appliance features real-time power telemetry and rated efficiency scores. Calculate estimated monthly usage with our live calculator below.
            </p>
        </div>

        <!-- Interactive Calculator Component for STARK LUMA (12W) -->
        <div class="energy-calc-card" data-watts="12">
            <div class="energy-calc-header">
                <div>
                    <span class="stark-badge badge-lime">STARK LUMA // 12W</span>
                    <h3 style="font-family:var(--font-display); font-size:1.8rem; font-weight:800; margin-top:0.3rem;">
                        ENERGY SCORE: 92/100
                    </h3>
                </div>
                <div class="energy-score-circle">
                    <span class="score-val">92</span>
                    <span class="score-label">SCORE</span>
                </div>
            </div>

            <!-- Usage Slider -->
            <div class="slider-container">
                <div class="slider-label">
                    <span>DAILY USAGE DURATION:</span>
                    <strong class="slider-hours-val">6 hrs/day</strong>
                </div>
                <input type="range" min="1" max="24" step="0.5" value="6" class="stark-slider energy-usage-slider" data-watts="12">
            </div>

            <!-- Calculated Metrics -->
            <div class="energy-metrics-grid">
                <div class="metric-box">
                    <div class="metric-val">12W</div>
                    <div class="metric-title">RATED POWER</div>
                </div>
                <div class="metric-box">
                    <div class="metric-val metric-daily-kwh">0.072 kWh</div>
                    <div class="metric-title">EST. DAILY ENERGY</div>
                </div>
                <div class="metric-box">
                    <div class="metric-val metric-monthly-cost" style="color:var(--neon-lime);">₹17</div>
                    <div class="metric-title">EST. MONTHLY COST (@ ₹8/kWh)</div>
                </div>
            </div>

            <div class="calc-disclaimer">
                ⚡ ESTIMATED USAGE: Calculation based on 30-day billing cycle at ₹8.00/kWh standard residential tariff.
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     8. CUSTOMER REVIEWS & SPEC GUARANTEE TICKER
     ========================================================================== -->
<section style="padding:4rem 1.5rem; background:#060608;">
    <div style="max-width:1440px; margin:0 auto;">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:2rem;">
            <div style="background:#0e0f18; border:2px solid var(--border-strong); padding:1.8rem;">
                <div style="color:var(--acid-yellow); font-size:1.2rem; margin-bottom:0.5rem;">★★★★★</div>
                <h4 style="font-family:var(--font-display); font-size:1.1rem; font-weight:800; margin-bottom:0.5rem;">"Insane build quality and lighting!"</h4>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">"The touch glide slider is so satisfying and the RGB backlighting syncs with my setup effortlessly. Zero flicker."</p>
                <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--neon-lime); margin-top:1rem;">— ALEX R. // VERIFIED BUYER</div>
            </div>

            <div style="background:#0e0f18; border:2px solid var(--border-strong); padding:1.8rem;">
                <div style="color:var(--acid-yellow); font-size:1.2rem; margin-bottom:0.5rem;">★★★★★</div>
                <h4 style="font-family:var(--font-display); font-size:1.1rem; font-weight:800; margin-bottom:0.5rem;">"Best thermal coffee machine for mornings"</h4>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">"Brews a proper thermal cup in exactly 3 minutes. The included travel tumbler is genuinely vacuum sealed. Big win."</p>
                <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--cyber-cyan); margin-top:1rem;">— MAYA C. // VERIFIED BUYER</div>
            </div>

            <div style="background:#0e0f18; border:2px solid var(--border-strong); padding:1.8rem;">
                <div style="color:var(--acid-yellow); font-size:1.2rem; margin-bottom:0.5rem;">★★★★★</div>
                <h4 style="font-family:var(--font-display); font-size:1.1rem; font-weight:800; margin-bottom:0.5rem;">"The OLED wattage screen is addictive"</h4>
                <p style="font-size:0.85rem; color:var(--text-muted); line-height:1.4;">"Seeing the exact watts drawn by my laptop and phone in real time is so cool. Powers my entire desk without getting hot."</p>
                <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--hot-pink); margin-top:1rem;">— DEV K. // POWER USER</div>
            </div>
        </div>
    </div>
</section>

<!-- Inline script to hook interactive vibe buttons on homepage -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const vibePills = document.querySelectorAll('.vibe-section .vibe-pill');
    const resultsGrid = document.querySelector('.vibe-results-grid');

    vibePills.forEach(pill => {
        pill.addEventListener('click', () => {
            vibePills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            const vibeName = pill.dataset.vibe;
            document.body.dataset.vibe = vibeName;

            fetch(`${window.STARK_BASE_URL || ''}/api/vibes.php?vibe=${encodeURIComponent(vibeName)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && resultsGrid) {
                        let html = '';
                        data.products.slice(0, 3).forEach(p => {
                            html += `
                                <article class='stark-card product-card' data-product-id='${p.id}'>
                                    <div class='card-header'>
                                        <span class='stark-badge badge-${p.badge_color || 'lime'}'>${p.badge_text || 'HOT'}</span>
                                        <div class='energy-meter-pill' style='--meter-color:var(--neon-lime);'>⚡ ${p.energy_score}/100 <span class='meter-watts'>${p.power_consumption}W</span></div>
                                    </div>
                                    <div class='card-media'>
                                        <a href='${p.url}' class='media-link'><img src='${p.image}' alt='${p.name}' class='product-thumb'></a>
                                        <div class='media-overlay-actions'>
                                            <button type='button' class='btn-action btn-quick-view' data-product-id='${p.id}'>👁 QUICK VIEW</button>
                                            <button type='button' class='btn-action btn-wishlist-toggle' data-product-id='${p.id}'>♡</button>
                                        </div>
                                    </div>
                                    <div class='card-body'>
                                        <div class='category-tag'>${p.category_name}</div>
                                        <h3 class='product-title'><a href='${p.url}'>${p.name}</a></h3>
                                        <p class='product-short-desc'>${p.short_desc}</p>
                                        <div class='card-footer'>
                                            <div class='price-block'><span class='price-current'>${p.formatted_price}</span></div>
                                            <button type='button' class='btn-stark btn-add-to-cart' data-product-id='${p.id}'>ADD +</button>
                                        </div>
                                    </div>
                                </article>
                            `;
                        });
                        resultsGrid.innerHTML = html;
                    }
                });
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
