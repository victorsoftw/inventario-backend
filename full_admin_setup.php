<?php
require 'vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as DB;

$config = require 'app/config/config.php';
$capsule = new DB;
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

echo "Borrando tablas catálogos...\n";
DB::statement("TRUNCATE adscripciones, catalogo_series, catalogo_familias, tipos_bien, catalogo_articulos, marcas, modelos, edificios, espacios CASCADE");

echo "[Paso 1] Insertando Adscripciones...\n";
$lines = file('Catalago_Adscripciones2025.md');
$adscripciones = [];
foreach ($lines as $line) {
    if (preg_match('/\|\s*(\d{8})\s*\|\s*(.*?)\s*\|/', $line, $m)) {
        $adscripciones[] = ['clave' => $m[1], 'descripcion' => trim($m[2])];
    }
}
$parentStack = [0 => null];
foreach ($adscripciones as $ads) {
    $c = $ads['clave'];
    // Calcular nivel (muy simplificado, contando 0's al final)
    $zeros = substr_count(substr($c, -6), '0'); 
    // 73000000 = 6 zeros (nivel 1)
    // 73100000 = 5 zeros (nivel 2)
    // 73110000 = 4 zeros (nivel 3)
    // 73111000 = 3 zeros (nivel 4)
    // 73111100 = 2 zeros (nivel 5)
    $nivel = 7 - $zeros; 
    if ($nivel > 4) $nivel = 4;
    
    $adscripcion_padre_id = $parentStack[$nivel - 1] ?? null;
    
    $id = DB::table('adscripciones')->insertGetId([
        'clave' => $c,
        'descripcion' => $ads['descripcion'],
        'nivel' => $nivel,
        'adscripcion_padre_id' => $adscripcion_padre_id
    ]);
    $parentStack[$nivel] = $id;
}

echo "[Paso 4] Insertando Tipos de bien...\n";
$tipoFisico = DB::table('tipos_bien')->insertGetId(['nombre' => 'Físico', 'descripcion' => 'Bienes tangibles']);
$tipoElec = DB::table('tipos_bien')->insertGetId(['nombre' => 'Electrónico', 'descripcion' => 'Bienes que requieren energía']);

echo "[Paso 2, 3, 5] Insertando Series, Familias y Artículos...\n";
$artLines = file('Clasificador_de_Articulos.md');
$currentSerie = null;
$currentFamilia = null;
$countArt = 0;

foreach ($artLines as $line) {
    $line = mb_convert_encoding($line, 'UTF-8', 'Windows-1252'); // Decode first considering it might be CP1252
    $line = iconv("UTF-8", "UTF-8//IGNORE", $line);
    // Remover nulls y bytes control raros
    $line = preg_replace('/[\x00-\x1F\x7F]/', '', $line);
    $line = trim($line);
    
    // ## Tipo de Bien 02 — Equipo de Transporte
    if (preg_match('/^##.*?(\d{2})\s*[—\-]\s*(.*)$/', $line, $m)) {
        $codigo = $m[1];
        $nombre = mb_substr(trim($m[2]), 0, 150);
        $currentSerie = DB::table('catalogo_series')->insertGetId(['codigo' => $codigo, 'nombre' => $nombre]);
    }
    // ### Familia 02: Equipo de Transporte
    else if (preg_match('/^### Familia\s*(\d{2})[:\s]+(.*)$/', $line, $m)) {
        if (!$currentSerie) continue;
        $codigo = $m[1];
        $nombre = mb_substr(trim($m[2]), 0, 150);
        $currentFamilia = DB::table('catalogo_familias')->insertGetId(['codigo' => $codigo, 'nombre' => $nombre, 'serie_id' => $currentSerie]);
    }
    // | 0001 | AMBULANCIA |
    else if (preg_match('/^\|\s*(\d{4})\s*\|\s*(.*?)\s*\|$/', $line, $m)) {
        if (!$currentFamilia) continue;
        $clave = $m[1];
        $nombre = mb_substr(trim($m[2]), 0, 150);
        DB::table('catalogo_articulos')->insert([
            'clave' => $clave,
            'nombre' => $nombre,
            'familia_id' => $currentFamilia,
            'tipo_bien_id' => (stripos($nombre, 'COMPUT') !== false || stripos($nombre, 'LED') !== false) ? $tipoElec : $tipoFisico
        ]);
        $countArt++;
    }
}
echo " -> " . $countArt . " artículos insertados.\n";

echo "[Paso 6, 7] Insertando Marcas y Modelos...\n";
$dell = DB::table('marcas')->insertGetId(['nombre' => 'Dell']);
$hp = DB::table('marcas')->insertGetId(['nombre' => 'HP']);
$epson = DB::table('marcas')->insertGetId(['nombre' => 'Epson']);

DB::table('modelos')->insert(['nombre' => 'Inspiron 15', 'marca_id' => $dell]);
DB::table('modelos')->insert(['nombre' => 'Pavilion x360', 'marca_id' => $hp]);
DB::table('modelos')->insert(['nombre' => 'EcoTank L3150', 'marca_id' => $epson]);

echo "[Paso 8, 9] Insertando Edificios y Espacios...\n";
$adscripcionTIC = DB::table('adscripciones')->where('descripcion', 'LIKE', '%TECNOLOGÍAS DE LA INFORMACIÓN%')->first();
$ed3 = DB::table('edificios')->insertGetId([
    'nombre' => 'Edificio III',
    'clave' => 'ED-III',
    'adscripcion_id' => $adscripcionTIC ? $adscripcionTIC->id : null
]);

DB::table('espacios')->insert([
    ['edificio_id' => $ed3, 'clave' => 'AULA-1', 'nombre' => 'AULA 1', 'tipo' => 'aula', 'capacidad' => 30],
    ['edificio_id' => $ed3, 'clave' => 'CUB-GEO', 'nombre' => 'ED. III CUB. MTRO GEOVANNI', 'tipo' => 'cubiculo', 'capacidad' => 1],
    ['edificio_id' => $ed3, 'clave' => 'STORE', 'nombre' => 'ED. III STORE', 'tipo' => 'bodega', 'capacidad' => 50]
]);

echo "[Paso 10] Omitiendo insert de usuarios base ya que están en seed_2025.sql y se asume existen. \n";
echo "Geovanni (id=4) debe estar ahí listo.\n";
echo "Script Administrador Setup Completado.\n";
