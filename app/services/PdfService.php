<?php

namespace app\services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Exception;

class PdfService {
    
    /**
     * Convierte una estructura HTML/CSS a un archivo PDF físico temporal.
     * Soporta tablas cruzadas, márgenes y fuentes predeterminadas.
     * 
     * @param string $html Código fuente HTML a compilar.
     * @param string $filenameBase Nombre base para el archivo temporal.
     * @return string Ruta absoluta del archivo PDF resultante.
     */
    public function generateFromHtml(string $html, string $filenameBase): string {
        try {
            $options = new Options();
            $options->set('defaultFont', 'Helvetica');
            $options->set('isHtml5ParserEnabled', true);
            // Permite insertar logotipos absolutos mediante URLs o File Protocol
            $options->set('isRemoteEnabled', true); 
            
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            
            // Ajustar el tamaño del papel oficial tamaño Carta
            $dompdf->setPaper('Letter', 'portrait');

            // Renderiza el árbol HTML
            $dompdf->render();

            // Guardado temporal
            $output = $dompdf->output();
            $tempDir = sys_get_temp_dir() . '/inventario_pdfs';
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0777, true);
            }

            $filepath = $tempDir . '/' . $filenameBase . '_' . time() . '.pdf';
            file_put_contents($filepath, $output);

            return $filepath;
        } catch (Exception $e) {
            throw new Exception("Error interno en PdfService: " . $e->getMessage());
        }
    }
}
