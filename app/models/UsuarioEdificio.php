<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class UsuarioEdificio extends BaseModel {
    protected $table = 'usuarios_edificios';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'edificio_id',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];
}
