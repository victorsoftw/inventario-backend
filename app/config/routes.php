<?php

use app\controllers\AuthController;
use app\controllers\UsuarioController;
use app\controllers\CatalogoController;
use app\controllers\MarcaModeloController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\JwtMiddleware;
use app\middlewares\CorsMiddleware;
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
    // MÓDULO 2: GESTIÓN DE USUARIOS
    // ========================================================================
    $router->group('/administrador', function() use ($router, $app) {
        $router->get('/obtener', [ new UsuarioController($app), 'index' ]);
        $router->post('/crear', [ new UsuarioController($app), 'store' ]);
        $router->put('/actualizar/@id:[0-9]+', [ new UsuarioController($app), 'update' ]);
        $router->put('/actualizar-password/@id:[0-9]+', [ new UsuarioController($app), 'changePassword' ]);
        $router->delete('/eliminar/@id:[0-9]+', [ new UsuarioController($app), 'destroy' ]);
    });    
    // ========================================================================
    // MÓDULO 3: GESTIÓN DE CATÁLOGOS
    // ========================================================================
    $router->group('/catalogos', function() use ($router, $app) {
        
        // Series
        $router->get('/series', [ new CatalogoController($app), 'getSeries' ]);
        $router->post('/series', [ new CatalogoController($app), 'storeSerie' ]);
        
        // Familias
        $router->get('/familias', [ new CatalogoController($app), 'getFamilias' ]);
        $router->post('/familias', [ new CatalogoController($app), 'storeFamilia' ]);
        
        // Artículos
        $router->get('/articulos', [ new CatalogoController($app), 'getArticulos' ]);
        $router->post('/articulos', [ new CatalogoController($app), 'storeArticulo' ]);

        // Marcas y Modelos
        $router->get('/marcas', [ new MarcaModeloController($app), 'getMarcas' ]);
        $router->post('/marcas', [ new MarcaModeloController($app), 'storeMarca' ]);
        $router->get('/modelos', [ new MarcaModeloController($app), 'getModelos' ]);
        $router->post('/modelos', [ new MarcaModeloController($app), 'storeModelo' ]);
    }, [ JwtMiddleware::class ]); // Módulo 3 protegido por JWT

}, [ CorsMiddleware::class, SecurityHeadersMiddleware::class ]);