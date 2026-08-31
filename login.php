<?php
/**
 * STARK TECHNOLOGIES — Customer Authentication Login Terminal
 * Brand: STARK TECHNOLOGIES | Platform: STARK//HOME
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/account.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please reload.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $result = auth_login($email, $password);
        if ($result['success']) {
            set_flash('success', 'Terminal authenticated. Welcome back, ' . e($result['user']['name']) . '!');
            if ($result['user']['role'] === 'admin') {
                header('Location: ' . BASE_URL . '/admin/index.php');
            } else {
                header('Location: ' . BASE_URL . '/account.php');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'AUTHENTICATE USER // STARK TECHNOLOGIES';
$pageDesc = 'Log into your STARK//HOME account to track orders, save setups, and manage hardware.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-layout">
        <!-- Left: Main Customer Login Form Card -->
        <div class="auth-card">
            <span class="auth-badge">NEURAL ACCESS CONTROL</span>
            
            <h1 class="auth-title">
                AUTHENTICATE<br>
                <span>USER</span>
            </h1>
            
            <p class="auth-subtitle">
                Log into your STARK ecosystem dashboard to manage smart appliances, track high-voltage drops, and deploy custom setups.
            </p>

            <?php if ($error): ?>
                <div class="stark-alert stark-alert-error" style="margin-bottom:20px;">
                    <span class="alert-badge">DENIED</span>
                    <span class="alert-msg"><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/login.php" class="auth-form">
                <?= csrf_field() ?>

                <div class="auth-field">
                    <label for="login-email">EMAIL ADDRESS</label>
                    <input type="email" name="email" id="login-email" required class="auth-input" placeholder="user@stark.tech" autocomplete="email">
                </div>

                <div class="auth-field">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <label for="login-password" style="margin-bottom:0;">PASSPHRASE</label>
                        <a href="javascript:void(0)" onclick="alert('DEMO RECOVERY PROTOCOL:\nIn this sandbox environment, please use the 1-Click Demo Accounts or enter your registered account credentials.')" style="color:var(--stark-cyan); font-size:12px; font-weight:800; text-decoration:underline;">
                            Forgot password?
                        </a>
                    </div>
                    <div class="auth-password-wrap">
                        <input type="password" name="password" id="login-password" required class="auth-input" placeholder="••••••••••••" autocomplete="current-password">
                        <button type="button" class="auth-toggle-pass" id="btn-toggle-login-pass" aria-label="Toggle password visibility">SHOW</button>
                    </div>
                </div>

                <button type="submit" class="auth-submit">
                    LOG IN → ACCESS TERMINAL
                </button>
            </form>

            <!-- 1-Click Demo Accounts -->
            <div class="auth-demo-section">
                <div class="auth-demo-title">⚡ 1-CLICK DEMO CUSTOMER ACCOUNT</div>
                <button type="button" class="auth-demo-btn" id="btn-demo-customer" style="width:100%;">
                    <span class="demo-role" style="color:var(--stark-cyan);">CUSTOMER ACCESS</span>
                    <span class="demo-email">alex@example.com (stark2026)</span>
                </button>
            </div>

            <div class="auth-switch-box">
                DON'T HAVE A PROFILE YET? 
                <a href="<?= BASE_URL ?>/register.php">REGISTER NEW PROFILE →</a>
            </div>

            <div style="text-align:center; margin-top:16px; font-family:var(--font-safe); font-size:12px;">
                <a href="<?= BASE_URL ?>/admin/login.php" style="color:var(--stark-text-muted); text-decoration:none;">
                    ⚡ Admin personnel? Access Control Room →
                </a>
            </div>
        </div>

        <!-- Right: Brand Visual & Telemetry Info Sidebar (Desktop) -->
        <div class="auth-sidebar-card">
            <div>
                <span class="stark-badge badge-cyan" style="margin-bottom:16px;">STARK//HOME ECOSYSTEM</span>
                <h3 style="font-family:var(--font-display); font-size:26px; font-weight:900; line-height:1.1; text-transform:uppercase; color:#ffffff; margin-bottom:14px;">
                    POWER THE <span style="color:var(--stark-lime);">FUTURE.</span>
                </h3>
                <p style="color:var(--stark-text-muted); font-size:14px; line-height:1.6; margin-bottom:24px;">
                    High-efficiency designer electric appliances, aerospace-grade illumination, and precision thermal extraction for the modern generation.
                </p>

                <div style="display:flex; flex-direction:column; gap:14px; font-family:var(--font-safe); font-size:13px; border-top:2px solid var(--stark-border); padding-top:20px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="color:var(--stark-lime); font-size:16px; font-weight:bold;">⚡</span>
                        <span style="color:#ffffff;">Automated Energy Score & Wattage Calculation</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="color:var(--stark-cyan); font-size:16px; font-weight:bold;">⚡</span>
                        <span style="color:#ffffff;">15% Multi-Appliance Setup Bundle Savings</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="color:var(--stark-pink); font-size:16px; font-weight:bold;">⚡</span>
                        <span style="color:#ffffff;">48-Hour High-Speed Staging & Dispatch</span>
                    </div>
                </div>
            </div>

            <!-- Live Telemetry Status Box -->
            <div style="background:#000000; border:2px solid var(--stark-border); padding:16px; margin-top:30px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <span style="font-family:var(--font-safe); font-size:11px; font-weight:800; color:var(--stark-text-muted); text-transform:uppercase;">NEURAL LINK:</span>
                    <span style="color:var(--stark-lime); font-family:var(--font-safe); font-size:11px; font-weight:900;">200 OK</span>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-family:var(--font-safe); font-size:11px; font-weight:800; color:var(--stark-text-muted); text-transform:uppercase;">ENCRYPTION:</span>
                    <span style="color:var(--stark-cyan); font-family:var(--font-safe); font-size:11px; font-weight:900;">256-BIT TLS</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/Hide Password Toggle
    const toggleBtn = document.getElementById('btn-toggle-login-pass');
    const passInput = document.getElementById('login-password');
    const emailInput = document.getElementById('login-email');
    const customerBtn = document.getElementById('btn-demo-customer');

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

    if (customerBtn && emailInput && passInput) {
        customerBtn.addEventListener('click', function() {
            emailInput.value = 'alex@example.com';
            passInput.value = 'stark2026';
            if (window.STARK && window.STARK.toast) {
                STARK.toast('CUSTOMER CREDENTIALS LOADED // READY TO AUTH', 'cyan');
                if (STARK.Sound) STARK.Sound.playSuccess();
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
