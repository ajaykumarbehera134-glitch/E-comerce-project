<?php
/**
 * STARK TECHNOLOGIES — Database Singleton Connection (PDO)
 * Supports MySQL (primary) with automatic SQLite fallback for cloud/Render deployments.
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static ?string $connectionError = null;
    private static string $driver = 'mysql';

    /**
     * Get singleton PDO connection (MySQL primary, SQLite fallback)
     */
    public static function getConnection(): ?PDO {
        if (self::$instance === null) {
            // Try MySQL first
            if (self::tryMySQL()) {
                return self::$instance;
            }
            // If MySQL fails, try SQLite fallback
            if (self::trySQLite()) {
                return self::$instance;
            }
            // Both failed
            return null;
        }
        return self::$instance;
    }

    /**
     * Attempt MySQL connection
     */
    private static function tryMySQL(): bool {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
            ];
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            self::$driver = 'mysql';
            return true;
        } catch (PDOException $e) {
            self::$connectionError = $e->getMessage();
            return false;
        }
    }

    /**
     * Attempt SQLite fallback (used on Render and other cloud hosts without MySQL)
     */
    private static function trySQLite(): bool {
        // Only proceed if pdo_sqlite is available
        if (!in_array('sqlite', PDO::getAvailableDrivers())) {
            self::$connectionError = 'Neither MySQL nor SQLite PDO driver is available.';
            return false;
        }

        try {
            // Use /tmp on Linux (Render) or storage dir
            $dataDir = defined('BASE_PATH') ? BASE_PATH . '/data' : dirname(__DIR__) . '/data';

            // Fallback to /tmp if data dir isn't writable
            if (!is_dir($dataDir)) {
                @mkdir($dataDir, 0755, true);
            }
            if (!is_writable($dataDir)) {
                $dataDir = sys_get_temp_dir();
            }

            $dbFile = $dataDir . '/stark_technologies.sqlite';
            $needsSeed = !file_exists($dbFile);

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
            ];

            self::$instance = new PDO("sqlite:" . $dbFile, null, null, $options);
            // Enable WAL mode for better concurrency
            self::$instance->exec("PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;");
            self::$driver = 'sqlite';
            self::$connectionError = null;

            // Auto-seed if fresh DB
            if ($needsSeed) {
                self::seedSQLite();
            }

            return true;
        } catch (PDOException $e) {
            self::$connectionError = 'SQLite fallback failed: ' . $e->getMessage();
            return false;
        }
    }

    /**
     * Initialize SQLite schema and seed data
     */
    private static function seedSQLite(): void {
        if (self::$instance === null) return;

        $sqlFile = defined('BASE_PATH') ? BASE_PATH . '/database_sqlite.sql' : dirname(__DIR__) . '/database_sqlite.sql';

        if (!file_exists($sqlFile)) {
            // Inline minimal schema if file missing
            self::$instance->exec("
                CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, role TEXT DEFAULT 'customer', phone TEXT, avatar TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP);
                CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, description TEXT, icon TEXT DEFAULT 'zap', badge TEXT DEFAULT 'TECH', sort_order INTEGER DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
                CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, sku TEXT NOT NULL UNIQUE, category_id INTEGER NOT NULL, tagline TEXT, description TEXT NOT NULL, short_desc TEXT NOT NULL, price REAL NOT NULL, discount_price REAL, stock INTEGER NOT NULL DEFAULT 10, rating REAL DEFAULT 5.00, review_count INTEGER DEFAULT 0, power_consumption INTEGER NOT NULL, energy_score INTEGER NOT NULL DEFAULT 85, voltage TEXT DEFAULT '220-240V ~ 50Hz', dimensions TEXT DEFAULT 'Compact', weight TEXT DEFAULT '1.2 kg', features TEXT, specs TEXT, vibes TEXT DEFAULT 'GAMER,STUDY MODE', image TEXT NOT NULL, is_featured INTEGER DEFAULT 0, is_drop INTEGER DEFAULT 0, drop_ends_at DATETIME, badge_text TEXT DEFAULT 'NEW DROP', badge_color TEXT DEFAULT 'lime', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE);
                CREATE TABLE IF NOT EXISTS cart (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, session_id TEXT, product_id INTEGER NOT NULL, quantity INTEGER NOT NULL DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
                CREATE TABLE IF NOT EXISTS wishlist (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, product_id INTEGER NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id, product_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
                CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, order_number TEXT NOT NULL UNIQUE, user_id INTEGER, customer_name TEXT NOT NULL, customer_email TEXT NOT NULL, customer_phone TEXT NOT NULL, shipping_address TEXT NOT NULL, payment_method TEXT DEFAULT 'upi_demo', payment_status TEXT DEFAULT 'completed', order_status TEXT DEFAULT 'PROCESSING', subtotal REAL NOT NULL, discount REAL DEFAULT 0.00, delivery_fee REAL DEFAULT 0.00, total_amount REAL NOT NULL, notes TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL);
                CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, product_id INTEGER, product_name TEXT NOT NULL, price REAL NOT NULL, quantity INTEGER NOT NULL, total REAL NOT NULL, FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL);
                CREATE TABLE IF NOT EXISTS reviews (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NOT NULL, user_id INTEGER, user_name TEXT NOT NULL, rating INTEGER NOT NULL, title TEXT NOT NULL, comment TEXT NOT NULL, status TEXT DEFAULT 'approved', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL);
                CREATE TABLE IF NOT EXISTS coupons (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT NOT NULL UNIQUE, discount_percent INTEGER NOT NULL, max_discount REAL DEFAULT 1000.00, min_order REAL DEFAULT 500.00, is_active INTEGER DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
                CREATE TABLE IF NOT EXISTS addresses (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, full_name TEXT NOT NULL, phone TEXT NOT NULL, address_line1 TEXT NOT NULL, address_line2 TEXT, city TEXT NOT NULL, state TEXT NOT NULL, postal_code TEXT NOT NULL, is_default INTEGER DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
                CREATE TABLE IF NOT EXISTS product_images (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER NOT NULL, image_url TEXT NOT NULL, is_primary INTEGER DEFAULT 0, sort_order INTEGER DEFAULT 0, FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE);
            ");
            return;
        }

        // Parse and execute the SQLite schema file
        $sql = file_get_contents($sqlFile);
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $stmt) {
            if (!empty($stmt)) {
                try {
                    self::$instance->exec($stmt);
                } catch (PDOException $e) {
                    // Skip duplicate insert errors (OR IGNORE handles it, but just in case)
                }
            }
        }

        // Update passwords with fresh PHP-generated hashes
        $adminHash    = password_hash('stark2026', PASSWORD_DEFAULT);
        $customerHash = password_hash('stark2026', PASSWORD_DEFAULT);
        self::$instance->prepare("UPDATE users SET password = ? WHERE role = 'admin'")->execute([$adminHash]);
        self::$instance->prepare("UPDATE users SET password = ? WHERE role = 'customer'")->execute([$customerHash]);
    }

    /**
     * Get the active database driver name ('mysql' or 'sqlite')
     */
    public static function getDriver(): string {
        return self::$driver;
    }

    /**
     * Get last connection error message if any
     */
    public static function getError(): ?string {
        return self::$connectionError;
    }

    /**
     * Check if database connection is alive
     */
    public static function isConnected(): bool {
        return self::getConnection() !== null;
    }

    /**
     * Reset instance (used for testing or re-connection attempts)
     */
    public static function reset(): void {
        self::$instance = null;
        self::$connectionError = null;
        self::$driver = 'mysql';
    }
}
