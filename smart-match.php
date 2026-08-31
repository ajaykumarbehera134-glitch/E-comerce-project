<?php
/**
 * STARK TECHNOLOGIES — STARK SMART MATCH ⚡ Rule-Based Recommendation Engine
 */

$pageTitle = 'STARK SMART MATCH ⚡ // RULE-BASED RECOMMENDATION ENGINE';
$pageDesc = 'Custom algorithmic appliance match engine. Configure your budget, purpose, and style to build the ultimate high-efficiency gear setup.';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:1440px; margin:3rem auto 6rem; padding:0 1.5rem;">
    <!-- Wizard Header -->
    <div class="section-header">
        <span class="section-badge" style="background:var(--cyber-cyan);">ALGORITHMIC SYSTEM MATCH</span>
        <h1 class="section-title">
            STARK <span class="accent-cyan">SMART MATCH</span> ⚡
        </h1>
        <p class="section-desc">
            A 100% deterministic rule-based recommendation engine. Match your room setup with real-world energy efficiency and bundled savings.
        </p>
    </div>

    <!-- Interactive Configurator Wizard Card -->
    <div id="smart-match-wizard" style="background:var(--bg-card); border:3px solid var(--neon-lime); box-shadow:10px 10px 0px #000; padding:2.5rem; margin-bottom:3rem;">
        
        <!-- Step 1: Budget Selection -->
        <div style="margin-bottom:2.5rem;">
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1rem;">
                <span class="stark-badge badge-lime">STEP 01</span>
                <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:800; text-transform:uppercase;">CHOOSE YOUR BUDGET</h3>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:1rem;">
                <button type="button" class="btn-stark btn-stark-outline budget-option" data-budget="1000">₹1,000</button>
                <button type="button" class="btn-stark btn-stark-outline budget-option" data-budget="3000">₹3,000</button>
                <button type="button" class="btn-stark btn-stark-outline budget-option active" data-budget="5000">₹5,000</button>
                <button type="button" class="btn-stark btn-stark-outline budget-option" data-budget="10000">₹10,000+</button>
            </div>
        </div>

        <!-- Step 2: Purpose Selection -->
        <div style="margin-bottom:2.5rem;">
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1rem;">
                <span class="stark-badge badge-cyan">STEP 02</span>
                <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:800; text-transform:uppercase;">CHOOSE YOUR PURPOSE</h3>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:1rem;">
                <button type="button" class="btn-stark btn-stark-outline purpose-option active" data-purpose="Gaming">GAMING</button>
                <button type="button" class="btn-stark btn-stark-outline purpose-option" data-purpose="Study">STUDY</button>
                <button type="button" class="btn-stark btn-stark-outline purpose-option" data-purpose="Kitchen">KITCHEN</button>
                <button type="button" class="btn-stark btn-stark-outline purpose-option" data-purpose="Coffee">COFFEE</button>
                <button type="button" class="btn-stark btn-stark-outline purpose-option" data-purpose="Relaxation">RELAXATION</button>
                <button type="button" class="btn-stark btn-stark-outline purpose-option" data-purpose="Room Setup">ROOM SETUP</button>
            </div>
        </div>

        <!-- Step 3: Aesthetic Style Selection -->
        <div style="margin-bottom:2.5rem;">
            <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1rem;">
                <span class="stark-badge badge-pink">STEP 03</span>
                <h3 style="font-family:var(--font-display); font-size:1.3rem; font-weight:800; text-transform:uppercase;">CHOOSE YOUR AESTHETIC STYLE</h3>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:1rem;">
                <button type="button" class="btn-stark btn-stark-outline style-option" data-style="Minimal">MINIMAL</button>
                <button type="button" class="btn-stark btn-stark-outline style-option active" data-style="Neon">NEON</button>
                <button type="button" class="btn-stark btn-stark-outline style-option" data-style="Premium">PREMIUM</button>
                <button type="button" class="btn-stark btn-stark-outline style-option" data-style="Compact">COMPACT</button>
                <button type="button" class="btn-stark btn-stark-outline style-option" data-style="Power User">POWER USER</button>
            </div>
        </div>

        <!-- Calculate Trigger -->
        <button type="button" class="btn-stark" id="btn-run-smart-match" style="width:100%; font-size:1.2rem; padding:1.2rem;">
            ⚡ COMPUTE YOUR STARK SETUP
        </button>
    </div>

    <!-- Results Container (Injected via JS) -->
    <div id="smart-match-results">
        <!-- Dynamically rendered -->
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
