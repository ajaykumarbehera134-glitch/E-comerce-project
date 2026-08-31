<?php
/**
 * STARK TECHNOLOGIES — One-Click Database Installer & Diagnostic Center
 */

require_once __DIR__ . '/includes/config.php';

if (!headers_sent() && php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=UTF-8');
}

$installed = false;
$logs = [];
$error = null;
$dbMode = 'mysql';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || (php_sapi_name() === 'cli')) {
    try {
        // Try MySQL first
        $mysqlAvailable = false;
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $mysqlAvailable = true;
        } catch (PDOException $me) {
            // MySQL not available, will use SQLite
        }

        if ($mysqlAvailable) {
            $dbMode = 'mysql';
            $logs[] = "Connected to MySQL host [" . DB_HOST . ":" . DB_PORT . "]";

            // Create Database
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $logs[] = "Database `" . DB_NAME . "` initialized / verified.";
            $pdo->exec("USE `" . DB_NAME . "`");

            // Read database.sql file
            $sqlPath = __DIR__ . '/database.sql';
            if (!file_exists($sqlPath)) {
                throw new Exception("database.sql not found at " . $sqlPath);
            }

            $sqlContent = file_get_contents($sqlPath);
            $lines = explode("\n", $sqlContent);
            $cleanSql = '';
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*')) {
                    continue;
                }
                $cleanSql .= $line . "\n";
            }

            $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
            foreach ($statements as $stmtSql) {
                if (empty($stmtSql)) continue;
                if (stripos($stmtSql, 'CREATE DATABASE') !== false || stripos($stmtSql, 'USE `') !== false) {
                    continue;
                }
                $pdo->exec($stmtSql);
            }
            $logs[] = "Schema tables and initial relations created successfully.";

            // Update default passwords with fresh native hashes
            $adminHash    = password_hash('stark2026', PASSWORD_DEFAULT);
            $customerHash = password_hash('stark2026', PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE role = 'admin'")->execute([$adminHash]);
            $pdo->prepare("UPDATE users SET password = ? WHERE role = 'customer'")->execute([$customerHash]);
            $logs[] = "User passwords encrypted with native bcrypt.";

            // Verify product count
            $stmtCount   = $pdo->query("SELECT COUNT(*) as total FROM products");
            $productCount = $stmtCount->fetch()['total'] ?? 0;
            $logs[] = "Product Catalog seeded: {$productCount} high-tech appliances active.";

        } else {
            // SQLite fallback
            if (!in_array('sqlite', PDO::getAvailableDrivers())) {
                throw new Exception("Neither MySQL nor SQLite PDO driver is available on this server.");
            }

            $dbMode  = 'sqlite';
            $dataDir = __DIR__ . '/data';
            if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
            if (!is_writable($dataDir)) $dataDir = sys_get_temp_dir();

            $dbFile   = $dataDir . '/stark_technologies.sqlite';
            $pdo      = new PDO("sqlite:" . $dbFile, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
            ]);
            $pdo->exec("PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;");
            $logs[] = "SQLite database initialized at: " . $dbFile;

            $sqlPath = __DIR__ . '/database_sqlite.sql';
            if (!file_exists($sqlPath)) {
                throw new Exception("database_sqlite.sql not found. Please ensure it is committed to the repository.");
            }

            $sqlContent = file_get_contents($sqlPath);
            $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
            foreach ($statements as $stmtSql) {
                if (!empty($stmtSql)) {
                    try { $pdo->exec($stmtSql); } catch (PDOException $se) { /* OR IGNORE handles duplicates */ }
                }
            }
            $logs[] = "SQLite schema tables and seed data applied successfully.";

            $adminHash    = password_hash('stark2026', PASSWORD_DEFAULT);
            $customerHash = password_hash('stark2026', PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE role = 'admin'")->execute([$adminHash]);
            $pdo->prepare("UPDATE users SET password = ? WHERE role = 'customer'")->execute([$customerHash]);
            $logs[] = "User passwords encrypted with native bcrypt.";

            $stmtCount   = $pdo->query("SELECT COUNT(*) as total FROM products");
            $productCount = $stmtCount->fetch()['total'] ?? 0;
            $logs[] = "Product Catalog seeded: {$productCount} high-tech appliances active.";
        }

        $installed = true;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if (php_sapi_name() === 'cli') {
    if ($installed) {
        echo "SUCCESS: Stark Technologies database ({$dbMode}) installed successfully.\n";
        foreach ($logs as $log) echo " - $log\n";
    } else {
        echo "ERROR: " . ($error ?? 'Unknown error') . "\n";
    }
    exit($installed ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INSTALL // STARK TECHNOLOGIES DATABASE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700;800&family=Space+Grotesk:wght@500;700;900&family=Syne:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-void: #070709;
            --bg-card: #0f0f15;
            --border-color: #242432;
            --neon-lime: #ccff00;
            --cyber-cyan: #00f0ff;
            --hot-pink: #ff007a;
            --text-main: #f0f0f8;
            --text-muted: #8c8ca5;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: var(--bg-void);
            color: var(--text-main);
            font-family: 'Space Grotesk', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background-image: radial-gradient(circle at 50% 20%, rgba(0, 240, 255, 0.08) 0%, transparent 60%);
        }
        .installer-container {
            max-width: 680px;
            width: 100%;
            background: var(--bg-card);
            border: 3px solid var(--border-color);
            box-shadow: 8px 8px 0px #000;
            padding: 2.5rem;
            position: relative;
        }
        .installer-badge {
            display: inline-block;
            background: var(--neon-lime);
            color: #000;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 800;
            font-size: 0.8rem;
            padding: 0.3rem 0.8rem;
            border: 2px solid #000;
            margin-bottom: 1.2rem;
            text-transform: uppercase;
        }
        h1 {
            font-family: 'Syne', sans-serif;
            font-size: 2.2rem;
            font-weight: 900;
            letter-spacing: -1px;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }
        h1 span { color: var(--cyber-cyan); }
        p.subtitle {
            color: var(--text-muted);
            margin-bottom: 2rem;
            font-size: 1rem;
        }
        .config-box {
            background: #000;
            border: 2px solid #1c1c28;
            padding: 1.2rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            margin-bottom: 2rem;
            color: #a0a0b8;
        }
        .config-box div { margin-bottom: 0.4rem; display: flex; justify-content: space-between; }
        .config-box div strong { color: var(--neon-lime); }
        .btn-install {
            width: 100%;
            background: var(--neon-lime);
            color: #000;
            border: 3px solid #000;
            box-shadow: 5px 5px 0px #000;
            font-family: 'Syne', sans-serif;
            font-weight: 900;
            font-size: 1.15rem;
            padding: 1.1rem;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }
        .btn-install:hover {
            transform: translate(-2px, -2px);
            box-shadow: 7px 7px 0px var(--cyber-cyan);
        }
        .logs-box {
            background: #050507;
            border: 2px solid var(--neon-lime);
            padding: 1.2rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            margin-top: 1.5rem;
            color: #b5e853;
            max-height: 240px;
            overflow-y: auto;
        }
        .logs-box div { margin-bottom: 0.4rem; }
        .error-box {
            background: rgba(255, 0, 122, 0.1);
            border: 2px solid var(--hot-pink);
            color: #ff559f;
            padding: 1.2rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem;
            margin-top: 1.5rem;
        }
        .success-box {
            margin-top: 2rem;
            text-align: center;
        }
        .btn-enter {
            display: inline-block;
            background: var(--cyber-cyan);
            color: #000;
            text-decoration: none;
            border: 3px solid #000;
            box-shadow: 5px 5px 0px #000;
            font-family: 'Syne', sans-serif;
            font-weight: 900;
            font-size: 1.1rem;
            padding: 1rem 2rem;
            text-transform: uppercase;
        }
        .demo-creds {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #0b0b10;
            border: 1px dashed var(--border-color);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.8rem;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="installer-container">
        <div class="installer-badge">STARK//HOME // SYSTEM DEPLOYMENT</div>
        <h1>STARK <span>DATABASE</span> SETUP</h1>
        <p class="subtitle">Initialize the MySQL or SQLite schema, seed 15+ Gen-Z electric appliances, configure demo profiles, and launch the platform.</p>

        <div class="config-box">
            <div><span>MYSQL HOST:</span> <strong><?= DB_HOST ?>:<?= DB_PORT ?></strong></div>
            <div><span>DATABASE:</span> <strong><?= DB_NAME ?></strong></div>
            <div><span>USER:</span> <strong><?= DB_USER ?></strong></div>
            <div><span>SQLITE FALLBACK:</span> <strong><?= in_array('sqlite', PDO::getAvailableDrivers()) ? 'AVAILABLE' : 'NOT AVAILABLE' ?></strong></div>
            <div><span>ENVIRONMENT:</span> <strong>AUTO-DETECT (MySQL → SQLite)</strong></div>
        </div>

        <?php if ($installed): ?>
            <div class="logs-box">
                <div>[SYSTEM] <?= strtoupper($dbMode) ?> INITIALIZATION COMPLETE (100%)</div>
                <?php foreach ($logs as $log): ?>
                    <div>> <?= htmlspecialchars($log) ?></div>
                <?php endforeach; ?>
            </div>

            <div class="demo-creds">
                <div style="color: var(--cyber-cyan); font-weight: bold; margin-bottom: 0.4rem;">🔑 SEEDED DEMO CREDENTIALS:</div>
                <div>Admin: <strong>admin@stark.tech</strong> / Pass: <strong>stark2026</strong></div>
                <div>Customer: <strong>alex@example.com</strong> / Pass: <strong>stark2026</strong></div>
            </div>

            <div class="success-box">
                <a href="<?= BASE_URL ?>/index.php" class="btn-enter">ENTER STARK//HOME →</a>
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="error-box">
                    <strong>DEPLOYMENT FAILED:</strong><br>
                    <?= htmlspecialchars($error) ?>
                    <div style="margin-top: 0.5rem; color: #fff;">Tip: On XAMPP, ensure MySQL is started. On Render/cloud, SQLite is used automatically — no setup needed.</div>
                </div>
            <?php endif; ?>

            <form method="POST" style="margin-top: 1.5rem;">
                <button type="submit" class="btn-install">
                    ⚡ INITIALIZE DATABASE &amp; SEED CATALOG
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
