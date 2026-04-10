<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Adscripcion extends Model {
    protected $table = 'adscripciones';
    public $timestamps = false;

    protected $fillable = [
        'clave',
        'descripcion',
        'padre_id',
        'nivel',
        'activo'
    ];

    protected $casts = [
        'nivel' => 'integer',
        'activo' => 'boolean'
    ];

    public function padre() {
        return $this->belongsTo(Adscripcion::class, 'padre_id');
    }

    public function hijas() {
        return $this->hasMany(Adscripcion::class, 'padre_id');
    }
}
