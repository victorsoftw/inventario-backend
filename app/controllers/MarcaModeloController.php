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

    // --- MARCAS (RF-017, RF-018) ---
    public function getMarcas() {
        $query = Marca::with('modelos');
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

    // --- MODELOS (RF-017, RF-018) ---
    public function getModelos() {
        $query = Modelo::with('marca');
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
}
