<?php
/**
 * ZestFlow - Database Connection Handler (PDO Singleton)
 * 
 * Provides centralized database connection management using PDO,
 * enforcing secure parameter binding, UTF-8 charset, and exception handling.
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Private clone method to prevent cloning of the instance
     */
    private function __clone() {}

    /**
     * Get the PDO Database connection instance
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                "mysql:host=%s;port=%s;dbname=%s;charset=%s",
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Log error if in production or output user-friendly message
                if (APP_ENV === 'development') {
                    die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
                } else {
                    error_log("Database Connection Error: " . $e->getMessage());
                    die("Service temporarily unavailable. Please try again later.");
                }
            }
        }

        return self::$instance;
    }

    /**
     * Helper to test if database connection is active and valid
     * 
     * @return bool
     */
    public static function testConnection(): bool {
        try {
            $db = self::getConnection();
            $stmt = $db->query("SELECT 1");
            return $stmt !== false;
        } catch (PDOException $e) {
            return false;
        }
    }
}
