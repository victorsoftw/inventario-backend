<?php

namespace app\controllers;

use flight\Engine;
use app\models\Marca;
use app\models\Modelo;
use Exception;

class MarcaModeloController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // ==========================================
    // MARCAS
    // ==========================================
    public function getMarcas() {
        $request = $this->app->request();
        $query = Marca::with('modelos');
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeMarca() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['nombre'])) {
            return $this->app->json(['error' => 'El nombre es obligatorio'], 400);
        }

        try {
            $marca = Marca::create($data);
            return $this->app->json(['message' => 'Marca creada', 'data' => $marca], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear marca: ' . $e->getMessage()], 500);
        }
    }

    public function updateMarca($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $marca = Marca::find($id);
        if (!$marca) return $this->app->json(['error' => 'Marca no encontrada'], 404);

        try {
            $marca->fill($data);
            $marca->save();
            return $this->app->json(['message' => 'Marca actualizada', 'data' => $marca], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar marca: ' . $e->getMessage()], 500);
        }
    }

    public function destroyMarca($id) {
        $marca = Marca::find($id);
        if (!$marca) return $this->app->json(['error' => 'Marca no encontrada'], 404);

        try {
            $marca->activo = false;
            $marca->save();
            return $this->app->json(['message' => 'Marca dada de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja marca: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // MODELOS
    // ==========================================
    public function getModelos() {
        $request = $this->app->request();
        $query = Modelo::with('marca');
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeModelo() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['marca_id']) || empty($data['nombre'])) {
            return $this->app->json(['error' => 'El marca_id y nombre son obligatorios'], 400);
        }

        try {
            $modelo = Modelo::create($data);
            $modelo->load('marca');
            return $this->app->json(['message' => 'Modelo creado', 'data' => $modelo], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear modelo: ' . $e->getMessage()], 500);
        }
    }

    public function updateModelo($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $modelo = Modelo::find($id);
        if (!$modelo) return $this->app->json(['error' => 'Modelo no encontrado'], 404);

        try {
            $modelo->fill($data);
            $modelo->save();
            $modelo->load('marca');
            return $this->app->json(['message' => 'Modelo actualizado', 'data' => $modelo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar modelo: ' . $e->getMessage()], 500);
        }
    }

    public function destroyModelo($id) {
        $modelo = Modelo::find($id);
        if (!$modelo) return $this->app->json(['error' => 'Modelo no encontrado'], 404);

        try {
            $modelo->activo = false;
            $modelo->save();
            return $this->app->json(['message' => 'Modelo dado de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja modelo: ' . $e->getMessage()], 500);
        }
    }
}
