<?php
require 'vendor/autoload.php';
use Illuminate\Database\Capsule\Manager as DB;

$c = new DB;
$c->addConnection([
    'driver'   => 'pgsql',
    'host'     => '100.75.145.18',
    'port'     => '5432',
    'database' => 'inventario_utc',
    'username' => 'postgres',
    'password' => 'Cholo8756',
    'charset'  => 'utf8',
    'prefix'   => '',
    'schema'   => 'public',
]);
$c->setAsGlobal();
$c->bootEloquent();

echo "Actualizando folios de Roberto Torres (ID 20)..." . PHP_EOL;

$updated1 = DB::table('folios_siia')
    ->where('usuario_id', 20)
    ->where('contexto', 'edificio')
    ->update(['folio' => 'UTC-2025-020']);

$updated2 = DB::table('folios_siia')
    ->where('usuario_id', 20)
    ->where('contexto', 'carrera')
    ->update(['folio' => 'UTC-CARR-020']);

echo "Filas actualizadas (edificio): " . ($updated1 ? 'Si' : 'No') . PHP_EOL;
echo "Filas actualizadas (carrera): " . ($updated2 ? 'Si' : 'No') . PHP_EOL;
echo "Listo." . PHP_EOL;
