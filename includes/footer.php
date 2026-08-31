<?php
/**
 * STARK TECHNOLOGIES — Master Footer Template
 */
?>
<footer class="stark-footer">
    <div class="footer-container">
        <!-- Brand Summary -->
        <div class="footer-col footer-brand">
            <a href="<?= BASE_URL ?>/index.php" class="brand-logo-wrap" style="margin-bottom:1rem;">
                <div class="brand-logo-icon">⚡</div>
                <div class="brand-text">
                    <span class="brand-name">STARK</span>
                    <span class="brand-tagline"><?= APP_TAGLINE ?></span>
                </div>
            </a>
            <p class="footer-desc">
                Engineering high-efficiency electric appliances and smart lifestyle hardware for the generation that refuses boring.
            </p>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <span class="stark-badge badge-lime">80% DARK</span>
                <span class="stark-badge badge-cyan">20% NEON</span>
                <span class="stark-badge badge-pink">100% ELECTRIC</span>
            </div>
        </div>

        <!-- Categories -->
        <div class="footer-col">
            <h4>APPLIANCES</h4>
            <ul class="footer-links">
                <li><a href="<?= BASE_URL ?>/shop.php?category=desk-tech">DESK//TECH</a></li>
                <li><a href="<?= BASE_URL ?>/shop.php?category=kitchen-tech">KITCHEN//TECH</a></li>
                <li><a href="<?= BASE_URL ?>/shop.php?category=room-energy">ROOM//ENERGY</a></li>
                <li><a href="<?= BASE_URL ?>/shop.php?category=comfort-tech">COMFORT//TECH</a></li>
                <li><a href="<?= BASE_URL ?>/shop.php?category=smart-life">SMART//LIFE</a></li>
            </ul>
        </div>

        <!-- Experiences -->
        <div class="footer-col">
            <h4>EXPERIENCE</h4>
            <ul class="footer-links">
                <li><a href="<?= BASE_URL ?>/drops.php">FLASH DROPS ⚡</a></li>
                <li><a href="<?= BASE_URL ?>/vibes.php">VIBE SELECTOR</a></li>
                <li><a href="<?= BASE_URL ?>/smart-match.php">STARK SMART MATCH ⚡</a></li>
                <li><a href="<?= BASE_URL ?>/setup-builder.php">BUILD YOUR SETUP</a></li>
                <li><a href="<?= BASE_URL ?>/shop.php?sort=energy_high">ENERGY SCORE RANKING</a></li>
            </ul>
        </div>

        <!-- User / Admin -->
        <div class="footer-col">
            <h4>SYSTEM</h4>
            <ul class="footer-links">
                <li><a href="<?= BASE_URL ?>/account.php">MY STARK DASHBOARD</a></li>
                <li><a href="<?= BASE_URL ?>/orders.php">ORDER TRACKER</a></li>
                <li><a href="<?= BASE_URL ?>/wishlist.php">SAVED GEAR</a></li>
                <li><a href="<?= BASE_URL ?>/admin/index.php" style="color:var(--neon-lime);">ADMIN CONTROL ROOM ⚡</a></li>
                <li><a href="<?= BASE_URL ?>/install.php">DATABASE STATUS & SETUP</a></li>
            </ul>
        </div>
    </div>

    <!-- Newsletter Ticker -->
    <div style="max-width:1440px; margin:0 auto 3rem; background:#0e0f17; border:2px solid var(--border-strong); padding:1.5rem 2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.5rem;">
        <div>
            <div style="font-family:var(--font-display); font-size:1.2rem; font-weight:800; text-transform:uppercase;">STARK DROP ALERTS // INBOX</div>
            <div style="color:var(--text-muted); font-size:0.85rem;">Be the first to access limited appliance drops and firmware upgrades.</div>
        </div>
        <form onsubmit="event.preventDefault(); STARK.toast('SUBSCRIBED TO STARK DROP RADAR // ACCESS GRANTED', 'lime'); this.reset();" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <input type="email" required placeholder="ENTER YOUR EMAIL..." class="form-control" style="width:260px; background:#000;">
            <button type="submit" class="btn-stark btn-stark-sm">JOIN THE DROP →</button>
        </form>
    </div>

    <!-- Footer Bottom Bar -->
    <div class="footer-bottom">
        <div class="system-status-indicator">
            <span class="status-dot"></span>
            <span>STARK//HOME MATRIX: ONLINE [<?= APP_VERSION ?>]</span>
        </div>

        <div style="display:flex; align-items:center; gap:1.5rem;">
            <!-- Web Audio SFX Toggle -->
            <button type="button" class="btn-sound-toggle" title="Toggle Cyber Audio Synthesizer">
                <span>AUDIO SFX:</span>
                <strong class="sound-status">OFF</strong>
            </button>
            <div>© <?= date('Y') ?> STARK TECHNOLOGIES. ALL RIGHTS RESERVED.</div>
        </div>
    </div>
</footer>

<!-- JS Scripts -->
<script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= APP_VERSION ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/cart.js?v=<?= APP_VERSION ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/smart-match.js?v=<?= APP_VERSION ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/energy-calc.js?v=<?= APP_VERSION ?>"></script>

</body>
</html>
