<?php

namespace app\controllers;

use flight\Engine;
use app\models\Espacio;
use app\models\ResponsableEspacio;
use Exception;

class EspacioController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * Lista todos los espacios activos.
     * Para formularios de préstamos/resguardos (cualquier rol autenticado).
     * Filtros opcionales: edificio_id, tipo, activo
     * Filtro de usuario: responsable_id  (o mi_usuario_id, ambos aceptados)
     *   Ejemplo: GET /api/estructura/espacios?responsable_id=20
     *   Retorna solo los espacios donde ese usuario es responsable activo.
     */
    public function index() {
        $request = $this->app->request();
        $query = Espacio::with(['edificio', 'usuariosResponsables']);

        if (isset($request->query['edificio_id'])) {
            $query->where('edificio_id', $request->query['edificio_id']);
        }

        if (isset($request->query['tipo'])) {
            $query->where('tipo', $request->query['tipo']);
        }

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        } else {
            $query->where('activo', true);
        }

        // Filtro por responsable: acepta 'responsable_id' o 'mi_usuario_id' (compatibilidad)
        $filtroUsuario = $request->query['responsable_id'] ?? $request->query['mi_usuario_id'] ?? null;
        if (!empty($filtroUsuario)) {
            $userId = (int) $filtroUsuario;
            $query->whereHas('usuariosResponsables', function($q) use ($userId) {
                $q->where('responsables_espacio.usuario_id', $userId)
                  ->where('responsables_espacio.activo', true);
            });
        }

        return $this->app->json(['data' => $query->get()], 200);
    }

    /**
     * Devuelve SOLO los espacios donde el profesor autenticado es responsable.
     * Usado en GET /api/profesor/mis-espacios
     */
    public function misEspacios() {
        $user = $this->app->request()->data->user ?? null;
        if (!$user) {
            return $this->app->json(['error' => 'No autenticado'], 401);
        }

        $userId = (int) $user->user_id;
        $espacios = Espacio::with(['edificio', 'usuariosResponsables'])
            ->where('activo', true)
            ->whereHas('usuariosResponsables', function($q) use ($userId) {
                $q->where('responsables_espacio.usuario_id', $userId)
                  ->where('responsables_espacio.activo', true);
            })
            ->get();

        return $this->app->json(['data' => $espacios], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['edificio_id']) || empty($data['nombre']) || empty($data['tipo'])) {
            return $this->app->json(['error' => 'edificio_id, nombre y tipo son requeridos'], 400);
        }

        $tiposValidos = ['aula', 'laboratorio', 'cubiculo', 'oficina', 'recepcion', 'otro'];
        if (!in_array($data['tipo'], $tiposValidos)) {
            return $this->app->json([
                'error' => 'Tipo inválido. Valores permitidos: ' . implode(', ', $tiposValidos)
            ], 400);
        }

        try {
            $espacio = new Espacio();
            $espacio->edificio_id = $data['edificio_id'];
            $espacio->nombre      = $data['nombre'];
            $espacio->tipo        = $data['tipo'];
            if (isset($data['capacidad'])) $espacio->capacidad = $data['capacidad'];
            $espacio->save();

            return $this->app->json(['message' => 'Espacio creado exitosamente', 'data' => $espacio], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear espacio: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $espacio = Espacio::find($id);
        if (!$espacio) return $this->app->json(['error' => 'Espacio no encontrado'], 404);

        try {
            if (isset($data['edificio_id'])) $espacio->edificio_id = $data['edificio_id'];
            if (isset($data['nombre']))      $espacio->nombre      = $data['nombre'];
            if (isset($data['tipo']))        $espacio->tipo        = $data['tipo'];
            if (isset($data['capacidad']))   $espacio->capacidad   = $data['capacidad'];
            if (isset($data['activo']))      $espacio->activo      = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);
            $espacio->save();
            return $this->app->json(['message' => 'Espacio actualizado', 'data' => $espacio], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar espacio: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $espacio = Espacio::find($id);
        if (!$espacio) return $this->app->json(['error' => 'Espacio no encontrado'], 404);

        try {
            $espacio->activo = false;
            $espacio->save();
            return $this->app->json(['message' => 'Espacio desactivado exitosamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar espacio: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-022 / RF-057: Asignar profesor responsable a un espacio.
     * Body: { usuario_id, fecha_inicio }
     */
    public function asignarResponsable($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $espacio = Espacio::find($id);
        if (!$espacio) return $this->app->json(['error' => 'Espacio no encontrado'], 404);

        if (empty($data['usuario_id']) || empty($data['fecha_inicio'])) {
            return $this->app->json(['error' => 'Faltan datos requeridos: usuario_id, fecha_inicio'], 400);
        }

        try {
            // Desactivar asignaciones previas del mismo espacio
            ResponsableEspacio::where('espacio_id', $id)
                ->where('activo', true)
                ->update(['activo' => false, 'fecha_fin' => date('Y-m-d')]);

            $responsable = new ResponsableEspacio();
            $responsable->usuario_id    = $data['usuario_id'];
            $responsable->espacio_id    = $id;
            $responsable->fecha_inicio  = $data['fecha_inicio'];
            $responsable->rol_en_espacio = $data['rol_en_espacio'] ?? 'principal';
            $responsable->activo        = true;
            $responsable->save();

            return $this->app->json([
                'message' => 'Responsable asignado al espacio',
                'data'    => $responsable
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al asignar responsable: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-022: Obtener todos los responsables asignados a los espacios
     */
    public function getTodosLosResponsables() {
        try {
            $responsables = ResponsableEspacio::with(['usuario', 'espacio'])->get();
            return $this->app->json(['data' => $responsables], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al obtener responsables: ' . $e->getMessage()], 500);
        }
    }
}
