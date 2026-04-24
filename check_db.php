<?php
require 'vendor/autoload.php';

spl_autoload_register(function($class) {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) require_once $file;
});

// No redeclarar Flight - usar directamente Google Client
$credPath = __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json';
$folderId = '1MmzuPKtS-qX95TqWRgqU2vbsdhkkBgkP';

try {
    $tmpImg = sys_get_temp_dir() . '/test_drive.png';
    $img = imagecreatetruecolor(100, 50);
    imagefill($img, 0, 0, imagecolorallocate($img, 0, 120, 200));
    imagepng($img, $tmpImg);
    imagedestroy($img);
    echo "Imagen creada OK - " . filesize($tmpImg) . " bytes\n";

    $client = new \Google\Client();
    $client->setAuthConfig($credPath);
    $client->addScope(\Google\Service\Drive::DRIVE_FILE);
    
    $service  = new \Google\Service\Drive($client);
    $metadata = ['name' => 'TEST_check_' . time() . '.png'];
    if ($folderId) $metadata['parents'] = [$folderId];
    
    $fileMetadata = new \Google\Service\Drive\DriveFile($metadata);
    $content      = file_get_contents($tmpImg);
    
    echo "Intentando subir a Drive folder: $folderId\n";
    
    $file = $service->files->create($fileMetadata, [
        'data'       => $content,
        'mimeType'   => 'image/png',
        'uploadType' => 'multipart',
        'fields'     => 'id, webViewLink',
    ]);
    
    echo "\n✅ SUBIDA EXITOSA!\n";
    echo "File ID: " . $file->id . "\n";
    echo "URL: " . $file->webViewLink . "\n";
    
    // Dar permiso público
    try {
        $perm = new \Google\Service\Drive\Permission(['type'=>'anyone','role'=>'reader']);
        $service->permissions->create($file->id, $perm);
        echo "Permiso público: OK\n";
    } catch (\Exception $ep) {
        echo "Permiso público: FALLÓ (" . $ep->getMessage() . ")\n";
    }
    unlink($tmpImg);
    
} catch (\Google\Service\Exception $e) {
    echo "\n❌ GOOGLE API ERROR:\n";
    $errors = $e->getErrors();
    if ($errors) {
        foreach ($errors as $err) {
            echo "  reason:  " . ($err['reason'] ?? '?') . "\n";
            echo "  message: " . ($err['message'] ?? '?') . "\n";
        }
    }
    echo "HTTP: " . $e->getCode() . "\n";
} catch (\Exception $e) {
    echo "\n❌ " . get_class($e) . ":\n" . substr($e->getMessage(), 0, 600) . "\n";
}
