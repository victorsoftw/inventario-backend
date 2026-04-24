<?php

namespace app\services;

use Exception;

/**
 * ImagenService
 *
 * Centraliza la subida de imágenes. Soporta dos backends:
 *
 *  1. LOCAL  → Guarda en public/uploads/{subfolder}/ y devuelve URL pública.
 *              Es el modo activo por defecto. Funciona siempre.
 *
 *  2. DRIVE  → Usa GoogleDriveService. Requiere:
 *              - Drive API habilitada en Google Cloud Console
 *              - Carpeta en un Shared Drive (los Service Accounts no tienen cuota en Drive personal)
 *              - folder_id correcto en config.php
 *
 * Para cambiar de modo: editar config.php → imagen_storage → 'local' | 'drive'
 */
class ImagenService {

    private string $modo;
    private string $baseUrl;
    private string $publicPath;

    public function __construct() {
        try {
            $config        = \Flight::get('config');
            $this->modo    = $config['imagen_storage']['modo']    ?? 'local';
            $this->baseUrl = rtrim($config['app']['url'] ?? '', '/');
        } catch (\Throwable $e) {
            $this->modo    = 'local';
            $this->baseUrl = '';
        }

        // Ruta física de public/uploads
        $this->publicPath = realpath(__DIR__ . '/../../public') ?: (__DIR__ . '/../../public');
    }

    /**
     * Sube una imagen y devuelve la URL pública.
     *
     * @param string $filePath    Ruta temporal del archivo en disco
     * @param string $filename    Nombre deseado para el archivo en el storage
     * @param string $mimeType    MIME type (image/jpeg, image/png, image/webp)
     * @param string $subfolder   Subcarpeta dentro de public/uploads (ej: 'articulos', 'bienes')
     * @return string URL accesible públicamente
     */
    public function subir(string $filePath, string $filename, string $mimeType, string $subfolder = 'general'): string {
        if ($this->modo === 'drive') {
            return $this->subirADrive($filePath, $filename, $mimeType);
        }
        return $this->subirLocal($filePath, $filename, $subfolder);
    }

    // ──────────────────────────────────────────────────────────────
    // MODO LOCAL
    // ──────────────────────────────────────────────────────────────

    private function subirLocal(string $filePath, string $filename, string $subfolder): string {
        $dir = $this->publicPath . '/uploads/' . $subfolder;

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new Exception("No se pudo crear el directorio de uploads: $dir");
        }

        $destPath = $dir . '/' . $filename;

        if (!copy($filePath, $destPath)) {
            throw new Exception("No se pudo copiar la imagen a: $destPath");
        }

        // URL pública: {base_url}/uploads/{subfolder}/{filename}
        return $this->baseUrl . '/uploads/' . $subfolder . '/' . $filename;
    }

    // ──────────────────────────────────────────────────────────────
    // MODO DRIVE (Shared Drive o delegación OAuth)
    // ──────────────────────────────────────────────────────────────

    private function subirADrive(string $filePath, string $filename, string $mimeType): string {
        $driveService = new GoogleDriveService();
        return $driveService->uploadFile($filePath, $filename, $mimeType);
    }
}
