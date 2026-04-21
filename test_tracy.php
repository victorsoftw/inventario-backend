<?php
require 'vendor/autoload.php';
use Firebase\JWT\JWT;
$config = require 'app/config/config.php';
$payload = [
    'iss' => 'inventario_utc', 'iat' => time(), 'exp' => time() + (8 * 3600),
    'user_id' => 7, 'email' => 'pherrera@utdelacosta.edu.mx', 'rol' => 'secretaria'
];
$token = JWT::encode($payload, $config['jwt_secret'], 'HS256');

$ch = curl_init('http://localhost/inventario-backend/public/index.php/api/administrador/actualizar/4');
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'identificadores' => [[
        'contexto' => 'carrera', 'folio_siia' => '00000084', 'num_profesor' => 11, 'adscripcion_id' => 1
    ]]
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json'
]);
$output = curl_exec($ch);
if (preg_match('/<title>(.*?)<\/title>/is', $output, $matches)) echo 'TITLE: ' . $matches[1] . "\n";
if (preg_match('/<main>(.*?)<\/main>/is', $output, $matches)) echo 'MAIN (limited): ' . substr(strip_tags($matches[1]), 0, 500) . "\n";
if (preg_match('/<h2>(.*?)<\/h2>/is', $output, $matches)) echo 'H2: ' . strip_tags($matches[1]) . "\n";

file_put_contents('tracy_output.html', $output);
echo 'Saved to tracy_output.html';
