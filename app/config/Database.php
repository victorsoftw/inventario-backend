<?php 

use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule;

// Usamos el arreglo $config que se cargó previamente en bootstrap.php
$capsule->addConnection([
    'driver'    => 'pgsql',
    'host'      => $config['database']['host'] ?? '100.75.145.18',
    'port'      => $config['database']['port'] ?? '5432',
    'database'  => $config['database']['dbname'] ?? 'inventario_utc',
    'username'  => $config['database']['user'] ?? 'postgres',
    'password'  => $config['database']['password'] ?? 'Cholo8756',
    'charset'   => 'utf8',
    'prefix'    => '',
    'schema'    => 'public',
]);

// Make this Capsule instance available globally via static methods... (optional)
$capsule->setAsGlobal();

// Setup the Eloquent ORM... (optional; unless you've used setEventDispatcher())
$capsule->bootEloquent();