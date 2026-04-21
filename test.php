<?php
require 'vendor/autoload.php';

use app\models\Usuario;
use app\models\Adscripcion;
use app\models\FolioSiia;
use app\models\ProfesorIdentificador;
use Illuminate\Database\Capsule\Manager as Capsule;
use flight\Engine;

$capsule = new Capsule;
$capsule->addConnection([
    'driver' => 'pgsql',
    'host' => '100.75.145.18',
    'database' => 'inventario_utc',
    'username' => 'postgres',
    'password' => 'Cholo8756',
    'port' => '5432'
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

try {
    $usuario = Usuario::find(4);
    if (!$usuario) throw new Exception('No usuario');

    // Mismo bloque que UsuarioController
    $folios_data = [['contexto' => 'carrera', 'folio_siia' => '00000084', 'num_profesor' => 11, 'adscripcion_id' => 1]];
    
    foreach ($folios_data as $identificador) {
        $contexto = $identificador['contexto'];
        $folioRecord = FolioSiia::updateOrCreate(
            ['usuario_id' => $usuario->id, 'contexto' => $contexto],
            ['folio' => $identificador['folio_siia']]
        );
        echo 'Folio ' . $folioRecord->id . ' OK. ';
        
        ProfesorIdentificador::updateOrCreate(
            ['usuario_id' => $usuario->id, 'contexto' => $contexto],
            [
                'num_profesor' => $identificador['num_profesor'],
                'adscripcion_id' => $identificador['adscripcion_id'],
                'folio_siia_id' => $folioRecord->id
            ]
        );
        echo 'ID ' . $identificador['num_profesor'] . ' OK. ';
    }
} catch (\Throwable $e) {
    echo 'TRAPPED ERROR: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
}
