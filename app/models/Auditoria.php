<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Auditoria extends BaseModel {
    protected $table = 'historial_auditoria';
    public $timestamps = false; // La DB se encarga del timestamp via default en la migracion (fecha_hora)

    protected $fillable = [
        'tabla_afectada',
        'registro_id',
        'accion',
        'usuario_id',
        'datos_anteriores',
        'datos_nuevos',
        'ip_origen',
        'fecha_hora_registro'
    ];

    protected $casts = [
        'datos_anteriores' => 'array',
        'datos_nuevos' => 'array',
        'fecha_hora_registro' => 'datetime'
    ];

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
