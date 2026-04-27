<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class TipoBien extends BaseModel {
    protected $table = 'tipos_bien';
    public $timestamps = false;
    
    protected $fillable = [
        'nombre', 'descripcion', 'activo'
    ];
}
