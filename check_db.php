<?php
require 'vendor/autoload.php';
$config = require 'app/config/config.php'; 
$host = $config['database']['host'] ?? '100.75.145.18'; 
$db = $config['database']['dbname'] ?? 'inventario_utc'; 
$user = $config['database']['user'] ?? 'postgres'; 
$pass = $config['database']['password'] ?? 'Cholo8756'; 

try { 
    $pdo = new PDO("pgsql:host=$host;dbname=$db", $user, $pass); 
    
    echo "--- CHEQUEO DE TABLAS NUEVAS ---\n";
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_name IN ('direcciones_departamentos', 'carreras', 'usuarios_edificios')"); 
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN); 
    echo "Tablas encontradas (deben ser 3): " . implode(', ', $tables) . "\n\n"; 
    
    echo "--- CHEQUEO DE COLUMNAS EN EDIFICIOS ---\n";
    $stmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='edificios'"); 
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN); 
    echo "Columnas: " . implode(', ', $columns) . "\n"; 
    
} catch (Exception $e) { 
    echo "Error de BD: " . $e->getMessage(); 
}
