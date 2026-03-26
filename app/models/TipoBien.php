<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class TipoBien extends Model {
    protected $table = 'tipos_bien';
    public $timestamps = false;
    
    protected $fillable = [
        'nombre', 'descripcion', 'activo'
    ];
}
