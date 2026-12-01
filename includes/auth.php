<?php
// Detect environment & HTTPS safely for both XAMPP (local) and InfinityFree (live)
$hostName = $_SERVER['HTTP_HOST'] ?? '';
$isLocal  = in_array($hostName, ['localhost', '127.0.0.1'], true) || strpos($hostName, 'localhost:') === 0;

$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
    ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
);

// Compute base path automatically (/timesproject on local XAMPP, / or subfolder on InfinityFree)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath  = '/';
if ($isLocal) {
    if (preg_match('#^(/timesproject)(/|$)#i', $scriptDir, $matches)) {
        $basePath = $matches[1] . '/';
    } else {
        $basePath = '/timesproject/';
    }
} else {
    // On live server, if app is inside a subfolder like /app/admin/..., keep that subfolder; if in htdocs root, use '/'
    $cleanedDir = preg_replace('#/(admin|includes|config)(/.*)?$#i', '', rtrim($scriptDir, '/'));
    $basePath   = ($cleanedDir === '' || $cleanedDir === '/') ? '/' : rtrim($cleanedDir, '/') . '/';
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!$isLocal && $isHttps) {
        ini_set('session.cookie_secure', '1');
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $basePath,
        'secure'   => (!$isLocal && $isHttps),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_logged_in'])
        && $_SESSION['admin_logged_in'] === true
        && isset($_SESSION['admin_id']);
}

function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        $hostName = $_SERVER['HTTP_HOST'] ?? '';
        $isLocal  = in_array($hostName, ['localhost', '127.0.0.1'], true) || strpos($hostName, 'localhost:') === 0;
        $loginUrl = $isLocal ? '/timesproject/admin/login.php' : '/admin/login.php';

        header("Location: " . $loginUrl);
        exit;
    }
}
?>