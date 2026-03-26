<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Marca extends Model {
    protected $table = 'marcas';
    public $timestamps = false;
    
    protected $fillable = [
        'nombre', 'descripcion', 'activo'
    ];

    public function modelos() {
        return $this->hasMany(Modelo::class, 'marca_id');
    }
}
