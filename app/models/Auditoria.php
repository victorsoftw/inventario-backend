<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model {
    protected $table = 'historial_auditoria';
    public $timestamps = false; // La DB se encarga del timestamp via default en la migracion (fecha_hora)

    protected $fillable = [
        'tabla_afectada',
        'registro_id',
        'operacion',
        'usuario_id',
        'valores_anteriores',
        'valores_nuevos',
        'fecha_hora'
    ];

    protected $casts = [
        'valores_anteriores' => 'array',
        'valores_nuevos' => 'array',
        'fecha_hora' => 'datetime'
    ];

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
