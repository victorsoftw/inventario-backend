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

    public function index() {
        $request = $this->app->request();
        $query = Adscripcion::query();

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($request->query['nivel'])) {
            $query->where('nivel', $request->query['nivel']);
        }

        if (isset($request->query['padre_id'])) {
            $query->where('padre_id', $request->query['padre_id']);
        }
        
        $conHijas = isset($request->query['con_hijas']) ? filter_var($request->query['con_hijas'], FILTER_VALIDATE_BOOLEAN) : false;
        if ($conHijas) {
            $query->with('hijas');
        }

        $adscripciones = $query->get();
        return $this->app->json(['data' => $adscripciones], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['clave']) || empty($data['descripcion']) || empty($data['nivel'])) {
            return $this->app->json(['error' => 'Faltan datos obligatorios (clave, descripcion, nivel)'], 400);
        }

        try {
            $adscripcion = new Adscripcion();
            $adscripcion->clave = $data['clave'];
            $adscripcion->descripcion = $data['descripcion'];
            if (isset($data['padre_id'])) $adscripcion->padre_id = $data['padre_id'];
            $adscripcion->nivel = $data['nivel'];
            $adscripcion->save();

            return $this->app->json([
                'message' => 'Adscripción creada exitosamente',
                'data' => $adscripcion
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear la adscripción: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $adscripcion = Adscripcion::find($id);
        if (!$adscripcion) {
            return $this->app->json(['error' => 'Adscripción no encontrada'], 404);
        }

        if (isset($data['clave'])) $adscripcion->clave = $data['clave'];
        if (isset($data['descripcion'])) $adscripcion->descripcion = $data['descripcion'];
        if (isset($data['padre_id'])) $adscripcion->padre_id = $data['padre_id'];
        if (isset($data['nivel'])) $adscripcion->nivel = $data['nivel'];
        if (isset($data['activo'])) $adscripcion->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

        try {
            $adscripcion->save();
            return $this->app->json([
                'message' => 'Adscripción actualizada exitosamente',
                'data' => $adscripcion
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar la adscripción: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $adscripcion = Adscripcion::find($id);
        if (!$adscripcion) {
            return $this->app->json(['error' => 'Adscripción no encontrada'], 404);
        }
        try {
            $adscripcion->activo = false;
            $adscripcion->save();
            return $this->app->json([
                'message' => 'Adscripción dada de baja (' . $adscripcion->clave . ')'
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja adscripción: ' . $e->getMessage()], 500);
        }
    }
}
