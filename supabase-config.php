<?php
// Read-only public config endpoint used by browser code to initialize Supabase.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$config = [
    'url' => getenv('SUPABASE_URL') ?: '',
    'publishableKey' => getenv('SUPABASE_PUBLISHABLE_KEY') ?: (getenv('SUPABASE_ANON_KEY') ?: ''),
];

// Environment variables take priority; the project .env supplies local fallback values.
$envPath = __DIR__ . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath) && is_readable($envPath)) {
    $envLines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($envLines === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Could not read Supabase configuration.']);
        exit;
    }

    foreach ($envLines as $line) {
        if (!preg_match('/^\s*(SUPABASE_URL|SUPABASE_PUBLISHABLE_KEY|SUPABASE_ANON_KEY)\s*=\s*(.*?)\s*$/', $line, $matches)) {
            continue;
        }

        $value = trim($matches[2]);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[strlen($value) - 1] === $value[0]) {
            $value = substr($value, 1, -1);
        }

        if ($matches[1] === 'SUPABASE_URL' && $config['url'] === '') {
            $config['url'] = $value;
        } elseif ($matches[1] === 'SUPABASE_PUBLISHABLE_KEY' && $config['publishableKey'] === '') {
            $config['publishableKey'] = $value;
        } elseif ($matches[1] === 'SUPABASE_ANON_KEY' && $config['publishableKey'] === '') {
            $config['publishableKey'] = $value;
        }
    }
}

if ($config['url'] === '' || $config['publishableKey'] === '') {
    http_response_code(503);
    echo json_encode([
        'error' => 'Supabase is not configured. Set SUPABASE_URL and SUPABASE_PUBLISHABLE_KEY in the project .env file.',
    ]);
    exit;
}

echo json_encode($config);
