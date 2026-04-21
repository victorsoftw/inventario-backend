<?php
$loginUrl = 'https://609a-189-178-119-50.ngrok-free.app/api/auth/login';
$ch = curl_init($loginUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => 'pherrera@utdelacosta.edu.mx', 'password' => '123']));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$resp = curl_exec($ch);
$loginData = json_decode($resp, true);

if (isset($loginData['token'])) {
    $token = $loginData['token'];
    echo "LOGGED IN\n";
    $putUrl = 'https://609a-189-178-119-50.ngrok-free.app/api/administrador/actualizar/4';
    $ch2 = curl_init($putUrl);
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode([
        'identificadores' => [[
            'contexto' => 'carrera',
            'folio_siia' => '00000084',
            'num_profesor' => 11,
            'adscripcion_id' => 1
        ]]
    ]));
    curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . $token]);
    $putResp = curl_exec($ch2);
    file_put_contents('ngrok_tracy.html', $putResp);
    
    // Extrayendo el error principal de Tracy
    if (preg_match('/<title>(.*?)<\/title>/', $putResp, $m)) echo "TITLE: " . $m[1] . "\n";
    if (preg_match('/<h1[^>]*>(.*?)<\/h1>/', $putResp, $m)) echo "H1: " . strip_tags($m[1]) . "\n";
    // En tracy el lugar donde dice el error exacto y el path normalmente esta en el texto raw
    $text = strip_tags($putResp);
    $text = preg_replace('/\s+/', ' ', $text);
    if (preg_match('/(Fatal error|syntax error|Uncaught|Error:|Exception)[^\{]*/i', $text, $m)) {
        echo "DETALLE: " . substr($m[0], 0, 500) . "\n";
    }
} else {
    echo "NO TOKEN: " . $resp . "\n";
}
