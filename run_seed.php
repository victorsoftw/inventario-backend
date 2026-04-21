<?php
$host = '100.75.145.18';
$db   = 'inventario_utc';
$user = 'postgres';
$pass = 'Cholo8756';

$dsn = "pgsql:host=$host;port=5432;dbname=$db;";

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    echo "Limpiando datos viejos para mantener integridad...\n";
    // Disable constraints temporarily or delete backwards
    $tables = [
        'prestamo_bienes', 'prestamos', 'resguardos', 'bienes', 
        'responsables_espacio', 'profesor_identificadores', 'folios_siia', 
        'usuarios'
    ];
    // No borraremos catálogos ni espacios porque tal vez no interfieran si insertamos con UPDATE o si están vacíos.
    // Bueno, TRUNCATE CASCADE es más seguro para pruebas:
    $pdo->exec("TRUNCATE TABLE prestamo_bienes, prestamos, resguardos, bienes CASCADE;");
    $pdo->exec("TRUNCATE TABLE responsables_espacio, profesor_identificadores, folios_siia, usuarios CASCADE;");
    // También limpiamos catalogos y edificios para reiniciar con los oficiales de 2025
    $pdo->exec("TRUNCATE TABLE catalogo_articulos, catalogo_familias, catalogo_series, espacios, edificios CASCADE;");

    echo "Tablas purgadas. Ejecutando seed_2025.sql...\n";
    $sql = file_get_contents('seed_2025.sql');
    
    // Ejecutar el script SQL completo
    $pdo->exec($sql);
    
    echo "Seed 2025 poblado exitosamente. Entorno listo para pruebas de Postman.\n";

} catch (PDOException $e) {
    echo "ERROR GLOBAL: " . $e->getMessage() . "\n";
}
