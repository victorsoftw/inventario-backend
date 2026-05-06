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

echo "=== FOLIOS SIIA para usuario_id=20 ===" . PHP_EOL;
$folios = DB::table('folios_siia')->where('usuario_id', 20)->get();
foreach ($folios as $f) {
    echo "  ID:{$f->id} | folio:" . ($f->folio ?? 'NULL') . " | contexto:" . ($f->contexto ?? 'NULL') . " | activo:" . ($f->activo ? 'true' : 'false') . PHP_EOL;
}

echo PHP_EOL . "=== IDENTIFICADORES para usuario_id=20 ===" . PHP_EOL;
$ids = DB::table('profesor_identificadores')->where('usuario_id', 20)->get();
foreach ($ids as $i) {
    echo "  ID:{$i->id} | folio_siia_id:" . ($i->folio_siia_id ?? 'NULL') . " | num_prof:" . ($i->num_profesor ?? 'NULL') . PHP_EOL;
}

echo PHP_EOL . "=== TODOS LOS FOLIOS (muestra general) ===" . PHP_EOL;
$todos = DB::table('folios_siia')->limit(10)->get();
foreach ($todos as $f) {
    echo "  ID:{$f->id} | usuario_id:{$f->usuario_id} | folio:" . ($f->folio ?? 'NULL') . PHP_EOL;
}
