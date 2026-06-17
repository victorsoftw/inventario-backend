<?php

namespace app\controllers;

use flight\Engine;
use app\models\Bien;
use app\models\Articulo;
use app\services\QrService;
use app\services\BarcodeService;
use app\services\ImagenService;
use Exception;

class BienController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();
        $query = Bien::with(['articulo', 'marca', 'modelo', 'tipoBien', 'espacio', 'edificio', 'responsable']);

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($request->query['dado_de_baja'])) {
            $query->where('dado_de_baja', filter_var($request->query['dado_de_baja'], FILTER_VALIDATE_BOOLEAN));
        }

        // RF-068 / RF-068b: Filtrar por contexto de resguardo
        if (isset($request->query['contexto_resguardo'])) {
            $query->where('contexto_resguardo', $request->query['contexto_resguardo']);
        }

        if (isset($request->query['espacio_id'])) {
            $query->where('espacio_id', $request->query['espacio_id']);
        }

        if (isset($request->query['edificio_id'])) {
            $query->where('edificio_id', $request->query['edificio_id']);
        }

        $user = $request->data->user ?? null;

        // Seguridad: Profesor solo ve sus propios bienes
        if ($user && $user->rol === 'profesor') {
            $query->where('responsable_id', $user->user_id);
        } else {
            if (isset($request->query['responsable_id'])) {
                $query->where('responsable_id', $request->query['responsable_id']);
            }
        }

        if (isset($request->query['num_inventario'])) {
            $query->where('num_inventario', 'like', '%' . $request->query['num_inventario'] . '%');
        }

        $bienes = $query->get();
        return $this->app->json(['data' => $bienes], 200);
    }

    public function misBienes() {
        $user = $this->app->request()->data->user ?? null;
        if (!$user) {
            return $this->app->json(['error' => 'No autenticado'], 401);
        }

        $query = Bien::with(['articulo', 'marca', 'modelo', 'tipoBien', 'espacio', 'edificio', 'responsable'])
            ->where('responsable_id', $user->user_id);

        $bienes = $query->get();
        return $this->app->json(['data' => $bienes], 200);
    }

    public function show($id) {
        $bien = Bien::with(['articulo.familia.serie', 'marca', 'modelo', 'tipoBien', 'espacio', 'edificio', 'responsable'])->find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);
        return $this->app->json(['data' => $bien], 200);
    }

    /**
     * RF-023: Genera el num_inventario de 15 dígitos:
     *   [serie 2] + [familia 2] + [articulo 4] + [correlativo 7]
     * El correlativo es el máximo actual del artículo + 1, con padding de ceros.
     */
    private function generarNumInventario(Articulo $articulo): array {
        $familia     = $articulo->familia;
        $serie       = $familia->serie;

        $serieCod    = str_pad($serie->codigo,   2, '0', STR_PAD_LEFT);
        $familiaCod  = str_pad($familia->codigo, 2, '0', STR_PAD_LEFT);
        $articuloCod = str_pad($articulo->codigo, 4, '0', STR_PAD_LEFT);

        $prefijo = $serieCod . $familiaCod . $articuloCod;

        // Buscar el correlativo máximo existente para este artículo
        $ultimoBien = Bien::where('articulo_id', $articulo->id)
            ->orderBy('num_inventario_interno', 'desc')
            ->first();

        $correlativo = 1;
        if ($ultimoBien && $ultimoBien->num_inventario_interno) {
            $correlativo = (int)$ultimoBien->num_inventario_interno + 1;
        } else {
            // Buscar por el prefijo en la columna completa como fallback
            $ultimoBienPrefijo = Bien::where('num_inventario', 'like', $prefijo . '%')
                ->orderBy('num_inventario', 'desc')
                ->first();
            if ($ultimoBienPrefijo) {
                $correlativo = (int)substr($ultimoBienPrefijo->num_inventario, 8) + 1;
            }
        }

        $correlativoStr = str_pad($correlativo, 7, '0', STR_PAD_LEFT);
        $numInventario  = $prefijo . $correlativoStr;

        return [
            'num_inventario'          => $numInventario,
            'serie_codigo'            => $serieCod,
            'familia_codigo'          => $familiaCod,
            'articulo_codigo'         => $articuloCod,
            'num_inventario_interno'  => $correlativoStr,
        ];
    }

    /**
     * RF-023 a RF-028: Registrar un nuevo bien.
     * Genera num_inventario, QR y sube a Drive.
     * El trigger de BD genera num_resguardo usando contexto_resguardo.
     */
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // Validaciones obligatorias
        $required = ['articulo_id', 'descripcion', 'edificio_id', 'contexto_resguardo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo '$field' es requerido"], 400);
            }
        }

        // RF-031b: contexto_resguardo es obligatorio cuando hay responsable
        $contextoValido = ['edificio', 'carrera'];
        if (!in_array($data['contexto_resguardo'], $contextoValido)) {
            return $this->app->json(['error' => "contexto_resguardo debe ser 'edificio' o 'carrera'"], 400);
        }

        // Cargar artículo con su jerarquía para generar el num_inventario
        $articulo = Articulo::with(['familia.serie'])->find($data['articulo_id']);
        if (!$articulo) {
            return $this->app->json(['error' => 'Artículo no encontrado en catálogo'], 404);
        }
        if (!$articulo->familia || !$articulo->familia->serie) {
            return $this->app->json(['error' => 'El artículo no tiene familia/serie configurada en el catálogo'], 422);
        }

        try {
            // RF-023: Soporte para num_inventario manual o generado
            if (!empty($data['num_inventario'])) {
                $numInv = trim($data['num_inventario']);
                if (strlen($numInv) !== 15 || !is_numeric($numInv)) {
                    return $this->app->json(['error' => 'El número de inventario debe tener exáctamente 15 dígitos numéricos'], 400);
                }
                $inventarioData = [
                    'num_inventario'         => $numInv,
                    'serie_codigo'           => substr($numInv, 0, 2),
                    'familia_codigo'         => substr($numInv, 2, 2),
                    'articulo_codigo'        => substr($numInv, 4, 4),
                    'num_inventario_interno' => substr($numInv, 8, 7)
                ];
            } else {
                $inventarioData = $this->generarNumInventario($articulo);
            }

            $bien = new Bien();
            $bien->num_inventario         = $inventarioData['num_inventario'];
            $bien->num_inventario_interno = $inventarioData['num_inventario_interno'];
            $bien->articulo_id            = $data['articulo_id'];
            $bien->descripcion            = $data['descripcion'];
            $bien->edificio_id            = $data['edificio_id'];
            $bien->contexto_resguardo     = $data['contexto_resguardo'];

            // RF-024 / v7.0: folio_siia_id NO se asigna directamente en bienes.
            // El folio SIIA vive en profesor_identificadores (por usuario y contexto).
            // El trigger de BD lo relaciona a través de num_resguardo al generarlo.
            if (isset($data['marca_id']))       $bien->marca_id       = $data['marca_id'];
            if (isset($data['modelo_id']))      $bien->modelo_id      = $data['modelo_id'];
            if (isset($data['num_serie']))      $bien->num_serie      = $data['num_serie'];
            if (isset($data['costo']))          $bien->costo          = $data['costo'];
            if (isset($data['num_factura']))    $bien->num_factura    = $data['num_factura'];
            if (isset($data['tipo_bien_id']))   $bien->tipo_bien_id   = $data['tipo_bien_id'];
            if (isset($data['estado']))         $bien->estado         = $data['estado'];
            if (isset($data['estado_fisico_oficial'])) $bien->estado_fisico_oficial = $data['estado_fisico_oficial'];
            if (isset($data['espacio_id']))     $bien->espacio_id     = $data['espacio_id'];
            if (isset($data['responsable_id'])) $bien->responsable_id = $data['responsable_id'];
            if (isset($data['nfc_uid']))        $bien->nfc_uid        = $data['nfc_uid'];
            if (isset($data['registrado_por'])) $bien->registrado_por = $data['registrado_por'];

            // RF-025 / RF-026: Generar QR, Código de Barras y subir a Drive/Local
            $advertenciaQr    = null;
            $advertenciaDrive = null;
            $qrUrl      = null;
            $barcodeUrl = null;

            try {
                $qrService      = new QrService();
                $barcodeService = new BarcodeService();
                $config         = $this->app->get('config');
                $frontendUrl    = ($config['app']['frontend_url'] !== '*')
                    ? rtrim($config['app']['frontend_url'], '/')
                    : rtrim($config['app']['url'] ?? 'http://localhost', '/');

                $urlBien     = $frontendUrl . '/bienes/' . $inventarioData['num_inventario'];
                // BUG FIX: 'descripcion' viene de $data, no de $inventarioData
                $qrPath      = $qrService->generateQr($urlBien, $inventarioData['num_inventario']);
                $barcodePath = $barcodeService->generateBarcode($inventarioData['num_inventario'], $data['descripcion']);

                // RF-026: Subir QR y Barcode via ImagenService (local o Drive según config)
                try {
                    $imagenService = new ImagenService();
                    $qrUrl      = $imagenService->subir($qrPath,     'QR_'      . $inventarioData['num_inventario'] . '.png', 'image/png', 'imagenes/qr');
                    $barcodeUrl = $imagenService->subir($barcodePath, 'BARCODE_' . $inventarioData['num_inventario'] . '.png', 'image/png', 'imagenes/barras');

                    if (file_exists($qrPath))      @unlink($qrPath);
                    if (file_exists($barcodePath)) @unlink($barcodePath);

                } catch (Exception $de) {
                    // Registrar el motivo real del fallo en el log de errores
                    $errorMsg = 'Drive/Storage error al registrar bien ' . $inventarioData['num_inventario'] . ': ' . $de->getMessage();
                    error_log('[BienController::store] ' . $errorMsg);

                    // Guardar también en el log de excepciones del proyecto para diagnóstico
                    $logEntry = '[' . date('Y-m-d H-i-s') . '] DRIVE ERROR: ' . $errorMsg . PHP_EOL;
                    @file_put_contents(
                        __DIR__ . '/../log/drive_error.log',
                        $logEntry,
                        FILE_APPEND
                    );

                    $advertenciaDrive = 'Imágenes generadas pero no guardadas en almacenamiento: ' . $de->getMessage();

                    if (file_exists($qrPath))      @unlink($qrPath);
                    if (file_exists($barcodePath)) @unlink($barcodePath);
                }

            } catch (\Throwable $qe) {
                $errorMsg = 'Error al generar códigos para bien ' . ($inventarioData['num_inventario'] ?? 'N/A') . ': ' . $qe->getMessage() . ' en ' . $qe->getFile() . ':' . $qe->getLine();
                error_log('[BienController::store] ' . $errorMsg);
                @file_put_contents(
                    __DIR__ . '/../log/drive_error.log',
                    '[' . date('Y-m-d H-i-s') . '] QR/BARCODE ERROR: ' . $errorMsg . PHP_EOL,
                    FILE_APPEND
                );
                $advertenciaQr = 'No se pudo generar QR o Código de Barras: ' . $qe->getMessage();
            }

            if ($qrUrl) $bien->qr_codigo = $qrUrl;
            if ($barcodeUrl) $bien->codigo_barras = $barcodeUrl;

            // Guardar (el trigger de BD asignará num_resguardo automáticamente)
            $bien->save();
            $bien->refresh();
            $bien->load(['articulo', 'marca', 'modelo', 'espacio', 'edificio', 'responsable']);

            $response = [
                'message' => 'Bien registrado exitosamente',
                'data'    => $bien,
            ];
            if ($advertenciaQr)    $response['advertencia_qr']    = $advertenciaQr;
            if ($advertenciaDrive) $response['advertencia_drive']  = $advertenciaDrive;

            return $this->app->json($response, 201);

        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al registrar bien: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-030: Editar datos del bien.
     * No se puede cambiar num_inventario.
     */
    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $bien = Bien::find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        // contexto_resguardo es requerido si se cambia el responsable
        if (!empty($data['responsable_id']) && empty($data['contexto_resguardo']) && empty($bien->contexto_resguardo)) {
            return $this->app->json(['error' => 'El campo contexto_resguardo es obligatorio'], 400);
        }

        // Campos editables (num_inventario, num_resguardo son de solo lectura)
        $editables = [
            'descripcion', 'marca_id', 'modelo_id', 'num_serie', 'costo', 'num_factura',
            'tipo_bien_id', 'estado', 'estado_fisico_oficial', 'espacio_id', 'edificio_id',
            'responsable_id', 'contexto_resguardo', 'imagen_ruta', 'nfc_uid', 'activo'
        ];

        try {
            foreach ($editables as $campo) {
                if (array_key_exists($campo, $data)) {
                    if ($campo === 'activo') {
                        $bien->$campo = filter_var($data[$campo], FILTER_VALIDATE_BOOLEAN);
                    } else {
                        $bien->$campo = $data[$campo];
                    }
                }
            }
            $bien->save();
            $bien->refresh();

            return $this->app->json(['message' => 'Bien actualizado', 'data' => $bien], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar bien: ' . $e->getMessage()], 500);
        }
    }

    /**
     * DELETE /api/bienes/{id}
     * Elimina físicamente un bien del sistema junto con sus registros dependientes.
     * Solo Admin/Secretaria pueden usarlo. Para borrado lógico usar el botón "Desactivar".
     *
     * Si el bien tiene préstamos activos (pendiente/activo), rechaza la eliminación.
     */
    public function destroy($id) {
        $bien = Bien::find($id);
        if (!$bien) {
            return $this->app->json(['error' => 'Bien no encontrado'], 404);
        }

        $db = \Illuminate\Database\Capsule\Manager::table('prestamo_bienes');

        // Verificar que no tenga préstamos activos
        $prestamosActivos = \Illuminate\Database\Capsule\Manager::table('prestamo_bienes')
            ->join('prestamos', 'prestamos.id', '=', 'prestamo_bienes.prestamo_id')
            ->where('prestamo_bienes.bien_id', $id)
            ->whereIn('prestamos.estado', ['pendiente', 'activo'])
            ->count();

        if ($prestamosActivos > 0) {
            return $this->app->json([
                'error' => 'No se puede eliminar: el bien tiene préstamos pendientes o activos. Ciérralos primero.'
            ], 409);
        }

        try {
            // Borrar registros dependientes en orden para respetar las FKs
            \Illuminate\Database\Capsule\Manager::table('resguardos')
                ->where('bien_id', $id)->delete();

            \Illuminate\Database\Capsule\Manager::table('movimientos_internos')
                ->where('bien_id', $id)->delete();

            \Illuminate\Database\Capsule\Manager::table('prestamo_bienes')
                ->where('bien_id', $id)->delete();

            // Borrado físico del bien
            $bien->delete();

            return $this->app->json([
                'message'        => 'Bien eliminado correctamente',
                'id'             => $bien->id,
                'num_inventario' => $bien->num_inventario,
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al eliminar bien: ' . $e->getMessage()], 500);
        }
    }


    /**
     * RF-031: Cambiar estado del bien (usable / obsoleto / baja / sin_usar / necesita_cambio)
     */
    public function cambiarEstado($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $bien = Bien::find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        if (empty($data['estado'])) {
            return $this->app->json(['error' => 'El estado es requerido'], 400);
        }

        $estadosValidos = ['usable', 'sin_usar', 'obsoleto', 'necesita_cambio'];
        if (!in_array($data['estado'], $estadosValidos)) {
            return $this->app->json([
                'error' => 'Estado inválido. Valores permitidos: ' . implode(', ', $estadosValidos)
            ], 400);
        }

        try {
            $bien->estado = $data['estado'];

            // Si la baja definitiva es requerida
            if ($data['estado'] === 'obsoleto' && isset($data['dado_de_baja']) && $data['dado_de_baja']) {
                $bien->dado_de_baja = true;
                $bien->activo = false;
            }

            if (isset($data['estado_fisico_oficial'])) {
                $bien->estado_fisico_oficial = $data['estado_fisico_oficial'];
            }

            $bien->save();
            return $this->app->json(['message' => 'Estado del bien actualizado', 'data' => $bien], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /bienes/{id}/etiqueta/barras
     * Genera etiqueta imprimible 59x29mm con Código de Barras.
     */
    public function etiqueta($id) {
        $bien = Bien::with(['articulo', 'marca', 'modelo', 'edificio.adscripcion'])->find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        try {
            $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
            $barcodeData = $generator->getBarcode($bien->num_inventario, $generator::TYPE_CODE_128, 2, 50);
            $code_base64 = 'data:image/png;base64,' . base64_encode($barcodeData);

            $bienArr = [
                'descripcion'    => $bien->descripcion,
                'marca_nombre'   => $bien->marca->nombre ?? 'N/A',
                'modelo_nombre'  => $bien->modelo->nombre ?? 'N/A',
                'num_serie'      => $bien->num_serie ?? 'S/N',
                'num_inventario' => $bien->num_inventario,
                'carrera_nombre' => $bien->edificio->adscripcion->descripcion ?? '',
            ];

            ob_start();
            $bien = $bienArr;
            $modo = 'barras'; // para el template
            include __DIR__ . '/../views/pdf_etiqueta.php';
            $html = ob_get_clean();

            $pdfService = new \app\services\PdfService();
            // 59mm x 29mm en puntos: 59*2.8346=167pt, 29*2.8346=82pt
            $pdfPath = $pdfService->generateFromHtml($html, 'etiqueta_barras_' . $id, [0, 0, 167, 82], 'landscape');

            return $this->_sendPdf($pdfPath, 'etiqueta_barras_' . $id . '.pdf');
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al generar etiqueta de barras: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /bienes/{id}/etiqueta/qr
     * Genera etiqueta imprimible 59x29mm con Código QR.
     */
    public function etiquetaQr($id) {
        $bien = Bien::with(['articulo', 'marca', 'modelo', 'edificio.adscripcion'])->find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        try {
            $config  = $this->app->get('config');
            $frontendUrl = $config['app']['frontend_url'] !== '*' ? rtrim($config['app']['frontend_url'], '/') : rtrim($config['app']['url'] ?? 'http://localhost', '/');
            $urlBien = $frontendUrl . '/bienes/' . $bien->num_inventario;

            $qrService  = new QrService();
            $code_base64 = $qrService->generateQrBase64($urlBien);

            $bienArr = [
                'descripcion'    => $bien->descripcion,
                'marca_nombre'   => $bien->marca->nombre ?? 'N/A',
                'modelo_nombre'  => $bien->modelo->nombre ?? 'N/A',
                'num_serie'      => $bien->num_serie ?? 'S/N',
                'num_inventario' => $bien->num_inventario,
                'carrera_nombre' => $bien->edificio->adscripcion->descripcion ?? '',
            ];

            ob_start();
            $bien = $bienArr;
            $modo = 'qr'; // cambia la altura del QR en el template
            include __DIR__ . '/../views/pdf_etiqueta.php';
            $html = ob_get_clean();

            $pdfService = new \app\services\PdfService();
            $pdfPath = $pdfService->generateFromHtml($html, 'etiqueta_qr_' . $id, [0, 0, 167, 82], 'landscape');

            return $this->_sendPdf($pdfPath, 'etiqueta_qr_' . $id . '.pdf');
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al generar etiqueta QR: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /bienes/{id}/etiqueta/nfc
     * Retorna los datos necesarios para programar una etiqueta NFC.
     * La escritura real se hace en el frontend con la librería NFC del dispositivo.
     */
    public function etiquetaNfc($id) {
        $bien = Bien::with(['articulo', 'responsable'])->find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        $config  = $this->app->get('config');
        $frontendUrl = $config['app']['frontend_url'] !== '*' ? rtrim($config['app']['frontend_url'], '/') : rtrim($config['app']['url'] ?? 'http://localhost', '/');

        return $this->app->json([
            'num_inventario' => $bien->num_inventario,
            'num_resguardo'  => $bien->num_resguardo,
            'descripcion'    => $bien->descripcion,
            'nfc_uid_actual' => $bien->nfc_uid, // null si aún no tiene etiqueta NFC
            // URL que se grabará en el tag NFC (NDEF Text Record)
            'nfc_url'        => $frontendUrl . '/bienes/' . $bien->num_inventario,
            // Instrucción para el frontend:
            // 1. Acercar etiqueta NFC al lector
            // 2. Escribir nfc_url como NDEF URI Record
            // 3. Leer el UID del tag y enviarlo a PUT /bienes/{id} con { nfc_uid: "<uid>" }
            'instruccion'    => 'Graba la nfc_url en el tag NDEF y guarda el UID con PUT /bienes/' . $id,
        ], 200);
    }

    /** Helper: envía un PDF como response y limpia el archivo temporal */
    private function _sendPdf(string $pdfPath, string $filename): void {
        if (file_exists($pdfPath)) {
            $this->app->response()
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $filename . '"')
                ->write(file_get_contents($pdfPath))
                ->send();
            unlink($pdfPath);
        } else {
            $this->app->json(['error' => 'No se pudo generar el PDF'], 500);
        }
    }

    /**
     * POST /bienes/{id}/imagen
     * Sube la foto del bien a Google Drive y guarda la URL en bienes.imagen_ruta.
     * Recibe: multipart/form-data con campo "imagen" (JPEG/PNG/WEBP, máx 5MB).
     */
    public function uploadImagen($id) {
        $bien = Bien::find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        // Verificar que se recibió el archivo
        if (empty($_FILES['imagen'])) {
            return $this->app->json(['error' => 'Se requiere el campo "imagen" como archivo (multipart/form-data)'], 400);
        }

        $file = $_FILES['imagen'];

        // Validar errores de subida
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->app->json(['error' => 'Error al subir el archivo: código ' . $file['error']], 400);
        }

        // Validar tipo MIME
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, $allowedMimes)) {
            return $this->app->json(['error' => 'Formato no permitido. Solo JPEG, PNG o WEBP.'], 400);
        }

        // Validar tamaño (5 MB máximo)
        if ($file['size'] > 5 * 1024 * 1024) {
            return $this->app->json(['error' => 'La imagen no puede superar los 5 MB.'], 400);
        }

        try {
            $extension = match ($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };

            $imagenService = new ImagenService();

            // Si ya existía una imagen anterior en Drive, eliminarla antes de subir la nueva
            if (!empty($bien->imagen_ruta)) {
                $imagenService->eliminarPorUrl($bien->imagen_ruta);
            }

            $filename = 'BIEN_' . $bien->num_inventario . '_IMG_' . time() . '.' . $extension;
            $url      = $imagenService->subir($file['tmp_name'], $filename, $mimeType, 'imagenes/bienes');

            // Guardar URL en BD
            $bien->imagen_ruta = $url;
            $bien->save();

            return $this->app->json([
                'message'        => 'Imagen subida correctamente',
                'imagen_url'     => $url,
                'bien_id'        => $bien->id,
                'num_inventario' => $bien->num_inventario,
            ], 200);

        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al subir imagen: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/bienes/qr/:num_inventario
     * Retorna el detalle completo de un bien buscándolo por su código de inventario.
     * Esta ruta es "pública" dentro del sistema (accedida por el escáner del profesor)
     * para que puedan identificar de quién es un objeto perdido o ajeno sin listar todo el catálogo.
     */
    public function buscarPorQr($num_inventario) {
        $bien = Bien::with([
            'articulo.familia.serie',
            'marca',
            'modelo',
            'tipoBien',
            'espacio.responsable', // Para saber quién está a cargo del salón
            'edificio.adscripcion',
            'responsable'          // Para saber a qué usuario pertenece exactamente
        ])->where('num_inventario', $num_inventario)->first();

        if (!$bien) {
            return $this->app->json(['error' => 'No se encontró ningún bien con ese número de inventario'], 404);
        }

        return $this->app->json(['data' => $bien], 200);
    }

    /**
     * PATCH /api/bienes/{id}/perdido
     * Marca un bien como perdido.
     * - Profesor: solo puede reportar bienes donde él es responsable_id.
     *   Al reportar, se intenta notificar a todas las secretarias (bien_perdido).
     * - Secretaria/Admin: puede marcar cualquier bien como perdido directamente.
     * Body: { observaciones_perdida?: string }
     */
    public function reportarPerdido($id) {
        $request = $this->app->request();
        $data    = json_decode($request->getBody(), true);
        if (!is_array($data)) $data = [];
        $user    = $request->data->user ?? null;

        $bien = Bien::find($id);
        if (!$bien) {
            return $this->app->json(['error' => 'Bien no encontrado'], 404);
        }

        // Profesor: solo puede reportar sus propios bienes
        if ($user && $user->rol === 'profesor') {
            if ((int)$bien->responsable_id !== (int)$user->user_id) {
                return $this->app->json(['error' => 'Solo puedes reportar bienes que están bajo tu resguardo'], 403);
            }
        }

        try {
            // Usar date() de PHP puro — now() es helper de Laravel y no existe en FlightPHP
            $bien->perdido               = true;
            $bien->fecha_reporte_perdida = date('Y-m-d H:i:s');
            $bien->reportado_por_id      = $user ? (int)$user->user_id : null;
            if (isset($data['observaciones_perdida'])) {
                $bien->observaciones_perdida = trim((string)$data['observaciones_perdida']);
            }
            $bien->save();

            // Intentar notificar a secretarias — si el CHECK de la BD aún no fue actualizado,
            // el bien ya quedó guardado correctamente; solo se omite la notificación.
            $advertencia = null;
            if ($user && $user->rol === 'profesor') {
                try {
                    $secretarias = \app\models\Usuario::whereHas('rol', function($q) {
                        $q->where('nombre', 'secretaria');
                    })->where('activo', true)->get();

                    foreach ($secretarias as $sec) {
                        $notif                 = new \app\models\Notificacion();
                        $notif->destinatario_id = $sec->id;
                        $notif->tipo            = 'bien_perdido';
                        $notif->titulo          = 'Bien reportado como perdido: ' . $bien->num_inventario;
                        $notif->mensaje         = 'El profesor (id=' . $user->user_id . ') reportó como perdido el bien '
                            . $bien->num_inventario . ' — ' . $bien->descripcion . '.'
                            . (!empty($data['observaciones_perdida']) ? ' Observaciones: ' . $data['observaciones_perdida'] : '');
                        $notif->canal           = 'app';
                        $notif->save();
                    }
                } catch (\Throwable $ne) {
                    // La notificación falló (ej. CHECK constraint pendiente en la BD)
                    // pero el bien ya fue marcado como perdido correctamente.
                    $advertencia = 'Bien guardado, pero la notificación a secretaria no pudo enviarse: ' . $ne->getMessage();
                    error_log('[BienController::reportarPerdido] Notificación fallida: ' . $ne->getMessage());
                }
            }

            $bien->refresh();
            $response = [
                'message' => 'Bien marcado como perdido correctamente',
                'data'    => $bien,
            ];
            if ($advertencia) {
                $response['advertencia_notificacion'] = $advertencia;
            }
            return $this->app->json($response, 200);

        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al marcar bien como perdido: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/bienes/{id}/reemplazar
     * Da de baja el bien actual (estado físico muy malo) y activa un bien de bodega
     * como su reemplazo en el mismo espacio y con el mismo responsable.
     *
     * Body: {
     *   bien_nuevo_id:  integer   — ID del bien de bodega que tomará el lugar
     *   motivo:         string    — descripción del motivo de baja (opcional)
     * }
     *
     * Lógica:
     *   1. Bien actual → dado_de_baja = true, activo = false
     *   2. Bien nuevo  → espacio_id y responsable_id del bien actual,
     *                    contexto_resguardo del bien actual, activo = true
     */
    public function reemplazar($id) {
        $request = $this->app->request();
        $data    = json_decode($request->getBody(), true) ?? [];

        if (empty($data['bien_nuevo_id'])) {
            return $this->app->json(['error' => 'El campo bien_nuevo_id es requerido'], 400);
        }

        $bienBaja = Bien::find($id);
        if (!$bienBaja) {
            return $this->app->json(['error' => 'Bien a dar de baja no encontrado'], 404);
        }

        $bienNuevo = Bien::find((int)$data['bien_nuevo_id']);
        if (!$bienNuevo) {
            return $this->app->json(['error' => 'Bien de reemplazo no encontrado'], 404);
        }

        // El bien nuevo debe estar activo y sin responsable asignado (en bodega)
        if ($bienNuevo->responsable_id !== null) {
            return $this->app->json([
                'error' => 'El bien de reemplazo ya tiene un responsable asignado y no está disponible en bodega'
            ], 409);
        }

        try {
            \Illuminate\Database\Capsule\Manager::beginTransaction();

            // 1. Dar de baja el bien actual
            $bienBaja->dado_de_baja = true;
            $bienBaja->activo       = false;
            if (!empty($data['motivo'])) {
                $bienBaja->observaciones_perdida = $data['motivo'];
            }
            $bienBaja->save();

            // 2. Activar el bien nuevo en el mismo lugar y con el mismo responsable
            $bienNuevo->espacio_id          = $bienBaja->espacio_id;
            $bienNuevo->edificio_id         = $bienBaja->edificio_id;
            $bienNuevo->responsable_id      = $bienBaja->responsable_id;
            $bienNuevo->contexto_resguardo  = $bienBaja->contexto_resguardo;
            $bienNuevo->activo              = true;
            $bienNuevo->save();

            \Illuminate\Database\Capsule\Manager::commit();

            $bienNuevo->refresh();
            $bienNuevo->load(['articulo', 'marca', 'modelo', 'espacio', 'edificio', 'responsable']);

            return $this->app->json([
                'message'    => 'Bien reemplazado exitosamente',
                'bien_baja'  => ['id' => $bienBaja->id, 'num_inventario' => $bienBaja->num_inventario, 'dado_de_baja' => true],
                'bien_nuevo' => $bienNuevo,
            ], 200);

        } catch (Exception $e) {
            \Illuminate\Database\Capsule\Manager::rollBack();
            return $this->app->json(['error' => 'Error al reemplazar bien: ' . $e->getMessage()], 500);
        }
    }
}