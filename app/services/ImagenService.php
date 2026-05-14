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
    /**
     * @param string      $filePath    Ruta temporal del archivo en disco
     * @param string      $filename    Nombre deseado para el archivo en el storage
     * @param string      $mimeType    MIME type (image/jpeg, image/png, image/webp)
     * @param string      $subfolder   Subcarpeta local (ej: 'bienes', 'qr', 'barras') Y
     *                                 también se usa como ruta de Drive en modo drive.
     *                                 Ejemplos de valores usados internamente:
     *                                   'imagenes/bienes'  → fotos de bienes
     *                                   'imagenes/qr'      → códigos QR
     *                                   'imagenes/barras'  → códigos de barras
     * @return string URL accesible públicamente
     */
    public function subir(string $filePath, string $filename, string $mimeType, string $subfolder = 'general'): string {
        if ($this->modo === 'drive') {
            return $this->subirADrive($filePath, $filename, $mimeType, $subfolder);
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

    /**
     * Elimina una imagen del storage (Drive o local) a partir de su URL pública.
     * Útil para reemplazar la imagen anterior cuando se re-sube una nueva.
     * Falla silenciosamente para no interrumpir el flujo principal.
     *
     * @param string $url  URL almacenada en BD (imagen_ruta, qr_codigo, codigo_barras)
     */
    public function eliminarPorUrl(string $url): void {
        if (empty($url)) return;

        if ($this->modo === 'drive') {
            $fileId = GoogleDriveService::extractFileId($url);
            if ($fileId) {
                $drive = new GoogleDriveService();
                $drive->deleteFile($fileId);
            }
        } else {
            // Modo local: convertir URL a ruta física
            $relative = str_replace(rtrim($this->baseUrl, '/'), '', $url);
            $filePath = rtrim($this->publicPath, '/') . '/' . ltrim($relative, '/');
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }
    }

    // ──────────────────────────────────────────────────────────────
    // MODO DRIVE (Shared Drive o delegación OAuth)
    // ──────────────────────────────────────────────────────────────

    private function subirADrive(string $filePath, string $filename, string $mimeType, string $driveSubfolder = 'general'): string {
        $driveService = new GoogleDriveService();
        return $driveService->uploadFile($filePath, $filename, $mimeType, $driveSubfolder);
    }
}
