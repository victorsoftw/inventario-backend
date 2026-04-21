<?php
$host = '100.75.145.18';
$db   = 'inventario_utc';
$user = 'postgres';
$pass = 'Cholo8756';

try {
    $pdo = new PDO("pgsql:host=$host;port=5432;dbname=$db;", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    
    // Hash correcto para '123'
    $hash = password_hash('123', PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = :hash");
    $stmt->execute(['hash' => $hash]);
    
    echo "Todas las contraseñas han sido actualizadas a '123'. Hash seguro aplicado.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
