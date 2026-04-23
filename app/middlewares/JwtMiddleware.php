<?php

// app/middlewares/JwtMiddleware.php
namespace app\middlewares;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use flight\Engine;
use Exception;

class JwtMiddleware {

    protected Engine $app;
    protected string $secretKey;

    public function __construct(Engine $app) {
        $this->app = $app;
        // Almacena tu clave secreta en app/config/config.php, ¡NO la codifiques de forma fija!
        $this->secretKey = $app->get('config')['jwt_secret'];
    }

    public function before(array $params) {
        $authHeader = $this->app->request()->getHeader('Authorization');

        // Verificar si existe el header de autorización
        if (empty($authHeader)) {
            $this->app->jsonHalt(['error' => 'No se proporcionó token de autorización'], 401);
        }

        // Extraer el token del formato "Bearer <token>"
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $this->app->jsonHalt(['error' => 'Formato de autorización inválido. Usa: Bearer <token>'], 401);
        }

        $jwt = $matches[1];

        try {
            // Decodificar y verificar el token
            $decoded = JWT::decode($jwt, new Key($this->secretKey, 'HS256'));

            // Almacenar datos de usuario en la solicitud para usar en manejadores de rutas
            $this->app->request()->data->user = $decoded;

        } catch (ExpiredException $e) {
            $this->app->jsonHalt(['error' => 'El token ha expirado. Inicia sesión de nuevo.'], 401);
        } catch (SignatureInvalidException $e) {
            $this->app->jsonHalt(['error' => 'Firma de token inválida.'], 401);
        } catch (Exception $e) {
            $this->app->jsonHalt(['error' => 'Token inválido: ' . $e->getMessage()], 401);
        }
    }
}