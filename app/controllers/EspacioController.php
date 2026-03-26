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

    public function index() {
        $request = $this->app->request();
        // RF-067: Dependiendo del usuario, si es profesor podriamos filtrar. 
        // Aqui le anclamos edificio.adscripcion y los responsables por completitud.
        $query = Espacio::with(['edificio.adscripcion', 'usuariosResponsables']);

        if (isset($request->query['edificio_id'])) {
            $query->where('edificio_id', $request->query['edificio_id']);
        }
        
        if (isset($request->query['tipo'])) {
            $query->where('tipo', $request->query['tipo']);
        }

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        
        // Simulación: Si es un profesor consultando sus espacios, podrías mandar un parametro para filtrar.
        if (isset($request->query['mi_usuario_id'])) {
            $userId = $request->query['mi_usuario_id'];
            $query->whereHas('usuariosResponsables', function($q) use ($userId) {
                $q->where('usuario_id', $userId);
            });
        }

        $espacios = $query->get();

        return $this->app->json(['data' => $espacios], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['edificio_id']) || empty($data['nombre'])) {
            return $this->app->json(['error' => 'Edificio ID y nombre son requeridos'], 400);
        }

        try {
            $espacio = new Espacio();
            $espacio->edificio_id = $data['edificio_id'];
            $espacio->nombre = $data['nombre'];
            if (isset($data['clave'])) $espacio->clave = $data['clave'];
            if (isset($data['tipo'])) $espacio->tipo = $data['tipo'];
            if (isset($data['capacidad'])) $espacio->capacidad = $data['capacidad'];
            if (isset($data['descripcion'])) $espacio->descripcion = $data['descripcion'];
            
            $espacio->save();
            
            return $this->app->json([
                'message' => 'Espacio creado exitosamente',
                'data' => $espacio
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear espacio: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $espacio = Espacio::find($id);
        if (!$espacio) {
            return $this->app->json(['error' => 'Espacio no encontrado'], 404);
        }

        if (isset($data['edificio_id'])) $espacio->edificio_id = $data['edificio_id'];
        if (isset($data['nombre'])) $espacio->nombre = $data['nombre'];
        if (isset($data['clave'])) $espacio->clave = $data['clave'];
        if (isset($data['tipo'])) $espacio->tipo = $data['tipo'];
        if (isset($data['capacidad'])) $espacio->capacidad = $data['capacidad'];
        if (isset($data['descripcion'])) $espacio->descripcion = $data['descripcion'];
        if (isset($data['activo'])) $espacio->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

        try {
            $espacio->save();
            return $this->app->json([
                'message' => 'Espacio actualizado',
                'data' => $espacio
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar espacio: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $espacio = Espacio::find($id);
        if (!$espacio) {
            return $this->app->json(['error' => 'Espacio no encontrado'], 404);
        }

        try {
            $espacio->activo = false;
            $espacio->save();
            return $this->app->json(['message' => 'Espacio desactivado exitosamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar espacio: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-022: Asignar un profesor responsable a un espacio
     * POST /api/estructura/espacios/{id}/responsable
     */
    public function asignarResponsable($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $espacio = Espacio::find($id);
        if (!$espacio) {
            return $this->app->json(['error' => 'Espacio no encontrado'], 404);
        }

        if (empty($data['usuario_id']) || empty($data['fecha_inicio']) || empty($data['rol_en_espacio'])) {
            return $this->app->json(['error' => 'Faltan datos (usuario_id, fecha_inicio, rol_en_espacio)'], 400);
        }

        try {
            // Desactivamos un responsable anterior que tuviera ese mismo rol para dar de alta al nuevo y mantener historial
            ResponsableEspacio::where('espacio_id', $id)
                            ->where('rol_en_espacio', $data['rol_en_espacio'])
                            ->where('activo', true)
                            ->update([
                                'activo' => false, 
                                'fecha_fin' => date('Y-m-d')
                            ]);

            $responsable = new ResponsableEspacio();
            $responsable->usuario_id = $data['usuario_id'];
            $responsable->espacio_id = $id;
            $responsable->rol_en_espacio = $data['rol_en_espacio']; // 'principal' o 'suplente'
            $responsable->fecha_inicio = $data['fecha_inicio'];
            $responsable->activo = true;
            $responsable->save();

            return $this->app->json([
                'message' => 'Responsable asignado al espacio',
                'data' => $responsable
            ], 201);
            
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al asignar responsable: ' . $e->getMessage()], 500);
        }
    }
}
