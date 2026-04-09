<?php

namespace app\services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Exception;

class GoogleDriveService {
    protected Client $client;
    protected Drive $service;

    public function __construct() {
        $this->client = new Client();
        
        // Ruta donde el usuario colocará su Service Account key de Google Cloud
        $credentialsPath = __DIR__ . '/../config/inventarioutc-backend-2da967ce4dd3.json';
        
        if (!file_exists($credentialsPath)) {
            throw new Exception("Falta configurar el archivo google-credentials.json en app/config/");
        }

        $this->client->setAuthConfig($credentialsPath);
        $this->client->addScope(Drive::DRIVE_FILE);
        
        $this->service = new Drive($this->client);
    }

    /**
     * Sube un archivo a Google Drive y devuelve el enlace público.
     * 
     * @param string $filePath Ruta local del archivo temporal a subir
     * @param string $desiredFilename Nombre con el que se guardará en Drive
     * @param string $mimeType Tipo MIME (e.g., 'image/png')
     * @return string URL pública del archivo en Drive
     */
    public function uploadFile(string $filePath, string $desiredFilename, string $mimeType = 'image/png'): string {
        if (!file_exists($filePath)) {
            throw new Exception("El archivo local no existe: $filePath");
        }

        $fileMetadata = new DriveFile([
            'name' => $desiredFilename
        ]);

        $content = file_get_contents($filePath);

        $file = $this->service->files->create($fileMetadata, [
            'data'       => $content,
            'mimeType'   => $mimeType,
            'uploadType' => 'multipart',
            'fields'     => 'id, webViewLink'
        ]);

        // Intentar otorgar permisos "Cualquiera con el enlace"
        try {
            $permission = new \Google\Service\Drive\Permission([
                'type' => 'anyone',
                'role' => 'reader'
            ]);
            $this->service->permissions->create($file->id, $permission);
        } catch (Exception $e) {
            // Las políticas del Workspace de Google del cliente podrían restringir compartir públicamente.
        }

        return $file->webViewLink;
    }
}
