<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\controllers\UsuarioController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\JwtMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		$app->render('welcome', [ 'message' => 'You are gonna do great things!' ]);
	});

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router, $app) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);

        // Módulo 1: Autenticación y Control de Acceso
        $router->group('/auth', function() use ($router, $app) {
            $router->post('/login', [ new AuthController($app), 'login' ]);
            $router->post('/logout', [ new AuthController($app), 'logout' ]);
        });

        // Módulo 2: Gestión de Usuarios
        $router->group('/usuarios', function() use ($router, $app) {
            $router->get('', [ new UsuarioController($app), 'index' ]);
            $router->post('', [ new UsuarioController($app), 'store' ]);
            $router->put('/@id:[0-9]+', [ new UsuarioController($app), 'update' ]);
            $router->put('/@id:[0-9]+/password', [ new UsuarioController($app), 'changePassword' ]);
            $router->delete('/@id:[0-9]+', [ new UsuarioController($app), 'destroy' ]);
        }, [ JwtMiddleware::class ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);

// Proteger una ruta individual
Flight::route('GET /api/user/profile', function() {
    $user = Flight::request()->data->user; // Establecido por el middleware
    Flight::json([
        'user_id' => $user->user_id,
        'email' => $user->email,
        'rol' => $user->rol
    ]);
})->addMiddleware(JwtMiddleware::class);