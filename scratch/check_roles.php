<?php
require 'vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule;
$capsule->addConnection([
    'driver'    => 'pgsql',
    'host'      => '100.75.145.18',
    'port'      => '5432',
    'database'  => 'inventario_utc',
    'username'  => 'postgres',
    'password'  => 'Cholo8756',
    'charset'   => 'utf8',
    'prefix'    => '',
    'schema'    => 'public',
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

$roles = Capsule::table('roles')->get();
foreach ($roles as $rol) {
    echo "ID: {$rol->id}, Nombre: '{$rol->nombre}'\n";
}
