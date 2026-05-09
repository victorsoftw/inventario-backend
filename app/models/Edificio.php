<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Edificio extends BaseModel {
    protected $table = 'edificios';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'clave',
        'direccion',
        'direccion_departamento_id',
        'adscripcion_id',
        'num_adscripcion',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function espacios() {
        return $this->hasMany(Espacio::class, 'edificio_id');
    }

    public function adscripcion() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_id');
    }

    public function direccionDepartamento() {
        return $this->belongsTo(DireccionDepartamento::class, 'direccion_departamento_id');
    }
}
