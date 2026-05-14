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

    // Listar todos los folios (solo admin/secretaria)
    public function index() {
        $folios = FolioSiia::with('usuario:id,nombre,apellidos')->orderBy('id', 'desc')->get();
        return $this->app->json(['data' => $folios], 200);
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
        $body    = $request->getBody();
        $data    = json_decode($body, true);

        // Fallback si el body no era JSON válido
        if (!is_array($data)) {
            $data = is_object($request->data) && method_exists($request->data, 'getData')
                ? $request->data->getData()
                : (array)$request->data;
        }

        $required = ['usuario_id', 'contexto', 'folio'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        $folioValor  = trim((string)$data['folio']);
        $usuarioId   = (int)$data['usuario_id'];
        $contexto    = $data['contexto'];

        try {
            // Si ya existe un registro con ese usuario_id + contexto, actualizamos el folio
            $existente = FolioSiia::where('usuario_id', $usuarioId)
                                  ->where('contexto', $contexto)
                                  ->first();

            if ($existente) {
                $existente->folio = $folioValor;
                $existente->save();
                return $this->app->json([
                    'message'      => 'Folio actualizado (ya existía para ese usuario y contexto)',
                    'data'         => $existente,
                    'folio_guardado' => $existente->folio,
                ], 200);
            }

            // Crear nuevo registro con el valor de folio que llega del request
            $nuevo = new FolioSiia();
            $nuevo->folio      = $folioValor;
            $nuevo->usuario_id = $usuarioId;
            $nuevo->contexto   = $contexto;
            $nuevo->activo     = isset($data['activo']) ? (bool)$data['activo'] : true;
            $nuevo->save();

            return $this->app->json([
                'message'        => 'Folio creado correctamente',
                'data'           => $nuevo,
                'folio_guardado' => $nuevo->folio,
            ], 201);

        } catch (Exception $e) {
            return $this->app->json([
                'error'          => $e->getMessage(),
                'folio_recibido' => $folioValor,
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