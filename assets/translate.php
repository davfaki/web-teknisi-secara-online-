<?php
// Simple proxy to LibreTranslate to avoid CORS and expose a same-origin endpoint.
// Usage: POST JSON body { q: [...], source: 'auto', target: 'en', format: 'text' }

header('Content-Type: application/json; charset=utf-8');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = file_get_contents('php://input');
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Empty request body']);
    exit;
}

$remote = 'https://libretranslate.com/translate';
// Optional: set your LibreTranslate API key here to avoid public limits.
// You can also pass {"api_key":"YOUR_KEY"} in the POST body from the client.
$API_KEY = '';
// Optional Google Translate (v2) support: set to true and provide $GOOGLE_API_KEY
$USE_GOOGLE = false;
$GOOGLE_API_KEY = '';

// If client did not provide api_key and $API_KEY is set, inject it
$data = json_decode($input, true);
if (is_array($data) && empty($data['api_key']) && !empty($API_KEY)) {
    $data['api_key'] = $API_KEY;
    $input = json_encode($data);
}

// Determine provider preference from client request body
$body = json_decode($input, true);
$provider = isset($body['provider']) ? $body['provider'] : 'libre';

if (($provider === 'google' || $USE_GOOGLE) && (!empty($body['api_key']) || !empty($GOOGLE_API_KEY))) {
    // Proxy to Google Translate v2
    $key = !empty($body['api_key']) ? $body['api_key'] : $GOOGLE_API_KEY;
    // build form data: q (multiple), target, format
    $params = [];
    if (isset($body['q']) && is_array($body['q'])) {
        foreach ($body['q'] as $q) $params[] = 'q=' . urlencode($q);
    }
    $params[] = 'target=' . urlencode($body['target'] ?? 'en');
    if (!empty($body['format'])) $params[] = 'format=' . urlencode($body['format']);
    $params[] = 'key=' . urlencode($key);
    $post = implode('&', $params);

    $ch = curl_init('https://translation.googleapis.com/language/translate/v2');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false) {
        http_response_code(502);
        echo json_encode(['error' => 'Proxy error', 'detail' => $err]);
        exit;
    }
    // Google returns {data: {translations: [...] }} - normalize to an array of translatedText strings for client compatibility
    $g = json_decode($resp, true);
    if (isset($g['error'])) {
        if ($status >= 400) http_response_code($status);
        echo json_encode($g);
        exit;
    }
    $translations = [];
    if (isset($g['data']['translations']) && is_array($g['data']['translations'])) {
        foreach ($g['data']['translations'] as $t) $translations[] = isset($t['translatedText']) ? $t['translatedText'] : '';
    }
    echo json_encode($translations);
    exit;

} else {
    // Default: LibreTranslate
    $ch = curl_init($remote);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $input);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false) {
        http_response_code(502);
        echo json_encode(['error' => 'Proxy error', 'detail' => $err]);
        exit;
    }

    if ($status >= 400) http_response_code($status);

    // pass through response
    echo $resp;
}

?>
