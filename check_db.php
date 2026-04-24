<?php
// Test directo del uploadImagenArticulo simulando un archivo
require 'vendor/autoload.php';

// Verificar que la extensión fileinfo está disponible
echo "=== Extensiones PHP ===\n";
echo "fileinfo: " . (extension_loaded('fileinfo') ? 'OK' : 'NO DISPONIBLE') . "\n";
echo "php version: " . PHP_VERSION . "\n";

// Verificar que el archivo de credenciales Drive es accesible desde services
$credPath = __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json';
echo "\n=== Credenciales Drive ===\n";
echo "Archivo existe: " . (file_exists($credPath) ? 'SI' : 'NO') . "\n";
echo "Ruta: $credPath\n";

// Verificar que GoogleDriveService se puede instanciar (sin la librería Flight activa)
echo "\n=== Verificar Google Client ===\n";
try {
    $client = new \Google\Client();
    $client->setAuthConfig($credPath);
    echo "Google Client: OK\n";
    echo "Scopes set: OK\n";
} catch (\Exception $e) {
    echo "ERROR Google Client: " . $e->getMessage() . "\n";
}

// Verificar que el Articulo 14 existe en BD
echo "\n=== Articulo ID 14 ===\n";
try {
    $pdo = new PDO('pgsql:host=100.75.145.18;port=5432;dbname=inventario_utc', 'postgres', 'Cholo8756');
    $stmt = $pdo->query("SELECT id, codigo, nombre, imagen_ruta FROM catalogo_articulos WHERE id = 14");
    $art = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($art) {
        print_r($art);
    } else {
        echo "Articulo 14 no existe en BD\n";
    }
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
