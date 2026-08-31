<?php
/**
 * STARK TECHNOLOGIES — Database Singleton Connection (PDO)
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static ?string $connectionError = null;

    /**
     * Get singleton PDO connection
     */
    public static function getConnection(): ?PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_PERSISTENT         => false,
                ];

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                self::$connectionError = $e->getMessage();
                // Attempt connection without dbname in case DB needs to be created
                try {
                    $dsnRoot = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                    $rootPdo = new PDO($dsnRoot, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    // Check if DB exists
                    $stmt = $rootPdo->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
                    if (!$stmt->fetch()) {
                        // DB not yet created, auto-seed if possible or redirect to installer
                        self::$connectionError = "Database '" . DB_NAME . "' does not exist. Please run install.php.";
                    }
                } catch (Exception $inner) {
                    self::$connectionError = $e->getMessage();
                }
                return null;
            }
        }
        return self::$instance;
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
}
