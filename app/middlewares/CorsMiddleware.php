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
        // ============================================================
        // CORS: Orígenes permitidos
        // Para DESARROLLO: '*' (acepta cualquier frontend)
        // Para PRODUCCIÓN: cambia a la URL real del frontend
        // Ejemplo: 'https://inventario.utdelacosta.edu.mx'
        // ============================================================
        $config         = $this->app->get('config');
        $frontendUrl    = $config['app']['frontend_url'] ?? '*';
        $requestOrigin  = $_SERVER['HTTP_ORIGIN'] ?? '*';

        // Si el origin del request coincide con el frontend configurado, lo permite.
        // Si frontend_url = '*', acepta todo (modo desarrollo)
        if ($frontendUrl === '*' || $requestOrigin === $frontendUrl) {
            // IMPORTANTE: Cuando Allow-Credentials es 'true', Allow-Origin NO puede ser '*'
            // Debe retornar el origen específico que hizo la petición.
            $allowedOrigin = $requestOrigin;
        } else {
            // Origen no permitido → bloquear con 403
            $this->app->json(['error' => 'Origen no permitido por política CORS'], 403);
            exit;
        }

        $this->app->response()->header('Access-Control-Allow-Origin',      $allowedOrigin);
        $this->app->response()->header('Access-Control-Allow-Methods',     'GET, POST, PUT, DELETE, PATCH, OPTIONS');
        $this->app->response()->header('Access-Control-Allow-Headers',     'Origin, X-Requested-With, Content-Type, Accept, Authorization, ngrok-skip-browser-warning');
        $this->app->response()->header('Access-Control-Allow-Credentials', 'true');

        // Responder inmediatamente a preflight OPTIONS
        if ($this->app->request()->method === 'OPTIONS') {
            $this->app->json(['message' => 'CORS preflight OK'], 200);
            exit;
        }
    }
}
