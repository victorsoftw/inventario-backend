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

echo "=== Columnas relevantes de la tabla bienes ===" . PHP_EOL;
$cols = DB::select("
    SELECT column_name, data_type, is_nullable, column_default
    FROM information_schema.columns
    WHERE table_name = 'bienes'
    AND column_name IN ('qr_codigo', 'codigo_barras', 'imagen_ruta', 'imagen_url')
    ORDER BY column_name
");
foreach ($cols as $c) {
    echo "  {$c->column_name} | {$c->data_type} | nullable:{$c->is_nullable}" . PHP_EOL;
}

echo PHP_EOL . "=== Último bien registrado ===" . PHP_EOL;
$ultimo = DB::table('bienes')->orderBy('id', 'desc')->first();
if ($ultimo) {
    echo "  ID: {$ultimo->id}" . PHP_EOL;
    echo "  num_inventario: " . ($ultimo->num_inventario ?? 'NULL') . PHP_EOL;
    echo "  qr_codigo: " . ($ultimo->qr_codigo ?? 'NULL') . PHP_EOL;
    echo "  codigo_barras: " . ($ultimo->codigo_barras ?? 'NULL') . PHP_EOL;
    echo "  imagen_ruta: " . ($ultimo->imagen_ruta ?? 'NULL') . PHP_EOL;
}

echo PHP_EOL . "=== Verificar config de imagen_storage ===" . PHP_EOL;
$config = require 'app/config/config.php';
echo "  modo: " . ($config['imagen_storage']['modo'] ?? 'NO DEFINIDO') . PHP_EOL;
echo "  app.url: " . ($config['app']['url'] ?? 'NO DEFINIDO') . PHP_EOL;
echo "  app.frontend_url: " . ($config['app']['frontend_url'] ?? 'NO DEFINIDO') . PHP_EOL;
