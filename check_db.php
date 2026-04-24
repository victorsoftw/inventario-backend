<?php
require 'vendor/autoload.php';
try {
    $pdo = new PDO('pgsql:host=100.75.145.18;port=5432;dbname=inventario_utc', 'postgres', 'Cholo8756');
    
    // Verificar columna imagen en catalogo_articulos
    $r = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name='catalogo_articulos' ORDER BY ordinal_position");
    echo "=== catalogo_articulos ===\n";
    foreach ($r->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "{$row['column_name']} | {$row['data_type']}\n";
    }
    
    // Verificar que el archivo de credenciales Drive es válido JSON
    $jsonPath = __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json';
    echo "\n=== Drive credentials ===\n";
    if (file_exists($jsonPath)) {
        $json = json_decode(file_get_contents($jsonPath), true);
        echo "Archivo: OK\n";
        echo "type: " . ($json['type'] ?? 'N/A') . "\n";
        echo "project_id: " . ($json['project_id'] ?? 'N/A') . "\n";
        echo "client_email: " . ($json['client_email'] ?? 'N/A') . "\n";
    } else {
        echo "NO EXISTE en: $jsonPath\n";
    }
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage();
}
