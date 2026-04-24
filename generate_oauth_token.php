<?php
/**
 * Genera el URL de autorización OAuth2 para obtener un refresh_token
 * que le permita al backend subir archivos como el usuario real (no como SA).
 *
 * Ejecutar UNA SOLA VEZ: php generate_oauth_token.php
 * Pegar el código de autorización y obtener el refresh_token.
 */
require 'vendor/autoload.php';

// Cargar credenciales OAuth2 — necesitas un archivo OAuth2 (no SA)
// Ve a Google Cloud Console → Credentials → Create OAuth 2.0 Client ID → Desktop App
$oauthCredPath = __DIR__ . '/app/config/oauth2_credentials.json';

if (!file_exists($oauthCredPath)) {
    echo "❌ Falta el archivo oauth2_credentials.json\n\n";
    echo "Pasos para crearlo:\n";
    echo "1. Ve a https://console.cloud.google.com/apis/credentials?project=665027579987\n";
    echo "2. Click '+ CREATE CREDENTIALS' → 'OAuth client ID'\n";
    echo "3. Application type: 'Desktop app'\n";
    echo "4. Name: 'Inventario Backend'\n";
    echo "5. Descarga el JSON y guárdalo como: app/config/oauth2_credentials.json\n";
    exit(1);
}

$client = new \Google\Client();
$client->setAuthConfig($oauthCredPath);
$client->addScope(\Google\Service\Drive::DRIVE_FILE);
$client->setAccessType('offline');
$client->setPrompt('consent');
$client->setRedirectUri('http://localhost');

if (!isset($argv[1])) {
    // PASO 1: Mostrar URL de autorización
    $authUrl = $client->createAuthUrl();
    echo "=== PASO 1: Autorizar la aplicación ===\n";
    echo "1. Abre esta URL en Chrome con bautistavictorsaul@gmail.com:\n\n";
    echo $authUrl . "\n\n";
    echo "2. Autoriza la app → el navegador intentará abrir http://localhost y dará error.\n";
    echo "3. COPIA EL PARÁMETRO 'code' DE LA URL DE LA BARRA DEL NAVEGADOR.\n";
    echo "   Ejemplo: http://localhost/?code=4/0AbCD...&scope=...\n";
    echo "            ^^^^^^^^^^^^^^^^^^^^^^^^^^^^\n";
    echo "4. Ejecuta: php generate_oauth_token.php 4/0AbCD...\n";
} else {
    // PASO 2: Intercambiar el código por el token
    $code = $argv[1];
    try {
        $token = $client->fetchAccessTokenWithAuthCode($code);
        if (isset($token['error'])) {
            echo "❌ Error: " . $token['error_description'] . "\n";
            exit(1);
        }
        echo "✅ Token obtenido!\n\n";
        echo "Agrega esto a config.php → google_drive:\n\n";
        echo "'oauth_refresh_token' => '" . $token['refresh_token'] . "',\n";
        echo "'oauth_client_id'     => '" . $client->getClientId() . "',\n";
        echo "'oauth_client_secret' => '" . $client->getClientSecret() . "',\n";
        
        // Guardar token completo
        file_put_contents(__DIR__ . '/app/config/oauth_token.json', json_encode($token, JSON_PRETTY_PRINT));
        echo "\nToken completo guardado en: app/config/oauth_token.json\n";
    } catch (\Exception $e) {
        echo "❌ " . $e->getMessage() . "\n";
    }
}
