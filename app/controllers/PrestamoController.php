<?php

namespace app\controllers;

use flight\Engine;
use app\models\Prestamo;
use app\models\PrestamoBien;
use app\models\Bien;
use app\models\Notificacion;
use app\models\Usuario;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class PrestamoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();

        $query = Prestamo::with([
            'solicitante:id,nombre,apellidos',
            'receptor:id,nombre,apellidos',
            'bienes:id,num_inventario,descripcion'
        ]);

        if (!empty($request->query['estado'])) {
            $query->where('estado', $request->query['estado']);
        }

        $user = $request->data->user ?? null;
        
        // FASE 1: Seguridad Crítica - Profesor solo ve sus préstamos
        if ($user && $user->rol === 'profesor') {
            $userId = $user->user_id;
            $query->where(function($q) use ($userId) {
                $q->where('solicitante_id', $userId)
                  ->orWhere('receptor_id', $userId);
            });
        } else {
            if (!empty($request->query['solicitante_id'])) {
                $query->where('solicitante_id', $request->query['solicitante_id']);
            }
        }

        $prestamos = $query->orderBy('fecha_solicitud', 'desc')->get();

        return $this->app->json(['data' => $prestamos], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // RF-036A / RF-062A: Validaciones
        $required = ['solicitante_id', 'tipo_prestamo', 'fecha_devolucion_est', 'bienes'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        // Si no es destino externo, el receptor_id es obligatorio
        if (empty($data['destino_externo']) && empty($data['receptor_id'])) {
            return $this->app->json(['error' => "El receptor_id es obligatorio para préstamos internos"], 400);
        }

        $bienesIds = array_filter($data['bienes']);
        if (empty($bienesIds)) {
            return $this->app->json(['error' => 'Debes incluir al menos un bien_id en el préstamo'], 400);
        }

        try {
            DB::beginTransaction();

            $prestamo = new Prestamo();
            // Generar folio único: PRE-YYYYMMDD-RAND
            $prestamo->folio = 'PRE-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $prestamo->tipo_prestamo       = $data['tipo_prestamo'];
            $prestamo->motivo_movimiento   = $data['motivo_movimiento'] ?? 'prestamo';
            $prestamo->solicitante_id       = $data['solicitante_id'];
            $prestamo->receptor_id          = $data['receptor_id'] ?? null;
            $prestamo->espacio_origen_id    = $data['espacio_origen_id'] ?? null;
            $prestamo->espacio_destino_id   = $data['espacio_destino_id'] ?? null;
            $prestamo->edificio_destino_id  = $data['edificio_destino_id'] ?? null;
            $prestamo->destino_externo      = filter_var($data['destino_externo'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $prestamo->destino_descripcion  = $data['destino_descripcion'] ?? null;
            $prestamo->responsable_externo  = $data['responsable_externo'] ?? null;
            $prestamo->descripcion_bienes   = $data['descripcion_bienes'] ?? null;
            $prestamo->lugar_entrega        = $data['lugar_entrega'] ?? null;
            $prestamo->fecha_devolucion_est = $data['fecha_devolucion_est'];
            $prestamo->estado               = 'pendiente';
            $prestamo->observaciones        = $data['observaciones'] ?? null;
            
            $prestamo->save();

            // Insertar bienes (con pivot v7.0)
            foreach ($bienesIds as $bien_id) {
                $prestamo->bienes()->attach($bien_id, [
                    'condicion_salida' => 'usable' // Default
                ]);
            }

            DB::commit();

            // Nota: Las notificaciones se generan automáticamente vía TRIGGER trg_notificar_prestamo_profesor (v7.0)

            return $this->app->json([
                'message' => 'Préstamo registrado exitosamente en estado pendiente',
                'data'    => $prestamo->load(['solicitante', 'receptor', 'bienes'])
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al crear préstamo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-061: Imprimir formulario de préstamo (Secretaria). 
     * Pasa de pendiente a aprobado al imprimir, para que el director firme.
     */
    public function imprimir($id) {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'Solo la Secretaria o el Administrador pueden imprimir y aprobar un préstamo'], 403);
        }

        $prestamo = Prestamo::find($id);
        if (!$prestamo) return $this->app->json(['error' => 'Préstamo no encontrado'], 404);

        if ($prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Solo se pueden imprimir préstamos en estado pendiente'], 400);
        }

        try {
            $prestamo->estado         = 'aprobado';
            $prestamo->fecha_prestamo = date('Y-m-d H:i:s'); // Se considera otorgado
            
            // Simular impresión/generación de PDF o registrar que se generó un documento
            $prestamo->pdf_generado = true;
            $prestamo->save();

            return $this->app->json(['message' => 'Formulario impreso y préstamo aprobado exitosamente', 'data' => $prestamo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al imprimir: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-035 / RF-061: Devolver préstamo (Secretaria/Admin).
     */
    public function devolver($id) {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'Solo la Secretaria o el Administrador pueden gestionar devoluciones'], 403);
        }

        $prestamo = Prestamo::find($id);
        if (!$prestamo) return $this->app->json(['error' => 'Préstamo no encontrado'], 404);

        if ($prestamo->estado !== 'activo') {
            return $this->app->json(['error' => 'Solo se pueden devolver préstamos activos'], 400);
        }

        try {
            DB::beginTransaction();
            $prestamo->estado                = 'devuelto';
            $prestamo->fecha_devolucion_real = date('Y-m-d H:i:s');
            $prestamo->save();

            // Retornar bienes al solicitante original
            if (!$prestamo->destino_externo) {
                $bienesIds = $prestamo->bienes->pluck('id')->toArray();
                if (!empty($bienesIds)) {
                    Bien::whereIn('id', $bienesIds)->update(['responsable_id' => $prestamo->solicitante_id]);
                    // El trigger se encarga del num_resguardo
                }
            }

            DB::commit();
            return $this->app->json(['message' => 'Devolución registrada correctamente', 'data' => $prestamo], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al registrar devolución: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-061: Activar préstamo después de obtener firmas.
     */
    public function activar($id) {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'Solo la Secretaria o el Administrador pueden activar préstamos'], 403);
        }

        $prestamo = Prestamo::with('bienes')->find($id);
        if (!$prestamo) return $this->app->json(['error' => 'Préstamo no encontrado'], 404);

        if ($prestamo->estado !== 'aprobado' && $prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'El préstamo debe estar pendiente o aprobado (impreso) para poder activarse'], 400);
        }

        try {
            DB::beginTransaction();
            $prestamo->estado = 'activo';
            $prestamo->save();

            // Reasignar bienes al receptor
            if (!$prestamo->destino_externo && $prestamo->receptor_id) {
                $bienesIds = $prestamo->bienes->pluck('id')->toArray();
                if (!empty($bienesIds)) {
                    Bien::whereIn('id', $bienesIds)->update(['responsable_id' => $prestamo->receptor_id]);
                    // El trigger trg_generar_num_resguardo hará el resto
                }
            }
            DB::commit();

            return $this->app->json(['message' => 'Préstamo activado exitosamente', 'data' => $prestamo], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al activar préstamo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-033A / RF-061: Cancelar préstamo.
     */
    public function cancelar($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        $user = $request->data->user ?? null;

        $prestamo = Prestamo::find($id);
        if (!$prestamo) return $this->app->json(['error' => 'Préstamo no encontrado'], 404);

        // Seguridad: Solo el solicitante (si está pendiente) o Staff pueden cancelar
        $isStaff = in_array($user->rol, ['secretaria', 'administrador']);
        $isOwner = ($user->user_id == $prestamo->solicitante_id);

        if (!$isStaff && (!$isOwner || $prestamo->estado !== 'pendiente')) {
            return $this->app->json(['error' => 'No tiene permisos para cancelar este préstamo'], 403);
        }

        try {
            $prestamo->estado = 'cancelado';
            if (!empty($data['observaciones'])) {
                $prestamo->observaciones = ($prestamo->observaciones ? $prestamo->observaciones . " | " : "") . "Cancelación: " . $data['observaciones'];
            }
            $prestamo->save();

            return $this->app->json(['message' => 'Préstamo cancelado'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al cancelar: ' . $e->getMessage()], 500);
        }
    }
}