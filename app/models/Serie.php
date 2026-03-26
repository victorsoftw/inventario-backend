<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Serie extends Model {
    protected $table = 'catalogo_series';
    
    // Desactivamos timestamps automáticos porque la DB maneja fecha_hora_registro por DEFAULT NOW()
    public $timestamps = false;
    
    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'activo'
    ];

    public function familias() {
        return $this->hasMany(Familia::class, 'serie_id');
    }
}
