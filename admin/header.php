<?php
/**
 * STARK TECHNOLOGIES — Admin Control Room Master Header
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

require_admin();

$adminScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminUser = current_user();
$adminInitial = strtoupper(substr($adminUser['name'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STARK CONTROL ROOM // ADMIN TERMINAL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700;800&family=Orbitron:wght@600;700;800;900&family=Outfit:wght@500;700;900&family=Space+Grotesk:wght@400;500;700;900&family=Syne:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=<?= APP_VERSION ?>">
</head>
<body class="admin-layout cyber-bg-grid">

<!-- Admin Sidebar Navigation -->
<aside class="admin-sidebar">
    <div class="admin-sidebar-header">
        <a href="<?= BASE_URL ?>/index.php" class="brand-logo-wrap">
            <div class="brand-logo-icon">⚡</div>
            <div class="brand-text">
                <span class="brand-name">STARK</span>
                <span class="brand-tagline">CONTROL ROOM</span>
            </div>
        </a>
        <div class="admin-badge-tag">ADMIN CLEARANCE // ROOT</div>
    </div>

    <ul class="admin-nav">
        <li>
            <a href="<?= BASE_URL ?>/admin/index.php" class="admin-nav-link <?= $adminScript === 'index.php' ? 'active' : '' ?>">
                <span>📊</span> DASHBOARD
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/products.php" class="admin-nav-link <?= in_array($adminScript, ['products.php', 'product-add.php', 'product-edit.php']) ? 'active' : '' ?>">
                <span>⚡</span> PRODUCTS
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="admin-nav-link <?= $adminScript === 'categories.php' ? 'active' : '' ?>">
                <span>🗂</span> CATEGORIES
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="admin-nav-link <?= in_array($adminScript, ['orders.php', 'order-view.php']) ? 'active' : '' ?>">
                <span>📦</span> ORDERS
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/users.php" class="admin-nav-link <?= $adminScript === 'users.php' ? 'active' : '' ?>">
                <span>👥</span> CUSTOMERS
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/reviews.php" class="admin-nav-link <?= $adminScript === 'reviews.php' ? 'active' : '' ?>">
                <span>★</span> REVIEWS
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/admin/analytics.php" class="admin-nav-link <?= $adminScript === 'analytics.php' ? 'active' : '' ?>">
                <span>📈</span> ANALYTICS
            </a>
        </li>
    </ul>

    <div class="admin-sidebar-footer">
        <div style="font-family:Arial, sans-serif; font-size:0.75rem; color:var(--stark-text-muted); margin-bottom:0.6rem;">
            AUTHENTICATED: <strong style="color:var(--stark-lime);"><?= e($adminUser['name']) ?></strong>
        </div>
        <div style="display:flex; gap:0.5rem;">
            <a href="<?= BASE_URL ?>/index.php" class="btn-action" style="flex:1; font-size:0.75rem;">VIEW STORE →</a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn-action btn-action-danger" style="font-size:0.75rem;">LOGOUT</a>
        </div>
    </div>
</aside>

<!-- Admin Main Content Area -->
<div class="admin-main">
    <header class="admin-topbar">
        <div class="admin-page-title">
            STARK CONTROL ROOM // <span>SYSTEM OVERVIEW</span>
        </div>

        <div class="admin-topbar-actions">
            <div class="system-status-indicator">
                <span class="status-dot"></span>
                <span style="font-family:Arial, sans-serif; font-size:0.8rem; font-weight:800;">TELEMETRY ACTIVE</span>
            </div>

            <div class="admin-user-pill">
                <div class="admin-avatar-initial"><?= $adminInitial ?></div>
                <div style="font-family:Arial, sans-serif; font-size:0.85rem; font-weight:800; color:#ffffff;">
                    <?= e($adminUser['name']) ?>
                </div>
            </div>
        </div>
    </header>

    <div class="global-alerts-wrap" style="padding:1.5rem 2rem 0;">
        <?= render_flash() ?>
    </div>

    <div class="admin-content">
