<?php
$hostName = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = in_array($hostName, ['localhost', '127.0.0.1']) || strpos($hostName, 'localhost:') === 0;

if ($isLocal) {
    // Local XAMPP settings (D:\xampp\htdocs\timespreoject)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', ''); 
    define('DB_NAME', 'times_academy_local');
} else {
    // Live InfinityFree settings
    define('DB_HOST', 'sql101.infinityfree.com');
    define('DB_USER', 'if0_43072010');
    define('DB_PASS', 'dO4D2OkPxyh');
    define('DB_NAME', 'if0_43072010_times_academy');
}

define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (\PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    exit("Database connection failed. Please check your configuration.");
}
?>