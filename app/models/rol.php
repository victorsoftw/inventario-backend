<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model {
    protected $table = 'roles';
    
    // Solo existe fecha_hora_registro en la BD, deshabilitamos timestamps
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'descripcion', 'permisos'
    ];

    protected $casts = [
        'permisos' => 'array'
    ];

    public function usuarios() {
        return $this->hasMany(Usuario::class, 'rol_id');
    }
}