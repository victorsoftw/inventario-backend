<?php

namespace app\controllers;

use flight\Engine;
use app\models\Bien;
use Exception;

class BienController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();
        $query = Bien::with(['articulo', 'marca', 'modelo', 'tipoBien', 'espacio', 'edificio', 'responsable']);

        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        // V4: Filtrar por contexto de resguardo (Módulo 3 profesor)
        if (isset($request->query['contexto_resguardo'])) {
            $query->where('contexto_resguardo', $request->query['contexto_resguardo']);
        }

        $user = $request->data->user ?? null;

        // FASE 1: Seguridad Crítica - Scope de Propiedad para Profesor
        if ($user && $user->rol === 'profesor') {
            $query->where('responsable_id', $user->user_id);
        } else {
            // Si es administrador o secretaria, puede buscar por responsable_id
            if (isset($request->query['responsable_id'])) {
                $query->where('responsable_id', $request->query['responsable_id']);
            }
        }

        if (isset($request->query['num_inventario'])) {
            $query->where('num_inventario', 'like', '%' . $request->query['num_inventario'] . '%');
        }

        $bienes = $query->get();

        return $this->app->json(['data' => $bienes], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // RF-031b y RF-058: contexto_resguardo obligatorio si se asigna responsable
        if (isset($data['responsable_id']) && empty($data['contexto_resguardo'])) {
            return $this->app->json(['error' => 'Si se asigna un responsable, el contexto_resguardo (edificio o carrera) es obligatorio'], 400);
        }

        try {
            $bien = new Bien();
            $bien->fill($data); // O lo asignas campo por campo por seguridad
            
            // RF-024: el trigger trg_generar_num_resguardo genera el num automáticamente en la DB
            $bien->save();
            $bien->refresh();

            return $this->app->json([
                'message' => 'Bien creado exitosamente',
                'data' => $bien
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al registrar bien: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $bien = Bien::find($id);
        if (!$bien) {
            return $this->app->json(['error' => 'Bien no encontrado'], 404);
        }

        if (isset($data['responsable_id']) && empty($data['contexto_resguardo']) && empty($bien->contexto_resguardo)) {
            return $this->app->json(['error' => 'El campo contexto_resguardo es obligatorio'], 400);
        }

        try {
            $bien->fill($data);
            $bien->save();
            $bien->refresh(); // Para obtener posibles cambios de triggers

            return $this->app->json([
                'message' => 'Bien actualizado',
                'data' => $bien
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar bien: ' . $e->getMessage()], 500);
        }
    }

    public function cambiarEstado($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $bien = Bien::find($id);
        if (!$bien) {
            return $this->app->json(['error' => 'Bien no encontrado'], 404);
        }

        if (empty($data['estado'])) {
            return $this->app->json(['error' => 'El estado es requerido'], 400);
        }

        try {
            $bien->estado = $data['estado'];
            $bien->save();
            
            return $this->app->json([
                'message' => 'Estado del bien actualizado',
                'data' => $bien
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
