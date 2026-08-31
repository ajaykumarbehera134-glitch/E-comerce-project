<?php
/**
 * STARK TECHNOLOGIES — Master Header Template
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$pageTitle = $pageTitle ?? APP_NAME . ' — ' . APP_TAGLINE;
$pageDesc = $pageDesc ?? 'Gen-Z electric appliances, smart-home products, and lifestyle electronics designed for the generation that refuses boring.';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$cartCount = get_cart_count();
$wishlistCount = get_wishlist_count();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    
    <!-- Open Graph Metadata -->
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="STARK TECHNOLOGIES">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700;800&family=Orbitron:wght@600;700;800;900&family=Outfit:wght@500;700;900&family=Space+Grotesk:wght@400;500;700;900&family=Syne:wght@700;800;900&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= APP_VERSION ?>">
    
    <!-- Global Base URL for JS -->
    <script>
        window.STARK_BASE_URL = '<?= BASE_URL ?>';
    </script>
</head>
<body class="cyber-bg-grid">

<!-- 1. Top Mini Ticker Bar -->
<div class="stark-marquee">
    <div class="marquee-content">
        <div class="marquee-item">
            <span>⚡ STARK//HOME DROPS LIVE</span>
            <span class="sep">//</span>
            <span>USE CODE <strong>STARK20</strong> FOR 20% OFF</span>
            <span class="sep">//</span>
            <span>NEXT-GEN ENERGY EFFICIENCY SCORES</span>
            <span class="sep">//</span>
            <span>FREE EXPRESS DELIVERY OVER <?= format_price(FREE_DELIVERY_THRESHOLD) ?></span>
            <span class="sep">//</span>
            <span>POWER THE FUTURE.</span>
        </div>
        <div class="marquee-item">
            <span>⚡ STARK//HOME DROPS LIVE</span>
            <span class="sep">//</span>
            <span>USE CODE <strong>STARK20</strong> FOR 20% OFF</span>
            <span class="sep">//</span>
            <span>NEXT-GEN ENERGY EFFICIENCY SCORES</span>
            <span class="sep">//</span>
            <span>FREE EXPRESS DELIVERY OVER <?= format_price(FREE_DELIVERY_THRESHOLD) ?></span>
            <span class="sep">//</span>
            <span>POWER THE FUTURE.</span>
        </div>
    </div>
</div>

<!-- 2. Sticky Navbar -->
<header class="stark-navbar">
    <div class="navbar-container">
        <!-- Left: Brand Logo -->
        <a href="<?= BASE_URL ?>/index.php" class="brand-logo-wrap" title="<?= APP_NAME ?>">
            <div class="brand-logo-icon">⚡</div>
            <div class="brand-text">
                <span class="brand-name">STARK</span>
                <span class="brand-tagline"><?= APP_STORE ?></span>
            </div>
        </a>

        <!-- Center: Nav Links -->
        <nav class="desktop-nav" aria-label="Main Navigation">
            <ul class="nav-links">
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/shop.php" class="<?= $currentScript === 'shop.php' ? 'active' : '' ?>">SHOP</a>
                </li>
                <li class="nav-item highlight">
                    <a href="<?= BASE_URL ?>/drops.php" class="<?= $currentScript === 'drops.php' ? 'active' : '' ?>">DROPS ⚡</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/vibes.php" class="<?= $currentScript === 'vibes.php' ? 'active' : '' ?>">VIBES</a>
                </li>
                <li class="nav-item highlight">
                    <a href="<?= BASE_URL ?>/smart-match.php" class="<?= $currentScript === 'smart-match.php' ? 'active' : '' ?>">SMART MATCH</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/setup-builder.php" class="<?= $currentScript === 'setup-builder.php' ? 'active' : '' ?>">SETUPS</a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>/shop.php?discount=1" class="<?= (isset($_GET['discount'])) ? 'active' : '' ?>">DEALS</a>
                </li>
            </ul>
        </nav>

        <!-- Right: Utility Actions & Live Search -->
        <div class="nav-actions">
            <!-- Live Search Bar -->
            <div class="nav-search-wrap" style="position:relative;">
                <form action="<?= BASE_URL ?>/shop.php" method="GET" style="display:flex;">
                    <input type="text" name="q" class="form-control stark-search-input search-input" placeholder="SEARCH APPLIANCES..." style="padding:0.45rem 0.8rem; font-size:0.8rem; width:200px;" autocomplete="off">
                </form>
                <div class="search-results-dropdown" style="position:absolute; top:calc(100% + 5px); right:0; width:320px; background:var(--bg-card); border:2px solid var(--neon-lime); box-shadow:6px 6px 0px #000; z-index:1500; display:none; max-height:400px; overflow-y:auto;">
                    <!-- Injected via AJAX -->
                </div>
            </div>

            <!-- Wishlist Button -->
            <a href="<?= BASE_URL ?>/wishlist.php" class="nav-action-btn" title="Wishlist">
                <span>♡</span>
                <span class="counter-badge wishlist-counter"><?= $wishlistCount ?></span>
            </a>

            <!-- Account Dropdown / Link -->
            <?php if (is_logged_in()): ?>
                <div class="account-menu-wrap" style="position:relative;">
                    <a href="<?= BASE_URL ?>/account.php" class="nav-action-btn" style="border-color:var(--cyber-cyan);">
                        <span><?= is_admin() ? '⚡ ADMIN' : 'MY STARK' ?></span>
                    </a>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="nav-action-btn" title="Account Login">
                    <span>LOGIN</span>
                </a>
            <?php endif; ?>

            <!-- Cart Trigger Button -->
            <button type="button" class="nav-action-btn btn-cart-trigger" style="background:var(--neon-lime); color:#000; border-color:#000;" title="Open Cart">
                <span>⚡ CART</span>
                <span class="counter-badge cart-counter" style="background:#000; color:var(--neon-lime);"><?= $cartCount ?></span>
            </button>

            <!-- Mobile Hamburger Toggle -->
            <button type="button" class="mobile-menu-toggle" aria-label="Toggle Mobile Menu">☰</button>
        </div>
    </div>
</header>

<!-- Mobile Navigation Drawer -->
<div class="mobile-nav-drawer" style="display:none; position:fixed; top:70px; left:0; width:100%; height:calc(100vh - 70px); background:#08080c; z-index:1200; padding:2rem; border-bottom:3px solid var(--neon-lime); overflow-y:auto;">
    <ul style="list-style:none; display:flex; flex-direction:column; gap:1.2rem; font-family:var(--font-display); font-size:1.5rem; font-weight:900;">
        <li><a href="<?= BASE_URL ?>/shop.php">SHOP ALL GEAR →</a></li>
        <li><a href="<?= BASE_URL ?>/drops.php" style="color:var(--hot-pink);">FLASH DROPS ⚡</a></li>
        <li><a href="<?= BASE_URL ?>/vibes.php">FIND YOUR VIBE</a></li>
        <li><a href="<?= BASE_URL ?>/smart-match.php" style="color:var(--cyber-cyan);">STARK SMART MATCH ⚡</a></li>
        <li><a href="<?= BASE_URL ?>/setup-builder.php">BUILD YOUR SETUP</a></li>
        <li><a href="<?= BASE_URL ?>/wishlist.php">WISHLIST (<?= $wishlistCount ?>)</a></li>
        <li><a href="<?= BASE_URL ?>/account.php">MY ACCOUNT</a></li>
        <?php if (is_admin()): ?>
            <li><a href="<?= BASE_URL ?>/admin/index.php" style="color:var(--neon-lime);">ADMIN CONTROL ROOM ⚡</a></li>
        <?php endif; ?>
    </ul>
</div>

<!-- Flash Alerts Container -->
<div class="global-alerts-wrap" style="max-width:1440px; margin:1.5rem auto 0; padding:0 1.5rem;">
    <?= render_flash() ?>
</div>

<!-- Include Cart Drawer -->
<?php require_once __DIR__ . '/cart_drawer.php'; ?>

<!-- Quick View Modal Backdrop -->
<div class="modal-backdrop quickview-modal-backdrop" aria-hidden="true">
    <div class="modal-window">
        <button type="button" class="modal-close" aria-label="Close Quick View">✕</button>
        <div class="quickview-modal-content">
            <!-- Loaded via JS -->
        </div>
    </div>
</div>
