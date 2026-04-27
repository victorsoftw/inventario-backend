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
            $driveConfig = $config['google_drive'] ?? [];
        } catch (\Throwable $e) {
            $driveConfig = [];
        }

        $this->folderId = $driveConfig['folder_id'] ?? '';

        // ── MODO A: OAuth2 con refresh_token (usuario real — soporta Mi Unidad normal) ──
        $oauthTokenPath = __DIR__ . '/../../app/config/oauth_token.json';
        $oauthCredPath  = __DIR__ . '/../../app/config/oauth2_credentials.json';

        if (file_exists($oauthTokenPath) && file_exists($oauthCredPath)) {
            $this->client->setAuthConfig($oauthCredPath);
            $this->client->addScope(Drive::DRIVE_FILE);
            $this->client->setAccessType('offline');
            $this->client->setRedirectUri('http://localhost');

            $token = json_decode(file_get_contents($oauthTokenPath), true);
            $this->client->setAccessToken($token);

            // Refrescar el token si expiró usando cURL directo (la librería google/apiclient
            // a veces falla con "Empty reply from server" al usar su handler interno en XAMPP)
            if ($this->client->isAccessTokenExpired()) {
                if (!empty($token['refresh_token'])) {
                    // Intentar refresh con la librería primero
                    try {
                        $newToken = $this->client->fetchAccessTokenWithRefreshToken($token['refresh_token']);
                        if (isset($newToken['error'])) {
                            throw new Exception($newToken['error_description'] ?? $newToken['error']);
                        }
                    } catch (\Throwable $libErr) {
                        // Fallback: refresh manual con cURL directo (funciona en XAMPP)
                        $credRaw = json_decode(file_get_contents($oauthCredPath), true);
                        $web     = $credRaw['web'] ?? $credRaw['installed'] ?? [];
                        $ch = curl_init('https://oauth2.googleapis.com/token');
                        curl_setopt_array($ch, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_POST           => true,
                            CURLOPT_TIMEOUT        => 15,
                            CURLOPT_POSTFIELDS     => http_build_query([
                                'grant_type'    => 'refresh_token',
                                'refresh_token' => $token['refresh_token'],
                                'client_id'     => $web['client_id'],
                                'client_secret' => $web['client_secret'],
                            ]),
                        ]);
                        $raw = curl_exec($ch);
                        curl_close($ch);
                        $newToken = json_decode($raw, true) ?? [];
                        if (isset($newToken['error'])) {
                            throw new Exception('OAuth refresh falló: ' . ($newToken['error_description'] ?? $newToken['error']));
                        }
                    }

                    // Preservar refresh_token si no viene en la respuesta
                    if (empty($newToken['refresh_token'])) {
                        $newToken['refresh_token'] = $token['refresh_token'];
                    }
                    $newToken['created'] = time();
                    file_put_contents($oauthTokenPath, json_encode($newToken));
                    $this->client->setAccessToken($newToken);
                } else {
                    throw new Exception('OAuth token expirado y sin refresh_token. Ejecuta: php generate_oauth_token.php');
                }
            }

        // ── MODO B: Service Account (requiere Shared Drive) ────────────────────────────
        } else {
            $credentialsPath = $driveConfig['credentials_path']
                ?? __DIR__ . '/../../app/config/inventarioutc-backend-2da967ce4dd3.json';

            if (!file_exists($credentialsPath)) {
                throw new Exception("Falta el archivo de credenciales: $credentialsPath");
            }

            $this->client->setAuthConfig($credentialsPath);
            $this->client->addScope(Drive::DRIVE);
        }

        $this->service = new Drive($this->client);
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

    /**
     * Elimina un archivo de Drive por su ID.
     * Falla silenciosamente si el archivo ya no existe.
     */
    public function deleteFile(string $fileId): void {
        try {
            $this->service->files->delete($fileId, [
                'supportsAllDrives' => true,
            ]);
        } catch (\Throwable $e) {
            // Si ya fue eliminado o no existe, no interrumpir el flujo
            error_log('[GoogleDriveService::deleteFile] No se pudo eliminar ' . $fileId . ': ' . $e->getMessage());
        }
    }

    /**
     * Extrae el File ID de una URL de Google Drive.
     * Soporta formatos:
     *   - https://drive.google.com/file/d/{ID}/view...
     *   - https://drive.google.com/open?id={ID}
     * Devuelve null si no se puede extraer.
     */
    public static function extractFileId(string $url): ?string {
        // Formato /file/d/{ID}/
        if (preg_match('#/file/d/([a-zA-Z0-9_\-]+)#', $url, $m)) {
            return $m[1];
        }
        // Formato ?id={ID}
        if (preg_match('#[?&]id=([a-zA-Z0-9_\-]+)#', $url, $m)) {
            return $m[1];
        }
        return null;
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
