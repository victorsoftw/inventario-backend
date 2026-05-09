<?php

namespace app\controllers;

use flight\Engine;
use app\models\Carrera;

class CarreraController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $data = Carrera::with(['adscripcion', 'direccionDepartamento'])->get();
        return $this->app->json(['data' => $data], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['nombre']) || empty($data['adscripcion_id']) || empty($data['direccion_departamento_id'])) {
            return $this->app->json(['error' => 'Los campos nombre, adscripcion_id y direccion_departamento_id son requeridos'], 400);
        }

        try {
            $modelo = Carrera::create($data);
            return $this->app->json(['message' => 'Carrera creada exitosamente', 'data' => $modelo], 201);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al crear: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $modelo = Carrera::find($id);
        if (!$modelo) return $this->app->json(['error' => 'No encontrado'], 404);

        try {
            $modelo->update($data);
            return $this->app->json(['message' => 'Actualizado exitosamente', 'data' => $modelo], 200);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $modelo = Carrera::find($id);
        if (!$modelo) return $this->app->json(['error' => 'No encontrado'], 404);

        try {
            $modelo->update(['activo' => false]);
            return $this->app->json(['message' => 'Desactivado exitosamente'], 200);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar: ' . $e->getMessage()], 500);
        }
    }
}
