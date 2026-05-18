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
        $data = json_decode($request->getBody(), true);
        if (!$data) {
            $data = is_object($request->data) && method_exists($request->data, 'getData') ? $request->data->getData() : (array)$request->data;
        }

        $user = $request->data->user ?? null;

        // FASE 1: Seguridad y Bloqueo por Rol
        if ($user && $user->rol === 'profesor') {
            // Un profesor SOLO puede prestar sus propios bienes a otros profesores
            $data['solicitante_id']  = $user->user_id;   // Forzar que él sea el solicitante
            $data['destino_externo'] = false;             // No puede hacer préstamos externos
            // DB solo acepta: 'administrativo' | 'entre_profesores'
            $data['tipo_prestamo']   = 'entre_profesores';
        } else {
            // Auto-asignar solicitante_id si viene vacío para Secretaria/Admin
            if (empty($data['solicitante_id']) && $user) {
                $data['solicitante_id'] = $user->user_id;
            }
            // Normalizar tipo_prestamo: solo permite 'administrativo' | 'entre_profesores'
            if (!in_array($data['tipo_prestamo'] ?? '', ['administrativo', 'entre_profesores'])) {
                $data['tipo_prestamo'] = 'administrativo';
            }
        }

        // Normalizar motivo_movimiento contra el CHECK de la BD
        // DB acepta: 'prestamo' | 'cambio_usuario' | 'revision' | 'reparacion' | 'otro'
        $motivoMap = [
            'prestamo'       => 'prestamo',
            'cambio_usuario' => 'cambio_usuario',
            'revision'       => 'revision',
            'revisión'       => 'revision',
            'reparacion'     => 'reparacion',
            'reparación'     => 'reparacion',
            'otro'           => 'otro',
            'otros'          => 'otro',
        ];
        if (!empty($data['motivo_movimiento'])) {
            $clave = strtolower(trim($data['motivo_movimiento']));
            $data['motivo_movimiento'] = $motivoMap[$clave] ?? 'prestamo';
        }

        // RF-036A / RF-062A: Validaciones básicas
        $required = ['solicitante_id', 'tipo_prestamo', 'fecha_devolucion_est', 'bienes'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        // Si no es destino externo, el receptor_id es obligatorio
        $destinoExterno = filter_var($data['destino_externo'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$destinoExterno && empty($data['receptor_id'])) {
            return $this->app->json(['error' => "El receptor_id es obligatorio para préstamos internos"], 400);
        }

        // FASE 2: Validaciones cruzadas para Profesores
        if ($user && $user->rol === 'profesor') {
            $receptor = Usuario::with('rol')->find($data['receptor_id']);
            if (!$receptor || $receptor->rol->nombre !== 'profesor') {
                return $this->app->json(['error' => 'Un profesor solo puede prestar bienes a otros profesores'], 403);
            }
        }

        // Extraer los IDs y condiciones de los bienes
        $bienesParsed = [];
        $numInventariosToLookup = [];
        $bienesRaw = is_array($data['bienes']) ? $data['bienes'] : [];

        foreach ($bienesRaw as $b) {
            $identifier = null;
            $condicion = 'usable';

            if (is_array($b) && isset($b['bien_id'])) {
                $identifier = $b['bien_id'];
                $condicion = $b['condicion_salida'] ?? 'usable';
            } elseif (is_numeric($b) || is_string($b)) {
                $identifier = $b;
            }

            if ($identifier !== null) {
                // Si mandaron el código de barras (ej. 020483740922222) en lugar del ID de base de datos
                if (is_numeric($identifier) && $identifier > 2147483647) {
                    $numInventariosToLookup[$identifier] = $condicion;
                } else {
                    // Es un ID normal
                    $bienesParsed[(int)$identifier] = $condicion;
                }
            }
        }

        // Buscar los IDs reales de los códigos de barras que enviaron
        if (!empty($numInventariosToLookup)) {
            $bienesEncontrados = Bien::whereIn('num_inventario', array_keys($numInventariosToLookup))->get();
            foreach ($bienesEncontrados as $bien) {
                $condicion = $numInventariosToLookup[$bien->num_inventario] ?? 'usable';
                $bienesParsed[$bien->id] = $condicion;
            }
        }

        if (empty($bienesParsed)) {
            return $this->app->json(['error' => 'Debes incluir al menos un bien_id válido o num_inventario en el préstamo'], 400);
        }

        // FASE 3: Validar propiedad de los bienes para Profesores
        if ($user && $user->rol === 'profesor') {
            $ids = array_keys($bienesParsed);
            $conteoMios = Bien::whereIn('id', $ids)
                ->where('responsable_id', $user->user_id)
                ->count();
            
            if ($conteoMios !== count($ids)) {
                return $this->app->json(['error' => 'No tiene permisos para prestar bienes que no están a su resguardo'], 403);
            }
        }

        try {
            DB::beginTransaction();

            $prestamo = new Prestamo();
            $prestamo->folio               = 'PRE-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $prestamo->tipo_prestamo       = $data['tipo_prestamo'];
            $prestamo->motivo_movimiento   = $data['motivo_movimiento'] ?? 'prestamo';
            $prestamo->solicitante_id      = $data['solicitante_id'];
            $prestamo->receptor_id         = $data['receptor_id'] ?? null;
            $prestamo->espacio_origen_id   = $data['espacio_origen_id'] ?? null;
            $prestamo->espacio_destino_id  = $data['espacio_destino_id'] ?? null;
            $prestamo->edificio_destino_id = $data['edificio_destino_id'] ?? null;
            $prestamo->destino_externo     = $destinoExterno;
            $prestamo->destino_descripcion = $data['destino_descripcion'] ?? null;
            $prestamo->responsable_externo = $data['responsable_externo'] ?? null;
            $prestamo->descripcion_bienes  = $data['descripcion_bienes'] ?? null;
            $prestamo->lugar_entrega       = $data['lugar_entrega'] ?? null;
            $prestamo->fecha_devolucion_est = $data['fecha_devolucion_est'];
            $prestamo->estado              = 'pendiente';
            $prestamo->observaciones       = $data['observaciones'] ?? null;
            
            $prestamo->save();

            foreach ($bienesParsed as $bien_id => $condicion) {
                $prestamo->bienes()->attach($bien_id, [
                    'condicion_salida' => $condicion
                ]);
            }

            DB::commit();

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
            $prestamo->estado         = 'activo';
            $prestamo->fecha_prestamo = date('Y-m-d H:i:s');
            $prestamo->pdf_generado   = true;
            $prestamo->save();

            // Notificar al profesor solicitante que su préstamo fue aprobado e impreso
            if ($prestamo->solicitante_id) {
                Notificacion::create([
                    'prestamo_id'     => $prestamo->id,
                    'destinatario_id' => $prestamo->solicitante_id,
                    'tipo'            => 'nuevo_prestamo',
                    'titulo'          => 'Préstamo aprobado y activado',
                    'mensaje'         => 'Tu préstamo (Folio: ' . $prestamo->folio . ') ha sido aprobado y activado por la secretaría.',
                    'leida'           => false,
                    'canal'           => 'app',
                    'email_enviado'   => false
                ]);
            }

            // Si es externo, generamos el PDF automáticamente aquí para que no marque "PDF no disponible"
            if ($prestamo->destino_externo && empty($prestamo->pdf_ruta)) {
                $reporteCtrl = new ReporteController($this->app);
                $reporteCtrl->generarPdfPrestamoYGuardar($prestamo->id);
                // Refrescar el préstamo para obtener la nueva ruta generada
                $prestamo = Prestamo::find($id);
            }

            return $this->app->json(['message' => 'Formulario impreso y préstamo activado exitosamente', 'data' => $prestamo], 200);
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

            if (!$prestamo->destino_externo) {
                $bienesIds = $prestamo->bienes->pluck('id')->toArray();
                if (!empty($bienesIds)) {
                    Bien::whereIn('id', $bienesIds)->update(['responsable_id' => $prestamo->solicitante_id]);
                }
            }

            // Notificar al solicitante (profesor) que su préstamo fue marcado como devuelto
            if ($prestamo->solicitante_id) {
                Notificacion::create([
                    'prestamo_id'     => $prestamo->id,
                    'destinatario_id' => $prestamo->solicitante_id,
                    'tipo'            => 'prestamo_devuelto',
                    'titulo'          => 'Devolución registrada',
                    'mensaje'         => 'La devolución de tu préstamo (Folio: ' . $prestamo->folio . ') ha sido registrada correctamente.',
                    'leida'           => false,
                    'canal'           => 'app',
                    'email_enviado'   => false
                ]);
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

        if ($prestamo->estado === 'activo') {
            return $this->app->json(['message' => 'El préstamo ya se encuentra activo', 'data' => $prestamo], 200);
        }

        if ($prestamo->estado !== 'aprobado' && $prestamo->estado !== 'pendiente') {
            return $this->app->json(['error' => 'El préstamo debe estar pendiente o aprobado para poder activarse'], 400);
        }

        try {
            DB::beginTransaction();
            $prestamo->estado = 'activo';
            $prestamo->save();

            if (!$prestamo->destino_externo && $prestamo->receptor_id) {
                $bienesIds = $prestamo->bienes->pluck('id')->toArray();
                if (!empty($bienesIds)) {
                    Bien::whereIn('id', $bienesIds)->update(['responsable_id' => $prestamo->receptor_id]);
                }
            }

            // Notificar al solicitante (profesor) que su préstamo fue activado
            if ($prestamo->solicitante_id) {
                Notificacion::create([
                    'prestamo_id'     => $prestamo->id,
                    'destinatario_id' => $prestamo->solicitante_id,
                    'tipo'            => 'nuevo_prestamo',
                    'titulo'          => 'Préstamo activado',
                    'mensaje'         => 'Tu préstamo (Folio: ' . $prestamo->folio . ') ha sido activado por la secretaría.',
                    'leida'           => false,
                    'canal'           => 'app',
                    'email_enviado'   => false
                ]);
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
        $data = json_decode($request->getBody(), true) ?? [];
        $user = $request->data->user ?? null;

        $prestamo = Prestamo::find($id);
        if (!$prestamo) return $this->app->json(['error' => 'Préstamo no encontrado'], 404);

        $isStaff = $user && in_array($user->rol, ['secretaria', 'administrador']);
        $isOwner = $user && ($user->user_id == $prestamo->solicitante_id);

        if (!$isStaff && !$isOwner) {
            return $this->app->json(['error' => 'No tiene permisos para cancelar este préstamo'], 403);
        }

        if (!in_array($prestamo->estado, ['pendiente'])) {
            return $this->app->json(['error' => 'Solo se pueden cancelar préstamos en estado pendiente. Si el préstamo ya está activo, debe usar la opción de Devolución.'], 400);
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
