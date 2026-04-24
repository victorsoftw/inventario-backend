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

        // DRIVE (no DRIVE_FILE) permite operar en Shared Drives sin cuota del SA
        $this->client->addScope(Drive::DRIVE);

        $this->service = new Drive($this->client);

        try {
            $config = \Flight::get('config');
            $this->folderId = $config['google_drive']['folder_id'] ?? '';
        } catch (\Throwable $e) {
            $this->folderId = '';
        }
    }

    /**
     * Sube un archivo a Google Drive (Shared Drive o carpeta compartida) y
     * devuelve el enlace público.
     *
     * Requiere:
     *  - La carpeta configurada en folder_id debe estar en un Shared Drive, O
     *  - La carpeta debe ser compartida con el Service Account como Editor.
     *  - supportsAllDrives: true habilita acceso a Shared Drives.
     *
     * @param string $filePath        Ruta local del archivo temporal
     * @param string $desiredFilename Nombre del archivo en Drive
     * @param string $mimeType        Tipo MIME
     * @return string URL pública del archivo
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
                'data'              => $content,
                'mimeType'          => $mimeType,
                'uploadType'        => 'multipart',
                'fields'            => 'id, webViewLink, webContentLink',
                // ↓ CRÍTICO: permite operar en Shared Drives
                'supportsAllDrives' => true,
            ]);
        } catch (\Google\Service\Exception $e) {
            $errors  = $e->getErrors();
            $reason  = $errors[0]['reason']  ?? 'unknown';
            $message = $errors[0]['message'] ?? $e->getMessage();

            $hints = [
                'storageQuotaExceeded'   => 'El folder_id debe apuntar a una carpeta dentro de un Shared Drive (Drive compartido). Los Service Accounts no tienen cuota en Drive personal. Pasos: 1) Crear Shared Drive en drive.google.com, 2) Agregar ' . $this->getServiceAccountEmail() . ' como miembro con rol Editor, 3) Crear carpeta dentro del Shared Drive y copiar su ID al config.',
                'accessNotConfigured'    => 'Habilita la Google Drive API en: https://console.developers.google.com/apis/api/drive.googleapis.com',
                'insufficientPermissions'=> 'El Service Account no tiene permisos. Agrega ' . $this->getServiceAccountEmail() . ' al Shared Drive como Editor.',
                'notFound'               => 'La carpeta no existe o el Service Account no tiene acceso a ella. Verifica folder_id en config.php.',
                'rateLimitExceeded'      => 'Límite de solicitudes excedido. Espera un momento e intenta de nuevo.',
            ];
            $hint = $hints[$reason] ?? '';

            throw new Exception("Drive API [{$reason}]: {$message}" . ($hint ? "\n→ {$hint}" : ''));
        }

        // Dar permiso público de lectura (puede fallar en algunos Shared Drives con restricciones)
        try {
            $perm = new \Google\Service\Drive\Permission(['type' => 'anyone', 'role' => 'reader']);
            $this->service->permissions->create($file->id, $perm, [
                'supportsAllDrives' => true,
            ]);
        } catch (Exception $e) {
            // Restricciones del Workspace — el archivo sigue subido, solo sin acceso anónimo
        }

        return $file->webViewLink ?? $file->webContentLink ?? ('https://drive.google.com/file/d/' . $file->id . '/view');
    }

    /** Extrae el client_email del JSON de credenciales para mostrar en mensajes de error */
    private function getServiceAccountEmail(): string {
        try {
            $config   = \Flight::get('config');
            $credPath = $config['google_drive']['credentials_path'] ?? '';
            if ($credPath && file_exists($credPath)) {
                $json = json_decode(file_get_contents($credPath), true);
                return $json['client_email'] ?? 'el-service-account@proyecto.iam.gserviceaccount.com';
            }
        } catch (\Throwable $e) {}
        return 'el-service-account@proyecto.iam.gserviceaccount.com';
    }
}
