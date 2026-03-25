<?php

namespace app\controllers;

use flight\Engine;
use app\models\Usuario;
use app\models\Rol;
use Exception;

class UsuarioController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();
        $query = Usuario::with('rol');
        
        // RF-007: Filtro por rol_id o nombre de rol
        if (isset($request->query['rol'])) {
            $rolParam = $request->query['rol'];
            if (is_numeric($rolParam)) {
                $query->where('rol_id', $rolParam);
            } else {
                $query->whereHas('rol', function($q) use ($rolParam) {
                    $q->where('nombre', $rolParam);
                });
            }
        }

        // RF-007: Filtro por estado activo
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }

        $usuarios = $query->get();

        return $this->app->json([
            'data' => $usuarios
        ], 200);
    }

    public function store() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // RF-008: Validaciones básicas
        $required = ['nombre', 'apellidos', 'email', 'rol_id', 'password'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es requerido"], 400);
            }
        }

        // RF-014: Validar unicidad de email
        if (Usuario::where('email', $data['email'])->exists()) {
            return $this->app->json(['error' => 'El email ya está registrado'], 400);
        }

        try {
            $usuario = new Usuario();
            $usuario->nombre = $data['nombre'];
            $usuario->apellidos = $data['apellidos'];
            $usuario->email = $data['email'];
            $usuario->rol_id = $data['rol_id'];
            
            // RF-009: Encriptar contraseña
            $usuario->password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
            
            if (isset($data['puesto'])) $usuario->puesto = $data['puesto'];
            if (isset($data['telefono'])) $usuario->telefono = $data['telefono'];
            
            // RF-010: El trigger de BD generará el num_profesor automáticamente si rol_id corresponde a profesor.
            $usuario->save();

            // Refrescar para obtener el num_profesor si fue generado, y cargar relación
            $usuario->refresh();
            $usuario->load('rol');

            return $this->app->json([
                'message' => 'Usuario creado exitosamente',
                'data' => $usuario
            ], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear usuario: ' . $e->getMessage()], 500);
        }
    }

    public function update($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $usuario = Usuario::find($id);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        // RF-011: No permitir cambiar contraseña por esta vía
        if (isset($data['password'])) {
            unset($data['password']);
        }

        // RF-014: Validar unicidad de email si se intenta cambiar
        if (!empty($data['email']) && $data['email'] !== $usuario->email) {
            if (Usuario::where('email', $data['email'])->where('id', '!=', $id)->exists()) {
                return $this->app->json(['error' => 'El email ya está en uso por otro usuario'], 400);
            }
            $usuario->email = $data['email'];
        }

        // RF-011: Actualizar otros campos
        if (isset($data['nombre'])) $usuario->nombre = $data['nombre'];
        if (isset($data['apellidos'])) $usuario->apellidos = $data['apellidos'];
        if (isset($data['rol_id'])) $usuario->rol_id = $data['rol_id'];
        if (isset($data['puesto'])) $usuario->puesto = $data['puesto'];
        if (isset($data['telefono'])) $usuario->telefono = $data['telefono'];
        if (isset($data['activo'])) $usuario->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

        try {
            $usuario->save();
            $usuario->refresh();
            $usuario->load('rol');

            return $this->app->json([
                'message' => 'Usuario actualizado exitosamente',
                'data' => $usuario
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar usuario: ' . $e->getMessage()], 500);
        }
    }

    public function changePassword($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['password'])) {
            return $this->app->json(['error' => 'La nueva contraseña es requerida'], 400);
        }

        $usuario = Usuario::find($id);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        try {
            // RF-012: Cambiar la contraseña (encriptando)
            $usuario->password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $usuario->save();

            return $this->app->json([
                'message' => 'Contraseña actualizada exitosamente'
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar contraseña: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id) {
        $usuario = Usuario::find($id);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        try {
            // RF-013: Soft delete
            $usuario->activo = false;
            $usuario->save();

            return $this->app->json([
                'message' => 'Usuario desactivado exitosamente (Soft delete)'
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar usuario: ' . $e->getMessage()], 500);
        }
    }
}
