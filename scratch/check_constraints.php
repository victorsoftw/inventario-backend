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

// Ver el CHECK constraint en la tabla prestamos
$result = DB::select("
    SELECT conname, pg_get_constraintdef(oid) as definition
    FROM pg_constraint
    WHERE conrelid = 'prestamos'::regclass
    AND contype = 'c'
");
echo "=== CHECK Constraints en tabla 'prestamos' ===" . PHP_EOL;
foreach ($result as $r) {
    echo "  {$r->conname}: {$r->definition}" . PHP_EOL;
}
