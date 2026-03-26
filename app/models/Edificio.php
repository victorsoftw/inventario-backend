<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Edificio extends Model {
    protected $table = 'edificios';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'clave',
        'direccion',
        'adscripcion_id',
        'num_adscripcion',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function adscripcion() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_id');
    }

    public function espacios() {
        return $this->hasMany(Espacio::class, 'edificio_id');
    }
}
