<?php

namespace app\controllers;

use flight\Engine;
use app\models\Edificio;
use Exception;

class EdificioController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();
        $query = Edificio::query();

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        $edificios = $query->get();
        return $this->app->json(['data' => $edificios], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['nombre'])) {
            return $this->app->json(['error' => 'El nombre del edificio es requerido'], 400);
        }

        try {
            $edificio = new Edificio();
            $edificio->nombre = $data['nombre'];
            if (isset($data['clave'])) $edificio->clave = $data['clave'];
            
            $edificio->save();

            return $this->app->json([
                'message' => 'Edificio creado exitosamente',
                'data' => $edificio
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear edificio: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $edificio = Edificio::find($id);
        if (!$edificio) {
            return $this->app->json(['error' => 'Edificio no encontrado'], 404);
        }

        if (isset($data['nombre'])) $edificio->nombre = $data['nombre'];
        if (isset($data['clave'])) $edificio->clave = $data['clave'];
        if (isset($data['activo'])) $edificio->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

        try {
            $edificio->save();
            return $this->app->json([
                'message' => 'Edificio actualizado',
                'data' => $edificio
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar edificio: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $edificio = Edificio::find($id);
        if (!$edificio) {
            return $this->app->json(['error' => 'Edificio no encontrado'], 404);
        }

        try {
            $edificio->activo = false;
            $edificio->save();
            return $this->app->json(['message' => 'Edificio desactivado exitosamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar edificio: ' . $e->getMessage()], 500);
        }
    }
}
