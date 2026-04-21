<?php
$host = '100.75.145.18';
$db   = 'inventario_utc';
$user = 'postgres';
$pass = 'Cholo8756';

try {
    $pdo = new PDO("pgsql:host=$host;port=5432;dbname=$db;", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $pdo->query("SELECT nombre, permisos FROM roles");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($roles as $r) {
        echo "Rol: " . $r['nombre'] . "\nPermisos: " . $r['permisos'] . "\n\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
