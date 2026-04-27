<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Serie extends BaseModel {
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
