<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model {
    protected $table = 'notificaciones';
    public $timestamps = false;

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
        'leida'         => 'boolean',
        'email_enviado' => 'boolean',
    ];

    public function prestamo() {
        return $this->belongsTo(Prestamo::class, 'prestamo_id');
    }

    public function destinatario() {
        return $this->belongsTo(Usuario::class, 'destinatario_id');
    }
}
