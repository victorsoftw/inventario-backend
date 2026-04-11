<?php

namespace app\middlewares;

use flight\Engine;

class AdminOrSecretariaMiddleware {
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

        if (!in_array($user->rol, ['administrador', 'secretaria'])) {
            $this->app->jsonHalt(['error' => 'No tienes permisos para realizar esta acción'], 403);
        }
    }
}
