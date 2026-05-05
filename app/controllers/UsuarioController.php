<?php

namespace app\controllers;

use flight\Engine;
use app\models\Usuario;
use app\models\Rol;
use app\models\FolioSiia;
use app\models\ProfesorIdentificador;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class UsuarioController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    public function index() {
        $request = $this->app->request();
        $query = Usuario::with(['rol', 'foliosSiia', 'identificadores']);
        
        $authUser = $request->data->user ?? null;

        // Si es profesor, solo puede ver a otros profesores activos (necesario para selects de préstamos)
        if ($authUser && $authUser->rol === 'profesor') {
            $query->whereHas('rol', function($q) {
                $q->where('nombre', 'profesor');
            });
            $query->where('activo', true);
        } else {
            // Filtros normales para Admin/Secretaria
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

            if (isset($request->query['activo'])) {
                $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
            }
        }

        $usuarios = $query->get();

        return $this->app->json([
            'data' => $usuarios
        ], 200);
    }

public function store() {
    $request = $this->app->request();
    $data = json_decode($request->getBody(), true) ?? $request->data->getData();

    // Validaciones básicas
    $required = ['nombre', 'apellidos', 'email', 'rol_id', 'password'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return $this->app->json(['error' => "El campo $field es requerido"], 400);
        }
    }

    if (Usuario::where('email', $data['email'])->exists()) {
        return $this->app->json(['error' => 'El email ya está registrado'], 400);
    }

    $authUser = $request->data->user ?? null;

    if ($authUser && $authUser->rol !== 'administrador') {
        $dbRol = Rol::whereRaw('LOWER(nombre) = ?', [strtolower($authUser->rol)])->first();
        $rolDestino = Rol::find($data['rol_id']);

        if ($dbRol && $rolDestino) {
            $permisos = is_array($dbRol->permisos)
                ? $dbRol->permisos
                : (json_decode($dbRol->permisos, true) ?? []);

            $rolNombre = $rolDestino->nombre;

            // NUEVA LÓGICA (compatible con tu BD)
            if (isset($permisos['usuarios'])) {
                $crear = $permisos['usuarios']['crear'] ?? [];

                if (!in_array($rolNombre, $crear)) {
                    return $this->app->json([
                        'error' => "No tiene permisos para crear usuarios con el rol: {$rolNombre}."
                    ], 403);
                }
            }
        }
    }

    try {
        DB::beginTransaction();

        $usuario = new Usuario();
        $usuario->nombre = $data['nombre'];
        $usuario->apellidos = $data['apellidos'];
        $usuario->email = $data['email'];
        $usuario->rol_id = $data['rol_id'];
        $usuario->password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
        
        if (isset($data['puesto'])) $usuario->puesto = $data['puesto'];
        if (isset($data['telefono'])) $usuario->telefono = $data['telefono'];
        
        $usuario->save();

        $rol = Rol::find($data['rol_id']);

        if ($rol && $rol->nombre === 'profesor' && !empty($data['identificadores']) && is_array($data['identificadores'])) {
            foreach ($data['identificadores'] as $identificador) {

                $folioRecord = FolioSiia::updateOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'contexto'   => $identificador['contexto']
                    ],
                    [
                        'folio' => $identificador['folio_siia'],
                        'activo' => true
                    ]
                );

                ProfesorIdentificador::updateOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'contexto'   => $identificador['contexto']
                    ],
                    [
                        'num_profesor'   => $identificador['num_profesor'],
                        'adscripcion_id' => $identificador['adscripcion_id'],
                        'folio_siia_id'  => $folioRecord->id
                    ]
                );
                $profIdentificador->usuario_id = $usuario->id;
                $profIdentificador->contexto = $identificador['contexto'];
                $profIdentificador->num_profesor = $identificador['num_profesor'];
                $profIdentificador->adscripcion_id = $identificador['adscripcion_id'];
                $profIdentificador->folio_siia_id = $folioRecord->id;
                $profIdentificador->save();
            }
        }

        DB::commit();

        $usuario->refresh();
        $usuario->load(['rol', 'foliosSiia', 'identificadores']);

        return $this->app->json([
            'message' => 'Usuario creado exitosamente',
            'data' => $usuario
        ], 201);

    } catch (Exception $e) {
        DB::rollBack();
        return $this->app->json(['error' => 'Error al crear usuario: ' . $e->getMessage()], 500);
    }
}

public function update($id) {
    $request = $this->app->request();
    $data = json_decode($request->getBody(), true) ?? $request->data->getData();

    $usuario = Usuario::with('rol')->find($id);
    if (!$usuario) {
        return $this->app->json(['error' => 'Usuario no encontrado'], 404);
    }

    $authUser = $request->data->user ?? null;

    if ($authUser && $authUser->rol !== 'administrador') {
        $dbRol = Rol::whereRaw('LOWER(nombre) = ?', [strtolower($authUser->rol)])->first();

        if ($dbRol) {
            $permisos = is_array($dbRol->permisos)
                ? $dbRol->permisos
                : (json_decode($dbRol->permisos, true) ?? []);

            $usuarioRoleName = $usuario->rol->nombre ?? '';

            // NUEVA LÓGICA
            if (isset($permisos['usuarios'])) {
                $editar = $permisos['usuarios']['editar'] ?? [];

                if (!in_array($usuarioRoleName, $editar)) {
                    return $this->app->json([
                        'error' => 'No tiene permisos para editar a este usuario.'
                    ], 403);
                }

                if (isset($data['rol_id']) && $data['rol_id'] != $usuario->rol_id) {
                    $rolDestino = Rol::find($data['rol_id']);
                    $destinoRoleName = $rolDestino->nombre ?? '';

                    if (!in_array($destinoRoleName, $editar)) {
                        return $this->app->json([
                            'error' => 'No tiene permisos para asignar este rol.'
                        ], 403);
                    }
                }
            }
        }
    }

    if (isset($data['password'])) {
        unset($data['password']);
    }

    if (!empty($data['email']) && $data['email'] !== $usuario->email) {
        if (Usuario::where('email', $data['email'])->where('id', '!=', $id)->exists()) {
            return $this->app->json(['error' => 'El email ya está en uso por otro usuario'], 400);
        }
        $usuario->email = $data['email'];
    }

    if (isset($data['nombre'])) $usuario->nombre = $data['nombre'];
    if (isset($data['apellidos'])) $usuario->apellidos = $data['apellidos'];
    if (isset($data['rol_id'])) $usuario->rol_id = $data['rol_id'];
    if (isset($data['puesto'])) $usuario->puesto = $data['puesto'];
    if (isset($data['telefono'])) $usuario->telefono = $data['telefono'];
    if (isset($data['activo'])) $usuario->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);

    try {
        DB::beginTransaction();
        $usuario->save();

        if (!empty($data['identificadores']) && is_array($data['identificadores'])) {
            foreach ($data['identificadores'] as $identificador) {
                $contexto = $identificador['contexto'];

                $folioRecord = FolioSiia::updateOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'contexto'   => $identificador['contexto']
                    ],
                    [
                        'folio' => $identificador['folio_siia'],
                        'activo' => true
                    ]
                );

                ProfesorIdentificador::updateOrCreate(
                    ['usuario_id' => $usuario->id, 'contexto' => $contexto],
                    [
                        'num_profesor' => $identificador['num_profesor'],
                        'adscripcion_id' => $identificador['adscripcion_id'],
                        'folio_siia_id' => $folioRecord->id
                    ]
                );
            }
        }

        DB::commit();

        $usuario->refresh();
        $usuario->load(['rol', 'foliosSiia', 'identificadores']);

        return $this->app->json([
            'message' => 'Usuario actualizado exitosamente',
            'data' => $usuario
        ], 200);

    } catch (\Throwable $e) {
        DB::rollBack();
        return $this->app->json([
            'error' => 'Error crítico: ' . $e->getMessage()
        ], 500);
    }
}

public function changePassword($id) {
    $request = $this->app->request();
    $data = json_decode($request->getBody(), true) ?? $request->data->getData();

    if (empty($data['password'])) {
        return $this->app->json(['error' => 'La nueva contraseña es requerida'], 400);
    }

    $usuario = Usuario::with('rol')->find($id);
    if (!$usuario) {
        return $this->app->json(['error' => 'Usuario no encontrado'], 404);
    }

    $authUser = $request->data->user ?? null;

    if ($authUser && $authUser->rol !== 'administrador') {
        $dbRol = Rol::whereRaw('LOWER(nombre) = ?', [strtolower($authUser->rol)])->first();

        if ($dbRol) {
            $permisos = is_array($dbRol->permisos)
                ? $dbRol->permisos
                : (json_decode($dbRol->permisos, true) ?? []);

            $usuarioRoleName = $usuario->rol->nombre ?? '';

            if (isset($permisos['usuarios'])) {
                $editar = $permisos['usuarios']['editar'] ?? [];

                if (!in_array($usuarioRoleName, $editar)) {
                    return $this->app->json([
                        'error' => 'No tiene permisos para editar la contraseña de este usuario.'
                    ], 403);
                }
            }
        }
    }

    try {
        $usuario->password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $usuario->save();

        return $this->app->json([
            'message' => 'Contraseña actualizada exitosamente'
        ], 200);

    } catch (\Throwable $e) {
        return $this->app->json([
            'error' => 'Error al actualizar la contraseña: ' . $e->getMessage()
        ], 500);
    }
}

}
