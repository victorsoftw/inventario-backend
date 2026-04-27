<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Modelo extends BaseModel {
    protected $table = 'modelos';
    public $timestamps = false;
    
    protected $fillable = [
        'marca_id', 'nombre', 'descripcion', 'activo'
    ];

    public function marca() {
        return $this->belongsTo(Marca::class, 'marca_id');
    }
}
