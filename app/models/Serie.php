<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Serie extends Model {
    // v4.0: tabla renombrada de catalogo_series → series
    protected $table = 'catalogo_series';
    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'activo'
    ];

    public function familias() {
        return $this->hasMany(Familia::class, 'serie_id');
    }
}
