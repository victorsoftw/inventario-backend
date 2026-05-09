<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class DireccionDepartamento extends BaseModel {
    protected $table = 'direcciones_departamentos';
    public $timestamps = false;

    protected $fillable = [
        'adscripcion_id',
        'nombre',
        'clave_corta',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function adscripcion() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_id');
    }

    public function carreras() {
        return $this->hasMany(Carrera::class, 'direccion_departamento_id');
    }

    public function edificios() {
        return $this->hasMany(Edificio::class, 'direccion_departamento_id');
    }
}
