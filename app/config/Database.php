<?php

class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        // Cargar configuración de Flight PHP
        $config = include __DIR__ . '/config.php';
        $db = $config['database'];
        
        try {
            $dsn = "pgsql:host={$db['host']};port={$db['port']};dbname={$db['dbname']}";
            
            $this->conn = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
        } catch(PDOException $e) {
            die("Error de conexión a PostgreSQL: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}