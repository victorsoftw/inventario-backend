<?php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/config/Database.php';

echo "Probando conexión a PostgreSQL...\n\n";

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->query("SELECT version()");
    $version = $stmt->fetch();
    echo "✅ Conexión exitosa\n";
    echo $version['version'] . "\n\n";
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM bienes");
    $result = $stmt->fetch();
    echo "Total de bienes: " . $result['total'] . "\n";
    
} catch(Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
