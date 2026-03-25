<?php

use app\controllers\AuthController;
use app\middlewares\CorsMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// Grupo principal de la API (/api). 
// Se aplican los middlewares de CORS (para el frontend) y Seguridad a todo lo que esté dentro.
$router->group('/api', function(Router $router) use ($app) {

    // ========================================================================
    // MÓDULO 1: AUTENTICACIÓN Y CONTROL DE ACCESO
    // ========================================================================
    $router->group('/auth', function() use ($router, $app) {
        
        // Endpoint Front-end: [POST] /api/auth/login
        // Body esperado (JSON): { "email": "...", "password": "..." }
        // Objetivo: Validar credenciales y retornar token JWT.
        $router->post('/login', [ new AuthController($app), 'login' ]);

        // Endpoint Front-end: [POST] /api/auth/logout
        // Objetivo: Retornar confirmación de cierre de sesión.
        $router->post('/logout', [ new AuthController($app), 'logout' ]);
        
    });

    // ========================================================================
    // RUTAS PROTEGIDAS (Para próximos módulos: Roles, Catálogos, Bienes...)
    // ========================================================================
    /* 
    Ejemplo de cómo protegerás las siguientes rutas usando JwtMiddleware:
    
    $router->get('/perfil', function() {
        $usuario = Flight::request()->data->user; // Extraído del token JWT
        Flight::json(['mensaje' => 'Acceso Autorizado', 'data' => $usuario]);
    })->addMiddleware(\JwtMiddleware::class);
    */

}, [ CorsMiddleware::class, SecurityHeadersMiddleware::class ]);