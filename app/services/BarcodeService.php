<?php

namespace app\services;

use Picqer\Barcode\BarcodeGeneratorPNG;
use Exception;

class BarcodeService {

    /**
     * Genera un código de barras PNG para el identificador dado (ej. num_inventario)
     * y lo guarda en la ruta pública temporal. Devuelve la ruta absoluta del archivo generado.
     *
     * @param string $data (El número de inventario u otro dato)
     * @return string Ruta del archivo generado
     * @throws Exception
     */
    public function generateBarcode(string $data, string $descripcion = ''): string {
        $generator = new BarcodeGeneratorPNG();
        
        // We use CODE_128 as it supports alphanumeric and variable length efficiently
        $barcodeData = $generator->getBarcode($data, $generator::TYPE_CODE_128, 2, 60);

        // Crear imagen desde los datos del barcode
        $barcodeImage = imagecreatefromstring($barcodeData);
        $barcodeWidth = imagesx($barcodeImage);
        $barcodeHeight = imagesy($barcodeImage);

        // Preparar lienzo más grande para el texto
        $paddingY = 40; // Espacio para la descripción (arriba) y el número (abajo)
        $canvasWidth = max($barcodeWidth + 40, 300);
        $canvasHeight = $barcodeHeight + $paddingY + 40;
        
        $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
        
        // Colores
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        
        // Rellenar fondo blanco
        imagefilledrectangle($canvas, 0, 0, $canvasWidth, $canvasHeight, $white);
        
        // Copiar el barcode al centro
        $dstX = (int)(($canvasWidth - $barcodeWidth) / 2);
        $dstY = 30; // Margen superior
        imagecopy($canvas, $barcodeImage, $dstX, $dstY, 0, 0, $barcodeWidth, $barcodeHeight);
        
        // Dibujar texto (si la fuente TTF no está, usamos imagestring por simplicidad)
        // Descripción arriba
        if ($descripcion) {
            $descCortada = mb_strimwidth($descripcion, 0, 40, '...');
            $fontWidth = imagefontwidth(3); // Fuente incorporada 3
            $textWidth = strlen($descCortada) * $fontWidth;
            $textX = (int)(($canvasWidth - $textWidth) / 2);
            imagestring($canvas, 3, max(0, $textX), 10, $descCortada, $black);
        }

        // Número de inventario abajo
        $fontWidth = imagefontwidth(4); // Fuente incorporada 4
        $textWidth = strlen($data) * $fontWidth;
        $textX = (int)(($canvasWidth - $textWidth) / 2);
        imagestring($canvas, 4, max(0, $textX), $dstY + $barcodeHeight + 10, $data, $black);

        $publicPath = realpath(__DIR__ . '/../../public');
        if (!$publicPath) {
            // Fallback just in case
            $publicPath = __DIR__ . '/../../public';
        }

        $barcodesDir = $publicPath . '/barcodes';
        if (!file_exists($barcodesDir)) {
            if (!mkdir($barcodesDir, 0775, true) && !is_dir($barcodesDir)) {
                throw new Exception("No se pudo crear el directorio para códigos de barras.");
            }
        }

        $filename = 'barcode_' . $data . '.png';
        $filepath = $barcodesDir . '/' . $filename;

        // Guardar la nueva imagen
        if (!imagepng($canvas, $filepath)) {
            throw new Exception("Error al guardar el archivo del código de barras con texto.");
        }

        // Limpiar memoria
        imagedestroy($barcodeImage);
        imagedestroy($canvas);

        return $filepath;
    }
}
