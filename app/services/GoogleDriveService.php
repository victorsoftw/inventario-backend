<?php

namespace app\services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Exception;

/**
 * GoogleDriveService
 *
 * Autenticación: OAuth2 con refresh_token de usuario real (cuenta personal de Google).
 *
 * ¿Por qué OAuth2 y no Service Account?
 *   Los Service Accounts no tienen cuota de almacenamiento propia en Google Drive personal
 *   ("Mi unidad"). Solo funcionan con Shared Drives de pago (Google Workspace).
 *   Con OAuth2 los archivos quedan en la cuenta del usuario real (saul), usando su cuota
 *   personal de 15 GB, sin costo alguno.
 *
 * ¿Por qué no expira el token?
 *   Porque la app está publicada en estado "Producción" en Google Cloud Console.
 *   En modo "Testing" los tokens expiran a los 7 días. En "Producción" son permanentes
 *   (solo se revocan si el usuario retira el permiso manualmente).
 *
 * Configuración única (se hace una sola vez):
 *   1. Ve a: https://console.cloud.google.com/apis/credentials/consent
 *      Cambia el estado de "Testing" a "Producción" → Confirmar.
 *   2. Accede a: https://{tu-ngrok-url}/google_auth.php
 *      Inicia sesión con tu cuenta de Google → Acepta permisos.
 *      Verás "¡Token guardado exitosamente!". Ya está.
 *
 * Estructura de carpetas que crea automáticamente:
 *   📁 inventarioUTC/  (folder_id en config.php)
 *   ├── 📁 imagenes/
 *   │   ├── 📁 qr/
 *   │   ├── 📁 barras/
 *   │   └── 📁 bienes/
 *   ├── 📁 pdfs/
 *   │   ├── 📁 resguardos/
 *   │   ├── 📁 movimientos/
 *   │   └── 📁 comprobantes/
 *   └── 📁 excels/
 *       ├── 📁 inventario/
 *       └── 📁 prestamos/
 */
class GoogleDriveService {

    protected Client $client;
    protected Drive  $service;
    protected string $folderId;

    /** Caché en memoria para IDs de carpetas (evita llamadas repetidas a la API) */
    private static array $folderCache = [];

    public function __construct() {
        $this->client = new Client();
        $this->client->setApplicationName('InventarioUTC');
        $this->client->addScope(Drive::DRIVE_FILE);
        $this->client->setAccessType('offline');

        try {
            $config      = \Flight::get('config');
            $driveConfig = $config['google_drive'] ?? [];
        } catch (\Throwable $e) {
            $driveConfig = [];
        }

        $this->folderId = $driveConfig['folder_id'] ?? '';

        $credPath  = $driveConfig['credentials_path']
            ?? __DIR__ . '/../../app/config/oauth2_credentials.json';
        $tokenPath = $driveConfig['token_path']
            ?? __DIR__ . '/../../app/config/oauth_token.json';

        if (!file_exists($credPath)) {
            throw new Exception(
                "Falta oauth2_credentials.json en app/config/.\n" .
                "Descárgalo de Google Cloud Console → Credenciales → OAuth 2.0 → Descargar JSON."
            );
        }

        $this->client->setAuthConfig($credPath);
        $this->client->setRedirectUri('urn:ietf:wg:oauth:2.0:oob');

        if (!file_exists($tokenPath)) {
            throw new Exception(
                "No hay token de acceso. Abre: /google_auth.php en tu navegador para autorizarte."
            );
        }

        $token = json_decode(file_get_contents($tokenPath), true);
        $this->client->setAccessToken($token);

        // Refrescar automáticamente si expiró (el refresh_token es permanente si la app está en Producción)
        if ($this->client->isAccessTokenExpired()) {
            if (empty($token['refresh_token'])) {
                throw new Exception(
                    "El token expiró y no tiene refresh_token. Vuelve a ejecutar /google_auth.php."
                );
            }
            $newToken = $this->refreshTokenWithCurl($token, $credPath);
            file_put_contents($tokenPath, json_encode($newToken));
            $this->client->setAccessToken($newToken);
        }

        $this->service = new Drive($this->client);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SUBIR ARCHIVO
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Sube un archivo a Google Drive en la subcarpeta indicada.
     *
     * @param string      $filePath        Ruta local del archivo
     * @param string      $desiredFilename Nombre en Drive
     * @param string      $mimeType        MIME type
     * @param string|null $subfolderPath   Ruta relativa: 'imagenes/qr', 'pdfs/resguardos', etc.
     * @return string URL del archivo en Drive
     */
    public function uploadFile(
        string  $filePath,
        string  $desiredFilename,
        string  $mimeType = 'image/png',
        ?string $subfolderPath = null
    ): string {
        if (!file_exists($filePath)) {
            throw new Exception("El archivo no existe: $filePath");
        }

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
                'data'       => $content,
                'mimeType'   => $mimeType,
                'uploadType' => 'multipart',
                'fields'     => 'id, webViewLink, webContentLink',
            ]);
        } catch (\Google\Service\Exception $e) {
            $errors  = $e->getErrors();
            $reason  = $errors[0]['reason']  ?? 'unknown';
            $message = $errors[0]['message'] ?? $e->getMessage();
            throw new Exception("Drive API [{$reason}]: {$message}");
        }

        // Dar permiso público de lectura
        try {
            $perm = new \Google\Service\Drive\Permission(['type' => 'anyone', 'role' => 'reader']);
            $this->service->permissions->create($file->id, $perm);
        } catch (\Throwable $e) {
            // Si falla el permiso público, el archivo ya quedó subido — no interrumpir
        }

        return $file->webViewLink
            ?? $file->webContentLink
            ?? ('https://drive.google.com/file/d/' . $file->id . '/view');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ELIMINAR ARCHIVO
    // ─────────────────────────────────────────────────────────────────────────

    public function deleteFile(string $fileId): void {
        try {
            $this->service->files->delete($fileId);
        } catch (\Throwable $e) {
            error_log('[GoogleDriveService::deleteFile] ' . $fileId . ': ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EXTRAER FILE ID
    // ─────────────────────────────────────────────────────────────────────────

    public static function extractFileId(string $url): ?string {
        if (preg_match('#/file/d/([a-zA-Z0-9_\-]+)#', $url, $m)) return $m[1];
        if (preg_match('#[?&]id=([a-zA-Z0-9_\-]+)#',  $url, $m)) return $m[1];
        return null;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GESTIÓN DE SUBCARPETAS
    // ─────────────────────────────────────────────────────────────────────────

    private function getOrCreateSubfolderPath(string $path, string $parentId): string {
        $segments        = array_values(array_filter(explode('/', $path)));
        $currentParentId = $parentId;

        foreach ($segments as $segment) {
            $cacheKey = $currentParentId . '/' . $segment;
            if (isset(self::$folderCache[$cacheKey])) {
                $currentParentId = self::$folderCache[$cacheKey];
                continue;
            }
            $currentParentId              = $this->getOrCreateFolder($segment, $currentParentId);
            self::$folderCache[$cacheKey] = $currentParentId;
        }

        return $currentParentId;
    }

    private function getOrCreateFolder(string $name, string $parentId): string {
        $q = "name = '" . addslashes($name) . "'"
           . " and mimeType = 'application/vnd.google-apps.folder'"
           . " and '" . $parentId . "' in parents"
           . " and trashed = false";

        try {
            $result = $this->service->files->listFiles([
                'q'        => $q,
                'fields'   => 'files(id, name)',
                'pageSize' => 1,
            ]);
            $files = $result->getFiles();
            if (!empty($files)) return $files[0]->getId();
        } catch (\Throwable $e) {}

        $folderMeta = new DriveFile([
            'name'     => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$parentId],
        ]);

        $folder = $this->service->files->create($folderMeta, ['fields' => 'id']);
        return $folder->getId();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // REFRESH TOKEN CON CURL (más confiable en XAMPP que el handler interno)
    // ─────────────────────────────────────────────────────────────────────────

    private function refreshTokenWithCurl(array $expiredToken, string $credPath): array {
        $creds = json_decode(file_get_contents($credPath), true);
        $web   = $creds['web'] ?? $creds['installed'] ?? [];

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type'    => 'refresh_token',
                'refresh_token' => $expiredToken['refresh_token'],
                'client_id'     => $web['client_id']     ?? '',
                'client_secret' => $web['client_secret'] ?? '',
            ]),
        ]);
        $raw  = curl_exec($ch);
        curl_close($ch);

        $newToken = json_decode($raw, true) ?? [];
        if (isset($newToken['error'])) {
            throw new Exception('No se pudo renovar el token: ' . ($newToken['error_description'] ?? $newToken['error']));
        }

        // Preservar el refresh_token (Google no lo envía en cada respuesta)
        if (empty($newToken['refresh_token'])) {
            $newToken['refresh_token'] = $expiredToken['refresh_token'];
        }
        $newToken['created'] = time();

        return $newToken;
    }
}
