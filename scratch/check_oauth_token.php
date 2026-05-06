<?php
$tokenPath = __DIR__ . '/../app/config/oauth_token.json';
$credPath  = __DIR__ . '/../app/config/oauth2_credentials.json';

if (!file_exists($tokenPath)) {
    echo "ERROR: NO EXISTE oauth_token.json en app/config/" . PHP_EOL;
    exit(1);
}
if (!file_exists($credPath)) {
    echo "ERROR: NO EXISTE oauth2_credentials.json en app/config/" . PHP_EOL;
    exit(1);
}

$token = json_decode(file_get_contents($tokenPath), true);
$exp     = $token['expires_in'] ?? 3600;
$created = $token['created'] ?? 0;
$expiresAt = $created + $exp;

echo "=== Estado del OAuth Token ===" . PHP_EOL;
echo "  Creado:         " . date('Y-m-d H:i:s', $created) . PHP_EOL;
echo "  Expira:         " . date('Y-m-d H:i:s', $expiresAt) . PHP_EOL;
echo "  Ahora:          " . date('Y-m-d H:i:s') . PHP_EOL;
echo "  EXPIRADO:       " . (time() > $expiresAt ? 'SI ❌' : 'NO ✅') . PHP_EOL;
echo "  refresh_token:  " . (isset($token['refresh_token']) ? 'Presente ✅' : 'AUSENTE ❌') . PHP_EOL;

if (isset($token['refresh_token'])) {
    // Intentar renovar el token con cURL directamente
    $cred = json_decode(file_get_contents($credPath), true);
    $web  = $cred['web'] ?? $cred['installed'] ?? [];

    echo PHP_EOL . "=== Intentando renovar token con refresh_token... ===" . PHP_EOL;
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type'    => 'refresh_token',
            'refresh_token' => $token['refresh_token'],
            'client_id'     => $web['client_id'],
            'client_secret' => $web['client_secret'],
        ]),
    ]);
    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo "  cURL error: " . $curlError . PHP_EOL;
    } else {
        $newToken = json_decode($raw, true) ?? [];
        if (isset($newToken['error'])) {
            echo "  ERROR al renovar: " . ($newToken['error_description'] ?? $newToken['error']) . PHP_EOL;
            echo "  Necesitas regenerar el token manualmente ejecutando: php generate_oauth_token.php" . PHP_EOL;
        } else {
            // Guardar el nuevo token
            $newToken['refresh_token'] = $token['refresh_token'];
            $newToken['created'] = time();
            file_put_contents($tokenPath, json_encode($newToken));
            echo "  Token renovado exitosamente ✅" . PHP_EOL;
            echo "  Nuevo access_token expira: " . date('Y-m-d H:i:s', time() + ($newToken['expires_in'] ?? 3600)) . PHP_EOL;
        }
    }
}
