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

        if (empty($data['solicitante_id']) || empty($data['receptor_id'])) {
            return $this->app->json(['error' => "El campo solicitante_id y receptor_id son requeridos"], 400);
        }

        if (empty($data['bienes']) || !is_array($data['bienes'])) {
            return $this->app->json(['error' => 'Debes incluir al menos un bien_id en el préstamo'], 400);
        }

        $user = $request->data->user ?? null;
        if ($user && $user->rol === 'profesor') {
            if ($data['solicitante_id'] != $user->user_id) {
                return $this->app->json(['error' => 'Seguridad: No puedes crear solicitudes a nombre de otro usuario'], 403);
            }
        }

        // FASE 3: Validación Backend (IDOR y Pertenencia).
        // Evita fraude: un profesor (o cualquiera) no puede prestar un bien que no le pertenece.
        $bienesIds = array_filter($data['bienes']);
        $bienesA_Prestar = Bien::whereIn('id', $bienesIds)->get();
        if ($bienesA_Prestar->count() !== count($bienesIds)) {
            return $this->app->json(['error' => 'Uno o más bienes seleccionados no existen'], 400);
        }
        foreach ($bienesA_Prestar as $bien) {
            if ($bien->responsable_id != $data['solicitante_id']) {
                return $this->app->json(['error' => 'Seguridad: El bien con inventario ' . $bien->num_inventario . ' no pertenece al solicitante'], 403);
            }
        }

        try {
            DB::beginTransaction();

            $prestamo = new Prestamo();
            $prestamo->solicitante_id     = $data['solicitante_id'];
            $prestamo->receptor_id        = $data['receptor_id'];
            $prestamo->estado             = 'pendiente';
            
            if (isset($data['registrado_por'])) {
                $prestamo->registrado_por = $data['registrado_por'];
            }
            
            $prestamo->save();

            // Insertar los bienes del préstamo
            foreach ($data['bienes'] as $bien_id) {
                if (empty($bien_id)) continue;
                $pb = new PrestamoBien();
                $pb->prestamo_id = $prestamo->id;
                $pb->bien_id     = $bien_id;
                $pb->save();
            }

            DB::commit();

            $prestamo->load(['solicitante:id,nombre,apellidos', 'bienes:id,num_inventario,descripcion']);

            // FASE 3: Notificar a Administradores y Secretarias de manera transaccional (post-commit)
            try {
                $staffIds = Usuario::whereHas('rol', function($q) {
                    $q->whereIn('nombre', ['administrador', 'secretaria']);
                })->pluck('id');

                $notifications = [];
                $solicitanteNombre = $prestamo->solicitante->nombre . ' ' . $prestamo->solicitante->apellidos;
                
                foreach ($staffIds as $staffId) {
                    $notifications[] = [
                        'prestamo_id'     => $prestamo->id,
                        'destinatario_id' => $staffId,
                        'tipo'            => 'prestamo_nuevo',
                        'titulo'          => 'Nueva solicitud de préstamo de ' . trim($solicitanteNombre),
                        'mensaje'         => "Se ha registrado una solicitud de préstamo por " . count($bienesIds) . " bien(es). Requiere revisión.",
                        'leida'           => false
                    ];
                }
                if (!empty($notifications)) {
                    Notificacion::insert($notifications);
                }
            } catch (Exception $e) {
                // Notificaciones fallidas no deben bloquear el retorno exitoso del préstamo, 
                // por lo que atrapamos pasivamente.
            }

            return $this->app->json([
                'message' => 'Solicitud de préstamo creada exitosamente',
                'data'    => $prestamo
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return $this->app->json(['error' => 'Error al crear préstamo: ' . $e->getMessage()], 500);
        }
    }

    public function aprobar($id) {
        $prestamo = Prestamo::find($id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if ($prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'Solo se pueden aprobar préstamos en estado pendiente'], 400);
        }

        try {
            $prestamo->estado           = 'aprobado';
            $prestamo->fecha_aprobacion = date('Y-m-d H:i:s');
            $prestamo->save();

            return $this->app->json([
                'message' => 'Préstamo aprobado exitosamente',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al aprobar préstamo: ' . $e->getMessage()], 500);
        }
    }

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

        if (empty($data['motivo_rechazo'])) {
            return $this->app->json(['error' => 'El motivo del rechazo es obligatorio'], 400);
        }

        try {
            $prestamo->estado         = 'rechazado';
            $prestamo->motivo_rechazo = $data['motivo_rechazo'];
            $prestamo->save();

            return $this->app->json([
                'message' => 'Préstamo rechazado',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al rechazar préstamo: ' . $e->getMessage()], 500);
        }
    }

    public function devolver($id) {
        $prestamo = Prestamo::find($id);
        if (!$prestamo) {
            return $this->app->json(['error' => 'Préstamo no encontrado'], 404);
        }

        if ($prestamo->estado !== 'aprobado') {
            return $this->app->json(['error' => 'Solo se pueden devolver préstamos aprobados'], 400);
        }

        try {
            $prestamo->estado           = 'devuelto';
            $prestamo->fecha_devolucion = date('Y-m-d H:i:s');
            $prestamo->save();

            return $this->app->json([
                'message' => 'Devolución registrada correctamente.',
                'data'    => $prestamo
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al registrar devolución: ' . $e->getMessage()], 500);
        }
    }
}
