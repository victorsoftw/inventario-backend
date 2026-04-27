<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Notificacion extends BaseModel {
    protected $table = 'notificaciones';
    public $timestamps = false;

    // v4.0: campos reales de la tabla notificaciones
    protected $fillable = [
        'prestamo_id',
        'destinatario_id',
        'tipo',
        'titulo',
        'mensaje',
        'leida',
        'fecha_leida',
        'canal',
        'email_enviado'
    ];

    protected $casts = [
        'leida' => 'boolean',
        'email_enviado' => 'boolean'
    ];

    public function destinatario() {
        return $this->belongsTo(Usuario::class, 'destinatario_id');
    }

    public function prestamo() {
        return $this->belongsTo(Prestamo::class, 'prestamo_id');
    }
}
