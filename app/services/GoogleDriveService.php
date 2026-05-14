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
     * Sube un archivo a Google Drive dentro de una subcarpeta organizada.
     *
     * @param string      $filePath        Ruta local del archivo temporal
     * @param string      $desiredFilename Nombre del archivo en Drive
     * @param string      $mimeType        Tipo MIME
     * @param string|null $subfolderPath   Ruta de subcarpeta relativa al folder raíz.
     *                                     Usa '/' como separador. Ej: 'pdfs/resguardos'
     *                                     Si es null, sube directamente al folder raíz (comportamiento anterior).
     * @return string URL pública del archivo
     */
    public function uploadFile(string $filePath, string $desiredFilename, string $mimeType = 'image/png', ?string $subfolderPath = null): string {
        if (!file_exists($filePath)) {
            throw new Exception("El archivo local no existe: $filePath");
        }

        // Resolver el ID del folder destino (raíz o subcarpeta)
        $targetFolderId = $this->folderId;
        if (!empty($subfolderPath) && !empty($this->folderId)) {
            $targetFolderId = $this->getOrCreateSubfolderPath($subfolderPath, $this->folderId);
        }

        $metadata = ['name' => $desiredFilename];
        if (!empty($targetFolderId)) {
            $metadata['parents'] = [$targetFolderId];
        }

        $fileMetadata = new DriveFile($metadata);
        $content      = file_get_contents($filePath);

        try {
            $file = $this->service->files->create($fileMetadata, [
                'data'              => $content,
                'mimeType'          => $mimeType,
                'uploadType'        => 'multipart',
                'fields'            => 'id, webViewLink, webContentLink',
                'supportsAllDrives' => true,
            ]);
        } catch (\Google\Service\Exception $e) {
            $errors  = $e->getErrors();
            $reason  = $errors[0]['reason']  ?? 'unknown';
            $message = $errors[0]['message'] ?? $e->getMessage();

            $hints = [
                'storageQuotaExceeded'   => 'El folder_id debe apuntar a una carpeta dentro de un Shared Drive.',
                'accessNotConfigured'    => 'Habilita la Google Drive API en: https://console.developers.google.com/apis/api/drive.googleapis.com',
                'insufficientPermissions'=> 'El Service Account no tiene permisos. Agrega ' . $this->getServiceAccountEmail() . ' al Shared Drive como Editor.',
                'notFound'               => 'La carpeta no existe o el Service Account no tiene acceso. Verifica folder_id en config.php.',
                'rateLimitExceeded'      => 'Límite de solicitudes excedido. Espera un momento e intenta de nuevo.',
            ];
            $hint = $hints[$reason] ?? '';

            throw new Exception("Drive API [{$reason}]: {$message}" . ($hint ? "\n→ {$hint}" : ''));
        }

        // Dar permiso público de lectura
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
     * Navega o crea una ruta de subcarpetas dentro de un folder padre.
     * Usa caché en memoria para evitar llamadas repetidas a la API en una misma petición.
     *
     * @param string $path     Ruta separada por '/', ej: 'pdfs/resguardos'
     * @param string $parentId ID del folder raíz desde el que se parte
     * @return string          ID del folder hoja (el último segmento de la ruta)
     */
    private function getOrCreateSubfolderPath(string $path, string $parentId): string {
        $segments = array_filter(explode('/', $path));
        $currentParentId = $parentId;

        foreach ($segments as $segment) {
            $currentParentId = $this->getOrCreateFolder($segment, $currentParentId);
        }

        return $currentParentId;
    }

    /**
     * Busca o crea una carpeta con $name dentro de $parentId.
     * Si ya existe, devuelve su ID sin crear duplicados.
     */
    private function getOrCreateFolder(string $name, string $parentId): string {
        // Buscar si ya existe
        $q = "name = '" . addslashes($name) . "'"
           . " and mimeType = 'application/vnd.google-apps.folder'"
           . " and '" . $parentId . "' in parents"
           . " and trashed = false";

        try {
            $result = $this->service->files->listFiles([
                'q'                   => $q,
                'fields'              => 'files(id, name)',
                'supportsAllDrives'   => true,
                'includeItemsFromAllDrives' => true,
                'pageSize'            => 1,
            ]);

            $files = $result->getFiles();
            if (!empty($files)) {
                return $files[0]->getId();
            }
        } catch (\Throwable $e) {
            // Si la búsqueda falla, intentamos crear directamente
        }

        // Crear la carpeta
        $folderMetadata = new DriveFile([
            'name'     => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$parentId],
        ]);

        $folder = $this->service->files->create($folderMetadata, [
            'fields'            => 'id',
            'supportsAllDrives' => true,
        ]);

        return $folder->getId();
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
