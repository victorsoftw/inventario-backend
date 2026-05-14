<?php

namespace app\controllers;

use flight\Engine;
use app\models\ProfesorIdentificador;
use app\models\FolioSiia;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class ProfesorIdentificadorController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // Obtener identificadores por usuario
    public function getByUsuario($usuario_id) {
        $user = $this->app->request()->data->user ?? null;

        // Seguridad: Si es profesor, solo puede ver sus propios identificadores
        if ($user && $user->rol === 'profesor' && (int)$user->user_id !== (int)$usuario_id) {
            return $this->app->json([
                'error' => 'No tienes permisos para ver los identificadores de otro usuario',
                'debug' => [
                    'token_user_id' => $user->user_id ?? 'null',
                    'requested_id' => $usuario_id,
                    'rol' => $user->rol
                ]
            ], 403);
        }

        $identificadores = ProfesorIdentificador::with('folioSiia')
            ->where('usuario_id', $usuario_id)
            ->get();

        return $this->app->json([
            'data' => $identificadores
        ], 200);
    }

    // Crear identificador
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $required = ['usuario_id', 'contexto', 'num_profesor', 'adscripcion_id', 'folio'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        try {
            DB::beginTransaction();

            // 1. Crear o actualizar folio de forma explícita (evitando updateOrCreate bug en Capsule)
            $folio = FolioSiia::where('usuario_id', $data['usuario_id'])
                              ->where('contexto', $data['contexto'])
                              ->first();

            if ($folio) {
                $folio->folio = $data['folio'];
                $folio->save();
            } else {
                $folio = new FolioSiia();
                $folio->folio      = $data['folio'];
                $folio->usuario_id = $data['usuario_id'];
                $folio->contexto   = $data['contexto'];
                $folio->activo     = true;
                $folio->save();
            }

            // 2. Crear o actualizar identificador
            $identificador = ProfesorIdentificador::updateOrCreate(
                [
                    'usuario_id' => $data['usuario_id'],
                    'contexto'   => $data['contexto']
                ],
                [
                    'num_profesor'   => $data['num_profesor'],
                    'adscripcion_id' => $data['adscripcion_id'],
                    'folio_siia_id'  => $folio->id
                ]
            );

            DB::commit();

            return $this->app->json([
                'message' => 'Identificador guardado correctamente',
                'data' => $identificador
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();

            return $this->app->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Actualizar identificador
    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $identificador = ProfesorIdentificador::find($id);

        if (!$identificador) {
            return $this->app->json(['error' => 'Identificador no encontrado'], 404);
        }

        try {
            DB::beginTransaction();

            if (isset($data['num_profesor'])) {
                $identificador->num_profesor = $data['num_profesor'];
            }

            if (isset($data['adscripcion_id'])) {
                $identificador->adscripcion_id = $data['adscripcion_id'];
            }

            $identificador->save();

            // actualizar folio si viene
            if (isset($data['folio'])) {
                $folio = FolioSiia::find($identificador->folio_siia_id);
                if ($folio) {
                    $folio->folio = $data['folio'];
                    $folio->save();
                }
            }

            DB::commit();

            return $this->app->json([
                'message' => 'Identificador actualizado',
                'data' => $identificador
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();

            return $this->app->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Eliminar identificador
    public function destroy($id) {
        $identificador = ProfesorIdentificador::find($id);

        if (!$identificador) {
            return $this->app->json(['error' => 'Identificador no encontrado'], 404);
        }

        $identificador->delete();

        return $this->app->json([
            'message' => 'Identificador eliminado correctamente'
        ], 200);
    }
}