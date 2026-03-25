<?php 

namespace app\controllers;

use flight\Engine;
use app\models\Auth;

class ApiExampleController{
    protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

    public function login() {
        $email = $this->app->data['email'] ?? '';
        $password = $this->app->data['password'] ?? '';

        // Aquí deberías validar el email y password contra tu base de datos
        // Por ejemplo, podrías usar el modelo Auth para verificar las credenciales
        // $authModel = new Auth($this->app);
        // $user = $authModel->validateCredentials($email, $password);
        
        // Para este ejemplo, vamos a simular un usuario válido
        if ($email === 'admin@example.com' && $password === 'password') {
            // Generar un JWT real con datos de usuario y expiración
            $token = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VyIjoiYWRtaW4iLCJleHAiOjE2ODg5ODQ4MDB9.abc123fakejwt';
            $this->app->json(['token' => $token], 200, true, 'utf-8', JSON_PRETTY_PRINT);
        } else {
            $this->app->json(['error' => 'Credenciales inválidas'], 401, true, 'utf-8', JSON_PRETTY_PRINT);
        }
    }
    
}