<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Marca extends BaseModel {
    protected $table = 'marcas';
    public $timestamps = false;
    
    protected $fillable = [
        'nombre', 'descripcion', 'activo'
    ];

    public function modelos() {
        return $this->hasMany(Modelo::class, 'marca_id');
    }
}
