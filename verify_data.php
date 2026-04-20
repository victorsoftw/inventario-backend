<?php
$host = '100.75.145.18';
$db   = 'inventario_utc';
$user = 'postgres';
$pass = 'Cholo8756';

$dsn = "pgsql:host=$host;port=5432;dbname=$db;";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $tables = [
        'roles', 'usuarios', 'tipos_bien', 'series', 'familias', 
        'catalogo_articulos', 'marcas', 'modelos', 'adscripciones', 
        'edificios', 'espacios', 'bienes', 'folios_siia', 'profesor_identificadores'
    ];
    
    echo "Resumen de datos en la base de datos:\n";
    echo "------------------------------------\n";
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT count(*) FROM $table");
        $count = $stmt->fetchColumn();
        echo str_pad($table, 25) . ": $count registros\n";
    }
    
    echo "\nDetalle de Usuarios:\n";
    $stmt = $pdo->query("SELECT u.id, u.nombre, r.nombre as rol, u.email FROM usuarios u JOIN roles r ON r.id = u.rol_id");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID {$row['id']}: {$row['nombre']} ({$row['rol']}) - {$row['email']}\n";
    }

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
