<?php

namespace app\controllers;

use flight\Engine;
use app\models\Usuario;
use app\models\Bien;
use app\models\Prestamo;
use app\models\ProfesorIdentificador;
use app\services\PdfService;
use app\services\ExcelService;
use app\services\GoogleDriveService;
use Exception;

class ReporteController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * Renderiza una plantilla PHP capturando el output buffer con las variables inyectadas.
     */
    private function renderView(string $viewPath, array $vars): string {
        extract($vars);
        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    /**
     * Helper que sube un archivo a Drive dentro de una subcarpeta organizada y elimina el temporal.
     * Devuelve el link externo, o null si faltan credenciales / falla la subida.
     *
     * @param string $localPath  Ruta local del archivo temporal
     * @param string $filename   Nombre del archivo en Drive
     * @param string $mime       Tipo MIME del archivo
     * @param string $subfolder  Ruta de subcarpeta en Drive (ej: 'pdfs/resguardos', 'excels/inventario')
     */
    private function subirADrive(string $localPath, string $filename, string $mime, string $subfolder = 'pdfs/general'): ?string {
        try {
            $drive = new GoogleDriveService();
            $link  = $drive->uploadFile($localPath, $filename, $mime, $subfolder);
            if (file_exists($localPath)) unlink($localPath);
            return $link;
        } catch (Exception $e) {
            if (file_exists($localPath)) unlink($localPath);
            return null;
        }
    }

    // ----------------------------------------------------------------
    // RF-041: Resguardo Individual PDF
    // GET /api/reportes/resguardo/{usuario_id}
    // ----------------------------------------------------------------
    public function resguardoIndividual($usuario_id) {
        $request = $this->app->request();
        $contexto = $request->query['contexto'] ?? null;

        $usuario = Usuario::find($usuario_id);
        if (!$usuario) return $this->app->json(['error' => 'Usuario no encontrado'], 404);

        if (!$contexto || !in_array($contexto, ['edificio', 'carrera'])) {
             return $this->app->json(['error' => 'V4: Debe especificar explícitamente el "contexto" (edificio o carrera) para generar el PDF dual del Profesor'], 400);
        }

        // Obtener la entidad de identificación según el contexto seleccionado
        $identificador = ProfesorIdentificador::with(['adscripcion', 'folioSiia'])
            ->where('usuario_id', $usuario_id)
            ->where('contexto', $contexto)
            ->where('activo', true)
            ->first();

        // RF-041b: Traer todos los bienes asignados al profesor PERO solo para este contexto
        $bienesRaw = Bien::with(['modelo', 'marca', 'espacio'])
            ->where('responsable_id', $usuario_id)
            ->where('contexto_resguardo', $contexto)
            ->where('dado_de_baja', false)
            ->get();

        $bienes = $bienesRaw->map(function ($b) {
            return [
                'num_inventario' => $b->num_inventario,
                'descripcion'    => $b->descripcion,
                'modelo_nombre'  => $b->modelo->nombre ?? 'N/A',
                'num_serie'      => $b->num_serie ?? 'S/N',
                'costo'          => $b->costo,
                'estado'         => $b->estado_fisico_oficial ?? $b->estado,
                'espacio_nombre' => $b->espacio->nombre ?? 'N/A',
            ];
        })->toArray();

        // Obtener el Folio SIIA — buscar en identificador, si no, directamente en folios_siia
        $folioSiiaValue = 'N/A';
        if ($identificador && $identificador->folioSiia) {
            $folioSiiaValue = $identificador->folioSiia->folio;
        } else {
            $folioDirecto = \app\models\FolioSiia::where('usuario_id', $usuario_id)
                ->where('contexto', $contexto)
                ->where('activo', true)
                ->first();
            if ($folioDirecto) {
                $folioSiiaValue = $folioDirecto->folio;
            }
        }

        // Armamos la información cruzada desde profesor_identificadores (v4.0)
        $usuarioArr = [
            'nombre'             => $usuario->nombre,
            'apellidos'          => $usuario->apellidos,
            'adscripcion_nombre' => $identificador ? ($identificador->adscripcion->descripcion ?? 'N/A') : 'N/A',
            'puesto'             => $usuario->puesto ?? 'PROFESOR DE ASIGNATURA',
            'departamento'       => $identificador ? ($identificador->adscripcion->descripcion ?? 'Docencia') : 'Docencia',
            'num_adscripcion'    => $identificador ? ($identificador->adscripcion->clave ?? 'N/A') : 'N/A',
            // v4.0: {clave_adscripcion}-{num_profesor 2 dígitos}
            'num_resguardo'      => $identificador
                ? ($identificador->adscripcion->clave . '-' . str_pad($identificador->num_profesor, 2, '0', STR_PAD_LEFT))
                : 'N/A',
            'folio_siia'         => $folioSiiaValue,
        ];

        $html = $this->renderView(
            __DIR__ . '/../views/pdf_resguardo.php',
            [
                'usuario'         => $usuarioArr,
                'bienes'          => $bienes,
                'responsableArea' => 'MGTI. VLADIMIR IVAN GUTIERREZ MORALES',
                'director'        => 'DIRECTOR GENERAL',
            ]
        );

        $pdfService = new PdfService();
        $pdfPath    = $pdfService->generateFromHtml($html, 'resguardo_dual_' . $usuario_id . '_' . $contexto);

        // Descarga directa
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Resguardo_' . $usuario_id . '_' . $contexto . '.pdf"');
        header('Content-Length: ' . filesize($pdfPath));
        readfile($pdfPath);
        unlink($pdfPath); // Borrar temporal
        exit;
    }

    // ----------------------------------------------------------------
    // RF-042: PDF Movimientos Internos
    // POST /api/reportes/movimientos
    // Body: { responsable_baja_id, responsable_alta_id, motivo, observaciones?, bien_ids[] }
    // ----------------------------------------------------------------
    public function movimientosInternos() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        foreach (['responsable_baja_id', 'responsable_alta_id', 'motivo', 'bien_ids'] as $f) {
            if (empty($data[$f])) return $this->app->json(['error' => "El campo '$f' es requerido"], 400);
        }

        // v4.0: adscripción no está en usuarios, se obtiene de profesor_identificadores
        $baja = Usuario::find($data['responsable_baja_id']);
        $alta = Usuario::find($data['responsable_alta_id']);

        if (!$baja || !$alta) return $this->app->json(['error' => 'Uno o más usuarios no encontrados'], 404);

        $bienesRaw = Bien::with(['modelo', 'marca', 'espacio'])
            ->whereIn('id', $data['bien_ids'])
            ->get();

        $bienes = $bienesRaw->map(fn($b) => [
            'num_inventario' => $b->num_inventario,
            'descripcion'    => $b->descripcion,
            'modelo_nombre'  => $b->modelo->nombre ?? 'N/A',
            'num_serie'      => $b->num_serie ?? 'S/N',
            'marca_nombre'   => $b->marca->nombre ?? 'N/A',
            'costo'          => $b->costo,
            'num_factura'    => $b->num_factura ?? 'N/A',
            'espacio_nombre' => $b->espacio->nombre ?? 'N/A',
        ])->toArray();

        // v4.0: adscripción y folio SIIA viven en profesor_identificadores
        $toArr = function($u) {
            $identificador = \app\models\ProfesorIdentificador::with(['adscripcion', 'folioSiia'])
                ->where('usuario_id', $u->id)
                ->where('activo', true)
                ->first();
            
            // Folio SIIA fallback
            $folioSiiaValue = 'N/A';
            if ($identificador && $identificador->folioSiia) {
                $folioSiiaValue = $identificador->folioSiia->folio;
            } else {
                $folioDirecto = \app\models\FolioSiia::where('usuario_id', $u->id)->where('activo', true)->first();
                if ($folioDirecto) $folioSiiaValue = $folioDirecto->folio;
            }

            return [
                'nombre'             => $u->nombre,
                'apellidos'          => $u->apellidos,
                'adscripcion_nombre' => $identificador ? ($identificador->adscripcion->descripcion ?? 'N/A') : 'N/A',
                'departamento'       => $identificador ? ($identificador->adscripcion->descripcion ?? 'Docencia') : 'Docencia',
                'puesto'             => $u->puesto ?? 'PROFESOR',
                'num_adscripcion'    => $identificador ? ($identificador->adscripcion->clave ?? 'N/A') : 'N/A',
                'num_resguardo'      => $identificador ? ($identificador->adscripcion->clave . '-' . str_pad($identificador->num_profesor, 2, '0', STR_PAD_LEFT)) : 'N/A',
                'folio_siia'         => $folioSiiaValue,
            ];
        };

        $html = $this->renderView(
            __DIR__ . '/../views/pdf_movimientos.php',
            [
                'fecha'           => date('d/m/Y'),
                'responsableBaja' => $toArr($baja),
                'responsableAlta' => $toArr($alta),
                'motivo'          => $data['motivo'],
                'observaciones'   => $data['observaciones'] ?? null,
                'bienes'          => $bienes,
            ]
        );

        $pdfService  = new PdfService();
        $filename    = 'Movimientos_' . date('Ymd') . '_' . time() . '.pdf';
        $pdfPath     = $pdfService->generateFromHtml($html, 'movimientos_' . time());

        // Subir a Drive en pdfs/movimientos/ (sin interrumpir si falla)
        try {
            $driveLink = $this->subirADrive($pdfPath, $filename, 'application/pdf', 'pdfs/movimientos');
        } catch (\Throwable $driveErr) {
            $driveLink = null;
            error_log('[ReporteController::movimientosInternos] Drive error: ' . $driveErr->getMessage());
        }

        // Descarga directa al navegador
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($pdfPath));
        if ($driveLink) header('X-Drive-Link: ' . $driveLink);
        readfile($pdfPath);
        @unlink($pdfPath);
        exit;
    }

    // ----------------------------------------------------------------
    // RF-043 / RF-044: Inventario por Espacio o Edificio
    // GET /api/reportes/inventario?tipo=espacio&id=1&formato=pdf
    // GET /api/reportes/inventario?tipo=edificio&id=2&formato=excel
    // ----------------------------------------------------------------
    public function inventarioPorUbicacion() {
        $request = $this->app->request();
        $tipo    = $request->query['tipo']    ?? 'espacio';
        $id      = $request->query['id']      ?? null;
        $formato = $request->query['formato'] ?? 'pdf';

        if (!$id) return $this->app->json(['error' => 'Parámetro id requerido (espacio o edificio)'], 400);

        $query = Bien::with(['modelo', 'marca', 'articulo', 'espacio', 'responsable'])
            ->where('dado_de_baja', false);

        if ($tipo === 'espacio') {
            $query->where('espacio_id', $id);
        } else {
            $query->where('edificio_id', $id);
        }

        $bienes = $query->get();

        if ($formato === 'excel') {
            $headers = ['No. Inventario', 'Descripción', 'Marca', 'Modelo', 'No. Serie', 'Costo', 'Estado', 'Ubicación', 'Responsable'];
            $rows = $bienes->map(fn($b) => [
                $b->num_inventario,
                $b->descripcion,
                $b->marca->nombre ?? 'N/A',
                $b->modelo->nombre ?? 'N/A',
                $b->num_serie ?? 'S/N',
                number_format((float)($b->costo ?? 0), 2),
                $b->estado,
                $b->espacio->nombre ?? 'N/A',
                ($b->responsable->nombre ?? '') . ' ' . ($b->responsable->apellidos ?? ''),
            ])->toArray();

            $excel    = new ExcelService();
            $xlsPath  = $excel->generateTable($headers, $rows, "Inventario " . ucfirst($tipo) . " " . $id, "inventario_{$tipo}_{$id}");

            // Descarga directa
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="Inventario_' . $tipo . '_' . $id . '_' . date('Ymd') . '.xlsx"');
            header('Content-Length: ' . filesize($xlsPath));
            readfile($xlsPath);
            unlink($xlsPath);
            exit;

        } else {
            // Generar PDF tabular simple re-usando plantilla de resguardo
            $bienesArr = $bienes->map(fn($b) => [
                'num_inventario' => $b->num_inventario,
                'descripcion'    => $b->descripcion,
                'modelo_nombre'  => $b->modelo->nombre ?? 'N/A',
                'num_serie'      => $b->num_serie ?? 'S/N',
                'costo'          => $b->costo,
                'estado'         => $b->estado,
                'espacio_nombre' => $b->espacio->nombre ?? 'N/A',
            ])->toArray();

            $html = $this->renderView(
                __DIR__ . '/../views/pdf_resguardo.php',
                [
                    'usuario'         => ['nombre' => "Inventario por " . ucfirst($tipo) . " #" . $id, 'apellidos' => '', 'adscripcion_nombre' => '', 'puesto' => '', 'num_adscripcion' => '', 'num_resguardo' => '', 'folio_siia' => ''],
                    'bienes'          => $bienesArr,
                    'responsableArea' => '',
                    'director'        => '',
                ]
            );

            $pdfService = new PdfService();
            $pdfPath = $pdfService->generateFromHtml($html, "inventario_{$tipo}_{$id}");
            
            // Descarga directa
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="Inventario_' . $tipo . '_' . $id . '_' . date('Ymd') . '.pdf"');
            header('Content-Length: ' . filesize($pdfPath));
            readfile($pdfPath);
            unlink($pdfPath);
            exit;
        }
    }

    // ----------------------------------------------------------------
    // RF-036 + RF-037: PDF de Comprobante de Préstamo (completamos lo del Módulo 6)
    // GET /api/reportes/prestamo/{prestamo_id}
    // ----------------------------------------------------------------
    public function comprobantePrestamo($prestamo_id) {
        // Si ya existe pdf_ruta en BD, devolver el link existente sin duplicar en Drive
        $prestamo = Prestamo::find($prestamo_id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if (!empty($prestamo->pdf_ruta)) {
            return $this->app->json([
                'message'     => 'Comprobante de Préstamo ya generado',
                'drive_link'  => $prestamo->pdf_ruta,
                'prestamo_id' => $prestamo_id,
            ], 200);
        }

        $driveLink = $this->generarPdfPrestamoYGuardar($prestamo_id);

        return $this->app->json([
            'message'     => 'Comprobante de Préstamo generado',
            'drive_link'  => $driveLink,
            'prestamo_id' => $prestamo_id,
            'advertencia' => $driveLink ? null : 'No se pudo subir a Drive',
        ], 200);
    }

    public function generarPdfPrestamoYGuardar($prestamo_id) {
        $prestamo = Prestamo::with([
            'solicitante', 'receptor',
            'bienes'
        ])->find($prestamo_id);

        if (!$prestamo) return false;

        // Si ya tiene PDF guardado en Drive, no duplicar — devolver el link existente
        if (!empty($prestamo->pdf_ruta)) {
            return $prestamo->pdf_ruta;
        }

        $bienes = $prestamo->bienes->map(fn($b) => [
            'num_inventario' => $b->num_inventario ?? 'N/A',
            'descripcion'    => $b->descripcion ?? 'N/A',
            'modelo_nombre'  => $b->modelo->nombre ?? 'N/A',
            'num_serie'      => $b->num_serie ?? 'S/N',
            'marca_nombre'   => $b->marca->nombre ?? 'N/A',
            'costo'          => $b->costo ?? 0,
            'num_factura'    => $b->num_factura ?? 'N/A',
            'espacio_nombre' => $b->espacio->nombre ?? 'N/A',
        ])->toArray();

        $responsableBaja = [
            'nombre'             => $prestamo->solicitante ? $prestamo->solicitante->nombre : '',
            'apellidos'          => $prestamo->solicitante ? $prestamo->solicitante->apellidos : '',
            'adscripcion_nombre' => 'N/A',
            'puesto'             => 'N/A',
            'num_adscripcion'    => 'N/A',
            'num_resguardo'      => 'N/A',
            'folio_siia'         => 'N/A'
        ];

        if ($prestamo->destino_externo) {
            $responsableAlta = [
                'nombre'             => $prestamo->responsable_externo ?? 'Externo',
                'apellidos'          => '',
                'adscripcion_nombre' => $prestamo->destino_descripcion ?? 'N/A',
                'puesto'             => 'Externo',
                'num_adscripcion'    => 'N/A',
                'num_resguardo'      => 'N/A',
                'folio_siia'         => 'N/A'
            ];
        } else {
            $responsableAlta = [
                'nombre'             => $prestamo->receptor ? $prestamo->receptor->nombre : 'Sistema',
                'apellidos'          => $prestamo->receptor ? $prestamo->receptor->apellidos : '',
                'adscripcion_nombre' => 'N/A',
                'puesto'             => 'N/A',
                'num_adscripcion'    => 'N/A',
                'num_resguardo'      => 'N/A',
                'folio_siia'         => 'N/A'
            ];
        }

        $html = $this->renderView(
            __DIR__ . '/../views/pdf_movimientos.php',
            [
                'fecha'           => date('d/m/Y'),
                'responsableBaja' => $responsableBaja,
                'responsableAlta' => $responsableAlta,
                'motivo'          => 'prestamo',
                'observaciones'   => $prestamo->observaciones,
                'bienes'          => $bienes,
            ]
        );

        $pdfService = new PdfService();
        $pdfPath    = $pdfService->generateFromHtml($html, 'prestamo_' . $prestamo_id);
        $driveLink  = $this->subirADrive($pdfPath, 'Prestamo_' . $prestamo_id . '_' . date('Ymd') . '.pdf', 'application/pdf', 'pdfs/comprobantes');

        if ($driveLink) {
            $prestamo->pdf_ruta = $driveLink;
            $prestamo->save();
        }

        return $driveLink;
    }
    // ----------------------------------------------------------------
    // REPORTES EXCEL DIRECTOR
    // GET /api/reportes/director/prestamos-excel
    // ----------------------------------------------------------------
    public function historialPrestamosExcel() {
        $prestamos = Prestamo::with(['solicitante', 'receptor'])->orderBy('fecha_solicitud', 'desc')->get();
        
        $headers = ['Folio', 'Fecha Solicitud', 'Solicitante', 'Receptor', 'Estado', 'Motivo', 'Fecha Est. Devolución'];
        $rows = $prestamos->map(fn($p) => [
            $p->folio,
            $p->fecha_solicitud,
            ($p->solicitante->nombre ?? '') . ' ' . ($p->solicitante->apellidos ?? ''),
            ($p->receptor->nombre ?? 'N/A') . ' ' . ($p->receptor->apellidos ?? ''),
            $p->estado,
            $p->motivo_movimiento,
            $p->fecha_devolucion_est
        ])->toArray();

        $excel = new ExcelService();
        $xlsPath = $excel->generateTable($headers, $rows, "Historial de Préstamos", "historial_prestamos");

        // Descargar directo
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Historial_Prestamos_' . date('Ymd') . '.xlsx"');
        header('Content-Length: ' . filesize($xlsPath));
        readfile($xlsPath);
        unlink($xlsPath); // Borrar temporal
        exit;
    }

    // ----------------------------------------------------------------
    // GET /api/reportes/director/inventario-excel
    // ----------------------------------------------------------------
    public function inventarioGeneralExcel() {
        $bienes = Bien::with(['modelo', 'marca', 'espacio', 'responsable'])
                      ->where('dado_de_baja', false)
                      ->get();

        $headers = ['No. Inventario', 'Descripción', 'Marca', 'Modelo', 'No. Serie', 'Costo', 'Estado Físico', 'Ubicación', 'Responsable'];
        $rows = $bienes->map(fn($b) => [
            $b->num_inventario,
            $b->descripcion,
            $b->marca->nombre ?? 'N/A',
            $b->modelo->nombre ?? 'N/A',
            $b->num_serie ?? 'S/N',
            number_format((float)($b->costo ?? 0), 2),
            $b->estado_fisico_oficial ?? $b->estado,
            $b->espacio->nombre ?? 'N/A',
            ($b->responsable->nombre ?? '') . ' ' . ($b->responsable->apellidos ?? '')
        ])->toArray();

        $excel = new ExcelService();
        $xlsPath = $excel->generateTable($headers, $rows, "Reporte de Inventario General", "inventario_general");

        // Descargar directo
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Inventario_General_' . date('Ymd') . '.xlsx"');
        header('Content-Length: ' . filesize($xlsPath));
        readfile($xlsPath);
        unlink($xlsPath); // Borrar temporal
        exit;
    }
}
