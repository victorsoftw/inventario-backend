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


    /**
     * GET /api/profesor/mi-perfil
     * Retorna el perfil completo del usuario logueado, con todos sus datos de identificación.
     * Diseñado para autocompletar el formulario de préstamo (sección "Prestador").
     * Solo requiere el token JWT — no necesita ningún parámetro extra.
     *
     * NOTA: folio_siia devuelve el TEXTO del folio (ej. "SIIA-2025-030"), nunca un ID numérico.
     */
    public function miPerfil() {
        $authUser = $this->app->request()->data->user ?? null;

        if (!$authUser) {
            return $this->app->json(['error' => 'No autenticado'], 401);
        }

        $userId = (int) $authUser->user_id;

        // 1. Datos base del usuario
        $usuario = Usuario::with('rol')->find($userId);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        // 2. Identificador del profesor (JOIN explícito con adscripcion)
        $identificador = ProfesorIdentificador::with('adscripcion')
            ->where('usuario_id', $userId)
            ->first();

        // 3. Folio SIIA — búsqueda directa en folios_siia usando el FK del identificador
        //    Si no hay FK directo, buscar por usuario_id como fallback
        $folioTexto = null;
        if ($identificador && $identificador->folio_siia_id) {
            $folioRec = FolioSiia::find($identificador->folio_siia_id);
            $folioTexto = $folioRec ? $folioRec->folio : null;
        }
        if (!$folioTexto) {
            // Fallback: buscar cualquier folio activo vinculado al usuario
            $folioRec = FolioSiia::where('usuario_id', $userId)
                ->where('activo', true)
                ->first();
            $folioTexto = $folioRec ? $folioRec->folio : null;
        }

        // 4. Espacios propios (laboratorios / aulas donde es responsable activo)
        $espacios = \app\models\Espacio::with('edificio')
            ->where('activo', true)
            ->whereHas('usuariosResponsables', function($q) use ($userId) {
                $q->where('responsables_espacio.usuario_id', $userId)
                  ->where('responsables_espacio.activo', true);
            })
            ->get();

        return $this->app->json([
            'data' => [
                'id'                 => $usuario->id,
                'nombre'             => $usuario->nombre,
                'apellidos'          => $usuario->apellidos,
                'email'              => $usuario->email,
                'puesto'             => $usuario->puesto ?? 'PROFESOR DE ASIGNATURA',
                // Texto completo del folio (ej. "SIIA-2025-030"), nunca un ID
                'folio_siia'         => $folioTexto,
                // Número de empleado del identificador
                'num_empleado'       => $identificador ? $identificador->num_profesor : null,
                // Adscripción del identificador
                'adscripcion_id'     => $identificador ? $identificador->adscripcion_id : null,
                'adscripcion_nombre' => ($identificador && $identificador->adscripcion)
                                            ? $identificador->adscripcion->descripcion
                                            : null,
                'adscripcion_clave'  => ($identificador && $identificador->adscripcion)
                                            ? $identificador->adscripcion->clave
                                            : null,
                'espacios_propios'   => $espacios,
            ]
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

                $folioRecord = FolioSiia::where('usuario_id', $usuario->id)
                                        ->where('contexto', $identificador['contexto'])
                                        ->first();
                if ($folioRecord) {
                    $folioRecord->folio = $identificador['folio_siia'];
                    $folioRecord->activo = true;
                    $folioRecord->save();
                } else {
                    $folioRecord = new FolioSiia();
                    $folioRecord->usuario_id = $usuario->id;
                    $folioRecord->contexto   = $identificador['contexto'];
                    $folioRecord->folio      = $identificador['folio_siia'];
                    $folioRecord->activo     = true;
                    $folioRecord->save();
                }

                $profIdentificador = ProfesorIdentificador::where('usuario_id', $usuario->id)
                                                          ->where('contexto', $identificador['contexto'])
                                                          ->first();
                if (!$profIdentificador) {
                    $profIdentificador = new ProfesorIdentificador();
                    $profIdentificador->usuario_id = $usuario->id;
                    $profIdentificador->contexto   = $identificador['contexto'];
                }
                $profIdentificador->num_profesor   = $identificador['num_profesor'];
                $profIdentificador->adscripcion_id = $identificador['adscripcion_id'];
                $profIdentificador->folio_siia_id  = $folioRecord->id;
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

                $folioRecord = FolioSiia::where('usuario_id', $usuario->id)
                                        ->where('contexto', $contexto)
                                        ->first();
                if ($folioRecord) {
                    $folioRecord->folio = $identificador['folio_siia'];
                    $folioRecord->activo = true;
                    $folioRecord->save();
                } else {
                    $folioRecord = new FolioSiia();
                    $folioRecord->usuario_id = $usuario->id;
                    $folioRecord->contexto   = $contexto;
                    $folioRecord->folio      = $identificador['folio_siia'];
                    $folioRecord->activo     = true;
                    $folioRecord->save();
                }

                $profIdentificador = ProfesorIdentificador::where('usuario_id', $usuario->id)
                                                          ->where('contexto', $contexto)
                                                          ->first();
                if (!$profIdentificador) {
                    $profIdentificador = new ProfesorIdentificador();
                    $profIdentificador->usuario_id = $usuario->id;
                    $profIdentificador->contexto   = $contexto;
                }
                $profIdentificador->num_profesor   = $identificador['num_profesor'];
                $profIdentificador->adscripcion_id = $identificador['adscripcion_id'];
                $profIdentificador->folio_siia_id  = $folioRecord->id;
                $profIdentificador->save();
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

    public function obtenerEdificios($id) {
        $usuario = Usuario::with('edificios')->find($id);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        return $this->app->json([
            'data' => $usuario->edificios
        ], 200);
    }

    public function asignarEdificios($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $usuario = Usuario::with('rol')->find($id);
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        if (!isset($data['edificios']) || !is_array($data['edificios'])) {
            return $this->app->json(['error' => 'Se requiere un arreglo de edificios'], 400);
        }

        try {
            DB::beginTransaction();

            $syncData = array_fill_keys($data['edificios'], ['activo' => true]);
            $usuario->edificios()->sync($syncData);

            DB::commit();

            $usuario->load('edificios');

            return $this->app->json([
                'message' => 'Edificios asignados correctamente',
                'data' => $usuario->edificios
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->app->json([
                'error' => 'Error al asignar edificios: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id) {
        try {
            $usuario = Usuario::find($id);
            
            if (!$usuario) {
                return $this->app->json(['error' => 'Usuario no encontrado'], 404);
            }

            // Verificar si el usuario tiene bienes asignados
            if ($usuario->bienes()->count() > 0) {
                return $this->app->json([
                    'error' => 'El usuario tiene bienes asignados y no puede ser eliminado.',
                    'tiene_bienes' => true
                ], 400);
            }

            // Eliminar identificadores y folios asociados si existen
            ProfesorIdentificador::where('usuario_id', $id)->delete();
            FolioSiia::where('usuario_id', $id)->delete();

            // Eliminar al usuario
            $usuario->delete();

            return $this->app->json([
                'message' => 'Usuario eliminado exitosamente'
            ], 200);

        } catch (\Throwable $e) {
            return $this->app->json([
                'error' => 'Error al eliminar el usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    public function delete($id) {
    try {
        $usuario = Usuario::find($id);
        
        if (!$usuario) {
            return $this->app->json(['error' => 'Usuario no encontrado'], 404);
        }

        // Verificar si el usuario tiene bienes asignados
        if ($usuario->bienes()->count() > 0) {
            return $this->app->json([
                'error' => 'El usuario tiene bienes asignados y no puede ser eliminado.',
                'tiene_bienes' => true
            ], 400);
        }

        // Eliminar identificadores y folios asociados si existen
        ProfesorIdentificador::where('usuario_id', $id)->delete();
        FolioSiia::where('usuario_id', $id)->delete();

        // Eliminar al usuario
        $usuario->delete();

        return $this->app->json([
            'message' => 'Usuario eliminado exitosamente'
        ], 200);

    } catch (\Throwable $e) {
        return $this->app->json([
            'error' => 'Error al eliminar el usuario: ' . $e->getMessage()
        ], 500);
    }
}

}
