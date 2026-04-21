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
    public function generateBarcode(string $data): string {
        $generator = new BarcodeGeneratorPNG();
        
        // We use CODE_128 as it supports alphanumeric and variable length efficiently
        $barcodeData = $generator->getBarcode($data, $generator::TYPE_CODE_128, 2, 60);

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

        if (file_put_contents($filepath, $barcodeData) === false) {
            throw new Exception("Error al guardar el archivo del código de barras.");
        }

        return $filepath;
    }
}
