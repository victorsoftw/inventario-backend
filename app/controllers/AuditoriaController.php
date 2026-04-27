<?php

namespace app\controllers;

use flight\Engine;
use app\models\Auditoria;

class AuditoriaController {
    private $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    /**
     * RF-045A: Mostrar historial de auditoría
     * Solo el administrador tiene acceso (garantizado en routes.php)
     */
    public function index() {
        $request = $this->app->request();
        $query = Auditoria::with('usuario');

        // Filtros opcionales
        if (!empty($request->query['tabla'])) {
            $query->where('tabla_afectada', $request->query['tabla']);
        }
        if (!empty($request->query['usuario_id'])) {
            $query->where('usuario_id', $request->query['usuario_id']);
        }
        if (!empty($request->query['fecha_inicio']) && !empty($request->query['fecha_fin'])) {
            $query->whereBetween('fecha_hora_registro', [
                $request->query['fecha_inicio'] . ' 00:00:00',
                $request->query['fecha_fin'] . ' 23:59:59'
            ]);
        }

        $resultados = $query->orderBy('fecha_hora_registro', 'desc')->get();

        return $this->app->json([
            'message' => 'Historial de auditoría recuperado',
            'data' => $resultados
        ], 200);
    }
}
