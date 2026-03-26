<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Modelo extends Model {
    protected $table = 'modelos';
    public $timestamps = false;
    
    protected $fillable = [
        'marca_id', 'nombre', 'descripcion', 'activo'
    ];

    public function marca() {
        return $this->belongsTo(Marca::class, 'marca_id');
    }
}
