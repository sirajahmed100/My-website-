<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (function_exists('isAdminLoggedIn') && isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_SESSION['login_attempts']) || !is_array($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [
        'count'      => 0,
        'lock_until' => 0,
    ];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error_message = '';
$email_input   = '';
$hasStatusCol  = false;

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $colEmail = $pdo->query("SHOW COLUMNS FROM admins LIKE 'email'");
        if (!$colEmail->fetch()) {
            $pdo->exec("ALTER TABLE admins ADD COLUMN email VARCHAR(150) NULL AFTER username");
        }
    } catch (PDOException $e) {
        error_log('Login email column check note: ' . $e->getMessage());
    }

    try {
        $colStatus = $pdo->query("SHOW COLUMNS FROM admins LIKE 'status'");
        if ($colStatus->fetch()) {
            $hasStatusCol = true;
        } else {
            $pdo->exec("ALTER TABLE admins ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'");
            $hasStatusCol = true;
        }
    } catch (PDOException $e) {
        error_log('Login status column check note: ' . $e->getMessage());
        $hasStatusCol = false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_input   = trim((string)($_POST['email'] ?? ''));
    $password      = (string)($_POST['password'] ?? '');
    $posted_token  = (string)($_POST['csrf_token'] ?? '');
    $session_token = (string)($_SESSION['csrf_token'] ?? '');

    $now        = time();
    $lock_until = (int)($_SESSION['login_attempts']['lock_until'] ?? 0);

    if ($lock_until > $now) {
        $remaining = $lock_until - $now;
        $error_message = "Too many failed attempts. Please wait {$remaining} seconds and try again.";
    } elseif ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
        $error_message = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($email_input === '' || $password === '') {
        $error_message = 'Both admin email and password are required.';
    } elseif (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid admin email address and matching password.';
    } elseif (!isset($pdo) || !($pdo instanceof PDO)) {
        error_log('Admin login DB connection unavailable.');
        $error_message = 'Database connection is unavailable. Please check config/db.php.';
    } else {
        try {
            $selectCols = $hasStatusCol
                ? "id, name, username, email, password, status"
                : "id, name, username, email, password";

            $stmt = $pdo->prepare(
                "SELECT {$selectCols}
                 FROM admins
                 WHERE LOWER(email) = LOWER(:email) OR LOWER(username) = LOWER(:username)
                 LIMIT 1"
            );
            $stmt->execute([
                ':email'    => $email_input,
                ':username' => $email_input,
            ]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            $stored_email = strtolower(trim((string)($admin['email'] ?? '')));
            $stored_user  = strtolower(trim((string)($admin['username'] ?? '')));
            $entered_id   = strtolower($email_input);

            $id_match = ($admin && (
                ($stored_email !== '' && hash_equals($stored_email, $entered_id))
                || ($stored_user !== '' && hash_equals($stored_user, $entered_id))
            ));

            $password_valid = false;
            if ($id_match && !empty($admin['password'])) {
                $password_valid = password_verify($password, (string)$admin['password']);
            }

            if ($id_match && $password_valid) {
                $status = $hasStatusCol ? strtolower(trim((string)($admin['status'] ?? 'active'))) : 'active';
                if ($status !== 'active') {
                    $error_message = 'This administrator account is currently inactive.';
                } else {
                    $_SESSION['login_attempts'] = [
                        'count'      => 0,
                        'lock_until' => 0,
                    ];

                    if (password_needs_rehash((string)$admin['password'], PASSWORD_DEFAULT)) {
                        $new_hash = password_hash($password, PASSWORD_DEFAULT);
                        if ($new_hash !== false) {
                            $rehash_stmt = $pdo->prepare("UPDATE admins SET password = :hash WHERE id = :id");
                            $rehash_stmt->execute([
                                ':hash' => $new_hash,
                                ':id'   => (int)$admin['id'],
                            ]);
                        }
                    }

                    session_regenerate_id(true);
                    $syncedAccountLogin = $stored_email !== '' ? (string)$admin['email'] : (string)$admin['username'];
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id']        = (int)$admin['id'];
                    $_SESSION['admin_name']      = (string)($admin['name'] ?? 'Administrator');
                    $_SESSION['admin_username']  = $syncedAccountLogin;
                    $_SESSION['admin_email']     = $syncedAccountLogin;
                    $_SESSION['user_role']       = 'admin';
                    $_SESSION['csrf_token']      = bin2hex(random_bytes(32));

                    try {
                        $update_stmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id");
                        $update_stmt->execute([':id' => (int)$admin['id']]);
                    } catch (PDOException $logEx) {
                        error_log('last_login update note: ' . $logEx->getMessage());
                    }

                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $attempts = (int)($_SESSION['login_attempts']['count'] ?? 0) + 1;
                $_SESSION['login_attempts']['count'] = $attempts;
                if ($attempts >= 5) {
                    $_SESSION['login_attempts']['lock_until'] = $now + 60;
                    $_SESSION['login_attempts']['count'] = 0;
                    $error_message = 'Too many failed attempts. Please wait 60 seconds and try again.';
                } else {
                    $error_message = 'Both email and password must match to sign in.';
                }
            }
        } catch (PDOException $e) {
            error_log('Admin login PDO error: ' . $e->getMessage());
            $error_message = 'Sign-in could not be completed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Times Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            border-radius: 20px;
            padding: 32px 28px;
            box-sizing: border-box;
        }
        .brand-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .brand-logo-wrap {
            width: 68px;
            height: 68px;
            margin: 0 auto 12px;
            border-radius: 50%;
            background: #ffffff;
            border: 2px solid #f59e0b;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .brand-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .form-group input {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 13px;
            border-radius: 10px;
            font-size: 0.95rem;
        }
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrapper input {
            padding-right: 68px;
        }
        .toggle-password-btn {
            position: absolute;
            right: 8px;
            padding: 5px 10px;
            border-radius: 7px;
            border: 1px solid rgba(245, 158, 11, 0.35);
            background: rgba(15, 23, 42, 0.85);
            color: #fbbf24;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-primary {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 0.98rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .alert-error {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 0.88rem;
            font-weight: 600;
            background: rgba(239, 68, 68, 0.16);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
        }
        @media (max-width: 480px) {
            .login-container {
                padding: 14px;
            }
            .login-card {
                padding: 24px 18px;
                border-radius: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
        <div class="liquid-shape shape-3"></div>
    </div>

    <div class="login-container">
        <div class="login-card">
            <div class="brand-header">
                <div class="brand-logo-wrap">
                    <img src="../assets/images/logo.png" alt="Times Academy Logo" onerror="this.style.display='none';">
                </div>
                <h2>Times Academy</h2>
                <p>Administrative Portal</p>
            </div>

            <?php if ($error_message !== ''): ?>
                <div class="alert-error" role="alert"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST" id="loginForm" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label for="email">Admin Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="email"
                        placeholder="admin@timesacademy.edu.pk"
                        value="<?php echo htmlspecialchars($email_input, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••••••"
                        >
                        <button type="button" id="togglePassword" class="toggle-password-btn" aria-label="Show or hide password">Show</button>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn-primary">
                    <span class="btn-text">Sign In</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const toggleBtn = document.getElementById('togglePassword');
            const passInput = document.getElementById('password');
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');

            if (toggleBtn && passInput) {
                toggleBtn.addEventListener('click', function () {
                    const nextType = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passInput.setAttribute('type', nextType);
                    toggleBtn.textContent = nextType === 'password' ? 'Show' : 'Hide';
                });
            }

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    const textSpan = submitBtn.querySelector('.btn-text');
                    if (textSpan) {
                        textSpan.textContent = 'Signing In...';
                    }
                });
            }
        })();
    </script>
</body>
</html>