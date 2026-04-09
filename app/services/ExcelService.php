<?php

namespace app\services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Exception;

class ExcelService {
    
    /**
     * Recibe arreglos matriciales de datos y genera una hoja .xlsx 
     * autoajustando el ancho de columnas.
     * 
     * @param array $headers Arreglo de strings para la primera fila ['Col A', 'Col B']
     * @param array $data Matriz de datos [[v1, v2], [v3, v4]]
     * @param string $title Título interno de la hoja
     * @param string $filenameBase Nombre base para el archivo temporal
     * @return string Ruta absoluta del archivo generado
     */
    public function generateTable(array $headers, array $data, string $title, string $filenameBase): string {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Max 31 chars for Excel sheet names
            $sheet->setTitle(substr($title, 0, 31));

            // Escribir headers en la fila 1
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);
                $sheet->getStyle($col . '1')->getFont()->setBold(true);
                $col++;
            }

            // Escribir datos a partir de la fila 2
            $row = 2;
            foreach ($data as $record) {
                $col = 'A';
                foreach ($record as $value) {
                    $sheet->setCellValueExplicit($col . $row, $value ?? '', DataType::TYPE_STRING);
                    $col++;
                }
                $row++;
            }

            // Auto-ajustar las columnas
            $lastCol = $sheet->getHighestColumn();
            // Truco en iteradores ascii A..Z
            for ($c = 'A'; $c !== $lastCol; $c++) {
                $sheet->getColumnDimension($c)->setAutoSize(true);
            }
            $sheet->getColumnDimension($lastCol)->setAutoSize(true);

            $writer = new Xlsx($spreadsheet);
            
            $tempDir = sys_get_temp_dir() . '/inventario_excel';
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0777, true);
            }

            $filepath = $tempDir . '/' . $filenameBase . '_' . time() . '.xlsx';
            $writer->save($filepath);

            return $filepath;
        } catch (Exception $e) {
            throw new Exception("Error interno en ExcelService: " . $e->getMessage());
        }
    }
}
