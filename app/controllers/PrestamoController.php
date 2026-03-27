<?php

namespace app\controllers;

use flight\Engine;
use app\models\Prestamo;
use app\models\PrestamoBien;
use app\models\Bien;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class PrestamoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * RF-032: Listar préstamos con filtros
     * GET /api/prestamos
     */
    public function index() {
        $request = $this->app->request();

        $query = Prestamo::with([
            'solicitante:id,nombre,apellidos',
            'receptor:id,nombre,apellidos',
            'autorizadoPor:id,nombre,apellidos',
            'espacioOrigen:id,nombre',
            'espacioDestino:id,nombre',
            'bienes.bien:id,num_inventario,descripcion'
        ]);

        // Filtro por estado (pendiente, aprobado, rechazado, activo, devuelto, vencido)
        if (!empty($request->query['estado'])) {
            $query->where('estado', $request->query['estado']);
        }

        // Filtro por tipo (administrativo, entre_profesores)
        if (!empty($request->query['tipo_prestamo'])) {
            $query->where('tipo_prestamo', $request->query['tipo_prestamo']);
        }

        // Filtro por solicitante
        if (!empty($request->query['solicitante_id'])) {
            $query->where('solicitante_id', $request->query['solicitante_id']);
        }

        $prestamos = $query->orderBy('fecha_solicitud', 'desc')->get();

        return $this->app->json(['data' => $prestamos], 200);
    }

    /**
     * RF-070 / RF-073: Crear nueva solicitud de préstamo
     * El trigger trg_notificar_prestamo_profesor se dispara automáticamente en la BD
     * cuando tipo_prestamo = 'entre_profesores'.
     * POST /api/prestamos
     * Body: { tipo_prestamo, solicitante_id, receptor_id?, espacio_origen_id,
     *         fecha_devolucion_est, descripcion_bienes, bienes: [{bien_id, condicion_salida}] }
     */
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $required = ['tipo_prestamo', 'solicitante_id', 'fecha_devolucion_est'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        // Para préstamos entre profesores es obligatorio indicar el receptor
        if ($data['tipo_prestamo'] === 'entre_profesores' && empty($data['receptor_id'])) {
            return $this->app->json(['error' => 'El receptor_id es obligatorio para préstamos entre profesores'], 400);
        }

        if (empty($data['bienes']) || !is_array($data['bienes'])) {
            return $this->app->json(['error' => 'Debes incluir al menos un bien en el préstamo'], 400);
        }

        try {
            DB::beginTransaction();

            // Generar folio único: PREST-YYYYMMDD-XXXXX
            $folio = 'PREST-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            $prestamo = new Prestamo();
            $prestamo->folio              = $folio;
            $prestamo->tipo_prestamo      = $data['tipo_prestamo'];
            $prestamo->solicitante_id     = $data['solicitante_id'];
            $prestamo->receptor_id        = $data['receptor_id'] ?? null;
            $prestamo->espacio_origen_id  = $data['espacio_origen_id'] ?? null;
            $prestamo->espacio_destino_id = $data['espacio_destino_id'] ?? null;
            $prestamo->edificio_destino_id = $data['edificio_destino_id'] ?? null;
            $prestamo->destino_externo    = $data['destino_externo'] ?? false;
            $prestamo->destino_descripcion = $data['destino_descripcion'] ?? null;
            $prestamo->responsable_externo = $data['responsable_externo'] ?? null;
            $prestamo->descripcion_bienes  = $data['descripcion_bienes'] ?? null;
            $prestamo->lugar_entrega      = $data['lugar_entrega'] ?? null;
            $prestamo->fecha_devolucion_est = $data['fecha_devolucion_est'];
            $prestamo->observaciones      = $data['observaciones'] ?? null;
            $prestamo->estado             = 'pendiente';
            $prestamo->save();

            // Insertar los bienes del préstamo
            foreach ($data['bienes'] as $item) {
                if (empty($item['bien_id'])) continue;
                $pb = new PrestamoBien();
                $pb->prestamo_id      = $prestamo->id;
                $pb->bien_id          = $item['bien_id'];
                $pb->condicion_salida = $item['condicion_salida'] ?? null;
                $pb->observaciones    = $item['observaciones'] ?? null;
                $pb->save();
            }

            DB::commit();

            // El trigger trg_notificar_prestamo_profesor ya insertó las notificaciones.
            // Solo retornamos el préstamo creado con sus bienes.
            $prestamo->load(['solicitante:id,nombre,apellidos', 'bienes.bien:id,num_inventario,descripcion']);

            return $this->app->json([
                'message' => 'Solicitud de préstamo creada exitosamente',
                'data'    => $prestamo
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al crear préstamo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-033: Aprobar un préstamo
     * PATCH /api/prestamos/{id}/aprobar
     * Body: { autorizado_por_id, fecha_prestamo? }
     */
    public function aprobar($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $prestamo = Prestamo::find($id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if ($prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Solo se pueden aprobar préstamos en estado pendiente'], 400);
        }

        if (empty($data['autorizado_por_id'])) {
            return $this->app->json(['error' => 'El campo autorizado_por_id es requerido'], 400);
        }

        try {
            $prestamo->estado            = 'aprobado';
            $prestamo->autorizado_por_id = $data['autorizado_por_id'];
            $prestamo->fecha_prestamo    = $data['fecha_prestamo'] ?? date('Y-m-d H:i:s');
            $prestamo->save();

            return $this->app->json([
                'message' => 'Préstamo aprobado exitosamente',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al aprobar préstamo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-034: Rechazar un préstamo con motivo
     * PATCH /api/prestamos/{id}/rechazar
     * Body: { autorizado_por_id, observaciones (motivo) }
     */
    public function rechazar($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $prestamo = Prestamo::find($id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if ($prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Solo se pueden rechazar préstamos en estado pendiente'], 400);
        }

        if (empty($data['autorizado_por_id']) || empty($data['observaciones'])) {
            return $this->app->json(['error' => 'Se requiere autorizado_por_id y el motivo del rechazo (observaciones)'], 400);
        }

        try {
            $prestamo->estado            = 'rechazado';
            $prestamo->autorizado_por_id = $data['autorizado_por_id'];
            $prestamo->observaciones     = $data['observaciones'];
            $prestamo->save();

            return $this->app->json([
                'message' => 'Préstamo rechazado',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al rechazar préstamo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-035: Registrar la devolución de un préstamo
     * PATCH /api/prestamos/{id}/devolver
     * Body: { bienes: [{bien_id, condicion_retorno, observaciones?}], observaciones? }
     *
     * Cambia el estado a 'devuelto' y registra la condición de retorno de cada bien.
     * RF-036 / RF-037: la generación del PDF se hará en el Módulo 8 y se subirá a Google Drive.
     */
    public function devolver($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $prestamo = Prestamo::with('bienes')->find($id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if (!in_array($prestamo->estado, ['aprobado', 'activo'])) {
            return $this->app->json(['error' => 'Solo se pueden devolver préstamos aprobados o activos'], 400);
        }

        try {
            DB::beginTransaction();

            // Registrar condición de retorno de cada bien
            if (!empty($data['bienes']) && is_array($data['bienes'])) {
                foreach ($data['bienes'] as $itemDevuelto) {
                    PrestamoBien::where('prestamo_id', $prestamo->id)
                        ->where('bien_id', $itemDevuelto['bien_id'])
                        ->update([
                            'condicion_retorno' => $itemDevuelto['condicion_retorno'] ?? null,
                            'observaciones'     => $itemDevuelto['observaciones'] ?? null,
                        ]);
                }
            }

            $prestamo->estado                = 'devuelto';
            $prestamo->fecha_devolucion_real = date('Y-m-d H:i:s');
            if (!empty($data['observaciones'])) {
                $prestamo->observaciones = $data['observaciones'];
            }
            $prestamo->save();

            DB::commit();

            return $this->app->json([
                'message' => 'Devolución registrada correctamente. Proceder a generar el PDF en Módulo 8.',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al registrar devolución: ' . $e->getMessage()], 500);
        }
    }
}
