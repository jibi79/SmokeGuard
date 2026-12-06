
<?php
// Authenticated notification endpoint: validates a user, loads selected contacts, and sends email.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function loadNotificationEnv() {
    $config = [
        'SUPABASE_URL' => getenv('SUPABASE_URL') ?: '',
        'SUPABASE_PUBLISHABLE_KEY' => getenv('SUPABASE_PUBLISHABLE_KEY') ?: (getenv('SUPABASE_ANON_KEY') ?: ''),
        'SMOKE_ALERT_SCRIPT_URL' => getenv('SMOKE_ALERT_SCRIPT_URL') ?: '',
        'SMOKE_ALERT_SCRIPT_TOKEN' => getenv('SMOKE_ALERT_SCRIPT_TOKEN') ?: '',
    ];

    $envPath = __DIR__ . DIRECTORY_SEPARATOR . '.env';
    if (is_file($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                if (preg_match('/^\s*(SUPABASE_URL|SUPABASE_PUBLISHABLE_KEY|SUPABASE_ANON_KEY|SMOKE_ALERT_SCRIPT_URL|SMOKE_ALERT_SCRIPT_TOKEN)\s*=\s*(.*?)\s*$/', $line, $matches)) {
                    $value = trim($matches[2]);
                    if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[strlen($value) - 1] === $value[0]) {
                        $value = substr($value, 1, -1);
                    }

                    $key = $matches[1] === 'SUPABASE_ANON_KEY'
                        ? 'SUPABASE_PUBLISHABLE_KEY'
                        : $matches[1];
                    if ($config[$key] === '') {
                        $config[$key] = $value;
                    }
                }
            }
        }
    }

    return $config;
}

function getRequestHeader($name) {
    $normalizedName = strtolower(str_replace('_', '-', $name));

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $headerName => $headerValue) {
            if (strtolower(str_replace('_', '-', $headerName)) === $normalizedName) {
                return trim((string) $headerValue);
            }
        }
    }

    $serverName = 'HTTP_' . strtoupper(str_replace('-', '_', $normalizedName));
    if (isset($_SERVER[$serverName])) {
        return trim((string) $_SERVER[$serverName]);
    }

    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    return '';
}

function sendSmokeNotification($recipientEmail, $subject = 'SMOKEGUARD ALERT: Smoke Detected!', $body = '') {
    // Isolate the external email relay call and convert provider responses to local results.
    $config = loadNotificationEnv();
    $scriptURL = $config['SMOKE_ALERT_SCRIPT_URL'];
    $secretToken = $config['SMOKE_ALERT_SCRIPT_TOKEN'];

    if ($scriptURL === '' || $secretToken === '') {
        return ['success' => false, 'error' => 'The email service is not configured.'];
    }

    $data = [
        'email' => $recipientEmail,
        'subject' => $subject,
        'body' => $body,
        'token' => $secretToken,
    ];

    $ch = curl_init($scriptURL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError !== '') {
        return ['success' => false, 'error' => $curlError];
    }

    $result = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300 &&
        (isset($result['status']) && strtolower($result['status']) === 'success')) {
        return ['success' => true];
    }

    return [
        'success' => false,
        'error' => isset($result['error']) ? (string) $result['error'] : 'The email service returned an unsuccessful response.',
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

$authorization = getRequestHeader('Authorization');
if (!preg_match('/^Bearer\s+\S+$/i', $authorization)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sign in is required.']);
    exit;
}

$request = json_decode(file_get_contents('php://input'), true);
if (!is_array($request)) {
    $request = [];
}

$contactIds = isset($request['contactIds']) && is_array($request['contactIds'])
    ? array_values(array_unique(array_map('strval', $request['contactIds'])))
    : [];
$subject = 'SMOKEGUARD ALERT: Smoke Detected!';
$body = 'Smoke has been detected in the monitored area. Please check the kitchen and respond immediately. If you see smoke or fire, leave the area and contact your local fire department from a safe location.';

$config = loadNotificationEnv();
if ($config['SUPABASE_URL'] === '' || $config['SUPABASE_PUBLISHABLE_KEY'] === '') {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Supabase is not configured on the server.']);
    exit;
}

$supabaseUrl = rtrim($config['SUPABASE_URL'], '/');
$headers = [
    'Authorization: ' . $authorization,
    'apikey: ' . $config['SUPABASE_PUBLISHABLE_KEY'],
];

$ch = curl_init($supabaseUrl . '/auth/v1/user');
// Supabase authentication must succeed before contacts can be queried or email sent.
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
]);
$authResponse = curl_exec($ch);
$authHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$authError = curl_error($ch);
curl_close($ch);

if ($authError !== '' || $authHttpCode !== 200) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Your session is invalid. Please sign in again.']);
    exit;
}

$authUser = json_decode($authResponse, true);
$userId = is_array($authUser) && isset($authUser['id']) ? (string) $authUser['id'] : '';
if ($userId === '') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Could not verify the signed-in user.']);
    exit;
}

if (count($contactIds) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Select at least one emergency contact with an email address.']);
    exit;
}

$idFilter = implode(',', array_map(static function ($id) {
    return str_replace([',', ')'], '', $id);
}, $contactIds));
$query = http_build_query([
    'select' => 'id,name,email',
    'user_id' => 'eq.' . $userId,
    'id' => 'in.' . '(' . $idFilter . ')',
]);

$ch = curl_init($supabaseUrl . '/rest/v1/contacts?' . $query);
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => array_merge($headers, ['Accept: application/json']),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
]);
$contactsResponse = curl_exec($ch);
$contactsHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contactsError = curl_error($ch);
curl_close($ch);

if ($contactsError !== '' || $contactsHttpCode < 200 || $contactsHttpCode >= 300) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not load emergency contacts.']);
    exit;
}

$contacts = json_decode($contactsResponse, true);
if (!is_array($contacts)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Invalid contact response from Supabase.']);
    exit;
}

$idempotencyKey = getRequestHeader('Idempotency-Key');
if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/', $idempotencyKey)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'A valid notification request key is required.']);
    exit;
}

$cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'smokeguard_' . hash('sha256', $userId . ':' . $idempotencyKey) . '.json';
// A recent matching key prevents duplicate sends for the same signed-in user.
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 300) {
    $cached = json_decode(file_get_contents($cacheFile), true);
    if (is_array($cached)) {
        echo json_encode($cached);
        exit;
    }
}

$results = [];
$sentCount = 0;
$failureCount = 0;
$seenEmails = [];

foreach ($contacts as $contact) {
    // Normalize and de-duplicate addresses; invalid or blank emails are skipped.
    $email = isset($contact['email']) ? strtolower(trim((string) $contact['email'])) : '';
    if ($email === '' || isset($seenEmails[$email]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        continue;
    }
    $seenEmails[$email] = true;

    $delivery = sendSmokeNotification($email, $subject, $body);
    if ($delivery['success']) {
        $sentCount++;
    } else {
        $failureCount++;
    }

    $results[] = [
        'contact' => isset($contact['name']) ? (string) $contact['name'] : 'Emergency contact',
        'email' => $email,
        'outcome' => [$delivery],
    ];
}

$response = [
    'success' => $sentCount > 0,
    'message' => $sentCount > 0
        ? 'Email notifications processed.'
        : 'No email notifications could be delivered.',
    'sentCount' => $sentCount,
    'failureCount' => $failureCount,
    'results' => $results,
];

file_put_contents($cacheFile, json_encode($response), LOCK_EX);

if ($sentCount === 0) {
    http_response_code(502);
}
echo json_encode($response);
?>
