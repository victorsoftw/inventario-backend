<?php

namespace app\models;

use flight\Engine;

class rol {
    protected Engine $app;

    protected $id;
    protected $nombre;
    protected $descripcion;
    protected $permisos;

    public function __construct($app) {
        $this->app = $app;
    }
    
}