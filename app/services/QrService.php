<?php

namespace app\services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QROutputInterface;

class QrService {

    /**
     * Genera una imagen PNG del código QR y la guarda en disco temporalmente.
     * Retorna la ruta absoluta para posteriormente enviarla a Drive.
     */
    public function generarQrTemporal(string $url, string $identificador): string {
        $options = new QROptions([
            'version'    => 5,
            'outputType' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
            'eccLevel'   => \chillerlan\QRCode\Common\EccLevel::L,
            'scale'      => 5,
        ]);
        
        $qrcode = new QRCode($options);
        
        $tempDir = sys_get_temp_dir() . '/inventario_qr';
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0777, true);
        }

        $tempPath = $tempDir . '/qr_' . $identificador . '_' . time() . '.png';
        $qrcode->render($url, $tempPath);
        
        return $tempPath;
    }

    /** Alias para compatibilidad con BienController */
    public function generateQr(string $url, string $identificador): string {
        return $this->generarQrTemporal($url, $identificador);
    }

    /**
     * Genera el QR directamente como string base64 (para PDF inline sin tocar disco).
     */
    public function generateQrBase64(string $url): string {
        $options = new QROptions([
            'version'    => 5,
            'outputType' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
            'eccLevel'   => \chillerlan\QRCode\Common\EccLevel::L,
            'scale'      => 8,
        ]);
        $qrcode = new QRCode($options);
        $pngData = $qrcode->render($url);
        if (is_string($pngData) && str_starts_with($pngData, 'data:')) {
            return $pngData;
        }
        return 'data:image/png;base64,' . base64_encode((string)$pngData);
    }
}
