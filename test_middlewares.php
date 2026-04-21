<?php
require 'vendor/autoload.php';

use flight\Engine;
$app = new Engine();

class AdminReq {
    public function before() { echo "Admin RUNS\n"; }
}

$app->router()->group('/admin', function($router) {
    $router->get('/test', function() { echo "ENDPOINT RUNS\n"; });
}, ['FakeClassThatDoesNotExist::class', AdminReq::class]);

$app->request()->url = '/admin/test';
$app->request()->method = 'GET';
$app->start();
