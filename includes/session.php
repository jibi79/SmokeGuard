<?php

// Shared PHP-session setup and authentication guard for protected pages.
function startSmokeGuardSession() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '14400');
    session_name('SMOKEGUARDSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function requireAuthenticatedSession() {
    // Expire stale sessions and redirect instead of exposing protected page content.
    header('Cache-Control: no-store, private, max-age=0');
    startSmokeGuardSession();

    $lastActivity = isset($_SESSION['last_activity']) ? (int) $_SESSION['last_activity'] : 0;
    if (empty($_SESSION['user_id']) || $lastActivity < time() - 14400) {
        destroySmokeGuardSession();
        header('Location: login.php');
        exit;
    }

    $_SESSION['last_activity'] = time();
    header('Cache-Control: no-store, private, max-age=0');
}

function destroySmokeGuardSession() {
    startSmokeGuardSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

function loadSmokeGuardSupabaseConfig() {
    // Other PHP endpoints reuse this helper to find the Supabase URL and public key.
    $config = [
        'url' => getenv('SUPABASE_URL') ?: '',
        'publishableKey' => getenv('SUPABASE_PUBLISHABLE_KEY') ?: (getenv('SUPABASE_ANON_KEY') ?: ''),
    ];

    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (is_file($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return null;
        }

        foreach ($lines as $line) {
            if (!preg_match('/^\s*(SUPABASE_URL|SUPABASE_PUBLISHABLE_KEY|SUPABASE_ANON_KEY)\s*=\s*(.*?)\s*$/', $line, $matches)) {
                continue;
            }

            $value = trim($matches[2]);
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[strlen($value) - 1] === $value[0]) {
                $value = substr($value, 1, -1);
            }

            if ($matches[1] === 'SUPABASE_URL' && $config['url'] === '') {
                $config['url'] = $value;
            } elseif (in_array($matches[1], ['SUPABASE_PUBLISHABLE_KEY', 'SUPABASE_ANON_KEY'], true) && $config['publishableKey'] === '') {
                $config['publishableKey'] = $value;
            }
        }
    }

    return $config['url'] !== '' && $config['publishableKey'] !== '' ? $config : null;
}

