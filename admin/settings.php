<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = (string)$_SESSION['csrf_token'];

const SETTINGS_UNLOCK_CODE = 'siraj727210';

if (!isset($_SESSION['settings_unlocked_until'])) {
    $_SESSION['settings_unlocked_until'] = 0;
}

$admin_id    = (int)($_SESSION['admin_id'] ?? 0);
$success_msg = '';
$error_msg   = '';

$admin_record = [
    'id'       => $admin_id,
    'name'     => (string)($_SESSION['admin_name'] ?? 'Administrator'),
    'username' => (string)($_SESSION['admin_username'] ?? ''),
    'email'    => (string)($_SESSION['admin_email'] ?? ''),
];

$academy_settings = [
    'academy_name'            => 'Times Academy',
    'campus_address'          => 'Sariab Road, Quetta',
    'contact_phone'           => '03047973761',
    'contact_email'           => 'info@timesacademy.edu.pk',
    'jazzcash_number'         => '03047973761',
    'jazzcash_title'          => 'Siraj Ahmed',
    'admissions_open'         => '1',
    'default_book_fee'        => '1500',
    'admin_theme_mode'        => 'dark',
    'admin_accent_color'      => 'amber',
    'public_theme_mode'       => 'dark',
    'public_hero_title'       => 'Shape Your Future at Times Academy',
    'public_hero_subtitle'    => 'Quality English, IT, Science, and Academic Programs in Quetta',
    'public_show_banner'      => '1',
    'public_show_home_courses'=> '1',
];

$allowed_admin_themes  = ['dark', 'ocean'];
$allowed_accent_colors = ['amber', 'sky', 'emerald'];
$allowed_public_themes = ['dark', 'midnight'];

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $colStmt = $pdo->query("SHOW COLUMNS FROM admins LIKE 'email'");
        if (!$colStmt->fetch()) {
            $pdo->exec("ALTER TABLE admins ADD COLUMN email VARCHAR(150) NULL AFTER username");
        } else {
            $pdo->exec("ALTER TABLE admins MODIFY COLUMN email VARCHAR(150) NULL");
        }
        $pdo->exec("ALTER TABLE admins MODIFY COLUMN username VARCHAR(150) NOT NULL");
        $pdo->exec("ALTER TABLE admins MODIFY COLUMN password VARCHAR(255) NOT NULL");
    } catch (PDOException $e) {
        error_log('Settings column sync note: ' . $e->getMessage());
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS academy_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        foreach ($academy_settings as $k => $v) {
            $seedStmt = $pdo->prepare("INSERT IGNORE INTO academy_settings (setting_key, setting_value) VALUES (?, ?)");
            $seedStmt->execute([$k, $v]);
        }

        $setStmt = $pdo->query("SELECT setting_key, setting_value FROM academy_settings");
        while ($row = $setStmt->fetch(PDO::FETCH_ASSOC)) {
            $key = (string)($row['setting_key'] ?? '');
            if (array_key_exists($key, $academy_settings)) {
                $academy_settings[$key] = (string)($row['setting_value'] ?? '');
            }
        }

        if ($admin_id > 0) {
            $admStmt = $pdo->prepare("SELECT id, name, username, email FROM admins WHERE id = :id LIMIT 1");
            $admStmt->execute([':id' => $admin_id]);
            $found = $admStmt->fetch(PDO::FETCH_ASSOC);
            if ($found) {
                $loadedEmail = trim((string)($found['email'] ?? ''));
                $loadedUser  = trim((string)($found['username'] ?? ''));
                $syncedLogin = $loadedEmail !== '' ? $loadedEmail : $loadedUser;
                $found['email']    = $syncedLogin;
                $found['username'] = $syncedLogin;
                $admin_record = $found;
            }
        }
    } catch (PDOException $e) {
        error_log('Settings load error: ' . $e->getMessage());
        $error_msg = 'Unable to sync settings table right now.';
    }
}

$is_settings_unlocked = ((int)($_SESSION['settings_unlocked_until'] ?? 0) > time());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($pdo) && ($pdo instanceof PDO)) {
    $posted_token  = (string)($_POST['csrf_token'] ?? '');
    $session_token = (string)($_SESSION['csrf_token'] ?? '');

    if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
        $error_msg = 'Invalid security token. Please refresh and try again.';
    } else {
        $section = (string)($_POST['section'] ?? '');

        if ($section === 'unlock_settings') {
            $entered_pass = trim((string)($_POST['settings_passcode'] ?? ''));
            if ($entered_pass !== '' && hash_equals(SETTINGS_UNLOCK_CODE, $entered_pass)) {
                $_SESSION['settings_unlocked_until'] = time() + 1800;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $csrf_token = (string)$_SESSION['csrf_token'];
                $is_settings_unlocked = true;
                $success_msg = 'Settings unlocked securely.';
            } else {
                $error_msg = 'Incorrect settings password. Please try again.';
            }
        } elseif ($section === 'lock_settings') {
            $_SESSION['settings_unlocked_until'] = 0;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $csrf_token = (string)$_SESSION['csrf_token'];
            $is_settings_unlocked = false;
            $success_msg = 'Settings locked.';
        } elseif (!$is_settings_unlocked) {
            $error_msg = 'Please enter the settings password first to unlock changes.';
        } else {
            try {
                if ($section === 'account_credentials') {
                    $new_name     = trim((string)($_POST['admin_name'] ?? ''));
                    $raw_email    = trim((string)($_POST['admin_email'] ?? ''));
                    $raw_username = trim((string)($_POST['admin_username'] ?? ''));
                    $synced_login = $raw_email !== '' ? $raw_email : $raw_username;
                    $current_pass = (string)($_POST['current_password'] ?? '');
                    $new_pass     = (string)($_POST['new_password'] ?? '');
                    $confirm_pass = (string)($_POST['confirm_password'] ?? '');

                    if ($admin_id <= 0) {
                        $error_msg = 'Invalid administrator session.';
                    } elseif ($new_name === '' || $synced_login === '' || $current_pass === '') {
                        $error_msg = 'Display Name, Email/Username, and Current Password are required.';
                    } elseif (!filter_var($synced_login, FILTER_VALIDATE_EMAIL)) {
                        $error_msg = 'Please enter a valid email address so Username and Email stay identical.';
                    } else {
                        $verStmt = $pdo->prepare("SELECT password FROM admins WHERE id = :id LIMIT 1");
                        $verStmt->execute([':id' => $admin_id]);
                        $curAdmin = $verStmt->fetch(PDO::FETCH_ASSOC);

                        if (!$curAdmin || !password_verify($current_pass, (string)($curAdmin['password'] ?? ''))) {
                            $error_msg = 'Current password is incorrect.';
                        } elseif ($new_pass !== '' && mb_strlen($new_pass) < 6) {
                            $error_msg = 'New password must be at least 6 characters long.';
                        } elseif ($new_pass !== '' && $new_pass !== $confirm_pass) {
                            $error_msg = 'New password and confirm password do not match.';
                        } else {
                            $dupStmt = $pdo->prepare(
                                "SELECT id FROM admins WHERE (LOWER(username) = LOWER(:login1) OR LOWER(email) = LOWER(:login2)) AND id != :id LIMIT 1"
                            );
                            $dupStmt->execute([
                                ':login1' => $synced_login,
                                ':login2' => $synced_login,
                                ':id'     => $admin_id,
                            ]);
                            if ($dupStmt->fetch()) {
                                $error_msg = 'That email/username is already in use by another admin.';
                            } else {
                                $cleanLogin = mb_substr($synced_login, 0, 150);
                                $cleanName  = mb_substr($new_name, 0, 100);
                                $passChanged = ($new_pass !== '');

                                if ($passChanged) {
                                    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                                    $upd = $pdo->prepare(
                                        "UPDATE admins SET name = :name, username = :username, email = :email, password = :password WHERE id = :id"
                                    );
                                    $upd->execute([
                                        ':name'     => $cleanName,
                                        ':username' => $cleanLogin,
                                        ':email'    => $cleanLogin,
                                        ':password' => $hash,
                                        ':id'       => $admin_id,
                                    ]);
                                } else {
                                    $upd = $pdo->prepare(
                                        "UPDATE admins SET name = :name, username = :username, email = :email WHERE id = :id"
                                    );
                                    $upd->execute([
                                        ':name'     => $cleanName,
                                        ':username' => $cleanLogin,
                                        ':email'    => $cleanLogin,
                                        ':id'       => $admin_id,
                                    ]);
                                }

                                session_regenerate_id(true);
                                $_SESSION['settings_unlocked_until'] = time() + 1800;
                                $_SESSION['admin_name']     = $cleanName;
                                $_SESSION['admin_username'] = $cleanLogin;
                                $_SESSION['admin_email']    = $cleanLogin;
                                $_SESSION['csrf_token']     = bin2hex(random_bytes(32));
                                $csrf_token = (string)$_SESSION['csrf_token'];

                                $admin_record['name']     = $cleanName;
                                $admin_record['username'] = $cleanLogin;
                                $admin_record['email']    = $cleanLogin;

                                $success_msg = $passChanged
                                    ? 'Same Email/Username and New Password updated successfully!'
                                    : 'Same Email/Username updated successfully (password kept unchanged)!';
                            }
                        }
                    }
                } elseif ($section === 'academy_config') {
                    $updated_values = [
                        'academy_name'            => trim((string)($_POST['academy_name'] ?? 'Times Academy')),
                        'campus_address'          => trim((string)($_POST['campus_address'] ?? 'Sariab Road, Quetta')),
                        'contact_phone'           => trim((string)($_POST['contact_phone'] ?? '')),
                        'contact_email'           => trim((string)($_POST['contact_email'] ?? '')),
                        'jazzcash_number'         => trim((string)($_POST['jazzcash_number'] ?? '')),
                        'jazzcash_title'          => trim((string)($_POST['jazzcash_title'] ?? '')),
                        'admissions_open'         => isset($_POST['admissions_open']) ? '1' : '0',
                        'default_book_fee'        => (string)max(0, (int)($_POST['default_book_fee'] ?? 1500)),
                        'admin_theme_mode'        => $academy_settings['admin_theme_mode'],
                        'admin_accent_color'      => $academy_settings['admin_accent_color'],
                        'public_theme_mode'       => $academy_settings['public_theme_mode'],
                        'public_hero_title'       => $academy_settings['public_hero_title'],
                        'public_hero_subtitle'    => $academy_settings['public_hero_subtitle'],
                        'public_show_banner'      => $academy_settings['public_show_banner'],
                        'public_show_home_courses'=> $academy_settings['public_show_home_courses'],
                    ];

                    if ($updated_values['academy_name'] === '') {
                        $error_msg = 'Academy Name cannot be empty.';
                    } elseif ($updated_values['contact_email'] !== '' && !filter_var($updated_values['contact_email'], FILTER_VALIDATE_EMAIL)) {
                        $error_msg = 'Please enter a valid public contact email.';
                    } else {
                        $saveStmt = $pdo->prepare(
                            "INSERT INTO academy_settings (setting_key, setting_value)
                             VALUES (:k, :v)
                             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
                        );
                        foreach ($updated_values as $k => $v) {
                            $saveStmt->execute([':k' => $k, ':v' => $v]);
                        }
                        $academy_settings = $updated_values;
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        $csrf_token = (string)$_SESSION['csrf_token'];
                        $success_msg = 'Academy and admission settings updated successfully!';
                    }
                } elseif ($section === 'theme_and_public') {
                    $req_admin_theme  = trim((string)($_POST['admin_theme_mode'] ?? 'dark'));
                    $req_accent_color = trim((string)($_POST['admin_accent_color'] ?? 'amber'));
                    $req_pub_theme    = trim((string)($_POST['public_theme_mode'] ?? 'dark'));
                    $req_hero_title   = trim((string)($_POST['public_hero_title'] ?? ''));
                    $req_hero_sub     = trim((string)($_POST['public_hero_subtitle'] ?? ''));

                    if (!in_array($req_admin_theme, $allowed_admin_themes, true)) {
                        $req_admin_theme = 'dark';
                    }
                    if (!in_array($req_accent_color, $allowed_accent_colors, true)) {
                        $req_accent_color = 'amber';
                    }
                    if (!in_array($req_pub_theme, $allowed_public_themes, true)) {
                        $req_pub_theme = 'dark';
                    }

                    $updated_values = $academy_settings;
                    $updated_values['admin_theme_mode']         = $req_admin_theme;
                    $updated_values['admin_accent_color']       = $req_accent_color;
                    $updated_values['public_theme_mode']        = $req_pub_theme;
                    $updated_values['public_hero_title']        = $req_hero_title !== '' ? mb_substr($req_hero_title, 0, 180) : 'Shape Your Future at Times Academy';
                    $updated_values['public_hero_subtitle']     = mb_substr($req_hero_sub, 0, 260);
                    $updated_values['public_show_banner']       = isset($_POST['public_show_banner']) ? '1' : '0';
                    $updated_values['public_show_home_courses'] = isset($_POST['public_show_home_courses']) ? '1' : '0';

                    $saveStmt = $pdo->prepare(
                        "INSERT INTO academy_settings (setting_key, setting_value)
                         VALUES (:k, :v)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
                    );
                    foreach ($updated_values as $k => $v) {
                        $saveStmt->execute([':k' => $k, ':v' => $v]);
                    }
                    $academy_settings = $updated_values;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = (string)$_SESSION['csrf_token'];
                    $success_msg = 'Admin theme, accent color, and public home settings saved!';
                }
            } catch (PDOException $e) {
                error_log('Settings save error: ' . $e->getMessage());
                $error_msg = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$accentMap = [
    'amber'   => ['#f59e0b', '#ea580c', '#030712'],
    'sky'     => ['#38bdf8', '#0284c7', '#030712'],
    'emerald' => ['#10b981', '#059669', '#030712'],
];
$activeAccent    = $accentMap[$academy_settings['admin_accent_color']] ?? $accentMap['amber'];
$primaryAccent   = $activeAccent[0];
$secondaryAccent = $activeAccent[1];
$btnTextColor    = $activeAccent[2];
$isOceanAdmin    = ($academy_settings['admin_theme_mode'] === 'ocean');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --ts-accent: <?php echo htmlspecialchars($primaryAccent, ENT_QUOTES, 'UTF-8'); ?>;
            --ts-accent-2: <?php echo htmlspecialchars($secondaryAccent, ENT_QUOTES, 'UTF-8'); ?>;
            --ts-btn-text: <?php echo htmlspecialchars($btnTextColor, ENT_QUOTES, 'UTF-8'); ?>;
            --ts-surface: <?php echo $isOceanAdmin ? 'rgba(10, 29, 54, 0.92)' : 'rgba(13, 27, 48, 0.88)'; ?>;
        }
        html, body { max-width: 100%; overflow-x: hidden; }
        body.ts-theme-ocean { background-color: #041224; }
        .settings-container { max-width: 1120px; margin: 24px auto; padding: 0 16px 36px; }
        .settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .settings-box { padding: 24px; border-radius: 16px; background: var(--ts-surface); }
        .settings-box h3 { margin-top: 0; margin-bottom: 18px; color: var(--ts-accent); font-size: 1.08rem; }
        .s-field { margin-bottom: 14px; }
        .s-field label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.88rem; }
        .s-input {
            width: 100%; box-sizing: border-box; padding: 10px 12px; border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.16); background: rgba(3, 7, 18, 0.78);
            color: #f8fafc; font-size: 0.92rem;
        }
        .s-input:focus { outline: none; border-color: var(--ts-accent); }
        .s-check { display: flex; align-items: center; gap: 10px; margin: 12px 0; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
        .s-btn {
            width: 100%; padding: 12px 16px; border: none; border-radius: 10px;
            background: linear-gradient(135deg, var(--ts-accent), var(--ts-accent-2));
            color: var(--ts-btn-text); font-weight: 800; font-size: 0.94rem; cursor: pointer;
        }
        .s-btn-outline {
            padding: 8px 13px; border-radius: 9px; border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(3, 7, 18, 0.65); color: #f8fafc; font-weight: 700; font-size: 0.84rem; cursor: pointer;
        }
        .s-ok {
            background: rgba(16, 185, 129, 0.16); border: 1px solid #10b981; color: #34d399;
            padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 700;
        }
        .s-err {
            background: rgba(239, 68, 68, 0.16); border: 1px solid #ef4444; color: #fca5a5;
            padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-weight: 700;
        }
        .lock-card {
            max-width: 440px; margin: 40px auto; padding: 28px 24px; border-radius: 18px;
            background: var(--ts-surface); text-align: center;
        }
        .lock-icon {
            width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: rgba(255, 255, 255, 0.06); color: var(--ts-accent); font-size: 1.35rem;
        }
        @media (max-width: 860px) {
            .settings-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 640px) {
            .settings-box { padding: 18px 15px; }
        }
    </style>
</head>
<body class="dashboard-body <?php echo $isOceanAdmin ? 'ts-theme-ocean' : ''; ?>">
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="sidebar-brand">
                <img src="../assets/images/logo.png" alt="Logo" class="sidebar-logo">
                <div class="sidebar-brand-text">
                    <h2><?php echo htmlspecialchars($academy_settings['academy_name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <span>Management Portal</span>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="menu-link"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="admissions.php" class="menu-link"><i class="fa-solid fa-clipboard-check"></i> <span>Online Admissions</span></a></li>
                <li><a href="add-student.php" class="menu-link"><i class="fa-solid fa-user-plus"></i> <span>Add Student</span></a></li>
                <li><a href="add-course.php" class="menu-link"><i class="fa-solid fa-book-medical"></i> <span>Add Course</span></a></li>
                <li><a href="settings.php" class="menu-link active"><i class="fa-solid fa-gear"></i> <span>Settings</span></a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Secure Logout</span></a>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="search-box">
                    <h3>Admin &amp; Academy Settings</h3>
                </div>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <?php if ($is_settings_unlocked): ?>
                        <form method="POST" action="settings.php" style="margin: 0;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="section" value="lock_settings">
                            <button type="submit" class="s-btn-outline"><i class="fa-solid fa-lock"></i> Lock Settings</button>
                        </form>
                    <?php endif; ?>
                    <a href="dashboard.php" class="topbar-icon-btn" title="Dashboard"><i class="fa-solid fa-house"></i></a>
                    <a href="logout.php" class="topbar-icon-btn" title="Logout"><i class="fa-solid fa-power-off"></i></a>
                </div>
            </header>

            <div class="settings-container">
                <?php if ($success_msg !== ''): ?>
                    <div class="s-ok" role="status"><?php echo htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if ($error_msg !== ''): ?>
                    <div class="s-err" role="alert"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if (!$is_settings_unlocked): ?>
                    <div class="panel-card lock-card">
                        <div class="lock-icon"><i class="fa-solid fa-shield-halved"></i></div>
                        <h3 style="margin: 0 0 8px; color: var(--ts-accent);">Settings Protected</h3>
                        <p style="margin: 0 0 18px; font-size: 0.88rem; color: #94a3b8;">
                            Enter the settings security password to view or change account, academy, and display settings.
                        </p>
                        <form method="POST" action="settings.php" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="section" value="unlock_settings">
                            <div class="s-field" style="text-align: left;">
                                <label for="settings_passcode">Settings Password *</label>
                                <input id="settings_passcode" type="password" name="settings_passcode" class="s-input" required autofocus>
                            </div>
                            <button type="submit" class="s-btn"><i class="fa-solid fa-unlock"></i> Unlock Settings</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="settings-grid">
                        <div class="panel-card settings-box">
                            <h3><i class="fa-solid fa-user-shield"></i> Admin Login, Email &amp; Password</h3>
                            <form method="POST" action="settings.php" id="credentialsForm" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="section" value="account_credentials">

                                <div class="s-field">
                                    <label for="admin_name">Display Name *</label>
                                    <input id="admin_name" type="text" name="admin_name" class="s-input" required value="<?php echo htmlspecialchars((string)$admin_record['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="admin_email">Admin Login Email (Same as Username) *</label>
                                    <input id="admin_email" type="email" name="admin_email" class="s-input" required placeholder="admin@timesacademy.edu.pk" value="<?php echo htmlspecialchars((string)($admin_record['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="admin_username">Admin Username (Synced Automatically)</label>
                                    <input id="admin_username" type="text" name="admin_username" class="s-input" required value="<?php echo htmlspecialchars((string)($admin_record['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="current_password">Current Password (Required to Save) *</label>
                                    <input id="current_password" type="password" name="current_password" class="s-input" required>
                                </div>

                                <div class="s-field">
                                    <label for="new_password">New Password (Leave blank to keep current)</label>
                                    <input id="new_password" type="password" name="new_password" class="s-input" minlength="6">
                                </div>

                                <div class="s-field" style="margin-bottom: 18px;">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input id="confirm_password" type="password" name="confirm_password" class="s-input" minlength="6">
                                </div>

                                <button type="submit" class="s-btn">Update Login Credentials</button>
                            </form>
                        </div>

                        <div class="panel-card settings-box">
                            <h3><i class="fa-solid fa-sliders"></i> Academy &amp; Admission Settings</h3>
                            <form method="POST" action="settings.php">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="section" value="academy_config">

                                <div class="s-field">
                                    <label for="academy_name">Academy Name *</label>
                                    <input id="academy_name" type="text" name="academy_name" class="s-input" required value="<?php echo htmlspecialchars($academy_settings['academy_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="campus_address">Campus Address</label>
                                    <input id="campus_address" type="text" name="campus_address" class="s-input" value="<?php echo htmlspecialchars($academy_settings['campus_address'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="contact_phone">Contact Phone</label>
                                    <input id="contact_phone" type="text" name="contact_phone" class="s-input" value="<?php echo htmlspecialchars($academy_settings['contact_phone'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="contact_email">Public Contact Email</label>
                                    <input id="contact_email" type="email" name="contact_email" class="s-input" value="<?php echo htmlspecialchars($academy_settings['contact_email'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="jazzcash_number">Official JazzCash Number</label>
                                    <input id="jazzcash_number" type="text" name="jazzcash_number" class="s-input" value="<?php echo htmlspecialchars($academy_settings['jazzcash_number'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="jazzcash_title">JazzCash Account Title</label>
                                    <input id="jazzcash_title" type="text" name="jazzcash_title" class="s-input" value="<?php echo htmlspecialchars($academy_settings['jazzcash_title'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="s-field">
                                    <label for="default_book_fee">Default Book Fee (PKR)</label>
                                    <input id="default_book_fee" type="number" name="default_book_fee" class="s-input" min="0" value="<?php echo htmlspecialchars($academy_settings['default_book_fee'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <label class="s-check" style="margin-bottom: 18px;">
                                    <input type="checkbox" name="admissions_open" value="1" <?php echo ($academy_settings['admissions_open'] === '1') ? 'checked' : ''; ?>>
                                    <span>Online Admissions Currently Open</span>
                                </label>

                                <button type="submit" class="s-btn">Save Academy Settings</button>
                            </form>
                        </div>

                        <div class="panel-card settings-box" style="grid-column: 1 / -1;">
                            <h3><i class="fa-solid fa-palette"></i> Admin Panel Theme &amp; Public Website Home Settings</h3>
                            <form method="POST" action="settings.php">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="section" value="theme_and_public">

                                <div class="settings-grid">
                                    <div>
                                        <div class="s-field">
                                            <label for="admin_theme_mode">Admin Panel Theme Mode</label>
                                            <select id="admin_theme_mode" name="admin_theme_mode" class="s-input">
                                                <option value="dark" <?php echo ($academy_settings['admin_theme_mode'] === 'dark') ? 'selected' : ''; ?>>Dark Slate (Default)</option>
                                                <option value="ocean" <?php echo ($academy_settings['admin_theme_mode'] === 'ocean') ? 'selected' : ''; ?>>Deep Ocean</option>
                                            </select>
                                        </div>

                                        <div class="s-field">
                                            <label for="admin_accent_color">Admin Accent Color</label>
                                            <select id="admin_accent_color" name="admin_accent_color" class="s-input">
                                                <option value="amber" <?php echo ($academy_settings['admin_accent_color'] === 'amber') ? 'selected' : ''; ?>>Amber Gold</option>
                                                <option value="sky" <?php echo ($academy_settings['admin_accent_color'] === 'sky') ? 'selected' : ''; ?>>Sky Blue</option>
                                                <option value="emerald" <?php echo ($academy_settings['admin_accent_color'] === 'emerald') ? 'selected' : ''; ?>>Emerald Green</option>
                                            </select>
                                        </div>

                                        <div class="s-field">
                                            <label for="public_theme_mode">Public Website Theme Mode</label>
                                            <select id="public_theme_mode" name="public_theme_mode" class="s-input">
                                                <option value="dark" <?php echo ($academy_settings['public_theme_mode'] === 'dark') ? 'selected' : ''; ?>>Dark Mode</option>
                                                <option value="midnight" <?php echo ($academy_settings['public_theme_mode'] === 'midnight') ? 'selected' : ''; ?>>Midnight Navy</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="s-field">
                                            <label for="public_hero_title">Public Home Hero Heading</label>
                                            <input id="public_hero_title" type="text" name="public_hero_title" class="s-input" maxlength="180" value="<?php echo htmlspecialchars($academy_settings['public_hero_title'], ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>

                                        <div class="s-field">
                                            <label for="public_hero_subtitle">Public Home Hero Subtitle / Notice</label>
                                            <input id="public_hero_subtitle" type="text" name="public_hero_subtitle" class="s-input" maxlength="260" value="<?php echo htmlspecialchars($academy_settings['public_hero_subtitle'], ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>

                                        <label class="s-check">
                                            <input type="checkbox" name="public_show_banner" value="1" <?php echo ($academy_settings['public_show_banner'] === '1') ? 'checked' : ''; ?>>
                                            <span>Show Hero / Announcement Banner on Public Site</span>
                                        </label>

                                        <label class="s-check" style="margin-bottom: 16px;">
                                            <input type="checkbox" name="public_show_home_courses" value="1" <?php echo ($academy_settings['public_show_home_courses'] === '1') ? 'checked' : ''; ?>>
                                            <span>Show Featured Courses Section on Home Page</span>
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" class="s-btn">Save Theme &amp; Public Home Settings</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const emailInput = document.getElementById('admin_email');
            const userInput  = document.getElementById('admin_username');
            if (emailInput && userInput) {
                emailInput.addEventListener('input', function () {
                    userInput.value = this.value;
                });
                userInput.addEventListener('input', function () {
                    emailInput.value = this.value;
                });
            }
        })();
    </script>
</body>
</html>