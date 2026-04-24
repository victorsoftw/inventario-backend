<?php
require 'vendor/autoload.php';

$credPath = __DIR__ . '/app/config/inventarioutc-backend-2da967ce4dd3.json';
$folderId = '1MNlvtMERae3Xv3tR5JMzVB4AN6auGsgV'; // carpeta 'imagenes' compartida con SA

$json = json_decode(file_get_contents($credPath), true);
echo "Service Account : " . $json['client_email'] . "\n";
echo "Carpeta Drive   : $folderId\n\n";

try {
    // Crear imagen de prueba
    $tmpImg = sys_get_temp_dir() . '/test_' . time() . '.png';
    $img = imagecreatetruecolor(200, 80);
    $bg  = imagecolorallocate($img, 30, 100, 200);
    $fg  = imagecolorallocate($img, 255, 255, 255);
    imagefill($img, 0, 0, $bg);
    imagestring($img, 5, 10, 30, 'TEST INVENTARIO UTC', $fg);
    imagepng($img, $tmpImg);
    imagedestroy($img);
    echo "Imagen tmp: $tmpImg (" . filesize($tmpImg) . " bytes)\n\n";

    $client = new \Google\Client();
    $client->setAuthConfig($credPath);
    $client->addScope(\Google\Service\Drive::DRIVE);

    $service  = new \Google\Service\Drive($client);
    $metadata = new \Google\Service\Drive\DriveFile([
        'name'    => 'TEST_inventario_' . date('Y-m-d_H-i-s') . '.png',
        'parents' => [$folderId],
    ]);

    echo "Subiendo a Drive...\n";
    $file = $service->files->create($metadata, [
        'data'              => file_get_contents($tmpImg),
        'mimeType'          => 'image/png',
        'uploadType'        => 'multipart',
        'fields'            => 'id, webViewLink, name',
        'supportsAllDrives' => true,
    ]);

    echo "✅ SUBIDA EXITOSA\n";
    echo "   ID  : " . $file->id . "\n";
    echo "   URL : " . $file->webViewLink . "\n";
    echo "   Nombre: " . $file->name . "\n\n";

    // Intentar permiso público
    try {
        $perm = new \Google\Service\Drive\Permission(['type' => 'anyone', 'role' => 'reader']);
        $service->permissions->create($file->id, $perm, ['supportsAllDrives' => true]);
        echo "🔓 Permiso público: OK\n";
    } catch (\Exception $ep) {
        echo "⚠️  Permiso público: FALLÓ (carpeta restringida) — archivo subido igualmente.\n";
        echo "   Error: " . $ep->getMessage() . "\n";
    }

    unlink($tmpImg);

} catch (\Google\Service\Exception $e) {
    $errors = $e->getErrors();
    $reason  = $errors[0]['reason']  ?? '?';
    $message = $errors[0]['message'] ?? $e->getMessage();
    echo "❌ Google API Error:\n";
    echo "   reason : $reason\n";
    echo "   message: $message\n";
    echo "   HTTP   : " . $e->getCode() . "\n";
} catch (\Exception $e) {
    echo "❌ " . get_class($e) . ": " . $e->getMessage() . "\n";
}
