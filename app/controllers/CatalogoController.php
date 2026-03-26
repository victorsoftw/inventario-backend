<?php

namespace app\controllers;

use flight\Engine;
use app\models\Serie;
use app\models\Familia;
use app\models\Articulo;
use Exception;

class CatalogoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // --- SERIES (RF-013, RF-014) ---
    public function getSeries() {
        $query = Serie::with('familias');
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeSerie() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['codigo']) || empty($data['nombre'])) {
            return $this->app->json(['error' => 'El código y el nombre son obligatorios'], 400);
        }

        try {
            $serie = Serie::create($data);
            return $this->app->json(['message' => 'Serie creada', 'data' => $serie], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear serie: ' . $e->getMessage()], 500);
        }
    }

    // --- FAMILIAS (RF-013, RF-015) ---
    public function getFamilias() {
        $query = Familia::with('serie');
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeFamilia() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['serie_id']) || empty($data['codigo']) || empty($data['nombre'])) {
            return $this->app->json(['error' => 'El serie_id, código y nombre son obligatorios'], 400);
        }

        try {
            $familia = Familia::create($data);
            $familia->load('serie');
            return $this->app->json(['message' => 'Familia creada', 'data' => $familia], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear familia: ' . $e->getMessage()], 500);
        }
    }

    // --- ARTICULOS (RF-013, RF-016) ---
    public function getArticulos() {
        // Devuelve la jerarquía completa (Artículo pertenece a Familia que pertenece a Serie)
        $query = Articulo::with(['familia.serie', 'tipoBien']);
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeArticulo() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // Validar obligatorios básicos
        $required = ['familia_id', 'codigo', 'nombre'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es obligatorio"], 400);
            }
        }

        try {
            // RF-016: Precio y num_factura son opcionales y permitidos si vienen en $data
            $articulo = Articulo::create($data);
            $articulo->load(['familia.serie', 'tipoBien']);
            return $this->app->json(['message' => 'Artículo creado', 'data' => $articulo], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear artículo: ' . $e->getMessage()], 500);
        }
    }
}
