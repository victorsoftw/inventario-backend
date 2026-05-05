<?php

namespace app\controllers;

use flight\Engine;
use app\models\Resguardo;
use app\models\Bien;
use app\models\Usuario;
use Exception;

class ResguardoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * GET /api/resguardos
     * Panel principal: lista con filtros + estadísticas en cabecera.
     * Query params: ?usuario_id=X &bien_id=X &activo=true|false &search=texto
     */
    public function index() {
        $request = $this->app->request();
        $user    = $request->data->user ?? null;

        $query = Resguardo::with([
            'bien'    => fn($q) => $q->select('id', 'num_inventario', 'num_inventario_interno', 'descripcion', 'articulo_id', 'responsable_id'),
            'bien.articulo' => fn($q) => $q->select('id', 'nombre'),
            'usuario' => fn($q) => $q->select('id', 'nombre', 'apellidos', 'email'),
        ]);

        // Seguridad: Profesor solo ve sus propios resguardos
        if ($user && $user->rol === 'profesor') {
            $query->where('usuario_id', $user->user_id);
        } elseif (isset($request->query['usuario_id'])) {
            $query->where('usuario_id', $request->query['usuario_id']);
        }

        if (isset($request->query['bien_id'])) {
            $query->where('bien_id', $request->query['bien_id']);
        }

        if (isset($request->query['activo']) && $request->query['activo'] !== '') {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        // Búsqueda por texto (num_inventario, nombre profesor, observaciones)
        if (!empty($request->query['search'])) {
            $s = '%' . $request->query['search'] . '%';
            $query->where(function($q) use ($s) {
                $q->whereHas('bien', fn($b) => $b->where('num_inventario', 'ILIKE', $s)
                                                   ->orWhere('descripcion',    'ILIKE', $s))
                  ->orWhereHas('usuario', fn($u) => $u->where('nombre',   'ILIKE', $s)
                                                        ->orWhere('apellidos', 'ILIKE', $s))
                  ->orWhere('observaciones', 'ILIKE', $s);
            });
        }

        try {
            $resguardos = $query->orderBy('fecha_asignacion', 'desc')->get();

            // Estadísticas para la cabecera del panel
            $baseStats = Resguardo::query();
            if ($user && $user->rol === 'profesor') {
                $baseStats->where('usuario_id', $user->user_id);
            }
            $total   = (clone $baseStats)->count();
            $activos = (clone $baseStats)->where('activo', true)->count();
            $bajas   = (clone $baseStats)->where('activo', false)->count();

            return $this->app->json([
                'data' => $resguardos,
                'stats' => [
                    'total'   => $total,
                    'activos' => $activos,
                    'bajas'   => $bajas,
                ],
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al obtener resguardos: ' . $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/resguardos/:id
     * Detalle de un resguardo.
     */
    public function show(int $id) {
        try {
            $resguardo = Resguardo::with(['bien.articulo', 'usuario'])->find($id);
            if (!$resguardo) {
                return $this->app->json(['error' => 'Resguardo no encontrado'], 404);
            }
            return $this->app->json(['data' => $resguardo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * POST /api/resguardos
     * Crear un nuevo resguardo: asigna un bien a un profesor.
     * Body JSON: { bien_id, usuario_id, observaciones?, fecha_asignacion? }
     */
    public function store() {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'No tiene permisos para crear resguardos'], 403);
        }

        $bodyParams = json_decode(file_get_contents('php://input'), true);
        $data = is_array($bodyParams) ? $bodyParams : (array) $this->app->request()->data;

        if (empty($data['bien_id']) || empty($data['usuario_id'])) {
            return $this->app->json(['error' => 'bien_id y usuario_id son requeridos'], 422);
        }

        // Verificar que el bien exista
        $bien = Bien::find($data['bien_id']);
        if (!$bien) {
            return $this->app->json(['error' => 'El bien especificado no existe'], 404);
        }

        // Verificar que el usuario exista
        $usuario = Usuario::find($data['usuario_id']);
        if (!$usuario) {
            return $this->app->json(['error' => 'El usuario especificado no existe'], 404);
        }

        try {
            $resguardo = new Resguardo();
            $resguardo->bien_id     = (int) $data['bien_id'];
            $resguardo->usuario_id  = (int) $data['usuario_id'];
            $resguardo->activo      = isset($data['activo']) ? (bool) $data['activo'] : true;
            $resguardo->observaciones   = $data['observaciones'] ?? null;
            $resguardo->fecha_asignacion = $data['fecha_asignacion'] ?? date('Y-m-d');
            $resguardo->fecha_liberacion = $data['fecha_liberacion'] ?? null;

            $resguardo->save();
            $resguardo->load(['bien.articulo', 'usuario']);

            return $this->app->json(['data' => $resguardo, 'mensaje' => 'Resguardo creado exitosamente'], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear resguardo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * PUT /api/resguardos/:id
     * Editar observaciones o usuario de un resguardo activo.
     * Body JSON: { usuario_id?, observaciones?, fecha_asignacion? }
     */
    public function update(int $id) {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'No tiene permisos para editar resguardos'], 403);
        }

        $data = (array) $this->app->request()->data;

        try {
            $resguardo = Resguardo::find($id);
            if (!$resguardo) {
                return $this->app->json(['error' => 'Resguardo no encontrado'], 404);
            }

            if (isset($data['usuario_id']))     $resguardo->usuario_id    = $data['usuario_id'];
            if (isset($data['observaciones']))  $resguardo->observaciones  = $data['observaciones'];
            if (isset($data['fecha_asignacion'])) $resguardo->fecha_asignacion = $data['fecha_asignacion'];

            $resguardo->save();
            $resguardo->load(['bien.articulo', 'usuario']);

            return $this->app->json(['data' => $resguardo, 'mensaje' => 'Resguardo actualizado'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * PATCH /api/resguardos/:id/baja
     * Dar de baja (desactivar) un resguardo: registra fecha_liberacion y activo=false.
     * Body JSON: { observaciones? }
     */
    public function darDeBaja(int $id) {
        $user = $this->app->request()->data->user ?? null;
        if (!$user || !in_array($user->rol, ['secretaria', 'administrador'])) {
            return $this->app->json(['error' => 'No tiene permisos para dar de baja resguardos'], 403);
        }

        $data = (array) $this->app->request()->data;

        try {
            $resguardo = Resguardo::find($id);
            if (!$resguardo) {
                return $this->app->json(['error' => 'Resguardo no encontrado'], 404);
            }

            if (!$resguardo->activo) {
                return $this->app->json(['error' => 'El resguardo ya está inactivo'], 409);
            }

            $resguardo->activo           = false;
            $resguardo->fecha_liberacion = now();
            if (!empty($data['observaciones'])) {
                $resguardo->observaciones = $data['observaciones'];
            }

            $resguardo->save();

            return $this->app->json(['data' => $resguardo, 'mensaje' => 'Resguardo dado de baja exitosamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => $e->getMessage()], 500);
        }
    }
}
