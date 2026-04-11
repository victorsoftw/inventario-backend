<?php 

namespace app\controllers;

use flight\Engine;
use app\models\Usuario;
use Firebase\JWT\JWT;
use Exception;

class AuthController {
    protected Engine $app;

	public function __construct(Engine $app) {
		$this->app = $app;
	}

    public function login() {
        $request = $this->app->request();
        $email = $request->data['email'] ?? '';
        // Some clients send raw json bodies instead of form-data, fallback just in case:
        if (empty($email) && $request->getBody() !== '') {
            $json = json_decode($request->getBody(), true);
            $email = $json['email'] ?? '';
            $password = $json['password'] ?? '';
        } else {
            $password = $request->data['password'] ?? '';
        }

        if (empty($email) || empty($password)) {
            return $this->app->json(['error' => 'Email y contraseña son requeridos'], 400);
        }

        // RF-001: Validar que sea un correo institucional
        if (!preg_match('/@utdelacosta\.edu\.mx$/', $email)) {
             return $this->app->json(['error' => 'Debe usar un correo institucional (@utdelacosta.edu.mx)'], 401);
        }

        try {
            $usuario = Usuario::with('rol')->where('email', $email)->first();
        } catch (\Exception $e) {
            return $this->app->json(['error' => 'Error de base de datos: ' . $e->getMessage()], 500);
        }

        // RF-006: Mensaje claro si credenciales incorrectas
        if (!$usuario || !password_verify($password, $usuario->password_hash)) {
            return $this->app->json(['error' => 'Credenciales inválidas'], 401);
        }

        // RF-003: Validar que el usuario esté activo
        if (!$usuario->activo) {
            return $this->app->json(['error' => 'Usuario inactivo. Contacte al administrador.'], 403);
        }

        // Obtener la clave secreta
        $config = $this->app->get('config');
        $secretKey = $config['jwt_secret'] ?? 'llave_secreta_local_desarrollo_insegura_jwt_abc123';
        
        // RF-002: Token JWT con expiración de 8 horas
        $issuedAt = time();
        $expirationTime = $issuedAt + (8 * 3600);
        
        $rolNombre = $usuario->rol ? $usuario->rol->nombre : 'desconocido';
        
        // RF-004 y RF-047: Sugerencia de redirección según el rol
        $redirectUrl = '/dashboard'; // Por defecto admin/secretaria
        if ($rolNombre === 'profesor') {
            $redirectUrl = '/mis-espacios'; // Redirección específica para profesores
        } elseif ($rolNombre === 'director') {
            $redirectUrl = '/director/dashboard'; // FASE 1: Redirección aislada para el observador
        }

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'user_id' => $usuario->id,
            'email' => $usuario->email,
            'rol' => $rolNombre
        ];

        try {
            $token = JWT::encode($payload, $secretKey, 'HS256');
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error generando token de autorización en el servidor'], 500);
        }

        return $this->app->json([
            'message' => 'Autenticación exitosa',
            'token' => $token,
            'redirect' => $redirectUrl,
            'user' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'apellidos' => $usuario->apellidos,
                'rol' => $rolNombre
            ]
        ], 200, true, 'utf-8', JSON_PRETTY_PRINT);
    }

    public function logout() {
        // En JWT no hay cierre de sesión de backend real sin una blacklist.
        // Solo respondemos un mensaje de éxito para que el cliente limpie su estado localmente.
        return $this->app->json(['message' => 'Sesión terminada exitosamente. Elimine el token en el cliente.'], 200);
    }
}