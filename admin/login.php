<?php
/**
 * STARK TECHNOLOGIES — Admin Security Access Terminal
 * URL: /admin/login.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// If already authenticated as admin, redirect to control room
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please reload.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $result = auth_admin_login($email, $password);
        if ($result['success']) {
            set_flash('success', 'Control room terminal authenticated. Clearance: ROOT.');
            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADMIN ACCESS // STARK CONTROL ROOM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700;800&family=Orbitron:wght@600;700;800;900&family=Outfit:wght@500;700;900&family=Space+Grotesk:wght@400;500;700;900&family=Syne:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css?v=<?= APP_VERSION ?>">
</head>
<body class="cyber-bg-grid" style="background:#050505; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem;">

<div style="width:100%; max-width:540px;">
    <!-- Admin Login Card -->
    <div style="background:#0c0d15; border:3px solid var(--stark-cyan); box-shadow:12px 12px 0px #000000; padding:3rem 2.5rem; position:relative;">
        <span class="auth-badge" style="background:var(--stark-cyan); color:#000; margin-bottom:16px;">STARK SECURITY SYSTEM</span>
        
        <h1 class="auth-title" style="font-size:clamp(36px, 4vw, 54px); margin-bottom:6px;">
            ADMIN<br>
            <span style="color:var(--stark-lime);">ACCESS</span>
        </h1>
        
        <p style="font-family:var(--font-safe); font-size:13px; font-weight:800; color:var(--stark-text-muted); letter-spacing:1px; text-transform:uppercase; margin-bottom:24px;">
            AUTHORIZED PERSONNEL ONLY // ROOT CLEARANCE
        </p>

        <?php if ($error): ?>
            <div class="stark-alert stark-alert-error" style="margin-bottom:20px;">
                <span class="alert-badge">DENIED</span>
                <span class="alert-msg"><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flash = get_flash()): ?>
            <div class="stark-alert stark-alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : 'lime') ?>" style="margin-bottom:20px;">
                <span class="alert-badge"><?= strtoupper($flash['type']) ?></span>
                <span class="alert-msg"><?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/admin/login.php" class="auth-form">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label for="admin-email" class="form-label">ADMIN EMAIL</label>
                <input type="email" name="email" id="admin-email" required class="form-control" placeholder="admin@stark.tech" autocomplete="email">
            </div>

            <div class="auth-field">
                <label for="admin-password" class="form-label">ADMIN PASSPHRASE</label>
                <div class="auth-password-wrap">
                    <input type="password" name="password" id="admin-password" required class="form-control" placeholder="••••••••••••" autocomplete="current-password">
                    <button type="button" class="auth-toggle-pass" id="btn-toggle-admin-pass" aria-label="Toggle password visibility">SHOW</button>
                </div>
            </div>

            <button type="submit" class="auth-submit" style="background:var(--stark-lime); color:#050505; border-color:#000;">
                ENTER CONTROL ROOM →
            </button>
        </form>

        <!-- 1-Click Demo Admin Credentials -->
        <div class="auth-demo-section" style="border-color:var(--stark-lime);">
            <div class="auth-demo-title" style="color:var(--stark-lime);">⚡ DEMO ADMIN CREDENTIALS:</div>
            <button type="button" class="auth-demo-btn" id="btn-demo-admin-fill" style="width:100%; border-color:var(--stark-lime);">
                <span class="demo-role" style="color:var(--stark-lime);">DEMO ADMIN ACCESS</span>
                <span class="demo-email">admin@stark.tech (Admin@12345)</span>
            </button>
        </div>

        <div style="text-align:center; margin-top:24px; font-family:var(--font-safe); font-size:13px;">
            <a href="<?= BASE_URL ?>/index.php" style="color:var(--stark-text-muted); text-decoration:none;">
                ← RETURN TO STARK//HOME STORE FRONT
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/Hide Password Toggle
    const toggleBtn = document.getElementById('btn-toggle-admin-pass');
    const passInput = document.getElementById('admin-password');
    const emailInput = document.getElementById('admin-email');
    const demoBtn = document.getElementById('btn-demo-admin-fill');

    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', function() {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                toggleBtn.textContent = 'HIDE';
                toggleBtn.style.background = '#00eaff';
                toggleBtn.style.color = '#050505';
            } else {
                passInput.type = 'password';
                toggleBtn.textContent = 'SHOW';
                toggleBtn.style.background = '#111111';
                toggleBtn.style.color = '#c6ff00';
            }
        });
    }

    if (demoBtn && emailInput && passInput) {
        demoBtn.addEventListener('click', function() {
            emailInput.value = 'admin@stark.tech';
            passInput.value = 'Admin@12345';
        });
    }
});
</script>

</body>
</html>
