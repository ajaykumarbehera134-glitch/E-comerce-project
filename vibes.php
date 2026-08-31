<?php
/**
 * STARK TECHNOLOGIES — Interactive Vibe Selector Experience
 */

$pageTitle = 'WHAT\'S YOUR VIBE? // STARK TECHNOLOGIES';
$pageDesc = 'Discover curated appliance ecosystems tailored to your aesthetic: Gamer, Study Mode, Night Owl, Coffee Core, Minimal, and Party Mode.';

require_once __DIR__ . '/includes/header.php';

$activeVibe = strtoupper(trim($_GET['vibe'] ?? 'GAMER'));
$validVibes = ['GAMER', 'STUDY MODE', 'NIGHT OWL', 'COFFEE CORE', 'MINIMAL', 'PARTY MODE'];
if (!in_array($activeVibe, $validVibes)) {
    $activeVibe = 'GAMER';
}

$db = Database::getConnection();
$vibeProducts = [];

if ($db) {
    $wildcard = '%' . $activeVibe . '%';
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE p.vibes LIKE ?
        ORDER BY p.is_featured DESC, p.rating DESC
    ");
    $stmt->execute([$wildcard]);
    $vibeProducts = $stmt->fetchAll();
}
?>

<div style="max-width:1440px; margin:3rem auto 5rem; padding:0 1.5rem;">
    <!-- Vibe Hero Header -->
    <div class="section-header">
        <span class="section-badge">ATMOSPHERIC CONFIGURATOR</span>
        <h1 class="section-title">
            WHAT'S YOUR <span class="accent-lime">VIBE?</span>
        </h1>
        <p class="section-desc">
            Select your space's signature frequency. Our neural matrix recalibrates the visual atmosphere and pairs you with high-voltage appliance setups.
        </p>
    </div>

    <!-- 6 Vibe Buttons -->
    <div class="vibe-pills-bar">
        <a href="<?= BASE_URL ?>/vibes.php?vibe=GAMER" class="vibe-pill <?= $activeVibe === 'GAMER' ? 'active' : '' ?>">⚡ GAMER</a>
        <a href="<?= BASE_URL ?>/vibes.php?vibe=STUDY+MODE" class="vibe-pill <?= $activeVibe === 'STUDY MODE' ? 'active' : '' ?>">📚 STUDY MODE</a>
        <a href="<?= BASE_URL ?>/vibes.php?vibe=NIGHT+OWL" class="vibe-pill <?= $activeVibe === 'NIGHT OWL' ? 'active' : '' ?>">🌙 NIGHT OWL</a>
        <a href="<?= BASE_URL ?>/vibes.php?vibe=COFFEE+CORE" class="vibe-pill <?= $activeVibe === 'COFFEE CORE' ? 'active' : '' ?>">☕ COFFEE CORE</a>
        <a href="<?= BASE_URL ?>/vibes.php?vibe=MINIMAL" class="vibe-pill <?= $activeVibe === 'MINIMAL' ? 'active' : '' ?>">◻ MINIMAL</a>
        <a href="<?= BASE_URL ?>/vibes.php?vibe=PARTY+MODE" class="vibe-pill <?= $activeVibe === 'PARTY MODE' ? 'active' : '' ?>">🎉 PARTY MODE</a>
    </div>

    <!-- Active Vibe Manifest Banner -->
    <div style="background:#0e0f18; border:3px solid var(--border-strong); box-shadow:8px 8px 0px #000; padding:2rem 2.5rem; margin-bottom:3.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1.5rem;">
        <div>
            <div style="font-family:var(--font-mono); font-size:0.8rem; color:var(--cyber-cyan);">ACTIVE AESTHETIC PROTOCOL:</div>
            <h2 style="font-family:var(--font-display); font-size:2.2rem; font-weight:900; text-transform:uppercase; color:var(--neon-lime);">
                <?= e($activeVibe) ?> // GEAR MATRIX
            </h2>
            <p style="color:var(--text-muted); font-size:0.95rem;">
                <?= match($activeVibe) {
                    'GAMER' => 'High-lumen RGB backlighting, asymmetric monitor illumination, and beat-reactive audio immersion.',
                    'STUDY MODE' => 'Zero-flicker CRI>95 eye protection, ultra-quiet <22dB aerodynamic cooling, and clean GaN power.',
                    'NIGHT OWL' => 'Warm tunable ambient luminescence, personal desk cooling, and quiet thermal drink extraction.',
                    'COFFEE CORE' => 'PID precision 93°C coffee extraction, 3-speed microfoam frothing, and 1°C gooseneck kettles.',
                    'MINIMAL' => 'Monochrome unibody geometry, hidden touch sliders, and compact multi-functional tech.',
                    default => '360° neon visualizers, high-RPM portable blenders, and high-energy party appliances.'
                } ?>
            </p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/smart-match.php?purpose=<?= urlencode($activeVibe) ?>" class="btn-stark btn-stark-cyan">
                BUILD BUNDLE WITH SMART MATCH ⚡
            </a>
        </div>
    </div>

    <!-- Vibe Products Grid -->
    <div class="products-grid">
        <?php
        if (!empty($vibeProducts)) {
            foreach ($vibeProducts as $p) {
                echo render_product_card($p);
            }
        } else {
            echo "<p style='color:var(--text-muted); text-align:center;'>No products tagged with this vibe yet.</p>";
        }
        ?>
    </div>
</div>

<script>
document.body.dataset.vibe = "<?= e($activeVibe) ?>";
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
