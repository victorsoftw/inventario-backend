<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Edificio extends Model {
    protected $table = 'edificios';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'clave',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function espacios() {
        return $this->hasMany(Espacio::class, 'edificio_id');
    }
}
