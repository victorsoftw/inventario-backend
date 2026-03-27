<?php

namespace app\controllers;

use flight\Engine;
use app\models\Bien;
use app\models\Articulo;
use app\services\GoogleDriveService;
use app\services\QrService;
use Exception;
use Illuminate\Database\QueryException;

class BienController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // RF-029: Listar bienes con filtros
    public function index() {
        $request = $this->app->request();
        $query = Bien::with([
            'articulo.familia.serie', 'marca', 'modelo', 'tipoBien', 
            'espacio.edificio', 'responsable', 'folioSiia'
        ]);
        
        // Filtros opcionales
        if (!empty($request->query['edificio_id'])) {
            $query->where('edificio_id', $request->query['edificio_id']);
        }
        if (!empty($request->query['espacio_id'])) {
            $query->where('espacio_id', $request->query['espacio_id']);
        }
        if (!empty($request->query['estado'])) {
            $query->where('estado', $request->query['estado']);
        }
        if (!empty($request->query['responsable_id'])) {
            $query->where('responsable_id', $request->query['responsable_id']);
        }
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        return $this->app->json(['data' => $query->get()], 200);
    }

    // RF-023 a RF-028: Crear bien, generar num_inventario, generar QR y subir a Drive
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $required = ['articulo_id', 'descripcion', 'edificio_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo '$field' es obligatorio"], 400);
            }
        }

        try {
            // RF-023: Generar num_inventario de 15 dígitos
            $articulo = Articulo::with('familia.serie')->find($data['articulo_id']);
            if (!$articulo) {
                return $this->app->json(['error' => 'El artículo especificado no existe'], 400);
            }

            $serie_codigo = $articulo->familia->serie->codigo; // 2 char
            $familia_codigo = $articulo->familia->codigo; // 2 char
            $articulo_codigo = $articulo->codigo; // 4 char
            
            // Buscar el correlativo máximo interno (7 char) para este artículo
            $maxInterno = Bien::where('articulo_id', $articulo->id)->max('num_inventario_interno');
            $siguienteInterno = $maxInterno ? (int)$maxInterno + 1 : 1;
            $num_interno_str = str_pad((string)$siguienteInterno, 7, '0', STR_PAD_LEFT);

            // Concatenar 15 dígitos: 2 + 2 + 4 + 7
            $num_inventario = $serie_codigo . $familia_codigo . $articulo_codigo . $num_interno_str;

            $data['serie_codigo'] = $serie_codigo;
            $data['familia_codigo'] = $familia_codigo;
            $data['articulo_codigo'] = $articulo_codigo;
            $data['num_inventario_interno'] = $num_interno_str;
            $data['num_inventario'] = $num_inventario;
            
            // Requerimiento Técnico: El usuario que lo registra (Asumimos vendrá en $data o del JWT $request->usuario_id)
            if (!empty($request->getVar('usuario_id'))) {
                $data['registrado_por'] = $request->getVar('usuario_id');
            }

            // Iniciar transacción de base de datos
            \Illuminate\Database\Capsule\Manager::connection()->beginTransaction();

            // Insertar Bien (Aquí puede fallar si el trigger de resguardo falla)
            $bien = Bien::create($data);

            // RF-025: Generar QR URL
            $urlBien = "http://inventarioutc.test/ver-bien/" . $bien->id;
            
            // RF-026 y RF-027: Subir QR e Imagen a Google Drive
            try {
                $qrService = new QrService();
                $driveService = new GoogleDriveService();

                // 1. Generar e inyectar QR
                $tempQrPath = $qrService->generarQrTemporal($urlBien, $bien->num_inventario);
                $qrDriveLink = $driveService->uploadFile($tempQrPath, "QR_" . $bien->num_inventario . ".png");
                $bien->qr_codigo = $qrDriveLink;
                if (file_exists($tempQrPath)) unlink($tempQrPath);

                // 2. Si enviaron una imagen física en Base64
                if (!empty($data['imagen_base64'])) {
                    $imageData = explode(',', $data['imagen_base64']);
                    $decoded = base64_decode($imageData[1] ?? $imageData[0]);
                    
                    $tempImgPath = sys_get_temp_dir() . '/img_' . $bien->num_inventario . '_' . time() . '.jpg';
                    file_put_contents($tempImgPath, $decoded);
                    
                    $imgDriveLink = $driveService->uploadFile($tempImgPath, "FOTO_" . $bien->num_inventario . ".jpg", "image/jpeg");
                    $bien->imagen_ruta = $imgDriveLink;
                    if (file_exists($tempImgPath)) unlink($tempImgPath);
                }

                $bien->save();

            } catch (Exception $e) {
                // Si falla Drive por falta de credenciales o timeout, NO cancelamos el alta en Base de Datos.
                // El bien existe, solo que no tiene enlace en la nube de Google aún.
            }

            \Illuminate\Database\Capsule\Manager::connection()->commit();
            $bien->load(['articulo', 'espacio', 'edificio']);

            return $this->app->json([
                'message' => 'Bien registrado exitosamente', 
                'data' => $bien,
                'advertencia_drive' => empty($bien->qr_codigo) ? 'No se generó el QR remoto porque falta configurar google-credentials.json válido' : null
            ], 201);

        } catch (QueryException $qe) {
            \Illuminate\Database\Capsule\Manager::connection()->rollBack();
            return $this->app->json(['error' => 'Error de Base de Datos. Verificar Triggers (Resguardo exige Rol Profesor, etc.): ' . $qe->getMessage()], 400);
        } catch (Exception $e) {
            \Illuminate\Database\Capsule\Manager::connection()->rollBack();
            return $this->app->json(['error' => 'Error interno al registrar bien: ' . $e->getMessage()], 500);
        }
    }

    // RF-030: Editar datos del bien
    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $bien = Bien::find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        // Seguridad: Protegemos llaves primarias y códigos estructurales
        unset($data['num_inventario']);
        unset($data['num_inventario_interno']);
        unset($data['serie_codigo']);
        unset($data['familia_codigo']);
        unset($data['articulo_codigo']);
        unset($data['num_resguardo']);

        try {
            $bien->fill($data);
            $bien->save();
            return $this->app->json(['message' => 'Bien actualizado', 'data' => $bien], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar bien: ' . $e->getMessage()], 500);
        }
    }

    // RF-031: Cambiar estado o dar de baja
    public function cambiarEstado($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        if (empty($data['estado'])) {
            return $this->app->json(['error' => 'Debe proveer el nuevo estado ("usable", "obsoleto", "baja", etc.)'], 400);
        }

        $bien = Bien::find($id);
        if (!$bien) return $this->app->json(['error' => 'Bien no encontrado'], 404);

        try {
            if (strtolower($data['estado']) === 'baja') {
                 // Soft delete especial por baja oficial
                 $bien->dado_de_baja = true;
                 $bien->activo = false;
            } else {
                 // Validamos contra el CHECK constraint de la base de datos
                 $validStates = ['usable', 'sin_usar', 'obsoleto', 'necesita_cambio'];
                 if (in_array(strtolower($data['estado']), $validStates)) {
                     $bien->estado = strtolower($data['estado']);
                 } else {
                     return $this->app->json(['error' => 'Valor de estado inválido'], 400);
                 }
            }
            $bien->save();
            return $this->app->json(['message' => 'Estado de bien actualizado', 'data' => $bien], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar estado: ' . $e->getMessage()], 500);
        }
    }
}
