<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Familia extends Model {
    protected $table = 'catalogo_familias';
    public $timestamps = false;
    
    protected $fillable = [
        'serie_id', 'codigo', 'nombre', 'activo'
    ];

    public function serie() {
        return $this->belongsTo(Serie::class, 'serie_id');
    }

    public function articulos() {
        return $this->hasMany(Articulo::class, 'familia_id');
    }
}
