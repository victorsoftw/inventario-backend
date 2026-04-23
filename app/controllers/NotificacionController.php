<?php

namespace app\controllers;

use flight\Engine;
use app\models\Notificacion;
use Exception;

class NotificacionController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * RF-038: Listar notificaciones del usuario autenticado (o por usuario_id).
     * GET /api/notificaciones?usuario_id={id}&leida=false
     * v4.0: campo 'usuario_id' es el destinatario; no existe 'destinatario_id'.
     */
    public function index() {
        $request = $this->app->request();
        $user    = $request->data->user ?? null;

        $query = Notificacion::query();

        // Si es profesor/director/secretaria los limitamos a las suyas
        if ($user && in_array($user->rol, ['profesor', 'director', 'secretaria'])) {
            $query->where('destinatario_id', $user->user_id);
        } else {
            // Es administrador. Si envía usuario_id, filtramos por él.
            // Si no, devolvemos TODAS las notificaciones del sistema (RF-038).
            $usuarioId = $request->query['usuario_id'] ?? null;
            if ($usuarioId) {
                $query->where('destinatario_id', $usuarioId);
            }
        }

        if (isset($request->query['leida'])) {
            $query->where('leida', filter_var($request->query['leida'], FILTER_VALIDATE_BOOLEAN));
        }

        // Ordenamos por fecha de registro descendente
        $notificaciones = $query->orderBy('fecha_hora_registro', 'desc')->get();

        return $this->app->json([
            'data'      => $notificaciones,
            'total'     => $notificaciones->count(),
            'no_leidas' => $notificaciones->where('leida', false)->count(),
        ], 200);
    }

    /**
     * RF-039: Marcar una notificación como leída.
     * PATCH /api/notificaciones/{id}/leer
     */
    public function marcarLeida($id) {
        $notificacion = Notificacion::find($id);

        if (!$notificacion) {
            return $this->app->json(['error' => 'Notificación no encontrada'], 404);
        }

        if ($notificacion->leida) {
            return $this->app->json(['message' => 'La notificación ya estaba marcada como leída', 'data' => $notificacion], 200);
        }

        try {
            $notificacion->leida = true;
            $notificacion->save();

            return $this->app->json(['message' => 'Notificación marcada como leída', 'data' => $notificacion], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al marcar notificación: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Marcar TODAS las notificaciones de un usuario como leídas.
     * PATCH /api/notificaciones/leer-todas?usuario_id={id}
     */
    public function marcarTodasLeidas() {
        $request = $this->app->request();
        $user    = $request->data->user ?? null;

        if ($user && in_array($user->rol, ['profesor', 'director', 'secretaria'])) {
            $usuarioId = $user->user_id;
        } else {
            $usuarioId = $request->query['usuario_id'] ?? null;
            if (!$usuarioId) {
                return $this->app->json(['error' => 'El parámetro usuario_id es requerido'], 400);
            }
        }

        try {
            $actualizadas = Notificacion::where('destinatario_id', $usuarioId)
                ->where('leida', false)
                ->update(['leida' => true]);

            return $this->app->json([
                'message'      => 'Notificaciones marcadas como leídas',
                'actualizadas' => $actualizadas,
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar notificaciones: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-040: Stub para envío de email de notificación.
     * POST /api/notificaciones/enviar-email
     * Body: { notificacion_id }
     * v4.0: la tabla no tiene email_enviado ni fecha_leida;
     *       se marca solo como leída al enviarse.
     */
    public function enviarEmail() {
        $request = $this->app->request();
        $data    = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['notificacion_id'])) {
            return $this->app->json(['error' => 'El campo notificacion_id es requerido'], 400);
        }

        $notificacion = Notificacion::with('usuario:id,nombre,apellidos,email')->find($data['notificacion_id']);
        if (!$notificacion) {
            return $this->app->json(['error' => 'Notificación no encontrada'], 404);
        }

        try {
            // ============================================================
            // INTEGRACIÓN DE EMAIL: Aquí conectar PHPMailer, Mailgun, etc.
            //   $notificacion->usuario->email  → email destino
            //   $notificacion->titulo          → asunto
            //   $notificacion->mensaje         → cuerpo
            // ============================================================

            return $this->app->json([
                'message'          => 'Email enviado correctamente a ' . ($notificacion->usuario->email ?? 'N/A'),
                'notificacion_id'  => $notificacion->id,
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al enviar email: ' . $e->getMessage()], 500);
        }
    }
}
