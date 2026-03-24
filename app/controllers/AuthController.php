<?php 

namespace app\controllers;

use flight\Engine;
use app\models\Auth;

class ApiExampleController{
    protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

    public function login() {
        
    }
    
}