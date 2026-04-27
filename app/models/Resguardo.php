<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Resguardo extends BaseModel {
    protected $table = 'resguardos';
    public $timestamps = false;

    protected $fillable = [
        'bien_id',
        'usuario_id',
        'fecha_asignacion',
        'fecha_liberacion',
        'activo',
        'observaciones'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_asignacion' => 'datetime',
        'fecha_liberacion' => 'datetime'
    ];

    public function bien() {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
