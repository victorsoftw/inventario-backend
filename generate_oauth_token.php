<?php
/**
 * generate_oauth_token.php
 * Genera un nuevo oauth_token.json para Google Drive.
 *
 * Uso: php generate_oauth_token.php
 *
 * NOTA: El redirect_uri OOB fue eliminado por Google en 2022.
 *       Usamos http://localhost:8080
 *
 * PRE-REQUISITO EN GOOGLE CLOUD CONSOLE:
 *   Credenciales > tu OAuth 2.0 Client > "URIs de redireccionamiento autorizados"
 *   Agrega: http://localhost:8080
 */

$credPath    = __DIR__ . '/app/config/oauth2_credentials.json';
$tokenPath   = __DIR__ . '/app/config/oauth_token.json';
$redirectUri = 'http://localhost:8080';

// ── 1. Verificar credenciales ──────────────────────────────────────────────
if (!file_exists($credPath)) {
    echo "ERROR: No se encontro app/config/oauth2_credentials.json" . PHP_EOL;
    exit(1);
}

$cred = json_decode(file_get_contents($credPath), true);
$web  = $cred['web'] ?? $cred['installed'] ?? null;

if (!$web || empty($web['client_id']) || empty($web['client_secret'])) {
    echo "ERROR: oauth2_credentials.json no tiene client_id o client_secret." . PHP_EOL;
    exit(1);
}

$clientId     = $web['client_id'];
$clientSecret = $web['client_secret'];

// ── 2. Generar URL de autorización ─────────────────────────────────────────
$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id'     => $clientId,
    'redirect_uri'  => $redirectUri,
    'response_type' => 'code',
    'scope'         => 'https://www.googleapis.com/auth/drive.file',
    'access_type'   => 'offline',
    'prompt'        => 'consent',
]);

echo PHP_EOL;
echo "============================================================" . PHP_EOL;
echo "   GENERADOR DE TOKEN OAUTH2 - GOOGLE DRIVE" . PHP_EOL;
echo "============================================================" . PHP_EOL;
echo PHP_EOL;
echo "PASO 0 - PRIMERO: Ve a Google Cloud Console y agrega este" . PHP_EOL;
echo "URI en tu OAuth 2.0 Client (si aun no lo tienes):" . PHP_EOL;
echo "  http://localhost:8080" . PHP_EOL;
echo PHP_EOL;
echo "Paso 1: Abre esta URL en tu navegador:" . PHP_EOL;
echo PHP_EOL;
echo "  " . $authUrl . PHP_EOL;
echo PHP_EOL;
echo "Paso 2: Inicia sesion con la cuenta Google que tiene acceso a Drive." . PHP_EOL;
echo "Paso 3: Acepta los permisos." . PHP_EOL;
echo "Paso 4: El navegador te redirigira a http://localhost:8080 (puede dar error" . PHP_EOL;
echo "        de 'no se puede acceder al sitio') -- ESO ES NORMAL." . PHP_EOL;
echo "        Copia TODO el contenido de la barra de URL y pegalo aqui:" . PHP_EOL;
echo PHP_EOL;
echo "URL o codigo: ";

// ── 3. Leer el código ─────────────────────────────────────────────────────
$input = trim(fgets(STDIN));

// Extraer 'code' si pegaron la URL completa
$authCode = $input;
if (strpos($input, 'code=') !== false) {
    $query = parse_url($input, PHP_URL_QUERY) ?: $input;
    parse_str($query, $params);
    $authCode = $params['code'] ?? $input;
}
$authCode = urldecode(trim($authCode));

if (empty($authCode)) {
    echo PHP_EOL . "ERROR: No ingresaste ningun codigo." . PHP_EOL;
    exit(1);
}

// ── 4. Intercambiar código por tokens ──────────────────────────────────────
echo PHP_EOL . "Intercambiando codigo por tokens con Google..." . PHP_EOL;

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $authCode,
        'client_id'     => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri'  => $redirectUri,
        'grant_type'    => 'authorization_code',
    ]),
]);
$raw     = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    echo "ERROR de red: " . $curlErr . PHP_EOL;
    exit(1);
}

$token = json_decode($raw, true);

if (isset($token['error'])) {
    echo "ERROR de Google: " . ($token['error_description'] ?? $token['error']) . PHP_EOL;
    echo "Verifica que el codigo sea correcto y no haya expirado (~10 min de vida)." . PHP_EOL;
    exit(1);
}

if (empty($token['refresh_token'])) {
    echo "ADVERTENCIA: Google no devolvio refresh_token." . PHP_EOL;
    echo "Revoca el acceso en https://myaccount.google.com/permissions e intenta de nuevo." . PHP_EOL;
    exit(1);
}

// ── 5. Guardar token ───────────────────────────────────────────────────────
$token['created'] = time();
file_put_contents($tokenPath, json_encode($token, JSON_PRETTY_PRINT));

echo PHP_EOL;
echo "============================================================" . PHP_EOL;
echo "  Token generado y guardado exitosamente!" . PHP_EOL;
echo "============================================================" . PHP_EOL;
echo "  Archivo: app/config/oauth_token.json" . PHP_EOL;
echo "  Expira:  " . date('Y-m-d H:i:s', time() + ($token['expires_in'] ?? 3600)) . " (se renueva solo)" . PHP_EOL;
echo PHP_EOL;
echo "Ahora puedes registrar bienes y las imagenes se subiran a Drive." . PHP_EOL;
echo PHP_EOL;
