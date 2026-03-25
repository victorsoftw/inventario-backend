<?php

namespace app\middlewares;

use flight\Engine;

class CorsMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        // Permitir solicitudes desde cualquier origen (esencial para equipos en otras redes)
        $this->app->response()->header('Access-Control-Allow-Origin', '*');
        $this->app->response()->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
        $this->app->response()->header('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept, Authorization');
        
        // Manejar las peticiones de tipo OPTIONS (Pre-flight requests de browsers como Chrome o Firefox)
        if ($this->app->request()->method === 'OPTIONS') {
            $this->app->json(['message' => 'CORS preflight OK'], 200);
            exit;
        }
    }
}
