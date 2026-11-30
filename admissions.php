<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';

$dbCandidates = [
    __DIR__ . '/config/db.php',
    __DIR__ . '/includes/db.php',
];
foreach ($dbCandidates as $dbFile) {
    if (is_file($dbFile)) {
        require_once $dbFile;
        break;
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$jazzcashNumber = '03047973761';
$jazzcashName   = 'Siraj Ahmed';
$bookFee        = 200;

$courseGroups = [
    '01 — English Language Courses' => [
        ['key' => 'beginner',      'name' => 'Beginner',  'mode' => 'english_book', 'base_fee' => 1500, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'level_1',       'name' => 'Level 1',   'mode' => 'english_book', 'base_fee' => 1700, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'level_2',       'name' => 'Level 2',   'mode' => 'english_book', 'base_fee' => 1800, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'level_3',       'name' => 'Level 3',   'mode' => 'english_book', 'base_fee' => 2000, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'level_4',       'name' => 'Level 4',   'mode' => 'english_book', 'base_fee' => 2500, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'level_5',       'name' => 'Level 5',   'mode' => 'english_book', 'base_fee' => 3000, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
        ['key' => 'advanced',      'name' => 'Advanced',  'mode' => 'english_book', 'base_fee' => 4000, 'unit_label' => 'Month (Book Optional +Rs. 200)'],
    ],
    '02 — Computer Courses (Monthly)' => [
        ['key' => 'cit',           'name' => 'CIT (Certificate in Information Technology)', 'mode' => 'fixed_monthly', 'base_fee' => 1000, 'unit_label' => 'Per Month'],
        ['key' => 'dit',           'name' => 'DIT (Diploma in Information Technology)',     'mode' => 'fixed_monthly', 'base_fee' => 1000, 'unit_label' => 'Per Month'],
        ['key' => 'adit_idit',     'name' => 'ADIT / IDIT',                                 'mode' => 'fixed_monthly', 'base_fee' => 1500, 'unit_label' => 'Per Month'],
        ['key' => 'typing_course', 'name' => 'Typing Course',                               'mode' => 'fixed_monthly', 'base_fee' => 1000, 'unit_label' => 'Per Month'],
    ],
    '03 — Professional and Modern Skills Courses (Rs. 2,000 / Month)' => [
        ['key' => 'yt_monetization', 'name' => 'YouTube Monetization',                                'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
        ['key' => 'ai',              'name' => 'Artificial Intelligence (AI)',                        'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
        ['key' => 'web_dev',         'name' => 'Web Development',                                       'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
        ['key' => 'trading',         'name' => 'Trading',                                               'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
        ['key' => 'ecommerce',       'name' => 'E-Commerce',                                            'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
        ['key' => 'cinematic_video', 'name' => 'Cinematic Camera Shooting & Video Production Master Class', 'mode' => 'fixed_monthly', 'base_fee' => 2000, 'unit_label' => 'Per Month'],
    ],
    '04 — Tuition Classes (Class 1 to 8)' => [
        ['key' => 'tuition_1_3', 'name' => 'Class 1 to 3 (All Subjects)', 'mode' => 'fixed_monthly', 'base_fee' => 1000, 'unit_label' => 'Per Month (All Subjects)'],
        ['key' => 'tuition_3_5', 'name' => 'Class 3 to 5 (Per Subject)',  'mode' => 'per_subject',   'base_fee' => 600,  'unit_label' => 'Per Subject / Month'],
        ['key' => 'tuition_5_8', 'name' => 'Class 5 to 8 (Per Subject)',  'mode' => 'per_subject',   'base_fee' => 800,  'unit_label' => 'Per Subject / Month'],
    ],
    '05 — Secondary & Higher Secondary (Class 9 to 12 — Rs. 1,000 / Subject / Month)' => [
        ['key' => 'c9_12_biology',     'name' => 'Class 9–12 / FSc — Biology',     'mode' => 'per_subject', 'base_fee' => 1000, 'unit_label' => 'Per Subject / Month'],
        ['key' => 'c9_12_physics',     'name' => 'Class 9–12 / FSc — Physics',     'mode' => 'per_subject', 'base_fee' => 1000, 'unit_label' => 'Per Subject / Month'],
        ['key' => 'c9_12_mathematics', 'name' => 'Class 9–12 / FSc — Mathematics', 'mode' => 'per_subject', 'base_fee' => 1000, 'unit_label' => 'Per Subject / Month'],
        ['key' => 'c9_12_chemistry',   'name' => 'Class 9–12 / FSc — Chemistry',   'mode' => 'per_subject', 'base_fee' => 1000, 'unit_label' => 'Per Subject / Month'],
    ],
];

$flatPrograms = [];
foreach ($courseGroups as $groupName => $items) {
    foreach ($items as $item) {
        $flatPrograms[$item['key']] = $item + ['group' => $groupName];
    }
}

$aliasMap = [
    'pre-beginner' => 'beginner',
    'level-one' => 'level_1',
    'level_one' => 'level_1',
    'level-two' => 'level_2',
    'level_two' => 'level_2',
    'level-three' => 'level_3',
    'level_three' => 'level_3',
    'level-four' => 'level_4',
    'level_four' => 'level_4',
    'level-five' => 'level_5',
    'level_five' => 'level_5',
    'adit' => 'adit_idit',
    'typing' => 'typing_course',
    'artificial-intelligence' => 'ai',
    'web-development' => 'web_dev',
    'e-commerce' => 'ecommerce',
    'youtube-monetization' => 'yt_monetization',
    'cinematic-video-production' => 'cinematic_video',
    'biology' => 'c9_12_biology',
    'physics' => 'c9_12_physics',
    'mathematics' => 'c9_12_mathematics',
    'chemistry' => 'c9_12_chemistry',
    'tuition_8_12' => 'tuition_5_8',
];

$preselectedProg = strtolower(trim((string)($_GET['program'] ?? 'beginner')));
if (isset($aliasMap[$preselectedProg])) {
    $preselectedProg = $aliasMap[$preselectedProg];
}
if (!array_key_exists($preselectedProg, $flatPrograms)) {
    $preselectedProg = 'beginner';
}

$lookupInput = trim((string)($_GET['track'] ?? ''));
$lookupRecord = null;
$lookupError = '';
if ($lookupInput !== '' && isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $qStmt = $pdo->prepare(
            'SELECT id, full_name, father_name, phone, program_label, submitted_fee, challan_code, status, created_at, reviewed_at
             FROM admissions
             WHERE challan_code = :exact_code OR phone = :exact_phone
             ORDER BY id DESC LIMIT 1'
        );
        $qStmt->execute([
            ':exact_code'  => strtoupper($lookupInput),
            ':exact_phone' => $lookupInput,
        ]);
        $lookupRecord = $qStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$lookupRecord) {
            $lookupError = 'No authentic admission record matched this Challan/TID or Phone number. Please enter the exact number or reference submitted in your admission form.';
        }
    } catch (PDOException $e) {
        $lookupError = 'Could not verify admission status at the moment. Please try again shortly.';
    }
}

$lastSubmittedRef = (string)($_SESSION['last_submitted_ref'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Times Academy - Admissions</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-deep: #030712;
            --surface-card: rgba(13, 27, 48, 0.92);
            --surface-sub: rgba(6, 14, 28, 0.85);
            --accent-blue: #38bdf8;
            --accent-orange: #f59e0b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --text-micro: #7c8b9e;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }
        .liquid-bg-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: -1;
            overflow: hidden;
            background: radial-gradient(circle at 50% 30%, #0a192f 0%, #030712 100%);
            pointer-events: none;
        }
        .liquid-shape {
            position: absolute;
            filter: blur(120px);
            opacity: 0.35;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            animation: waterFlowWave 18s infinite alternate ease-in-out;
        }
        .shape-1 { width: 700px; height: 700px; background: #0284c7; top: -200px; left: -150px; }
        .shape-2 { width: 650px; height: 650px; background: #0d9488; bottom: -200px; right: -150px; animation-delay: -4s; }
        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1) rotate(0deg); }
            50% { transform: translateY(35px) translateX(25px) scale(1.08) rotate(5deg); }
            100% { transform: translateY(-25px) translateX(-30px) scale(0.95) rotate(-5deg); }
        }
        .academy-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(11, 22, 38, 0.92);
            border-bottom: 1px solid rgba(56, 189, 248, 0.25);
            padding: 14px 40px;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(20px);
            gap: 16px;
        }
        .nav-brand-group { display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
        .nav-tabs-row { display: flex; align-items: center; gap: 12px; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .nav-tabs-row::-webkit-scrollbar { display: none; }
        .nav-logo-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid var(--accent-orange);
            overflow: hidden;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .nav-logo-circle img { width: 100%; height: 100%; object-fit: contain; border-radius: 50%; }
        .nav-tab-item {
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.92rem;
            padding: 7px 11px;
            white-space: nowrap;
            flex-shrink: 0;
            transition: color 0.12s ease;
        }
        .nav-tab-item:hover, .nav-tab-item.active { color: #f59e0b !important; }
        .admin-3d-btn {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712 !important;
            padding: 9px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 800;
            font-size: 0.88rem;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .admission-wrap { max-width: 960px; margin: 34px auto 70px; padding: 0 20px; }
        .admission-card {
            background: var(--surface-card);
            border: 1px solid rgba(56, 189, 248, 0.28);
            border-radius: 20px;
            padding: 32px 26px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.65);
        }

        .top-account-box {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.14), rgba(56, 189, 248, 0.08));
            border: 1.5px solid rgba(245, 158, 11, 0.5);
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }
        .quick-pay-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
        }
        .quick-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 13px;
            border-radius: 10px;
            font-size: 0.84rem;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid rgba(245, 158, 11, 0.45);
            background: rgba(3, 7, 18, 0.72);
            color: #fbbf24;
        }
        .quick-action-btn:hover {
            background: #f59e0b;
            color: #030712;
        }
        .quick-action-btn.primary {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            border: none;
        }
        .mobile-wallet-group {
            display: none;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .desktop-copy-btn {
            display: inline-flex;
        }
        @media (max-width: 768px) {
            .mobile-wallet-group {
                display: inline-flex;
            }
            .desktop-copy-btn {
                display: none;
            }
        }
        .quick-copy-status {
            font-size: 0.8rem;
            font-weight: 700;
            color: #34d399;
            margin-top: 8px;
            min-height: 18px;
        }

        .small-note { font-size: 0.78rem; color: var(--text-micro); line-height: 1.5; }
        .explorer-box {
            border: 1px solid rgba(56, 189, 248, 0.35);
            border-radius: 14px;
            background: var(--surface-sub);
            margin-bottom: 22px;
            overflow: hidden;
        }
        .explorer-trigger {
            width: 100%;
            background: rgba(13, 27, 48, 0.95);
            color: var(--text-main);
            border: none;
            padding: 15px 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            text-align: left;
            font-size: 0.98rem;
            font-weight: 700;
        }
        .explorer-trigger:hover { background: rgba(18, 37, 66, 0.98); }
        .explorer-drawer {
            display: none;
            padding: 18px;
            border-top: 1px solid rgba(56, 189, 248, 0.2);
        }
        .explorer-drawer.open { display: block; }
        .group-block { margin-bottom: 20px; }
        .group-block:last-child { margin-bottom: 0; }
        .group-title {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--accent-blue);
            margin: 0 0 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.2);
        }
        .seq-row {
            display: grid;
            grid-template-columns: 40px 1fr auto;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            border-radius: 9px;
            background: rgba(3, 7, 18, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 7px;
            font-size: 0.88rem;
            cursor: pointer;
        }
        .seq-row:hover { border-color: var(--accent-orange); }
        .seq-num { font-weight: 800; color: var(--accent-orange); font-size: 0.84rem; }
        .seq-name { font-weight: 600; color: var(--text-main); }
        .seq-fee-confirmed {
            color: #fbbf24;
            font-weight: 700;
            font-size: 0.82rem;
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid rgba(245, 158, 11, 0.35);
            padding: 4px 10px;
            border-radius: 7px;
            white-space: nowrap;
        }
        .selected-level-fee-badge {
            margin-top: 8px;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(56, 189, 248, 0.11);
            border: 1px solid rgba(56, 189, 248, 0.32);
            color: var(--accent-blue);
            font-size: 0.86rem;
            font-weight: 700;
        }
        .fee-red-alert {
            display: none;
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 11px 14px;
            border-radius: 10px;
            margin-top: 8px;
            font-weight: 700;
            font-size: 0.88rem;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .field-group label { display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 7px; }
        .field-control {
            width: 100%;
            padding: 11px 14px;
            background: rgba(3, 7, 18, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.93rem;
        }
        .field-control:focus { outline: none; border-color: var(--accent-orange); }
        .hp-trap { display: none !important; }
        .submit-adm-btn {
            width: 100%;
            margin-top: 22px;
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            font-weight: 800;
            font-size: 1rem;
            cursor: pointer;
        }
        .challan-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 8px;
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.84rem;
        }
        .challan-link-btn:hover { color: var(--accent-orange); }

        .track-box {
            margin-top: 30px;
            background: linear-gradient(145deg, rgba(11, 24, 44, 0.96), rgba(6, 14, 28, 0.96));
            border: 2px solid rgba(245, 158, 11, 0.5);
            border-radius: 18px;
            padding: 22px;
            position: relative;
            overflow: hidden;
        }
        .track-must-banner {
            background: rgba(56, 189, 248, 0.12);
            border-left: 4px solid var(--accent-blue);
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            font-size: 0.88rem;
            color: #e2e8f0;
            line-height: 1.5;
        }
        .status-card-pending {
            margin-top: 16px;
            padding: 20px;
            border-radius: 14px;
            background: rgba(245, 158, 11, 0.12);
            border: 1.5px solid #f59e0b;
        }
        .status-word-pending {
            font-size: 2rem;
            font-weight: 900;
            letter-spacing: 2px;
            color: #fbbf24;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .status-card-rejected {
            margin-top: 16px;
            padding: 20px;
            border-radius: 14px;
            background: rgba(239, 68, 68, 0.14);
            border: 1.5px solid #ef4444;
        }
        .status-word-rejected {
            font-size: 1.85rem;
            font-weight: 900;
            letter-spacing: 1.5px;
            color: #fca5a5;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .status-card-approved {
            margin-top: 16px;
            padding: 24px 20px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.18), rgba(245, 158, 11, 0.18));
            border: 2px solid #34d399;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.22);
        }
        .congrats-headline {
            font-size: clamp(1.7rem, 4vw, 2.55rem);
            font-weight: 900;
            letter-spacing: 1px;
            color: #fde047;
            text-transform: uppercase;
            line-height: 1.15;
            margin-bottom: 8px;
            position: relative;
            z-index: 2;
        }
        .welcome-student-line {
            font-size: 1.12rem;
            font-weight: 800;
            color: #f8fafc;
            margin-bottom: 8px;
            position: relative;
            z-index: 2;
        }
        .flower-burst-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
        }
        .flower-petal {
            position: absolute;
            bottom: -24px;
            font-size: 1.35rem;
            animation: burstUpward 3.4s ease-out infinite;
            opacity: 0;
        }
        @keyframes burstUpward {
            0% { transform: translateY(10px) translateX(0) scale(0.5) rotate(0deg); opacity: 0; }
            18% { opacity: 1; transform: translateY(-20px) translateX(var(--drift-x, 12px)) scale(1.15) rotate(45deg); }
            80% { opacity: 0.95; }
            100% { transform: translateY(-230px) translateX(calc(var(--drift-x, 12px) * -1.4)) scale(0.95) rotate(240deg); opacity: 0; }
        }
        .track-result {
            margin-top: 14px;
            padding: 14px;
            border-radius: 12px;
            background: rgba(13, 27, 48, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.88rem;
            position: relative;
            z-index: 2;
        }
        @media (max-width: 900px) {
            .academy-navbar { flex-direction: column; align-items: flex-start; padding: 12px 16px; gap: 10px; }
            .nav-tabs-row { width: 100%; gap: 8px; }
            .nav-tab-item { font-size: 0.85rem; padding: 6px 10px; }
            .form-grid { grid-template-columns: 1fr; }
            .seq-row { grid-template-columns: 34px 1fr; }
            .seq-fee-confirmed { grid-column: 2 / -1; justify-self: start; }
        }
    </style>
</head>
<body>

    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <header class="academy-navbar">
        <div class="nav-brand-group">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Times Academy Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.35rem; font-weight: 800;">Times Academy</h2>
                <span style="color: var(--accent-orange); font-size: 0.72rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Sariab Road, Quetta</span>
            </div>
        </div>

        <nav class="nav-tabs-row" aria-label="Main Navigation">
            <a href="index.php" class="nav-tab-item">Home</a>
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item active">Admissions</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>

            <?php if (!isAdminLoggedIn()): ?>
                <a href="admin/login.php" class="admin-3d-btn" style="margin-left: 8px;">Admin Portal</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="admission-wrap">
        <div class="admission-card">
            <div style="text-align: center; margin-bottom: 18px;">
                <h1 style="margin: 0 0 4px; font-size: 1.9rem; font-weight: 900;">Online Admission Form</h1>
                <p style="margin: 0; color: var(--accent-blue); font-size: 0.92rem; font-weight: 600;">Times Academy • Sariab Road, Quetta</p>
            </div>

            <!-- Instant Manual Payment Box (Works Directly Without Challan) -->
            <div class="top-account-box">
                <div style="font-size: 0.98rem;">
                    <strong style="color: var(--accent-orange);"><i class="fa-solid fa-bolt"></i> Direct Manual Fee Payment (No Challan Required):</strong>
                    <strong>JazzCash / Easypaisa: <span id="officialAccountNumber"><?php echo htmlspecialchars($jazzcashNumber, ENT_QUOTES, 'UTF-8'); ?></span></strong> —
                    <span><strong><?php echo htmlspecialchars($jazzcashName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                </div>
                <div class="small-note" style="margin-top: 6px; color: #e2e8f0;">
                    Pay directly without printing a challan: click below to copy the account number or required fee, send the fee via JazzCash/Easypaisa, enter the <strong>TID</strong> and attach the payment screenshot right below, and submit your admission in one step.
                </div>

                <div class="quick-pay-bar">
                    <button type="button" class="quick-action-btn primary" id="copyAndFillFeeBtn">
                        <i class="fa-regular fa-copy"></i> Copy Number &amp; Fill Required Fee
                    </button>
                    <button type="button" class="quick-action-btn desktop-copy-btn" id="copyNumberOnlyBtn">
                        <i class="fa-solid fa-clone"></i> Copy <?php echo htmlspecialchars($jazzcashNumber, ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                    <span class="mobile-wallet-group">
                        <a href="easypaisa://" class="quick-action-btn" data-wallet-app="Easypaisa">
                            <i class="fa-solid fa-mobile-screen-button"></i> Easypaisa
                        </a>
                        <a href="jazzcash://" class="quick-action-btn" data-wallet-app="JazzCash">
                            <i class="fa-solid fa-mobile-screen-button"></i> JazzCash
                        </a>
                        <button type="button" class="quick-action-btn" id="mobileCopyNumberBtn">
                            <i class="fa-regular fa-copy"></i> Copy <?php echo htmlspecialchars($jazzcashNumber, ENT_QUOTES, 'UTF-8'); ?>
                        </button>
                    </span>
                </div>
                <div class="quick-copy-status" id="quickCopyStatus"></div>
            </div>

            <div class="explorer-box">
                <button type="button" class="explorer-trigger" id="toggleExplorerBtn" aria-expanded="false" aria-controls="coursesFeeDrawer">
                    <span><i class="fa-solid fa-layer-group" style="color: var(--accent-orange); margin-right: 8px;"></i> Check &amp; Explore Courses and Their Fee</span>
                    <span id="explorerChevron"><i class="fa-solid fa-chevron-down"></i></span>
                </button>

                <div class="explorer-drawer" id="coursesFeeDrawer">
                    <div class="small-note" style="margin-bottom: 14px;">
                        Click any row below to select that course/level automatically. English book charge is optional (+Rs. 200).
                    </div>

                    <?php foreach ($courseGroups as $groupTitle => $items): ?>
                        <div class="group-block">
                            <h3 class="group-title"><?php echo htmlspecialchars($groupTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                            <?php foreach ($items as $idx => $item): ?>
                                <?php
                                $seqNo = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
                                if ($item['mode'] === 'english_book') {
                                    $feeTag = 'Rs. ' . number_format($item['base_fee']) . ' (No Book) / Rs. ' . number_format($item['base_fee'] + $bookFee) . ' (With Book)';
                                } elseif ($item['mode'] === 'per_subject') {
                                    $feeTag = 'Rs. ' . number_format($item['base_fee']) . ' / Subject / Month';
                                } else {
                                    $feeTag = 'Rs. ' . number_format($item['base_fee']) . ' / Month';
                                }
                                ?>
                                <div class="seq-row" onclick="selectCourseFromDrawer('<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>')">
                                    <span class="seq-num"><?php echo htmlspecialchars($seqNo, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="seq-name"><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="seq-fee-confirmed"><?php echo htmlspecialchars($feeTag, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div style="background: rgba(245, 158, 11, 0.16); border: 1px solid #f59e0b; color: #fde68a; padding: 15px; border-radius: 12px; margin-bottom: 18px; text-align: center; font-size: 0.92rem; line-height: 1.6;">
                    <strong>Admission Request Submitted!</strong><br>
                    Your application has been recorded. If you submitted a TID &amp; payment proof, admin will verify it; if submitted unpaid, it remains <strong>PENDING &amp; UNPAID</strong> until verified.
                    <?php if ($lastSubmittedRef !== ''): ?>
                        <br><span style="color: #38bdf8;">Reference / TID: <strong><?php echo htmlspecialchars($lastSubmittedRef, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    <?php endif; ?>
                </div>
            <?php elseif (isset($_GET['error'])): ?>
                <div style="background: rgba(239, 68, 68, 0.16); border: 1px solid #ef4444; color: #fca5a5; padding: 14px; border-radius: 12px; margin-bottom: 18px; text-align: center; font-weight: 700; font-size: 0.92rem;">
                    <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form action="process-admission.php" method="POST" enctype="multipart/form-data" id="admissionForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="field-group hp-trap">
                    <label for="website_url">Website</label>
                    <input type="text" id="website_url" name="website_url" class="field-control" autocomplete="off">
                </div>

                <div class="form-grid">
                    <div class="field-group">
                        <label for="full_name">Student Full Name *</label>
                        <input type="text" id="full_name" name="full_name" class="field-control" required maxlength="120">
                    </div>

                    <div class="field-group">
                        <label for="father_name">Father Name *</label>
                        <input type="text" id="father_name" name="father_name" class="field-control" required maxlength="120">
                    </div>

                    <div class="field-group">
                        <label for="phone">Phone / WhatsApp Number *</label>
                        <input type="tel" id="phone" name="phone" class="field-control" required maxlength="30">
                    </div>

                    <div class="field-group">
                        <label for="email">Email Address <span class="small-note">(Optional)</span></label>
                        <input type="email" id="email" name="email" class="field-control" maxlength="150">
                    </div>

                    <div class="field-group">
                        <label for="program_key">Select Level / Course *</label>
                        <select id="program_key" name="program_key" class="field-control" required>
                            <?php foreach ($courseGroups as $groupTitle => $items): ?>
                                <optgroup label="<?php echo htmlspecialchars($groupTitle, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php foreach ($items as $item): ?>
                                        <option value="<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $preselectedProg === $item['key'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div id="selectedLevelFeeInfo" class="selected-level-fee-badge"></div>
                    </div>

                    <div class="field-group" id="packageOptionGroup">
                        <label for="package_type">Fee Option *</label>
                        <select id="package_type" name="package_type" class="field-control" required>
                            <option value="class_only">Without Book (Class Fee Only)</option>
                            <option value="with_book">With Book (+Rs. 200 Book Fee)</option>
                        </select>
                        <div class="small-note" id="packageHelperText" style="margin-top: 6px;">Optional English book is Rs. 200 per level.</div>
                    </div>

                    <div class="field-group" id="subjectsCountGroup" style="display: none;">
                        <label for="subjects_count">Number of Subjects *</label>
                        <input type="number" id="subjects_count" name="subjects_count" class="field-control" min="1" max="8" value="1">
                        <div class="small-note" id="subjectsHelperText" style="margin-top: 6px;">Total fee = Per-subject monthly fee × Number of subjects.</div>
                    </div>

                    <div class="field-group">
                        <label for="payment_mode">Payment Method *</label>
                        <select id="payment_mode" name="payment_mode" class="field-control" required>
                            <option value="manual_jazzcash">Direct Manual Transfer — JazzCash / Easypaisa (No Challan Needed)</option>
                            <option value="one_time_challan">Optional Printable Challan Slip</option>
                        </select>
                        <a href="challan.php" id="challanGeneratorLink" target="_blank" rel="noopener" class="challan-link-btn">
                            <i class="fa-solid fa-print"></i> Optional: Print Challan Slip Only If Needed
                        </a>
                    </div>

                    <div class="field-group">
                        <label for="challan_code" id="challanLabel">Transaction ID (TID) *</label>
                        <input type="text" id="challan_code" name="challan_code" class="field-control" minlength="6" maxlength="60" placeholder="Enter JazzCash / Easypaisa TID after paying">
                        <div class="small-note" id="challanHelperText" style="margin-top: 5px;">Enter your payment TID to submit fee &amp; admission together immediately.</div>
                    </div>

                    <div class="field-group">
                        <label for="submitted_fee">Fee Amount (PKR / Rs.) <span class="small-note">(0 if unpaid for now)</span></label>
                        <input type="number" step="1" min="0" id="submitted_fee" name="submitted_fee" class="field-control" value="0">
                        <div id="feeInsufficientAlert" class="fee-red-alert">
                            Go to visit Times Academy officially — your fee is not sufficient.
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="proof_file">Payment Proof Screenshot <span class="small-note" id="proofReqLabel">(Optional if unpaid now; required when fee is entered)</span></label>
                        <input type="file" id="proof_file" name="proof_file" class="field-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>

                <button type="submit" class="submit-adm-btn">Pay &amp; Submit Admission Now</button>
            </form>

            <!-- Prominent Applicant Admission & Payment Status Board -->
            <section class="track-box" id="checkStatusSection">
                <h3 style="margin: 0 0 8px; font-size: 1.18rem; font-weight: 900; color: var(--accent-orange);">
                    <i class="fa-solid fa-shield-halved"></i> Admission Confirmation &amp; Payment Status Checker
                </h3>

                <div class="track-must-banner">
                    <strong>You must check your admission status!</strong> Enter the exact <strong>TID / Challan Reference</strong> or <strong>Phone Number</strong> you provided in the admission form. Please rest assured—verification by the admin may take some time, so check back here to see your confirmed status.
                </div>

                <form method="GET" action="admissions.php#checkStatusSection" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <input
                        type="text"
                        name="track"
                        class="field-control"
                        style="flex: 1; min-width: 230px;"
                        value="<?php echo htmlspecialchars($lookupInput, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Enter exact TID / Challan ID or Phone number from admission form..."
                        required
                    >
                    <button type="submit" class="submit-adm-btn" style="width: auto; margin-top: 0; padding: 11px 22px; font-size: 0.92rem;">
                        <i class="fa-solid fa-magnifying-glass"></i> Check Status Now
                    </button>
                </form>

                <?php if ($lookupError !== ''): ?>
                    <div class="track-result" style="border-color: #ef4444; color: #fca5a5; font-weight: 700;">
                        <?php echo htmlspecialchars($lookupError, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php elseif ($lookupRecord): ?>
                    <?php
                        $st = strtolower(trim((string)($lookupRecord['status'] ?? 'pending')));
                        $stuName = htmlspecialchars((string)($lookupRecord['full_name'] ?? 'Student'), ENT_QUOTES, 'UTF-8');
                        $fathName = htmlspecialchars((string)($lookupRecord['father_name'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $progName = htmlspecialchars((string)($lookupRecord['program_label'] ?? 'Selected Program'), ENT_QUOTES, 'UTF-8');
                        $refCode = htmlspecialchars((string)($lookupRecord['challan_code'] ?? ''), ENT_QUOTES, 'UTF-8');
                    ?>

                    <?php if ($st === 'approved'): ?>
                        <div class="status-card-approved">
                            <div class="flower-burst-layer" aria-hidden="true">
                                <span class="flower-petal" style="left: 8%; animation-delay: 0s; --drift-x: 16px;">🌸</span>
                                <span class="flower-petal" style="left: 19%; animation-delay: 0.45s; --drift-x: -18px;">🌼</span>
                                <span class="flower-petal" style="left: 32%; animation-delay: 0.9s; --drift-x: 14px;">🌺</span>
                                <span class="flower-petal" style="left: 47%; animation-delay: 0.25s; --drift-x: -14px;">🌻</span>
                                <span class="flower-petal" style="left: 61%; animation-delay: 0.75s; --drift-x: 20px;">🌸</span>
                                <span class="flower-petal" style="left: 74%; animation-delay: 1.1s; --drift-x: -16px;">🌺</span>
                                <span class="flower-petal" style="left: 86%; animation-delay: 0.55s; --drift-x: 12px;">🌼</span>
                            </div>

                            <div class="congrats-headline">CONGRATULATIONS!</div>
                            <div class="welcome-student-line">
                                Welcome to Times Academy, <?php echo $stuName; ?><?php echo $fathName !== '' ? ' s/o ' . $fathName : ''; ?>!
                            </div>
                            <div style="font-size: 0.98rem; font-weight: 700; color: #fde68a; position: relative; z-index: 2;">
                                You are most welcome to Times Academy for joining <strong><?php echo $progName; ?></strong>. Your admission is <strong>CONFIRMED &amp; PAID</strong>.
                            </div>

                            <div class="track-result">
                                <div><strong>Reference / TID:</strong> <?php echo $refCode; ?></div>
                                <div style="margin-top: 4px;">
                                    <strong>Admission Status:</strong> <span style="color: #34d399; font-weight: 800;">APPROVED &amp; CONFIRMED</span> |
                                    <strong>Fee Status:</strong> <span style="color: #34d399; font-weight: 800;">PAID</span>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($st === 'rejected'): ?>
                        <div class="status-card-rejected">
                            <div class="status-word-rejected">REJECTED</div>
                            <div style="font-size: 0.98rem; font-weight: 700; color: #fecaca; line-height: 1.6;">
                                Dear <strong><?php echo $stuName; ?></strong><?php echo $fathName !== '' ? ' (s/o ' . $fathName . ')' : ''; ?>, your admission request for <strong><?php echo $progName; ?></strong> has been <strong>rejected by the admin</strong> and remains <strong>UNPAID</strong>.
                            </div>
                            <div style="margin-top: 8px; font-size: 0.94rem; font-weight: 700; color: #fde68a;">
                                Please visit <strong>Times Academy</strong> officially at <strong>Sariab Road, Quetta</strong> (reception / administration office) for guidance and verification.
                            </div>
                            <div class="track-result">
                                <div><strong>Reference / TID:</strong> <?php echo $refCode; ?></div>
                                <div style="margin-top: 4px;">
                                    <strong>Admission Status:</strong> <span style="color: #fca5a5; font-weight: 800;">REJECTED</span> |
                                    <strong>Fee Status:</strong> <span style="color: #fca5a5; font-weight: 800;">UNPAID</span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="status-card-pending">
                            <div class="status-word-pending">PENDING</div>
                            <div style="font-size: 0.98rem; font-weight: 700; color: #fde68a; line-height: 1.6;">
                                Dear <strong><?php echo $stuName; ?></strong><?php echo $fathName !== '' ? ' (s/o ' . $fathName . ')' : ''; ?>, your admission request for <strong><?php echo $progName; ?></strong> is currently in <strong>PENDING</strong> and has <strong>not yet been verified or approved by the admin</strong>.
                            </div>
                            <div class="small-note" style="margin-top: 8px; color: #e2e8f0;">
                                Your fee is currently <strong>UNPAID / NOT FINALIZED</strong>. Please rest assured—verification by the admin may take some time; keep checking this status box with your reference or phone number.
                            </div>
                            <div class="track-result">
                                <div><strong>Reference / TID:</strong> <?php echo $refCode; ?></div>
                                <div style="margin-top: 4px;">
                                    <strong>Admission Status:</strong> <span style="color: #fbbf24; font-weight: 800;">PENDING (NOT APPROVED YET)</span> |
                                    <strong>Fee Status:</strong> <span style="color: #fca5a5; font-weight: 800;">UNPAID</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer style="background: rgba(3, 7, 18, 0.95); border-top: 1px solid rgba(245, 158, 11, 0.2); padding: 24px; text-align: center; color: var(--text-micro); font-size: 12px;">
        <p style="margin: 0;">&copy; 2026 Times Academy Quetta. All rights reserved.</p>
    </footer>

    <script>
        (function () {
            const programs = <?php echo json_encode($flatPrograms, JSON_UNESCAPED_UNICODE); ?>;
            const bookFee = <?php echo (int)$bookFee; ?>;
            const officialNumber = <?php echo json_encode($jazzcashNumber); ?>;

            const toggleBtn = document.getElementById('toggleExplorerBtn');
            const drawer = document.getElementById('coursesFeeDrawer');
            const chevron = document.getElementById('explorerChevron');
            const progSelect = document.getElementById('program_key');
            const pkgGroup = document.getElementById('packageOptionGroup');
            const pkgSelect = document.getElementById('package_type');
            const subjGroup = document.getElementById('subjectsCountGroup');
            const subjInput = document.getElementById('subjects_count');
            const modeSelect = document.getElementById('payment_mode');
            const challanInput = document.getElementById('challan_code');
            const challanLabel = document.getElementById('challanLabel');
            const challanHelper = document.getElementById('challanHelperText');
            const challanLink = document.getElementById('challanGeneratorLink');
            const feeInput = document.getElementById('submitted_fee');
            const proofInput = document.getElementById('proof_file');
            const proofReqLabel = document.getElementById('proofReqLabel');
            const levelFeeBadge = document.getElementById('selectedLevelFeeInfo');
            const redAlert = document.getElementById('feeInsufficientAlert');
            const form = document.getElementById('admissionForm');
            const copyAndFillFeeBtn = document.getElementById('copyAndFillFeeBtn');
            const copyNumberOnlyBtn = document.getElementById('copyNumberOnlyBtn');
            const mobileCopyNumberBtn = document.getElementById('mobileCopyNumberBtn');
            const quickCopyStatus = document.getElementById('quickCopyStatus');

            function copyToClipboard(text, message) {
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(function () {
                        if (quickCopyStatus) quickCopyStatus.textContent = message;
                    }).catch(function () {
                        fallbackCopy(text, message);
                    });
                } else {
                    fallbackCopy(text, message);
                }
            }

            function fallbackCopy(text, message) {
                const temp = document.createElement('textarea');
                temp.value = text;
                temp.setAttribute('readonly', '');
                temp.style.position = 'absolute';
                temp.style.left = '-9999px';
                document.body.appendChild(temp);
                temp.select();
                try {
                    document.execCommand('copy');
                    if (quickCopyStatus) quickCopyStatus.textContent = message;
                } catch (e) {}
                document.body.removeChild(temp);
            }

            if (copyAndFillFeeBtn) {
                copyAndFillFeeBtn.addEventListener('click', function () {
                    const exactFee = getExactRequiredFee() || 0;
                    feeInput.value = String(exactFee);
                    syncLevelAndPaymentUI();
                    validateFee();
                    copyToClipboard(
                        officialNumber,
                        `Copied ${officialNumber} and filled required fee Rs. ${Number(exactFee).toLocaleString()}! Send payment, paste TID below, and attach proof.`
                    );
                });
            }

            if (copyNumberOnlyBtn) {
                copyNumberOnlyBtn.addEventListener('click', function () {
                    copyToClipboard(officialNumber, `Copied account number ${officialNumber}.`);
                });
            }

            if (mobileCopyNumberBtn) {
                mobileCopyNumberBtn.addEventListener('click', function () {
                    copyToClipboard(officialNumber, `Copied ${officialNumber}. Paste it inside Easypaisa or JazzCash.`);
                });
            }

            document.querySelectorAll('[data-wallet-app]').forEach(function (link) {
                link.addEventListener('click', function () {
                    const appName = link.getAttribute('data-wallet-app') || 'Wallet';
                    copyToClipboard(officialNumber, `Opening ${appName}... Number ${officialNumber} copied for payment.`);
                });
            });

            if (toggleBtn && drawer) {
                toggleBtn.addEventListener('click', function () {
                    const isOpen = drawer.classList.toggle('open');
                    toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    if (chevron) {
                        chevron.innerHTML = isOpen
                            ? '<i class="fa-solid fa-chevron-up"></i>'
                            : '<i class="fa-solid fa-chevron-down"></i>';
                    }
                });
            }

            window.selectCourseFromDrawer = function (key) {
                if (!programs[key] || !progSelect) return;
                progSelect.value = key;
                syncLevelAndPaymentUI();
                validateFee();
                progSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
            };

            function getExactRequiredFee() {
                const p = programs[progSelect.value];
                if (!p) return null;
                const base = Number(p.base_fee || 0);
                if (p.mode === 'english_book') {
                    return pkgSelect.value === 'with_book' ? (base + bookFee) : base;
                }
                if (p.mode === 'per_subject') {
                    const count = Math.max(1, parseInt(subjInput.value || '1', 10) || 1);
                    return base * count;
                }
                return base;
            }

            function syncChallanQueryLink() {
                const nameVal = encodeURIComponent((document.getElementById('full_name').value || '').trim());
                const fatherVal = encodeURIComponent((document.getElementById('father_name').value || '').trim());
                const phoneVal = encodeURIComponent((document.getElementById('phone').value || '').trim());
                const progVal = encodeURIComponent(progSelect.value || 'beginner');
                const feeVal = encodeURIComponent(String(getExactRequiredFee() || 0));
                challanLink.href = `challan.php?program=${progVal}&fee=${feeVal}&name=${nameVal}&father=${fatherVal}&phone=${phoneVal}`;
            }

            function syncLevelAndPaymentUI() {
                const p = programs[progSelect.value];
                const exactFee = getExactRequiredFee();
                if (!p) return;

                if (p.mode === 'english_book') {
                    pkgGroup.style.display = 'block';
                    subjGroup.style.display = 'none';
                    const optLabel = pkgSelect.value === 'with_book' ? 'With Book (+Rs. 200)' : 'Without Book';
                    levelFeeBadge.textContent = `Required Fee (${p.name} — ${optLabel}): Rs. ${Number(exactFee).toLocaleString()}`;
                } else if (p.mode === 'per_subject') {
                    pkgGroup.style.display = 'none';
                    subjGroup.style.display = 'block';
                    const count = Math.max(1, parseInt(subjInput.value || '1', 10) || 1);
                    levelFeeBadge.textContent = `Required Fee (${p.name} × ${count} Subject${count > 1 ? 's' : ''}): Rs. ${Number(exactFee).toLocaleString()} / month`;
                } else {
                    pkgGroup.style.display = 'none';
                    subjGroup.style.display = 'none';
                    levelFeeBadge.textContent = `Required Fee (${p.name}): Rs. ${Number(exactFee).toLocaleString()} / month`;
                }

                const enteredFee = Number(feeInput.value || 0);
                const isChallanMode = (modeSelect.value === 'one_time_challan');

                if (isChallanMode) {
                    challanLabel.textContent = 'One-Time Challan ID (Optional if unpaid now)';
                    challanInput.required = false;
                    challanInput.placeholder = 'Optional now — leave blank to generate unpaid challan or enter ID';
                    challanHelper.textContent = 'If left blank while unpaid, a unique One-Time Challan ID is generated for your pending record.';
                } else {
                    challanLabel.textContent = enteredFee > 0 ? 'JazzCash / Easypaisa TID *' : 'Transaction ID (TID) (Optional if unpaid now)';
                    challanInput.required = enteredFee > 0;
                    challanInput.placeholder = 'Enter unique TID from payment receipt';
                    challanHelper.textContent = 'Enter TID and attach proof to submit fee & admission together right now.';
                }

                if (enteredFee > 0) {
                    proofInput.required = true;
                    proofReqLabel.textContent = '(JPG, PNG, WEBP - Max 3MB) *';
                } else {
                    proofInput.required = false;
                    proofReqLabel.textContent = '(Optional when fee is 0 / unpaid for now)';
                }

                syncChallanQueryLink();
            }

            function validateFee() {
                if (feeInput.value === '' || Number(feeInput.value) === 0) {
                    redAlert.style.display = 'none';
                    return true;
                }
                const entered = Number(feeInput.value);
                const exactFee = getExactRequiredFee();

                if (exactFee === null || Number.isNaN(entered) || entered !== exactFee) {
                    redAlert.style.display = 'block';
                    return false;
                }

                redAlert.style.display = 'none';
                return true;
            }

            progSelect.addEventListener('change', function () {
                syncLevelAndPaymentUI();
                validateFee();
            });
            pkgSelect.addEventListener('change', function () {
                syncLevelAndPaymentUI();
                validateFee();
            });
            subjInput.addEventListener('input', function () {
                syncLevelAndPaymentUI();
                validateFee();
            });
            modeSelect.addEventListener('change', syncLevelAndPaymentUI);
            feeInput.addEventListener('input', function () {
                syncLevelAndPaymentUI();
                validateFee();
            });
            ['full_name', 'father_name', 'phone'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.addEventListener('input', syncChallanQueryLink);
            });

            form.addEventListener('submit', function (e) {
                syncLevelAndPaymentUI();
                if (!validateFee()) {
                    e.preventDefault();
                }
            });

            syncLevelAndPaymentUI();
        })();
    </script>
</body>
</html>