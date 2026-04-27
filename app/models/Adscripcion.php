<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Adscripcion extends BaseModel {
    protected $table = 'adscripciones';
    public $timestamps = false;

    protected $fillable = [
        'clave',
        'descripcion',
        'adscripcion_padre_id',
        'nivel',
        'es_hoja',
        'activo'
    ];

    protected $casts = [
        'nivel' => 'integer',
        'activo' => 'boolean'
    ];

    public function padre() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_padre_id');
    }

    public function hijas() {
        return $this->hasMany(Adscripcion::class, 'adscripcion_padre_id');
    }
}
