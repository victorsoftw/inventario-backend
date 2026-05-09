<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;
use app\models\FolioSiia;
use app\models\ProfesorIdentificador;

class Usuario extends BaseModel {
    protected $table = 'usuarios';
    public $timestamps = false;

    protected $fillable = [
        'rol_id',
        'nombre',
        'apellidos',
        'email',
        'password_hash',
        'puesto',
        'telefono',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    protected $hidden = [
        'password_hash'
    ];

    public function rol() {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function foliosSiia() {
        return $this->hasMany(FolioSiia::class, 'usuario_id');
    }

    public function identificadores() {
        return $this->hasMany(ProfesorIdentificador::class, 'usuario_id');
    }

    public function edificios() {
        return $this->belongsToMany(Edificio::class, 'usuarios_edificios', 'usuario_id', 'edificio_id')
                    ->wherePivot('activo', true);
    }
}
