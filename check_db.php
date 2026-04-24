<?php
require 'vendor/autoload.php';

$credPath = __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json';
$folderId = '1MmzuPKtS-qX95TqWRgqU2vbsdhkkBgkP';

$json = json_decode(file_get_contents($credPath), true);
echo "Service Account: " . $json['client_email'] . "\n";
echo "Folder ID: $folderId\n\n";

try {
    $tmpImg = sys_get_temp_dir() . '/test_drive.png';
    $img = imagecreatetruecolor(100, 50);
    imagefill($img, 0, 0, imagecolorallocate($img, 0, 120, 200));
    imagepng($img, $tmpImg);
    imagedestroy($img);

    $client = new \Google\Client();
    $client->setAuthConfig($credPath);
    // Scope DRIVE en lugar de DRIVE_FILE — permite Shared Drives
    $client->addScope(\Google\Service\Drive::DRIVE);
    
    $service  = new \Google\Service\Drive($client);
    $metadata = new \Google\Service\Drive\DriveFile([
        'name'    => 'TEST_shared_drive_' . time() . '.png',
        'parents' => [$folderId],
    ]);
    
    echo "Intentando subir con scope DRIVE y supportsAllDrives=true...\n";
    
    $file = $service->files->create($metadata, [
        'data'              => file_get_contents($tmpImg),
        'mimeType'          => 'image/png',
        'uploadType'        => 'multipart',
        'fields'            => 'id, webViewLink',
        'supportsAllDrives' => true,  // ← clave para Shared Drives
    ]);
    
    echo "\n✅ SUBIDA EXITOSA!\n";
    echo "ID: " . $file->id . "\n";
    echo "URL: " . $file->webViewLink . "\n";
    
    unlink($tmpImg);
    
} catch (\Google\Service\Exception $e) {
    $errors = $e->getErrors();
    echo "\n❌ Google API Error:\n";
    echo "  reason:  " . ($errors[0]['reason'] ?? '?') . "\n";
    echo "  message: " . ($errors[0]['message'] ?? '?') . "\n";
    echo "  HTTP:    " . $e->getCode() . "\n\n";
    echo "SOLUCIÓN: La carpeta '$folderId' debe estar dentro de un Shared Drive.\n";
    echo "  1. Ve a drive.google.com → Haz clic en '+ Nuevo' → 'Shared Drive'\n";
    echo "  2. Abre el Shared Drive → Agrega miembro: " . ($json['client_email'] ?? '?') . " con rol 'Editor'\n";
    echo "  3. Crea una carpeta dentro del Shared Drive\n";
    echo "  4. Copia el ID de esa carpeta y pon en config.php → google_drive.folder_id\n";
} catch (\Exception $e) {
    echo "\n❌ " . get_class($e) . ": " . $e->getMessage() . "\n";
}
