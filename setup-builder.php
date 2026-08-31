<?php
/**
 * STARK TECHNOLOGIES — Setup Builder & Bundle Configurator
 */

$pageTitle = 'BUILD YOUR SETUP // STARK TECHNOLOGIES';
$pageDesc = 'Customize and build your custom multi-appliance setup with live bundle discounts and power calculation.';

require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();
$allProducts = [];

if ($db) {
    $stmt = $db->query("SELECT * FROM products ORDER BY category_id ASC, price DESC");
    $allProducts = $stmt->fetchAll();
}
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;" id="setup-builder-app">
    <!-- Header -->
    <div class="section-header">
        <span class="section-badge" style="background:var(--neon-lime);">CUSTOM HARDWARE RIG</span>
        <h1 class="section-title">
            BUILD YOUR <span class="accent-lime">STARK SETUP</span>
        </h1>
        <p class="section-desc">
            Combine multiple appliances to unlock automatic bundle discounts (-15% on 3+ items). Choose a verified preset or architect your custom stack.
        </p>
    </div>

    <!-- Preset Quick Bundles -->
    <div style="display:flex; justify-content:center; gap:1rem; flex-wrap:wrap; margin-bottom:3rem;">
        <button type="button" class="btn-stark btn-stark-outline preset-bundle-btn active" data-bundle="STUDY_MODE">
            📚 STUDY//MODE
        </button>
        <button type="button" class="btn-stark btn-stark-outline preset-bundle-btn" data-bundle="COFFEE_MODE">
            ☕ COFFEE//MODE
        </button>
        <button type="button" class="btn-stark btn-stark-outline preset-bundle-btn" data-bundle="GAMER_MODE">
            ⚡ GAMER//MODE
        </button>
    </div>

    <!-- Builder Canvas Layout -->
    <div style="display:grid; grid-template-columns: 1.2fr 1fr; gap:3rem; align-items:start;">
        <!-- Left: Slot Selectors -->
        <div style="display:flex; flex-direction:column; gap:1.8rem;">
            
            <!-- Slot 1: Primary Appliance -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:1.8rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span class="stark-badge badge-lime">SLOT 01</span>
                        <strong style="font-family:var(--font-display); font-size:1.1rem; text-transform:uppercase;">PRIMARY CORE APPLIANCE</strong>
                    </div>
                </div>
                <select class="form-control slot-select" data-slot="1" style="font-weight:bold; font-size:1rem; padding:0.9rem;">
                    <option value="">-- SELECT PRIMARY APPLIANCE --</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= $p['id'] ?>" data-price="<?= $p['discount_price'] ?? $p['price'] ?>" data-watts="<?= $p['power_consumption'] ?>" <?= $p['id'] == 1 ? 'selected' : '' ?>>
                            <?= e($p['name']) ?> — <?= format_price($p['discount_price'] ?? $p['price']) ?> (<?= $p['power_consumption'] ?>W)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Slot 2: Ambient / Atmosphere -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:1.8rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span class="stark-badge badge-cyan">SLOT 02</span>
                        <strong style="font-family:var(--font-display); font-size:1.1rem; text-transform:uppercase;">AMBIENT & CLIMATE TECH</strong>
                    </div>
                </div>
                <select class="form-control slot-select" data-slot="2" style="font-weight:bold; font-size:1rem; padding:0.9rem;">
                    <option value="">-- SELECT AMBIENT TECH --</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= $p['id'] ?>" data-price="<?= $p['discount_price'] ?? $p['price'] ?>" data-watts="<?= $p['power_consumption'] ?>" <?= $p['id'] == 2 ? 'selected' : '' ?>>
                            <?= e($p['name']) ?> — <?= format_price($p['discount_price'] ?? $p['price']) ?> (<?= $p['power_consumption'] ?>W)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Slot 3: Utility / Gadget -->
            <div style="background:var(--bg-card); border:3px solid var(--border-strong); padding:1.8rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <span class="stark-badge badge-yellow">SLOT 03</span>
                        <strong style="font-family:var(--font-display); font-size:1.1rem; text-transform:uppercase;">UTILITY & POWER GADGET</strong>
                    </div>
                </div>
                <select class="form-control slot-select" data-slot="3" style="font-weight:bold; font-size:1rem; padding:0.9rem;">
                    <option value="">-- SELECT UTILITY GADGET --</option>
                    <?php foreach ($allProducts as $p): ?>
                        <option value="<?= $p['id'] ?>" data-price="<?= $p['discount_price'] ?? $p['price'] ?>" data-watts="<?= $p['power_consumption'] ?>" <?= $p['id'] == 14 ? 'selected' : '' ?>>
                            <?= e($p['name']) ?> — <?= format_price($p['discount_price'] ?? $p['price']) ?> (<?= $p['power_consumption'] ?>W)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <!-- Right: Real-time Telemetry & Bundle Summary -->
        <div style="background:#0e0f18; border:3px solid var(--neon-lime); box-shadow:8px 8px 0px #000; padding:2.5rem; position:sticky; top:100px;">
            <span class="stark-badge badge-lime" style="margin-bottom:1rem;">BUNDLE CALCULATION MATRIX</span>
            <h3 style="font-family:var(--font-display); font-size:2rem; font-weight:900; text-transform:uppercase; margin-bottom:1.5rem;">
                SETUP TELEMETRY
            </h3>

            <div style="display:flex; flex-direction:column; gap:1rem; font-family:var(--font-mono); font-size:0.95rem; border-bottom:2px solid var(--border-subtle); padding-bottom:1.5rem; margin-bottom:1.5rem;">
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:var(--text-muted);">COMBINED RATED POWER:</span>
                    <strong style="color:var(--cyber-cyan);" id="builder-watts">0W</strong>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:var(--text-muted);">STANDARD SUBTOTAL:</span>
                    <span id="builder-subtotal">₹0</span>
                </div>
                <div style="display:flex; justify-content:space-between;">
                    <span style="color:var(--neon-lime); font-weight:bold;">BUNDLE DISCOUNT:</span>
                    <strong style="color:var(--neon-lime);" id="builder-discount">-15%</strong>
                </div>
            </div>

            <!-- Final Price -->
            <div style="margin-bottom:2rem;">
                <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--text-dim); text-transform:uppercase;">TOTAL BUNDLE INVESTMENT</div>
                <div style="font-family:var(--font-display); font-size:2.8rem; font-weight:900; color:var(--neon-lime); line-height:1;" id="builder-total">
                    ₹0
                </div>
            </div>

            <button type="button" class="btn-stark" id="btn-add-custom-setup" style="width:100%; font-size:1.15rem; padding:1.1rem;">
                ⚡ ADD COMPLETE SETUP TO CART
            </button>

            <div style="font-family:var(--font-mono); font-size:0.75rem; color:var(--text-dim); text-align:center; margin-top:1rem;">
                FREE EXPRESS DELIVERY & VERIFIED COMPATIBILITY INCLUDED
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
