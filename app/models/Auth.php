<?php

namespace app\models;

use flight\Engine;

class Auth {
    protected Engine $app;

    protected $id;
    protected $rol_id;
    protected $nombre;
    protected $apellidos;
    protected $email;
    protected $password_hash;
    protected $puesto;
    protected $telefono;
    protected $activo;
    protected $creado_en;
    protected $actualizado_en;

    public function __construct($app) {
        $this->app = $app;
    }

}