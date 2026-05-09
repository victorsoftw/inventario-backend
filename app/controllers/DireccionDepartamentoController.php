<?php

namespace app\controllers;

use flight\Engine;
use app\models\DireccionDepartamento;

class DireccionDepartamentoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $data = DireccionDepartamento::with('adscripcion')->get();
        return $this->app->json(['data' => $data], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['nombre']) || empty($data['adscripcion_id'])) {
            return $this->app->json(['error' => 'Los campos nombre y adscripcion_id son requeridos'], 400);
        }

        try {
            $modelo = DireccionDepartamento::create($data);
            return $this->app->json(['message' => 'Dirección/Departamento creado exitosamente', 'data' => $modelo], 201);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al crear: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $modelo = DireccionDepartamento::find($id);
        if (!$modelo) return $this->app->json(['error' => 'No encontrado'], 404);

        try {
            $modelo->update($data);
            return $this->app->json(['message' => 'Actualizado exitosamente', 'data' => $modelo], 200);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $modelo = DireccionDepartamento::find($id);
        if (!$modelo) return $this->app->json(['error' => 'No encontrado'], 404);

        try {
            $modelo->update(['activo' => false]);
            return $this->app->json(['message' => 'Desactivado exitosamente'], 200);
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar: ' . $e->getMessage()], 500);
        }
    }
}
