<?php
// Database configuration
define('DB_HOST', 'sql302.infinityfree.com');
define('DB_NAME', 'if0_41449359_business_dashboard');
define('DB_USER', 'if0_41449359');
define('DB_PASS', 'Iradi2002');

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT, // Changed from EXCEPTION to SILENT
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            // Log error to file instead of displaying
            error_log("Database connection failed: " . $e->getMessage());
            // Don't show error to users
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// Helper function to get PDO connection
function getDB() {
    return Database::getInstance()->getConnection();
}
?>