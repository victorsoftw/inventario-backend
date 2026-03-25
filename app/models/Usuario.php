<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model {
    protected $table = 'usuarios';
    
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'rol_id', 'nombre', 'apellidos', 'email', 'password_hash',
        'num_profesor', 'puesto', 'telefono', 'activo'
    ];

    protected $hidden = [
        'password_hash'
    ];

    public function rol() {
        return $this->belongsTo(Rol::class, 'rol_id');
    }
}
