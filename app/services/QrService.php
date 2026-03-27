<?php

namespace app\services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrService {

    /**
     * Genera una imagen PNG del código QR y la guarda en disco temporalmente.
     * Retorna la ruta absoluta para posteriormente enviarla a Drive.
     * 
     * @param string $url Texto o URL que el QR va a codificar
     * @param string $identificador Nombre base para el archivo temporal
     * @return string Ruta del PNG temporal generado
     */
    public function generarQrTemporal(string $url, string $identificador): string {
        $options = new QROptions([
            'version'    => 5,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel'   => QRCode::ECC_L,
            'scale'      => 5,
        ]);
        
        $qrcode = new QRCode($options);
        
        // Usar carpeta temporal del sistema
        $tempDir = sys_get_temp_dir() . '/inventario_qr';
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0777, true);
        }

        $tempPath = $tempDir . '/qr_' . $identificador . '_' . time() . '.png';
        
        // Renderizar la imagen QR y escribirla en disco
        $qrcode->render($url, $tempPath);
        
        return $tempPath;
    }
}
