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
     * RF-038: Mostrar notificaciones de préstamos
     */
    public function index() {
        $request = $this->app->request();
        
        $query = Notificacion::with(['prestamo']);

        // Se deben filtrar las notificaciones para que el usuario solo vea las suyas
        if (isset($request->query['destinatario_id'])) {
            $query->where('destinatario_id', $request->query['destinatario_id']);
        }

        // Filtro opcional para solo traer las no leídas o las ya leídas
        if (isset($request->query['leida'])) {
            $query->where('leida', filter_var($request->query['leida'], FILTER_VALIDATE_BOOLEAN));
        }

        // Ordenamos las más recientes primero
        $query->orderBy('id', 'desc');

        $notificaciones = $query->get();

        return $this->app->json(['data' => $notificaciones], 200);
    }

    /**
     * RF-039: Marcar notificación como leída
     */
    public function marcarLeida($id) {
        $notificacion = Notificacion::find($id);
        
        if (!$notificacion) {
            return $this->app->json(['error' => 'Notificación no encontrada'], 404);
        }

        try {
            $notificacion->leida = true;
            $notificacion->fecha_leida = date('Y-m-d H:i:s');
            $notificacion->save();

            return $this->app->json(['message' => 'Notificación marcada como leída exitosamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar notificación: ' . $e->getMessage()], 500);
        }
    }
}
