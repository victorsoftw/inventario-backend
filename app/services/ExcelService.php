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
            
            $sheet->setTitle(substr($title, 0, 31));

            // ESTILO INSTITUCIONAL
            // 1. Agregar Logo
            $logoPath = __DIR__ . '/../../public/logo-ut.png';
            if (file_exists($logoPath)) {
                $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                $drawing->setName('Logo UT');
                $drawing->setDescription('Logo UT');
                $drawing->setPath($logoPath);
                $drawing->setCoordinates('A1');
                $drawing->setHeight(60); // Ajustar altura del logo
                $drawing->setWorksheet($sheet);
            }

            // 2. Títulos y Fechas
            $sheet->setCellValue('C1', 'UNIVERSIDAD TECNOLÓGICA DE LA COSTA');
            $sheet->getStyle('C1')->getFont()->setBold(true)->setSize(14);
            
            $sheet->setCellValue('C2', mb_strtoupper($title));
            $sheet->getStyle('C2')->getFont()->setBold(true)->setSize(12);
            
            $sheet->setCellValue('C3', 'Fecha de generación: ' . date('d/m/Y H:i'));
            $sheet->getStyle('C3')->getFont()->setItalic(true);

            // Ajustamos la altura de las primeras filas para el logo
            $sheet->getRowDimension(1)->setRowHeight(20);
            $sheet->getRowDimension(2)->setRowHeight(20);
            $sheet->getRowDimension(3)->setRowHeight(20);
            $sheet->getRowDimension(4)->setRowHeight(15); // Espacio

            // 3. Escribir headers en la fila 5
            $startRow = 5;
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . $startRow, $header);
                // Estilo del encabezado de tabla (Fondo verde UT, texto blanco)
                $style = $sheet->getStyle($col . $startRow);
                $style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
                $style->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FF006633'); // Verde UT aproximado
                
                // Bordes
                $style->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                
                $col++;
            }

            // 4. Escribir datos a partir de la fila 6
            $row = $startRow + 1;
            foreach ($data as $record) {
                $col = 'A';
                foreach ($record as $value) {
                    $sheet->setCellValueExplicit($col . $row, $value ?? '', DataType::TYPE_STRING);
                    // Bordes ligeros para los datos
                    $sheet->getStyle($col . $row)->getBorders()->getAllBorders()
                          ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
                    $col++;
                }
                $row++;
            }

            // 5. Auto-ajustar las columnas
            $lastCol = $sheet->getHighestColumn();
            for ($c = 'A'; $c !== $lastCol; $c++) {
                $sheet->getColumnDimension($c)->setAutoSize(true);
            }
            $sheet->getColumnDimension($lastCol)->setAutoSize(true);

            // Centrar el texto de los encabezados generales si es necesario
            $sheet->getStyle("A1:{$lastCol}3")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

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
