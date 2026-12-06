<?php
// Bridges a Supabase bearer token into a short-lived PHP session cookie.
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'session.php';

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function respondToAuthSession($status, $body = null) {
    http_response_code($status);
    if ($body !== null) {
        echo json_encode($body);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    destroySmokeGuardSession();
    respondToAuthSession(204);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, DELETE');
    respondToAuthSession(405, ['error' => 'Method not allowed.']);
}

$authorization = '';
// Headers can arrive through several PHP/server variants, so check each supported location.
if (function_exists('getallheaders')) {
    foreach (getallheaders() as $name => $value) {
        if (strtolower($name) === 'authorization') {
            $authorization = trim((string) $value);
            break;
        }
    }
}
if ($authorization === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $authorization = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
}
if ($authorization === '' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $authorization = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
}

if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
    respondToAuthSession(401, ['error' => 'A valid sign-in token is required.']);
}

$config = loadSmokeGuardSupabaseConfig();
if ($config === null) {
    respondToAuthSession(503, ['error' => 'Supabase is not configured on the server.']);
}
if (!function_exists('curl_init')) {
    respondToAuthSession(500, ['error' => 'PHP cURL is required to verify sign-in.']);
}

$curl = curl_init(rtrim($config['url'], '/') . '/auth/v1/user');
// Supabase validates the bearer token and returns the authenticated user.
curl_setopt_array($curl, [
    CURLOPT_HTTPHEADER => [
        'apikey: ' . $config['publishableKey'],
        'Authorization: Bearer ' . $matches[1],
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$userResponse = curl_exec($curl);
$httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);
$curlError = curl_error($curl);
curl_close($curl);

if ($userResponse === false || $curlError !== '') {
    respondToAuthSession(502, ['error' => 'Could not verify sign-in with Supabase.']);
}

$user = json_decode($userResponse, true);
if ($httpStatus !== 200 || !is_array($user) || empty($user['id'])) {
    respondToAuthSession(401, ['error' => 'Your sign-in is invalid or expired. Please sign in again.']);
}

startSmokeGuardSession();
session_regenerate_id(true);
// Store only the verified user identity and activity timestamp in the PHP session.
$_SESSION['user_id'] = (string) $user['id'];
$_SESSION['last_activity'] = time();

respondToAuthSession(200, ['success' => true]);
