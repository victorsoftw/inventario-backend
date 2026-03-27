<?php

namespace app\controllers;

use flight\Engine;
use app\models\Prestamo;
use app\models\PrestamoBien;
// app\models\Bien asume que el Dev B creará este modelo. Se usa para verificar inventario.
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class PrestamoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * RF-032 / RF-074: Listar préstamos con filtros
     */
    public function index() {
        $request = $this->app->request();
        
        // Traemos información valiosa vinculada al préstamo
        $query = Prestamo::with(['solicitante', 'receptor', 'espacioOrigen', 'espacioDestino']);

        // Filtros básicos
        if (isset($request->query['estado'])) {
            $query->where('estado', $request->query['estado']);
        }
        
        if (isset($request->query['tipo_prestamo'])) {
            $query->where('tipo_prestamo', $request->query['tipo_prestamo']);
        }

        // Simulación: Middleware de rol que te inyecta si es profesor
        // Si el usuario logueado manda "mi_usuario_id", filtramos para que solo vea los de él
        if (isset($request->query['mi_usuario_id'])) {
            $userId = $request->query['mi_usuario_id'];
            $query->where(function($q) use ($userId) {
                $q->where('solicitante_id', $userId)
                  ->orWhere('receptor_id', $userId);
            });
        }

        $prestamos = $query->get();

        return $this->app->json(['data' => $prestamos], 200);
    }

    /**
     * RF-070: Registrar Solicitud de préstamo (con transacciones)
     */
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['tipo_prestamo']) || empty($data['solicitante_id']) || empty($data['fecha_devolucion_est']) || empty($data['bienes'])) {
            return $this->app->json(['error' => 'Faltan campos mínimos requeridos (incluyendo el array de bienes)'], 400);
        }

        // Inicia transacción en BD
        DB::beginTransaction();

        try {
            // Generar un folio único
            $folio = 'PR-' . date('Ymd-Hi') . '-' . rand(100, 999);

            $prestamo = new Prestamo();
            $prestamo->folio = $folio;
            $prestamo->tipo_prestamo = $data['tipo_prestamo']; // 'administrativo' o 'entre_profesores'
            $prestamo->solicitante_id = $data['solicitante_id'];
            $prestamo->fecha_devolucion_est = $data['fecha_devolucion_est'];
            $prestamo->estado = 'pendiente'; // Inician como pendientes para el RF-033

            if (isset($data['receptor_id'])) $prestamo->receptor_id = $data['receptor_id'];
            if (isset($data['espacio_origen_id'])) $prestamo->espacio_origen_id = $data['espacio_origen_id'];
            if (isset($data['espacio_destino_id'])) $prestamo->espacio_destino_id = $data['espacio_destino_id'];
            if (isset($data['observaciones'])) $prestamo->observaciones = $data['observaciones'];

            $prestamo->save();

            // Insertar los bienes asociados al préstamo
            foreach ($data['bienes'] as $bienData) {
                $prestamoBien = new PrestamoBien();
                $prestamoBien->prestamo_id = $prestamo->id;
                $prestamoBien->bien_id = $bienData['id'];
                $prestamoBien->cantidad = isset($bienData['cantidad']) ? $bienData['cantidad'] : 1;
                $prestamoBien->condicion_salida = isset($bienData['condicion_salida']) ? $bienData['condicion_salida'] : 'usable';
                $prestamoBien->save();
                
                // Nota: Aquí se actualizaría el estado del $Bien si ya estuviera desarrollado por el Dev B.
            }

            DB::commit();

            // El trigger de BD (trg_notificar_prestamo_profesor) generará automáticamente la notificación 
            // a los admin/secretaria si el tipo es 'entre_profesores'.

            return $this->app->json([
                'message' => 'Solicitud de préstamo creada exitosamente',
                'data' => $prestamo
            ], 201);
            
        } catch (Exception $e) {
            DB::rollback();
            return $this->app->json(['error' => 'Error al crear préstamo (Rollback ejecutado): ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-033: Aprobar Préstamo
     */
    public function aprobar($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['autorizado_por_id'])) {
            return $this->app->json(['error' => 'Se requiere el ID del usuario que autoriza'], 400);
        }

        $prestamo = Prestamo::find($id);
        if (!$prestamo || $prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Préstamo no encontrado o ya procesado'], 404);
        }

        try {
            $prestamo->estado = 'aprobado';
            $prestamo->autorizado_por_id = $data['autorizado_por_id'];
            $prestamo->fecha_prestamo = date('Y-m-d H:i:s'); // Ya está en manos del usuario
            $prestamo->save();

            return $this->app->json([
                'message' => 'Préstamo aprobado exitosamente'
            ], 200);

        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al aprobar: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-034: Rechazar Préstamo con motivo
     */
    public function rechazar($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['motivo'])) {
            return $this->app->json(['error' => 'El motivo de rechazo es obligatorio (observaciones)'], 400);
        }

        $prestamo = Prestamo::find($id);
        if (!$prestamo || $prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Préstamo no encontrado o ya procesado'], 404);
        }

        try {
            $prestamo->estado = 'rechazado';
            // Agregamos el motivo al campo de observaciones sin borrar previas
            $prestamo->observaciones = $prestamo->observaciones . "\n-- Rechazo: " . $data['motivo'];
            
            if (isset($data['autorizado_por_id'])) {
                $prestamo->autorizado_por_id = $data['autorizado_por_id'];
            }
            $prestamo->save();

            // Aquí se debería revertir el estado físico del 'bien' que había quedado 'aprobado' o separado

            return $this->app->json([
                'message' => 'Préstamo rechazado con éxito'
            ], 200);

        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al rechazar: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-035: Devolver Préstamo
     */
    public function devolver($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // En caso de que reciban array de 'condicion_retorno' por cada bien
        
        DB::beginTransaction();
        try {
            $prestamo = Prestamo::find($id);
            if (!$prestamo || !in_array($prestamo->estado, ['aprobado', 'activo', 'vencido'])) {
                return $this->app->json(['error' => 'El préstamo no está en un estado retornable'], 400);
            }

            $prestamo->estado = 'devuelto';
            $prestamo->fecha_devolucion_real = date('Y-m-d H:i:s');
            $prestamo->save();
            
            // RF-036 / RF-045: Lógica para generar PDF aquí (Módulo 8) 
            // Esto lo verían después en la Fase 4.

            DB::commit();

            return $this->app->json([
                'message' => 'Préstamo finalizado y marcado como devuelto'
            ], 200);

        } catch (Exception $e) {
            DB::rollback();
            return $this->app->json(['error' => 'Error al devolver préstamo: ' . $e->getMessage()], 500);
        }
    }
}
