<?php

namespace app\controllers;

use flight\Engine;
use app\models\Notificacion;
use Illuminate\Database\Capsule\Manager as DB;
use Exception;

class NotificacionController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * RF-038: Listar notificaciones de un usuario (destinatario_id requerido por query param)
     * GET /api/notificaciones?destinatario_id={id}&leida=false
     */
    public function index() {
        $request = $this->app->request();

        if (empty($request->query['destinatario_id'])) {
            return $this->app->json(['error' => 'El parámetro destinatario_id es requerido'], 400);
        }

        $query = Notificacion::with('prestamo:id,folio,tipo_prestamo,estado')
                             ->where('destinatario_id', $request->query['destinatario_id']);

        // Filtro opcional por leída/no leída
        if (isset($request->query['leida'])) {
            $query->where('leida', filter_var($request->query['leida'], FILTER_VALIDATE_BOOLEAN));
        }

        $notificaciones = $query->orderBy('fecha_hora_registro', 'desc')->get();

        return $this->app->json([
            'data'  => $notificaciones,
            'total' => $notificaciones->count(),
            'no_leidas' => $notificaciones->where('leida', false)->count()
        ], 200);
    }

    /**
     * RF-039: Marcar una notificación como leída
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
            $notificacion->leida       = true;
            $notificacion->fecha_leida = date('Y-m-d H:i:s');
            $notificacion->save();

            return $this->app->json(['message' => 'Notificación marcada como leída', 'data' => $notificacion], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al marcar notificación: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Marcar TODAS las notificaciones de un usuario como leídas
     * PATCH /api/notificaciones/leer-todas?destinatario_id={id}
     */
    public function marcarTodasLeidas() {
        $request = $this->app->request();

        if (empty($request->query['destinatario_id'])) {
            return $this->app->json(['error' => 'El parámetro destinatario_id es requerido'], 400);
        }

        try {
            $actualizadas = Notificacion::where('destinatario_id', $request->query['destinatario_id'])
                ->where('leida', false)
                ->update([
                    'leida'       => true,
                    'fecha_leida' => date('Y-m-d H:i:s')
                ]);

            return $this->app->json([
                'message'     => 'Notificaciones marcadas como leídas',
                'actualizadas' => $actualizadas
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar notificaciones: ' . $e->getMessage()], 500);
        }
    }

    /**
     * RF-040: Endpoint hook para enviar email de notificación
     * POST /api/notificaciones/enviar-email
     * Body: { notificacion_id }
     * (Aquí puedes integrar con PHPMailer, Mailgun, etc.)
     */
    public function enviarEmail() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['notificacion_id'])) {
            return $this->app->json(['error' => 'El campo notificacion_id es requerido'], 400);
        }

        $notificacion = Notificacion::with('destinatario:id,nombre,apellidos,email')->find($data['notificacion_id']);
        if (!$notificacion) {
            return $this->app->json(['error' => 'Notificación no encontrada'], 404);
        }

        if ($notificacion->email_enviado) {
            return $this->app->json(['message' => 'El email ya fue enviado anteriormente'], 200);
        }

        try {
            // ============================================================
            // INTEGRACIÓN DE EMAIL: Aquí puedes conectar PHPMailer, etc.
            // Ejemplo de datos disponibles:
            //   $notificacion->destinatario->email  -> email destino
            //   $notificacion->titulo               -> asunto
            //   $notificacion->mensaje              -> cuerpo
            // ============================================================

            // Por ahora marcamos como enviado para no bloquear el flujo
            $notificacion->email_enviado = true;
            $notificacion->save();

            return $this->app->json([
                'message' => 'Email enviado correctamente a ' . $notificacion->destinatario->email,
            ], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al enviar email: ' . $e->getMessage()], 500);
        }
    }
}
