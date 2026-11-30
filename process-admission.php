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

function admRedirectError(string $message): void
{
    header('Location: admissions.php?error=' . urlencode($message));
    exit;
}

function admRedirectSuccess(string $refCode): void
{
    $_SESSION['last_submitted_ref'] = $refCode;
    $_SESSION['active_challan_code'] = $refCode;
    header('Location: admissions.php?success=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admRedirectError('Invalid request method.');
}

$postedToken  = (string)($_POST['csrf_token'] ?? '');
$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    admRedirectError('Security token mismatch. Please refresh and try again.');
}

$honeypot = trim((string)($_POST['website_url'] ?? ''));
if ($honeypot !== '') {
    admRedirectSuccess('TA-' . date('Ymd') . '-SPAM');
}

$fullName        = trim((string)($_POST['full_name'] ?? ''));
$fatherName      = trim((string)($_POST['father_name'] ?? ''));
$phone           = trim((string)($_POST['phone'] ?? ''));
$emailRaw        = trim((string)($_POST['email'] ?? ''));
$programKey      = strtolower(trim((string)($_POST['program_key'] ?? 'beginner')));
$packageType     = (string)($_POST['package_type'] ?? 'class_only');
$subjectsCount   = max(1, min(8, (int)($_POST['subjects_count'] ?? 1)));
$paymentMode     = (string)($_POST['payment_mode'] ?? 'manual_jazzcash');
$challanCode     = strtoupper(trim((string)($_POST['challan_code'] ?? '')));
$submittedFeeRaw = trim((string)($_POST['submitted_fee'] ?? '0'));
$bookFee         = 200;

if ($fullName === '' || mb_strlen($fullName) > 120) {
    admRedirectError('Please enter a valid student full name.');
}
if ($fatherName === '' || mb_strlen($fatherName) > 120) {
    admRedirectError('Please enter a valid father name.');
}
if ($phone === '' || mb_strlen($phone) > 30 || !preg_match('/^[0-9+\-\s()]{7,30}$/', $phone)) {
    admRedirectError('Please enter a valid phone or WhatsApp number.');
}

$email = null;
if ($emailRaw !== '') {
    if (mb_strlen($emailRaw) > 150 || !filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
        admRedirectError('Please enter a valid email address or leave it optional.');
    }
    $email = $emailRaw;
}

$programCatalog = [
    'beginner'          => ['label' => 'Beginner (English)', 'mode' => 'english_book',  'base_fee' => 1500],
    'level_1'           => ['label' => 'Level 1 (English)', 'mode' => 'english_book',  'base_fee' => 1700],
    'level_2'           => ['label' => 'Level 2 (English)', 'mode' => 'english_book',  'base_fee' => 1800],
    'level_3'           => ['label' => 'Level 3 (English)', 'mode' => 'english_book',  'base_fee' => 2000],
    'level_4'           => ['label' => 'Level 4 (English)', 'mode' => 'english_book',  'base_fee' => 2500],
    'level_5'           => ['label' => 'Level 5 (English)', 'mode' => 'english_book',  'base_fee' => 3000],
    'advanced'          => ['label' => 'Advanced (English)', 'mode' => 'english_book',  'base_fee' => 4000],
    'cit'               => ['label' => 'CIT', 'mode' => 'fixed_monthly', 'base_fee' => 1000],
    'dit'               => ['label' => 'DIT', 'mode' => 'fixed_monthly', 'base_fee' => 1000],
    'adit_idit'         => ['label' => 'ADIT / IDIT', 'mode' => 'fixed_monthly', 'base_fee' => 1500],
    'typing_course'     => ['label' => 'Typing Course', 'mode' => 'fixed_monthly', 'base_fee' => 1000],
    'yt_monetization'   => ['label' => 'YouTube Monetization', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'ai'                => ['label' => 'Artificial Intelligence (AI)', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'web_dev'           => ['label' => 'Web Development', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'trading'           => ['label' => 'Trading', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'ecommerce'         => ['label' => 'E-Commerce', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'cinematic_video'   => ['label' => 'Cinematic Camera Shooting & Video Production Master Class', 'mode' => 'fixed_monthly', 'base_fee' => 2000],
    'tuition_1_3'       => ['label' => 'Class 1 to 3 (All Subjects)', 'mode' => 'fixed_monthly', 'base_fee' => 1000],
    'tuition_3_5'       => ['label' => 'Class 3 to 5 (Per Subject)', 'mode' => 'per_subject',   'base_fee' => 600],
    'tuition_5_8'       => ['label' => 'Class 5 to 8 (Per Subject)', 'mode' => 'per_subject',   'base_fee' => 800],
    'c9_12_biology'     => ['label' => 'Class 9–12 / FSc — Biology', 'mode' => 'per_subject',   'base_fee' => 1000],
    'c9_12_physics'     => ['label' => 'Class 9–12 / FSc — Physics', 'mode' => 'per_subject',   'base_fee' => 1000],
    'c9_12_mathematics' => ['label' => 'Class 9–12 / FSc — Mathematics', 'mode' => 'per_subject',   'base_fee' => 1000],
    'c9_12_chemistry'   => ['label' => 'Class 9–12 / FSc — Chemistry', 'mode' => 'per_subject',   'base_fee' => 1000],
];

if (!array_key_exists($programKey, $programCatalog)) {
    admRedirectError('Please select a valid admission level or course.');
}
if (!in_array($packageType, ['class_only', 'with_book'], true)) {
    $packageType = 'class_only';
}
if (!in_array($paymentMode, ['manual_jazzcash', 'one_time_challan'], true)) {
    $paymentMode = 'manual_jazzcash';
}

$progInfo = $programCatalog[$programKey];
$baseFee  = (float)$progInfo['base_fee'];

if ($progInfo['mode'] === 'english_book') {
    $exactFee = ($packageType === 'with_book') ? ($baseFee + (float)$bookFee) : $baseFee;
} elseif ($progInfo['mode'] === 'per_subject') {
    $exactFee = $baseFee * (float)$subjectsCount;
} else {
    $exactFee = $baseFee;
    $packageType = 'class_only';
}

if ($submittedFeeRaw === '' || !is_numeric($submittedFeeRaw)) {
    admRedirectError('Go to visit Times Academy officially — your fee is not sufficient.');
}
$submittedFee = (float)$submittedFeeRaw;

// Allow 0 for temporary unpaid request; if > 0, must match exact required fee
if ($submittedFee > 0 && $submittedFee !== $exactFee) {
    admRedirectError('Go to visit Times Academy officially — your fee is not sufficient.');
}

// Generate unique challan reference if omitted on unpaid challan submission
if ($challanCode === '' && ($paymentMode === 'one_time_challan' || $submittedFee === 0.0)) {
    $challanCode = 'TA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

if ($challanCode === '' || mb_strlen($challanCode) < 6 || mb_strlen($challanCode) > 60 || !preg_match('/^[A-Z0-9\-_]{6,60}$/', $challanCode)) {
    admRedirectError('Valid unique JazzCash TID or One-Time Challan ID is required when submitting a fee.');
}

$relativeProofPath = '';
$targetPath = '';
$hasUploadedProof = isset($_FILES['proof_file']) && is_array($_FILES['proof_file'])
    && (int)($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($submittedFee > 0 && !$hasUploadedProof) {
    admRedirectError('Payment proof image is required when submitting a fee payment.');
}

if ($hasUploadedProof) {
    if ((int)($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        admRedirectError('Failed to upload payment proof image.');
    }
    $fileSize = (int)($_FILES['proof_file']['size'] ?? 0);
    $maxBytes = 3 * 1024 * 1024;
    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        admRedirectError('Payment proof image must be between 1 KB and 3 MB.');
    }

    $tmpPath = (string)($_FILES['proof_file']['tmp_name'] ?? '');
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = $finfo ? finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!array_key_exists($mime, $allowedMimes)) {
        admRedirectError('Only JPG, PNG, and WEBP image receipts are allowed.');
    }

    $uploadDir = __DIR__ . '/uploads/proofs';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $htaccessPath = $uploadDir . '/.htaccess';
    if (!is_file($htaccessPath)) {
        file_put_contents(
            $htaccessPath,
            "Options -ExecCGI\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|phps|cgi|pl|py|jsp|asp|sh)$\">\nRequire all denied\n</FilesMatch>\n"
        );
    }

    $safeFile   = 'proof_' . date('Ymd_His') . '_' . bin2hex(random_bytes(10)) . '.' . $allowedMimes[$mime];
    $targetPath = $uploadDir . '/' . $safeFile;
    if (!move_uploaded_file($tmpPath, $targetPath)) {
        admRedirectError('Could not save uploaded receipt securely.');
    }
    $relativeProofPath = 'uploads/proofs/' . $safeFile;
}

$finalProgramLabel = $progInfo['label'];
if ($progInfo['mode'] === 'per_subject') {
    $finalProgramLabel .= ' (' . $subjectsCount . ' Subject' . ($subjectsCount > 1 ? 's' : '') . ')';
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    if ($targetPath !== '' && is_file($targetPath)) {
        @unlink($targetPath);
    }
    admRedirectError('Database connection unavailable.');
}

try {
    $chk = $pdo->prepare('SELECT id FROM admissions WHERE challan_code = :challan_code LIMIT 1');
    $chk->execute([':challan_code' => $challanCode]);
    if ($chk->fetch()) {
        if ($targetPath !== '' && is_file($targetPath)) {
            @unlink($targetPath);
        }
        admRedirectError('This TID or challan code has already been used and cannot be reused.');
    }

    $sql = 'INSERT INTO admissions (
        full_name, father_name, email, phone, program_key, program_label,
        package_type, payment_mode, submitted_fee, challan_code, proof_file,
        status, admin_seen, created_at
    ) VALUES (
        :full_name, :father_name, :email, :phone, :program_key, :program_label,
        :package_type, :payment_mode, :submitted_fee, :challan_code, :proof_file,
        \'pending\', 0, NOW()
    )';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':full_name'     => $fullName,
        ':father_name'   => $fatherName,
        ':email'         => $email,
        ':phone'         => $phone,
        ':program_key'   => $programKey,
        ':program_label' => $finalProgramLabel,
        ':package_type'  => $packageType,
        ':payment_mode'  => $paymentMode,
        ':submitted_fee' => number_format($submittedFee, 2, '.', ''),
        ':challan_code'  => $challanCode,
        ':proof_file'    => $relativeProofPath,
    ]);

    admRedirectSuccess($challanCode);
} catch (PDOException $e) {
    if ($targetPath !== '' && is_file($targetPath)) {
        @unlink($targetPath);
    }
    if ((string)$e->getCode() === '23000') {
        admRedirectError('Duplicate TID or challan code detected. Each reference is one-time use only.');
    }
    error_log('Admission insert error: ' . $e->getMessage());
    admRedirectError('Could not save admission record. Please try again.');
}