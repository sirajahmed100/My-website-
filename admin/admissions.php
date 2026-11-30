<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$authCandidates = [
    __DIR__ . '/includes/auth.php',
    __DIR__ . '/../includes/auth.php',
];
foreach ($authCandidates as $authFile) {
    if (is_file($authFile)) {
        require_once $authFile;
        break;
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isLoggedIn = false;
if (function_exists('isAdminLoggedIn')) {
    $isLoggedIn = (bool)isAdminLoggedIn();
} elseif (!empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_id']) || (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin')) {
    $isLoggedIn = true;
}

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$dbCandidates = [
    __DIR__ . '/../config/db.php',
    __DIR__ . '/../includes/db.php',
    __DIR__ . '/config/db.php',
    __DIR__ . '/includes/db.php',
];
foreach ($dbCandidates as $dbFile) {
    if (is_file($dbFile)) {
        require_once $dbFile;
        break;
    }
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

$noticeMsg = '';
$errorMsg  = '';

// Ensure admissions table & required columns stay synced with public admissions.php
if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            father_name VARCHAR(150) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            email VARCHAR(150) DEFAULT '',
            program_key VARCHAR(80) DEFAULT '',
            program_label VARCHAR(150) NOT NULL,
            package_type VARCHAR(40) DEFAULT 'class_only',
            payment_mode VARCHAR(40) DEFAULT 'manual_jazzcash',
            challan_code VARCHAR(100) NOT NULL,
            submitted_fee DECIMAL(10,2) DEFAULT 0.00,
            proof_file VARCHAR(255) DEFAULT '',
            status VARCHAR(20) DEFAULT 'pending',
            admin_seen TINYINT(1) DEFAULT 0,
            reviewed_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $colCheck = $pdo->query("SHOW COLUMNS FROM admissions LIKE 'admin_seen'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE admissions ADD COLUMN admin_seen TINYINT(1) DEFAULT 0");
        }
        $revCheck = $pdo->query("SHOW COLUMNS FROM admissions LIKE 'reviewed_at'")->fetch();
        if (!$revCheck) {
            $pdo->exec("ALTER TABLE admissions ADD COLUMN reviewed_at DATETIME NULL");
        }
    } catch (PDOException $e) {
        error_log('Admissions schema sync warning: ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($pdo) && ($pdo instanceof PDO)) {
    $postedToken  = (string)($_POST['admin_csrf_token'] ?? '');
    $sessionToken = (string)($_SESSION['admin_csrf_token'] ?? '');
    if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
        $errorMsg = 'Invalid security token. Please reload the page.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'mark_all_seen') {
                $stmt = $pdo->prepare('UPDATE admissions SET admin_seen = 1 WHERE admin_seen = 0');
                $stmt->execute();
                $noticeMsg = 'All new admission notifications marked as seen.';
            } elseif ($action === 'set_status') {
                $admId     = (int)($_POST['admission_id'] ?? 0);
                $newStatus = (string)($_POST['new_status'] ?? '');
                if ($admId > 0 && in_array($newStatus, ['approved', 'rejected', 'pending'], true)) {
                    $reviewedAt = ($newStatus === 'pending') ? null : date('Y-m-d H:i:s');
                    $stmt = $pdo->prepare(
                        'UPDATE admissions
                         SET status = :status, admin_seen = 1, reviewed_at = :reviewed_at
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':status'      => $newStatus,
                        ':reviewed_at' => $reviewedAt,
                        ':id'          => $admId,
                    ]);

                    // Sync approved online admission into main students directory if not already present
                    if ($newStatus === 'approved') {
                        try {
                            $admStmt = $pdo->prepare('SELECT full_name, father_name, program_label, phone, email, created_at FROM admissions WHERE id = ? LIMIT 1');
                            $admStmt->execute([$admId]);
                            $admRow = $admStmt->fetch(PDO::FETCH_ASSOC);

                            if ($admRow) {
                                $pdo->exec("CREATE TABLE IF NOT EXISTS students (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    student_name VARCHAR(100) NOT NULL,
                                    father_name VARCHAR(100) NOT NULL,
                                    course VARCHAR(100) NOT NULL,
                                    phone VARCHAR(20) NOT NULL,
                                    email VARCHAR(100) DEFAULT '',
                                    admission_date DATE NOT NULL,
                                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                                $dupStmt = $pdo->prepare('SELECT id FROM students WHERE student_name = ? AND phone = ? AND course = ? LIMIT 1');
                                $dupStmt->execute([
                                    (string)$admRow['full_name'],
                                    (string)$admRow['phone'],
                                    (string)$admRow['program_label'],
                                ]);

                                if (!$dupStmt->fetch()) {
                                    $admDate = !empty($admRow['created_at'])
                                        ? date('Y-m-d', strtotime((string)$admRow['created_at']))
                                        : date('Y-m-d');
                                    $insStudent = $pdo->prepare(
                                        'INSERT INTO students (student_name, father_name, course, phone, email, admission_date) VALUES (?, ?, ?, ?, ?, ?)'
                                    );
                                    $insStudent->execute([
                                        mb_substr((string)$admRow['full_name'], 0, 100),
                                        mb_substr((string)$admRow['father_name'], 0, 100),
                                        mb_substr((string)$admRow['program_label'], 0, 100),
                                        mb_substr((string)$admRow['phone'], 0, 20),
                                        mb_substr((string)($admRow['email'] ?? ''), 0, 100),
                                        $admDate,
                                    ]);
                                }
                            }
                        } catch (PDOException $syncEx) {
                            error_log('Student sync warning: ' . $syncEx->getMessage());
                        }
                    }

                    $noticeMsg = "Admission #{$admId} updated to " . strtoupper($newStatus) . '.';
                }
            }
        } catch (PDOException $e) {
            error_log('Admin admissions action error: ' . $e->getMessage());
            $errorMsg = 'Could not update admission record.';
        }
    }
}

$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'all')));
if (!in_array($statusFilter, ['all', 'pending', 'approved', 'rejected', 'unseen'], true)) {
    $statusFilter = 'all';
}
$searchQuery = trim((string)($_GET['q'] ?? ''));

$stats = [
    'total'          => 0,
    'pending'        => 0,
    'approved'       => 0,
    'rejected'       => 0,
    'unseen'         => 0,
    'month_count'    => 0,
    'month_approved' => 0.0,
];
$rows = [];

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $sumStmt = $pdo->query(
            "SELECT
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_cnt,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_cnt,
                SUM(CASE WHEN admin_seen = 0 THEN 1 ELSE 0 END) AS unseen_cnt,
                SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN 1 ELSE 0 END) AS month_cnt,
                SUM(CASE WHEN status = 'approved' AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN submitted_fee ELSE 0 END) AS month_app_fee
             FROM admissions"
        );
        $s = $sumStmt->fetch(PDO::FETCH_ASSOC);
        if ($s) {
            $stats['total']          = (int)($s['total_cnt'] ?? 0);
            $stats['pending']        = (int)($s['pending_cnt'] ?? 0);
            $stats['approved']       = (int)($s['approved_cnt'] ?? 0);
            $stats['rejected']       = (int)($s['rejected_cnt'] ?? 0);
            $stats['unseen']         = (int)($s['unseen_cnt'] ?? 0);
            $stats['month_count']    = (int)($s['month_cnt'] ?? 0);
            $stats['month_approved'] = (float)($s['month_app_fee'] ?? 0);
        }

        $where = [];
        $params = [];

        if ($statusFilter === 'unseen') {
            $where[] = 'admin_seen = 0';
        } elseif (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'status = :status';
            $params[':status'] = $statusFilter;
        }

        if ($searchQuery !== '') {
            $where[] = '(full_name LIKE :q OR father_name LIKE :q OR phone LIKE :q OR challan_code LIKE :q OR program_label LIKE :q)';
            $params[':q'] = '%' . $searchQuery . '%';
        }

        $sql = 'SELECT * FROM admissions';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY admin_seen ASC, created_at DESC, id DESC';

        $listStmt = $pdo->prepare($sql);
        $listStmt->execute($params);
        $rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Admin admissions fetch error: ' . $e->getMessage());
        $errorMsg = 'Unable to load admissions from database.';
    }
}

function proofPublicUrl(string $proofFile): string
{
    $clean = ltrim(str_replace('\\', '/', trim($proofFile)), '/');
    if ($clean === '' || strpos($clean, '..') !== false || strpos($clean, 'uploads/proofs/') !== 0) {
        return '';
    }
    $diskPath = __DIR__ . '/../' . $clean;
    if (!is_file($diskPath)) {
        return '';
    }
    return '../' . $clean;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Admissions - Times Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #030712;
            color: #f8fafc;
            padding: 24px;
        }
        .wrap { max-width: 1280px; margin: 0 auto; }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            background: #0d1b30;
            border: 1px solid rgba(56, 189, 248, 0.28);
            border-radius: 16px;
            padding: 18px 22px;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            font-size: 0.86rem;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-gold { background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712; }
        .btn-blue { background: rgba(56, 189, 248, 0.16); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); }
        .btn-green { background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.45); }
        .btn-red { background: rgba(239, 68, 68, 0.18); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.45); }
        .btn-muted { background: rgba(148, 163, 184, 0.15); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.3); }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: #0d1b30;
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 14px;
            padding: 14px 16px;
        }
        .stat-label { font-size: 0.78rem; color: #94a3b8; }
        .stat-val { font-size: 1.45rem; font-weight: 800; margin-top: 4px; color: #f59e0b; }

        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            background: #0d1b30;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 18px;
        }
        .filter-links { display: flex; flex-wrap: wrap; gap: 8px; }
        .filter-links a {
            padding: 7px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 700;
            color: #94a3b8;
            background: rgba(3, 7, 18, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .filter-links a.active { color: #030712; background: #f59e0b; border-color: #f59e0b; }

        .search-input {
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: #030712;
            color: #f8fafc;
            font-size: 0.88rem;
            min-width: 240px;
        }

        .table-card {
            background: #0d1b30;
            border: 1px solid rgba(56, 189, 248, 0.22);
            border-radius: 16px;
            overflow: hidden;
        }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
        th, td {
            padding: 12px 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            vertical-align: top;
        }
        th { background: #071120; color: #38bdf8; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.6px; }
        tr.unseen-row { background: rgba(245, 158, 11, 0.08); }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
        }
        .b-pending { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
        .b-approved { background: rgba(16, 185, 129, 0.2); color: #34d399; }
        .b-rejected { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
        .b-unseen { background: #ef4444; color: #ffffff; margin-left: 5px; }

        .alert-ok { background: rgba(16, 185, 129, 0.16); border: 1px solid #10b981; color: #34d399; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-weight: 700; }
        .alert-err { background: rgba(239, 68, 68, 0.16); border: 1px solid #ef4444; color: #fca5a5; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-weight: 700; }

        @media (max-width: 640px) {
            body { padding: 14px; }
            .search-input { min-width: 170px; width: 100%; }
        }

        @media print {
            body { background: #ffffff; color: #000000; padding: 10px; }
            .no-print { display: none !important; }
            .table-card, .stat-card, .top-bar { background: #ffffff; color: #000000; border: 1px solid #cccccc; box-shadow: none; }
            th { background: #f1f5f9; color: #000000; }
            td, th { border-color: #cbd5e1; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top-bar">
        <div>
            <h1 style="margin: 0; font-size: 1.45rem;">Times Academy — Admissions Verification</h1>
            <div style="font-size: 0.8rem; color: #94a3b8; margin-top: 4px;">
                Official JazzCash: <strong>03047973761 (Siraj Ahmed)</strong> — Verify payment in JazzCash before approving.
            </div>
        </div>
        <div class="no-print" style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
            <a href="dashboard.php" class="btn btn-muted"><i class="fa-solid fa-house"></i> Dashboard</a>
            <?php if ($stats['unseen'] > 0): ?>
                <form method="POST" style="margin: 0;">
                    <input type="hidden" name="admin_csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="mark_all_seen">
                    <button type="submit" class="btn btn-gold">
                        <i class="fa-solid fa-bell"></i> Mark <?php echo (int)$stats['unseen']; ?> Unseen as Seen
                    </button>
                </form>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn btn-blue">
                <i class="fa-solid fa-print"></i> Print Hard Copy
            </button>
            <a href="../admissions.php" class="btn btn-muted">Public Form</a>
        </div>
    </div>

    <?php if ($noticeMsg !== ''): ?>
        <div class="alert-ok no-print"><?php echo htmlspecialchars($noticeMsg, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($errorMsg !== ''): ?>
        <div class="alert-err no-print"><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Submissions</div>
            <div class="stat-val"><?php echo (int)$stats['total']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Unseen New Requests</div>
            <div class="stat-val" style="color: #fca5a5;"><?php echo (int)$stats['unseen']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending Verification</div>
            <div class="stat-val"><?php echo (int)$stats['pending']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Approved Admissions</div>
            <div class="stat-val" style="color: #34d399;"><?php echo (int)$stats['approved']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">This Month Submissions</div>
            <div class="stat-val" style="color: #38bdf8;"><?php echo (int)$stats['month_count']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">This Month Approved Fee</div>
            <div class="stat-val" style="color: #34d399;">PKR <?php echo number_format($stats['month_approved'], 0); ?></div>
        </div>
    </div>

    <div class="filter-bar no-print">
        <div class="filter-links">
            <a href="?status=all<?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>" class="<?php echo $statusFilter === 'all' ? 'active' : ''; ?>">All</a>
            <a href="?status=unseen<?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>" class="<?php echo $statusFilter === 'unseen' ? 'active' : ''; ?>">Unseen (<?php echo (int)$stats['unseen']; ?>)</a>
            <a href="?status=pending<?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>" class="<?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=approved<?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>" class="<?php echo $statusFilter === 'approved' ? 'active' : ''; ?>">Approved</a>
            <a href="?status=rejected<?php echo $searchQuery !== '' ? '&q=' . urlencode($searchQuery) : ''; ?>" class="<?php echo $statusFilter === 'rejected' ? 'active' : ''; ?>">Rejected</a>
        </div>
        <form method="GET" style="display: flex; gap: 8px; margin: 0;">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="text" name="q" class="search-input" value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search name, phone, TID/challan...">
            <button type="submit" class="btn btn-blue">Search</button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student &amp; Contact</th>
                        <th>Course / Level &amp; Option</th>
                        <th>Payment &amp; TID / Challan</th>
                        <th>Receipt Proof</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="no-print">Verify Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 26px; color: #94a3b8;">No admission records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                            $isUnseen = ((int)($r['admin_seen'] ?? 1) === 0);
                            $st = (string)($r['status'] ?? 'pending');
                            $badgeClass = 'b-pending';
                            if ($st === 'approved') $badgeClass = 'b-approved';
                            elseif ($st === 'rejected') $badgeClass = 'b-rejected';
                            $proofUrl = proofPublicUrl((string)($r['proof_file'] ?? ''));
                        ?>
                        <tr class="<?php echo $isUnseen ? 'unseen-row' : ''; ?>">
                            <td>
                                <strong>#<?php echo (int)$r['id']; ?></strong>
                                <?php if ($isUnseen): ?><span class="badge b-unseen">NEW</span><?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string)$r['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <span style="color: #94a3b8; font-size: 0.8rem;">Father: <?php echo htmlspecialchars((string)$r['father_name'], ENT_QUOTES, 'UTF-8'); ?></span><br>
                                <span style="color: #38bdf8; font-size: 0.82rem;"><?php echo htmlspecialchars((string)$r['phone'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if (!empty($r['email'])): ?>
                                    <br><span style="color: #94a3b8; font-size: 0.78rem;"><?php echo htmlspecialchars((string)$r['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars((string)$r['program_label'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <span style="color: #94a3b8; font-size: 0.8rem;">
                                    <?php echo (($r['package_type'] ?? '') === 'with_book') ? 'Class Fee + Book' : 'Class Fee Only'; ?>
                                </span>
                            </td>
                            <td>
                                <strong>PKR <?php echo number_format((float)($r['submitted_fee'] ?? 0), 0); ?></strong><br>
                                <span style="color: #94a3b8; font-size: 0.78rem;">
                                    <?php echo (($r['payment_mode'] ?? '') === 'one_time_challan') ? 'One-Time Challan' : 'Manual JazzCash'; ?>
                                </span><br>
                                <code style="color: #fbbf24; font-size: 0.8rem;"><?php echo htmlspecialchars((string)$r['challan_code'], ENT_QUOTES, 'UTF-8'); ?></code>
                            </td>
                            <td>
                                <?php if ($proofUrl !== ''): ?>
                                    <a href="<?php echo htmlspecialchars($proofUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="btn btn-blue" style="padding: 6px 10px; font-size: 0.78rem;">
                                        <i class="fa-solid fa-image"></i> View Receipt
                                    </a>
                                <?php else: ?>
                                    <span style="color: #94a3b8; font-size: 0.78rem;">No file</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td style="font-size: 0.78rem; color: #94a3b8; white-space: nowrap;">
                                <?php echo htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="no-print" style="white-space: nowrap;">
                                <form method="POST" style="display: inline-flex; gap: 6px; margin: 0;">
                                    <input type="hidden" name="admin_csrf_token" value="<?php echo htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="set_status">
                                    <input type="hidden" name="admission_id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" name="new_status" value="approved" class="btn btn-green" style="padding: 6px 10px; font-size: 0.78rem;">
                                        Approve
                                    </button>
                                    <button type="submit" name="new_status" value="rejected" class="btn btn-red" style="padding: 6px 10px; font-size: 0.78rem;">
                                        Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
