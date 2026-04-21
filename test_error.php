<?php
require 'vendor/autoload.php';
// Simular la misma accion usando los modelos para atrapar el error por terminal
use app\models\Usuario;
use app\models\FolioSiia;
use app\models\ProfesorIdentificador;
use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule;
$capsule->addConnection([
    'driver' => 'pgsql', 'host' => '100.75.145.18', 'database' => 'inventario_utc', 'username' => 'postgres', 'password' => 'Cholo8756'
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

try {
    $usuario = Usuario::find(4);
    $folioRecord = FolioSiia::updateOrCreate(
        ['usuario_id' => $usuario->id, 'contexto' => 'carrera'],
        ['folio' => '00000084']
    );
    echo "Folio creado: " . $folioRecord->id . "\n";
    
    ProfesorIdentificador::updateOrCreate(
        ['usuario_id' => $usuario->id, 'contexto' => 'carrera'],
        [
            'num_profesor' => 11,
            'adscripcion_id' => 1,
            'folio_siia_id' => $folioRecord->id
        ]
    );
    echo "Identificador creado.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
