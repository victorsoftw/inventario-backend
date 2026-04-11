<?php

namespace app\middlewares;

use flight\Engine;

class DirectorReadOnlyMiddleware {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function before() {
        $request = $this->app->request();
        $user = $request->data->user ?? null;

        // Validar que el rol existe en el token
        if (!$user) {
            $this->app->jsonHalt(['error' => 'No autorizado'], 401);
        }

        // FASE 2/3: Bloqueo de Mutación. El director solo puede ejecutar verbos GET
        if ($user->rol === 'director') {
            if ($request->method !== 'GET') {
                $this->app->jsonHalt([
                    'error' => 'Seguridad: Modo de Solo Lectura. No tiene permisos de modificar, crear o eliminar registros.'
                ], 403);
            }
        }
    }
}
