<?php
/**
 * STARK TECHNOLOGIES — New Profile Registration Terminal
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
        $error = 'Security token mismatch. Please reload.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $result = auth_register($name, $email, $password, $confirmPassword, $phone);
        if ($result['success']) {
            set_flash('success', 'Profile initialized. Welcome to the STARK ecosystem!');
            header('Location: ' . BASE_URL . '/account.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'INITIALIZE PROFILE // REGISTER — STARK TECHNOLOGIES';
$pageDesc = 'Create your STARK//HOME user identity to unlock saved setups, exclusive drop radar, and fast order checkout.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-layout">
        <!-- Left: Registration Form Card -->
        <div class="auth-card">
            <span class="auth-badge" style="background:var(--cyber-cyan);">NEW USER PROTOCOL</span>
            
            <h1 class="auth-title">
                INITIALIZE<br>
                <span>PROFILE</span>
            </h1>
            
            <p class="auth-subtitle">
                Deploy your digital identity into the STARK//HOME matrix for saved setups, fast dispatch, and drop allocations.
            </p>

            <?php if ($error): ?>
                <div class="stark-alert stark-alert-error" style="margin-bottom:20px;">
                    <span class="alert-badge">ERROR</span>
                    <span class="alert-msg"><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/register.php" class="auth-form">
                <?= csrf_field() ?>

                <div class="auth-field">
                    <label for="reg-name">FULL LEGAL NAME</label>
                    <input type="text" name="name" id="reg-name" required class="auth-input" placeholder="e.g. Maya Chen" autocomplete="name">
                </div>

                <div class="auth-field">
                    <label for="reg-email">EMAIL ADDRESS</label>
                    <input type="email" name="email" id="reg-email" required class="auth-input" placeholder="maya@domain.tech" autocomplete="email">
                </div>

                <div class="auth-field">
                    <label for="reg-phone">PHONE NUMBER (FOR DELIVERY ALERTS)</label>
                    <input type="tel" name="phone" id="reg-phone" class="auth-input" placeholder="+91 98765 00000" autocomplete="tel">
                </div>

                <div class="auth-field">
                    <label for="reg-password">PASSPHRASE (MIN 6 CHARACTERS)</label>
                    <div class="auth-password-wrap">
                        <input type="password" name="password" id="reg-password" required minlength="6" class="auth-input" placeholder="Create strong passphrase" autocomplete="new-password">
                        <button type="button" class="auth-toggle-pass" id="btn-toggle-reg-pass" aria-label="Toggle password visibility">SHOW</button>
                    </div>
                </div>

                <div class="auth-field">
                    <label for="reg-confirm-password">CONFIRM PASSPHRASE</label>
                    <div class="auth-password-wrap">
                        <input type="password" name="confirm_password" id="reg-confirm-password" required minlength="6" class="auth-input" placeholder="Repeat passphrase" autocomplete="new-password">
                        <button type="button" class="auth-toggle-pass" id="btn-toggle-reg-confirm" aria-label="Toggle confirm password visibility">SHOW</button>
                    </div>
                </div>

                <button type="submit" class="auth-submit">
                    INITIALIZE PROFILE →
                </button>
            </form>

            <div class="auth-switch-box">
                ALREADY REGISTERED? 
                <a href="<?= BASE_URL ?>/login.php">LOG IN TO TERMINAL →</a>
            </div>
        </div>

        <!-- Right: Ecosystem Perks Sidebar -->
        <div class="auth-sidebar-card">
            <div>
                <span class="stark-badge badge-lime" style="margin-bottom:16px;">MEMBER CLEARANCE</span>
                <h3 style="font-family:var(--font-display); font-size:26px; font-weight:900; line-height:1.1; text-transform:uppercase; color:#ffffff; margin-bottom:14px;">
                    UNMATCHED <span style="color:var(--cyber-cyan);">PERKS.</span>
                </h3>
                <p style="color:var(--text-muted); font-size:14px; line-height:1.6; margin-bottom:24px;">
                    Joining the STARK ecosystem unlocks priority allocation for limited drops, setup telemetry, and bundle discounts.
                </p>

                <div style="display:flex; flex-direction:column; gap:16px; font-family:var(--font-safe); font-size:13px; border-top:2px solid var(--border-subtle); padding-top:20px;">
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <span style="color:var(--neon-lime); font-size:16px; font-weight:bold;">01</span>
                        <div>
                            <strong style="color:#ffffff; display:block; text-transform:uppercase;">Drop Radar Access</strong>
                            <span style="color:var(--text-muted);">Get 15-minute advance notification before experimental drop batches open.</span>
                        </div>
                    </div>
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <span style="color:var(--cyber-cyan); font-size:16px; font-weight:bold;">02</span>
                        <div>
                            <strong style="color:#ffffff; display:block; text-transform:uppercase;">Setup Builder Profiles</strong>
                            <span style="color:var(--text-muted);">Save and share your custom multi-appliance rigs with real-time wattage tracking.</span>
                        </div>
                    </div>
                    <div style="display:flex; align-items:flex-start; gap:10px;">
                        <span style="color:var(--hot-pink); font-size:16px; font-weight:bold;">03</span>
                        <div>
                            <strong style="color:#ffffff; display:block; text-transform:uppercase;">Instant Order Re-order</strong>
                            <span style="color:var(--text-muted);">One-click telemetry dispatch tracking with 48-hour staging.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Badge -->
            <div style="background:#000000; border:2px solid var(--border-strong); padding:16px; margin-top:30px;">
                <div style="font-family:var(--font-safe); font-size:12px; font-weight:800; color:var(--neon-lime); text-transform:uppercase; margin-bottom:4px;">
                    🔒 ZERO PLAIN-TEXT CREDENTIALS
                </div>
                <div style="font-family:var(--font-safe); font-size:11px; color:var(--text-muted);">
                    Passphrases protected with Bcrypt/Argon2id and unique cryptographic salts.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/Hide Password Toggle for Password Field
    const togglePassBtn = document.getElementById('btn-toggle-reg-pass');
    const passInput = document.getElementById('reg-password');

    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', function() {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                togglePassBtn.textContent = 'HIDE';
                togglePassBtn.style.background = '#00eaff';
                togglePassBtn.style.color = '#050505';
            } else {
                passInput.type = 'password';
                togglePassBtn.textContent = 'SHOW';
                togglePassBtn.style.background = '#111111';
                togglePassBtn.style.color = '#c6ff00';
            }
        });
    }

    // Show/Hide Password Toggle for Confirm Password Field
    const toggleConfirmBtn = document.getElementById('btn-toggle-reg-confirm');
    const confirmInput = document.getElementById('reg-confirm-password');

    if (toggleConfirmBtn && confirmInput) {
        toggleConfirmBtn.addEventListener('click', function() {
            if (confirmInput.type === 'password') {
                confirmInput.type = 'text';
                toggleConfirmBtn.textContent = 'HIDE';
                toggleConfirmBtn.style.background = '#00eaff';
                toggleConfirmBtn.style.color = '#050505';
            } else {
                confirmInput.type = 'password';
                toggleConfirmBtn.textContent = 'SHOW';
                toggleConfirmBtn.style.background = '#111111';
                toggleConfirmBtn.style.color = '#c6ff00';
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
