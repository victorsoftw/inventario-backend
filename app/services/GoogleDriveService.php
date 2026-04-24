<?php

namespace app\services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Exception;

class GoogleDriveService {
    protected Client $client;
    protected Drive  $service;
    protected string $folderId;

    public function __construct() {
        $this->client = new Client();

        // Leer path de credenciales desde config central
        // El JSON está en app/config/inventarioutc-backend-2da967ce4dd3.json
        try {
            $config = \Flight::get('config');
            $credentialsPath = $config['google_drive']['credentials_path']
                ?? __DIR__ . '/../../inventarioutc-backend-2da967ce4dd3.json';
        } catch (\Throwable $e) {
            $credentialsPath = __DIR__ . '/../../inventarioutc-backend-2da967ce4dd3.json';
        }

        if (!file_exists($credentialsPath)) {
            throw new Exception("Falta el archivo de credenciales de Google Drive en: $credentialsPath");
        }

        $this->client->setAuthConfig($credentialsPath);
        $this->client->addScope(Drive::DRIVE_FILE);

        $this->service = new Drive($this->client);

        // Leer folder_id del config central
        try {
            $config = \Flight::get('config');
            $this->folderId = $config['google_drive']['folder_id'] ?? '';
        } catch (\Throwable $e) {
            $this->folderId = '';
        }
    }

    /**
     * Sube un archivo a Google Drive (en la carpeta configurada) y
     * devuelve el enlace público "Cualquiera con el enlace puede ver".
     *
     * @param string $filePath       Ruta local del archivo temporal a subir
     * @param string $desiredFilename Nombre con el que se guardará en Drive
     * @param string $mimeType       Tipo MIME (imagen/png, application/pdf, etc.)
     * @return string URL pública del archivo en Drive
     */
    public function uploadFile(string $filePath, string $desiredFilename, string $mimeType = 'image/png'): string {
        if (!file_exists($filePath)) {
            throw new Exception("El archivo local no existe: $filePath");
        }

        $metadata = ['name' => $desiredFilename];
        if (!empty($this->folderId)) {
            $metadata['parents'] = [$this->folderId];
        }

        $fileMetadata = new DriveFile($metadata);
        $content      = file_get_contents($filePath);

        try {
            $file = $this->service->files->create($fileMetadata, [
                'data'       => $content,
                'mimeType'   => $mimeType,
                'uploadType' => 'multipart',
                'fields'     => 'id, webViewLink, webContentLink',
            ]);
        } catch (\Google\Service\Exception $e) {
            // Parsear el error de la API de Google y lanzar un mensaje legible
            $errors  = $e->getErrors();
            $reason  = $errors[0]['reason']  ?? 'unknown';
            $message = $errors[0]['message'] ?? $e->getMessage();

            $hints = [
                'accessNotConfigured'    => 'Habilita la Google Drive API en: https://console.developers.google.com/apis/api/drive.googleapis.com',
                'insufficientPermissions'=> 'Comparte la carpeta Drive con el Service Account: ' . (json_decode(file_get_contents($this->client->getClassConfig('Google\Auth\Credentials\ServiceAccountCredentials', 'signing_key') ?? '{}'), true)['client_email'] ?? 'la cuenta de servicio'),
                'notFound'               => 'La carpeta de Drive no existe o el Service Account no tiene acceso. Verifica el folder_id en config.',
                'storageQuotaExceeded'   => 'Se agotó el espacio de Google Drive.',
                'rateLimitExceeded'      => 'Límite de solicitudes excedido. Espera un momento.',
            ];
            $hint = $hints[$reason] ?? '';

            throw new Exception("Drive API error [{$reason}]: {$message}" . ($hint ? " → {$hint}" : ''));
        }

        // Dar permiso público "Cualquiera con el enlace puede ver"
        try {
            $permission = new \Google\Service\Drive\Permission([
                'type' => 'anyone',
                'role' => 'reader',
            ]);
            $this->service->permissions->create($file->id, $permission);
        } catch (Exception $e) {
            // Restricciones del Workspace institucional — el archivo sigue subido
        }

        return $file->webViewLink ?? $file->webContentLink ?? ('https://drive.google.com/file/d/' . $file->id . '/view');
    }
}
