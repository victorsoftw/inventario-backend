<?php
require 'vendor/autoload.php';
// Get a token for id 3
use Firebase\JWT\JWT;
$config = require 'app/config/config.php';
$payload = [
    'iss' => 'inventario_utc',
    'iat' => time(),
    'exp' => time() + (8 * 3600),
    'user_id' => 3,
    'email' => 'pherrera@utdelacosta.edu.mx',
    'rol' => 'secretaria'
];
$token = JWT::encode($payload, $config['jwt_secret'], 'HS256');

// Enviar peticion PUT localmente
$ch = curl_init('http://localhost/inventario-backend/api/administrador/actualizar/4');
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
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
echo curl_exec($ch);
