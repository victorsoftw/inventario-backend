<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Carrera extends BaseModel {
    protected $table = 'carreras';
    public $timestamps = false;

    protected $fillable = [
        'direccion_departamento_id',
        'adscripcion_id',
        'nombre',
        'clave_corta',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function direccionDepartamento() {
        return $this->belongsTo(DireccionDepartamento::class, 'direccion_departamento_id');
    }

    public function adscripcion() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_id');
    }
}
