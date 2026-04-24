<?php
require 'vendor/autoload.php';

spl_autoload_register(function($class) {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) require_once $file;
});

// Configurar Flight
\Flight::set('config', [
    'google_drive' => [
        'folder_id' => '1MNlvtMERae3Xv3tR5JMzVB4AN6auGsgV',
        'credentials_path' => __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json'
    ]
]);

echo "Probando subida a Drive con GoogleDriveService (debería usar OAuth2 automáticamente)\n\n";

try {
    // Crear imagen
    $tmpImg = sys_get_temp_dir() . '/test_' . time() . '.png';
    $img = imagecreatetruecolor(200, 80);
    imagefill($img, 0, 0, imagecolorallocate($img, 30, 100, 200));
    imagestring($img, 5, 10, 30, 'OAUTH2 TEST', imagecolorallocate($img, 255, 255, 255));
    imagepng($img, $tmpImg);
    imagedestroy($img);
    
    echo "1. Inicializando servicio...\n";
    $service = new \app\services\GoogleDriveService();
    
    echo "2. Subiendo imagen...\n";
    $url = $service->uploadFile($tmpImg, 'TEST_OAUTH_' . time() . '.png', 'image/png');
    
    echo "\n✅ SUBIDA EXITOSA!\n";
    echo "   URL: $url\n\n";
    
    unlink($tmpImg);
    
} catch (\Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
}
