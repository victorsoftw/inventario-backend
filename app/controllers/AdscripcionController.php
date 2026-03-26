<?php

namespace app\controllers;

use flight\Engine;
use app\models\Adscripcion;
use Exception;

class AdscripcionController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * Obtener listado de adscripciones
     */
    public function index() {
        $request = $this->app->request();
        // Traemos las adscripciones junto con los datos de su padre
        $query = Adscripcion::with('padre');
        
        // Filtro opcional por nivel (ej: ?nivel=2 para puras direcciones)
        if (isset($request->query['nivel'])) {
            $query->where('nivel', $request->query['nivel']);
        }

        // Filtro opcional: Solo hojas (ej: para asignar a un edificio)
        if (isset($request->query['es_hoja'])) {
            $query->where('es_hoja', filter_var($request->query['es_hoja'], FILTER_VALIDATE_BOOLEAN));
        }

        // Filtro por activo
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        $adscripciones = $query->get();

        return $this->app->json([
            'data' => $adscripciones
        ], 200);
    }

    /**
     * Crear nueva adscripción
     */
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // Validaciones básicas
        $required = ['clave', 'descripcion', 'nivel'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        // Validar unicidad de clave
        if (Adscripcion::where('clave', $data['clave'])->exists()) {
            return $this->app->json(['error' => 'La clave de adscripción ya existe'], 400);
        }

        try {
            $adscripcion = new Adscripcion();
            $adscripcion->clave = $data['clave'];
            $adscripcion->descripcion = $data['descripcion'];
            $adscripcion->nivel = $data['nivel'];
            
            if (isset($data['adscripcion_padre_id'])) {
                $adscripcion->adscripcion_padre_id = $data['adscripcion_padre_id'];
            }
            if (isset($data['es_hoja'])) {
                $adscripcion->es_hoja = filter_var($data['es_hoja'], FILTER_VALIDATE_BOOLEAN);
            }
            
            $adscripcion->save();

            return $this->app->json([
                'message' => 'Adscripción creada exitosamente',
                'data' => $adscripcion
            ], 201);
            
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear adscripción: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar adscripción existente
     */
    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $adscripcion = Adscripcion::find($id);
        if (!$adscripcion) {
            return $this->app->json(['error' => 'Adscripción no encontrada'], 404);
        }

        if (isset($data['clave']) && $data['clave'] !== $adscripcion->clave) {
            if (Adscripcion::where('clave', $data['clave'])->where('id', '!=', $id)->exists()) {
                return $this->app->json(['error' => 'La clave ya está en uso por otra adscripción'], 400);
            }
            $adscripcion->clave = $data['clave'];
        }

        if (isset($data['descripcion'])) $adscripcion->descripcion = $data['descripcion'];
        if (isset($data['nivel'])) $adscripcion->nivel = $data['nivel'];
        if (isset($data['adscripcion_padre_id'])) $adscripcion->adscripcion_padre_id = $data['adscripcion_padre_id'];
        if (isset($data['es_hoja'])) $adscripcion->es_hoja = filter_var($data['es_hoja'], FILTER_VALIDATE_BOOLEAN);
        if (isset($data['activo'])) $adscripcion->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

        try {
            $adscripcion->save();
            return $this->app->json([
                'message' => 'Adscripción actualizada de forma exitosa',
                'data' => $adscripcion
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar adscripción: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Eliminación suave (Soft Delete) cambiando el estado de activo
     */
    public function destroy($id) {
        $adscripcion = Adscripcion::find($id);
        if (!$adscripcion) {
            return $this->app->json(['error' => 'Adscripción no encontrada'], 404);
        }

        try {
            $adscripcion->activo = false;
            $adscripcion->save();
            
            return $this->app->json([
                'message' => 'Adscripción desactivada exitosamente'
            ], 200);
        } catch (Exception $e) {
             return $this->app->json(['error' => 'Error al desactivar adscripción: ' . $e->getMessage()], 500);
        }
    }
}
