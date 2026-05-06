<?php

namespace app\controllers;

use flight\Engine;
use app\models\FolioSiia;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class FolioSiiaController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // Obtener folios por usuario
    public function getByUsuario($usuario_id) {
        $user = $this->app->request()->data->user ?? null;

        // Seguridad: Si es profesor, solo puede ver sus propios folios
        if ($user && $user->rol === 'profesor' && (int)$user->user_id !== (int)$usuario_id) {
            return $this->app->json([
                'error' => 'No tienes permisos para ver los folios de otro usuario',
                'debug' => [
                    'token_user_id' => $user->user_id ?? 'null',
                    'requested_id' => $usuario_id,
                    'rol' => $user->rol
                ]
            ], 403);
        }

        $folios = FolioSiia::where('usuario_id', $usuario_id)->get();

        return $this->app->json([
            'data' => $folios
        ], 200);
    }

    // Crear folio
    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $required = ['usuario_id', 'contexto', 'folio'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        try {
            $folio = FolioSiia::updateOrCreate(
                [
                    'usuario_id' => $data['usuario_id'],
                    'contexto'   => $data['contexto']
                ],
                [
                    'folio' => $data['folio']
                ]
            );

            return $this->app->json([
                'message' => 'Folio guardado correctamente',
                'data' => $folio
            ], 201);

        } catch (Exception $e) {
            return $this->app->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Actualizar folio
    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $folio = FolioSiia::find($id);
        if (!$folio) {
            return $this->app->json(['error' => 'Folio no encontrado'], 404);
        }

        if (isset($data['folio'])) {
            $folio->folio = $data['folio'];
        }

        if (isset($data['contexto'])) {
            $folio->contexto = $data['contexto'];
        }

        $folio->save();

        return $this->app->json([
            'message' => 'Folio actualizado',
            'data' => $folio
        ], 200);
    }

    // Eliminar folio
    public function destroy($id) {
        $folio = FolioSiia::find($id);

        if (!$folio) {
            return $this->app->json(['error' => 'Folio no encontrado'], 404);
        }

        $folio->delete();

        return $this->app->json([
            'message' => 'Folio eliminado correctamente'
        ], 200);
    }
}