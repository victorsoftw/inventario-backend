<?php
$host = '100.75.145.18';
$db   = 'inventario_utc';
$user = 'postgres';
$pass = 'Cholo8756';

$dsn = "pgsql:host=$host;port=5432;dbname=$db;";

try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    echo "Purgando la base de datos para v7.0...\n";
    $pdo->exec("DROP SCHEMA public CASCADE; CREATE SCHEMA public; GRANT ALL ON SCHEMA public TO postgres; GRANT ALL ON SCHEMA public TO public;");
    echo "Base de datos purgada.\n";

    echo "Ejecutando diseno_base_datos_masnueva.sql (v7.0)...\n";
    $sql = file_get_contents('diseno_base_datos_masnueva.sql');
    
    // Ejecutar el script SQL completo
    $pdo->exec($sql);
    
    echo "Base de datos v7.0 creada y poblada exitosamente.\n";

} catch (PDOException $e) {
    echo "ERROR GLOBAL: " . $e->getMessage() . "\n";
}
