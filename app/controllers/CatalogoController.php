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

    // ==========================================
    // SERIES
    // ==========================================
    public function getSeries() {
        $request = $this->app->request();
        $query = Serie::with('familias');
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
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

    public function updateSerie($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $serie = Serie::find($id);
        if (!$serie) return $this->app->json(['error' => 'Serie no encontrada'], 404);

        try {
            $serie->fill($data);
            $serie->save();
            return $this->app->json(['message' => 'Serie actualizada', 'data' => $serie], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar serie: ' . $e->getMessage()], 500);
        }
    }

    public function destroySerie($id) {
        $serie = Serie::find($id);
        if (!$serie) return $this->app->json(['error' => 'Serie no encontrada'], 404);

        try {
            $serie->activo = false;
            $serie->save();
            return $this->app->json(['message' => 'Serie dada de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja serie: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // FAMILIAS
    // ==========================================
    public function getFamilias() {
        $request = $this->app->request();
        $query = Familia::with('serie');
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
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

    public function updateFamilia($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $familia = Familia::find($id);
        if (!$familia) return $this->app->json(['error' => 'Familia no encontrada'], 404);

        try {
            $familia->fill($data);
            $familia->save();
            $familia->load('serie');
            return $this->app->json(['message' => 'Familia actualizada', 'data' => $familia], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar familia: ' . $e->getMessage()], 500);
        }
    }

    public function destroyFamilia($id) {
        $familia = Familia::find($id);
        if (!$familia) return $this->app->json(['error' => 'Familia no encontrada'], 404);

        try {
            $familia->activo = false;
            $familia->save();
            return $this->app->json(['message' => 'Familia dada de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja familia: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // ARTÍCULOS
    // ==========================================
    public function getArticulos() {
        $query = Articulo::with(['familia.serie', 'tipoBien']);
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeArticulo() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $required = ['familia_id', 'codigo', 'nombre'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es obligatorio"], 400);
            }
        }

        try {
            $articulo = Articulo::create($data);
            $articulo->load(['familia.serie', 'tipoBien']);
            return $this->app->json(['message' => 'Artículo creado', 'data' => $articulo], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear artículo: ' . $e->getMessage()], 500);
        }
    }

    public function updateArticulo($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();
        
        $articulo = Articulo::find($id);
        if (!$articulo) return $this->app->json(['error' => 'Artículo no encontrado'], 404);

        try {
            $articulo->fill($data);
            $articulo->save();
            $articulo->load(['familia.serie', 'tipoBien']);
            return $this->app->json(['message' => 'Artículo actualizado', 'data' => $articulo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar artículo: ' . $e->getMessage()], 500);
        }
    }

    public function destroyArticulo($id) {
        $articulo = Articulo::find($id);
        if (!$articulo) return $this->app->json(['error' => 'Artículo no encontrado'], 404);

        try {
            // Dado que la tabla catalogo_articulos no tiene una columna 'activo', hacemos Soft Delete si estuviera configurado,
            // pero como no hay columna, hacemos hard delete. Fallará con 500 en DB contraints (ej. 23503) si ya tiene bienes registrados.
            $articulo->delete();
            return $this->app->json(['message' => 'Artículo eliminado'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'No es posible eliminar el artículo debido a restricciones de integridad (probable porque ya existen bienes de este artículo registrados).'], 409);
        }
    }
}
