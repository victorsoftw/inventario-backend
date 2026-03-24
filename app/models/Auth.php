<?php

namespace app\models;

use flight\Engine;

class Auth {
    protected Engine $app;

    public function __construct($app) {
        $this->app = $app;
    }

}