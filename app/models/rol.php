<?php

namespace app\models;

use flight\Engine;
use Illuminate\Database\Eloquent\Model;

class rol extends Model {
    protected Engine $app;

    protected $table = 'rol';

    protected $fillable =[
        'id',
        'nombre',
        'descripcion',
        'activo',
        'creado_en',
        'actualizado_en'
    ];

    public function __construct($app) {
        $this->app = $app;
    }
    
}