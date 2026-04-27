<?php

namespace app\middlewares;

use flight\Engine;

class AdminMiddleware {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function before() {
        $request = $this->app->request();
        $user = $request->data->user ?? null;

        if (!$user) {
            $this->app->jsonHalt(['error' => 'No autorizado'], 401);
        }

        if ($user->rol !== 'administrador') {
            $this->app->jsonHalt(['error' => 'No tienes permisos de Administrador para realizar esta acción'], 403);
        }
    }
}
