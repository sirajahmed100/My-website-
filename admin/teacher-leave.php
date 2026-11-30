<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} elseif (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/db.php';
}

require_once __DIR__ . '/../includes/auth.php';

if (function_exists('requireAdminLogin')) {
    requireAdminLogin();
} elseif (!function_exists('isAdminLoggedIn') || !isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = (string)$_SESSION['csrf_token'];

$admin_name  = (string)($_SESSION['admin_name'] ?? 'Administrator');
$today       = date('Y-m-d');
$success_msg = '';
$error_msg   = '';

$default_teachers = [
    'Sir Khaleel Baloch',
    'Sir Sami Baloch',
    'Sir Wajid Hussain',
    'Sir Sajjad Baloch',
    'Sir Siraj Ahmed',
    'Sir Sarmad',
    'Sir Habib',
    'Sir Asim',
];

function isValidIsoDate(string $dateStr): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return false;
    }
    $parts = explode('-', $dateStr);
    return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
}

function countWordsUtf8(string $text): int
{
    $trimmed = trim($text);
    if ($trimmed === '') {
        return 0;
    }
    $parts = preg_split('/\s+/u', $trimmed);
    return is_array($parts) ? count($parts) : 0;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $error_msg = 'Database connection is unavailable.';
} else {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS teacher_leaves (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_name VARCHAR(120) NOT NULL,
            subject VARCHAR(200) NOT NULL,
            reason TEXT NOT NULL,
            leave_date DATE NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'Submitted',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_leave_date (leave_date),
            INDEX idx_leave_teacher_month (teacher_name, leave_date, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cleanup_stmt = $pdo->prepare("DELETE FROM teacher_leaves WHERE leave_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $cleanup_stmt->execute();
    } catch (PDOException $e) {
        error_log('Teacher leaves init error: ' . $e->getMessage());
        $error_msg = 'Unable to initialize leave management table.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error_msg === '') {
        $posted_token  = (string)($_POST['csrf_token'] ?? '');
        $session_token = (string)($_SESSION['csrf_token'] ?? '');

        if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
            $error_msg = 'Invalid security token. Please refresh and try again.';
        } else {
            $post_action = trim((string)($_POST['action'] ?? ''));

            try {
                if ($post_action === 'set_status') {
                    $leave_id   = (int)($_POST['leave_id'] ?? 0);
                    $new_status = trim((string)($_POST['new_status'] ?? ''));
                    $allowed_st = ['Submitted', 'Approved', 'Rejected'];

                    if ($leave_id <= 0 || !in_array($new_status, $allowed_st, true)) {
                        $error_msg = 'Invalid leave ID or status selected.';
                    } else {
                        if ($new_status === 'Approved') {
                            $infoStmt = $pdo->prepare("SELECT teacher_name, leave_date FROM teacher_leaves WHERE id = :id LIMIT 1");
                            $infoStmt->execute([':id' => $leave_id]);
                            $targetRow = $infoStmt->fetch(PDO::FETCH_ASSOC);

                            if (!$targetRow) {
                                $error_msg = 'Leave application not found.';
                            } else {
                                $targetMonth = substr((string)$targetRow['leave_date'], 0, 7);
                                $cntStmt = $pdo->prepare(
                                    "SELECT COUNT(*) FROM teacher_leaves
                                     WHERE teacher_name = :tname
                                       AND DATE_FORMAT(leave_date, '%Y-%m') = :ym
                                       AND status = 'Approved'
                                       AND id != :id"
                                );
                                $cntStmt->execute([
                                    ':tname' => (string)$targetRow['teacher_name'],
                                    ':ym'    => $targetMonth,
                                    ':id'    => $leave_id,
                                ]);
                                if ((int)$cntStmt->fetchColumn() >= 2) {
                                    $error_msg = 'Cannot approve: ' . htmlspecialchars((string)$targetRow['teacher_name'], ENT_QUOTES, 'UTF-8') . ' already has 2 approved leaves in ' . htmlspecialchars($targetMonth, ENT_QUOTES, 'UTF-8') . '.';
                                }
                            }
                        }

                        if ($error_msg === '') {
                            $upd = $pdo->prepare("UPDATE teacher_leaves SET status = :status WHERE id = :id");
                            $upd->execute([
                                ':status' => $new_status,
                                ':id'     => $leave_id,
                            ]);
                            $success_msg = 'Leave application #' . $leave_id . ' updated to ' . htmlspecialchars($new_status, ENT_QUOTES, 'UTF-8') . '.';
                        }
                    }
                } elseif ($post_action === 'delete_leave') {
                    $leave_id = (int)($_POST['leave_id'] ?? 0);
                    if ($leave_id <= 0) {
                        $error_msg = 'Invalid leave record selected for removal.';
                    } else {
                        $del = $pdo->prepare("DELETE FROM teacher_leaves WHERE id = :id");
                        $del->execute([':id' => $leave_id]);
                        $success_msg = 'Leave record #' . $leave_id . ' removed.';
                    }
                } elseif (isset($_POST['submit_leave']) || $post_action === 'submit_leave') {
                    $teacher_name = trim((string)($_POST['teacher_name'] ?? ''));
                    $subject      = trim((string)($_POST['subject'] ?? ''));
                    $reason       = trim((string)($_POST['reason'] ?? ''));
                    $leave_date   = trim((string)($_POST['leave_date'] ?? $today));

                    if ($teacher_name === '' || $subject === '' || $reason === '' || $leave_date === '') {
                        $error_msg = 'Please fill in all required fields including teacher name, subject, reason, and leave date.';
                    } elseif (!isValidIsoDate($leave_date)) {
                        $error_msg = 'Please enter a valid leave date.';
                    } else {
                        $word_count = countWordsUtf8($reason);
                        if ($word_count > 500) {
                            $error_msg = 'Your reason exceeds the 500-word limit (Current words: ' . $word_count . '). Please keep it concise.';
                        } else {
                            $leave_month = substr($leave_date, 0, 7);
                            $cntStmt = $pdo->prepare(
                                "SELECT COUNT(*) FROM teacher_leaves
                                 WHERE teacher_name = :tname
                                   AND DATE_FORMAT(leave_date, '%Y-%m') = :ym
                                   AND status = 'Approved'"
                            );
                            $cntStmt->execute([
                                ':tname' => $teacher_name,
                                ':ym'    => $leave_month,
                            ]);
                            $approved_count = (int)$cntStmt->fetchColumn();

                            if ($approved_count >= 2) {
                                $error_msg = 'Monthly Limit Reached: ' . htmlspecialchars($teacher_name, ENT_QUOTES, 'UTF-8') . ' already has 2 approved leaves in ' . htmlspecialchars($leave_month, ENT_QUOTES, 'UTF-8') . '.';
                            } else {
                                $insert = $pdo->prepare(
                                    "INSERT INTO teacher_leaves (teacher_name, subject, reason, leave_date, status)
                                     VALUES (:tname, :subj, :reason, :ldate, 'Submitted')"
                                );
                                $insert->execute([
                                    ':tname'  => mb_substr($teacher_name, 0, 120),
                                    ':subj'   => mb_substr($subject, 0, 200),
                                    ':reason' => $reason,
                                    ':ldate'  => $leave_date,
                                ]);
                                $success_msg = 'Leave application submitted successfully! Status: Submitted.';
                            }
                        }
                    }
                }

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $csrf_token = (string)$_SESSION['csrf_token'];
            } catch (PDOException $e) {
                error_log('Teacher leave action error: ' . $e->getMessage());
                $error_msg = 'Could not process leave request right now. Please try again.';
            }
        }
    }
}

$teachers_list = $default_teachers;
if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'academy_teachers'");
        if ($tblCheck && $tblCheck->fetch()) {
            $tStmt = $pdo->query("SELECT teacher_name FROM academy_teachers ORDER BY id ASC");
            $dbTeachers = $tStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($dbTeachers)) {
                $teachers_list = array_values(array_map('strval', $dbTeachers));
            }
        }
    } catch (PDOException $e) {
        error_log('Teacher list sync note: ' . $e->getMessage());
    }
}

$leave_history = [];
if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $history_stmt = $pdo->query(
            "SELECT id, teacher_name, subject, reason, leave_date, status
             FROM teacher_leaves
             ORDER BY leave_date DESC, id DESC"
        );
        $leave_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Fetch leave history error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Leave Management - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        .leave-container { max-width: 1040px; margin: 28px auto; padding: 0 16px 40px; }
        .leave-card { padding: 24px; border-radius: 16px; margin-bottom: 26px; }
        .table-responsive { width: 100%; overflow-x: auto; border-radius: 12px; }
        .leave-table {
            width: 100%; min-width: 760px; border-collapse: collapse;
            background: rgba(13, 27, 48, 0.88); border-radius: 12px; overflow: hidden;
        }
        .leave-table th, .leave-table td {
            padding: 13px 15px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.88rem; vertical-align: middle;
        }
        .leave-table th {
            background: rgba(11, 22, 38, 0.96); color: var(--accent-orange, #f59e0b); font-weight: 700;
        }
        .policy-note-box {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-left: 4px solid var(--accent-orange, #f59e0b);
            padding: 14px 18px; border-radius: 10px; margin-bottom: 20px;
            color: #f8fafc; font-size: 0.92rem; line-height: 1.6;
        }
        .l-field { margin-bottom: 15px; }
        .l-field label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem; }
        .l-input {
            width: 100%; box-sizing: border-box; padding: 10px 12px;
            background: rgba(3, 7, 18, 0.72); border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 8px; color: #ffffff; font-size: 0.92rem;
        }
        .l-input:focus { outline: none; border-color: #f59e0b; }
        .word-counter { margin-top: 5px; font-size: 0.78rem; color: #94a3b8; }
        .action-row { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .btn-approve, .btn-reject, .btn-reset-st, .btn-remove-rec, .btn-confirm-rec, .btn-cancel-rec {
            padding: 6px 11px; border-radius: 7px; font-weight: 700; font-size: 0.8rem;
            cursor: pointer; border: 1px solid transparent; transition: all 0.2s;
        }
        .btn-approve { background: rgba(16, 185, 129, 0.2); color: #34d399; border-color: #10b981; }
        .btn-approve:hover { background: #10b981; color: #030712; }
        .btn-reject { background: rgba(239, 68, 68, 0.2); color: #f87171; border-color: #ef4444; }
        .btn-reject:hover { background: #ef4444; color: #030712; }
        .btn-reset-st { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.4); }
        .btn-reset-st:hover { background: #0284c7; color: #ffffff; }
        .btn-remove-rec { background: rgba(148, 163, 184, 0.14); color: #e2e8f0; border-color: rgba(148, 163, 184, 0.35); }
        .btn-remove-rec:hover { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .inline-confirm-box {
            display: none; align-items: center; gap: 6px; padding: 4px 8px;
            border-radius: 8px; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.45);
        }
        .inline-confirm-box.is-open { display: inline-flex; }
        .inline-confirm-label { font-size: 0.78rem; font-weight: 700; color: #fca5a5; }
        .btn-confirm-rec { background: #dc2626; color: #ffffff; padding: 5px 10px; font-size: 0.78rem; }
        .btn-cancel-rec {
            background: rgba(15, 23, 42, 0.85); color: #e2e8f0;
            border-color: rgba(255, 255, 255, 0.2); padding: 5px 9px; font-size: 0.78rem;
        }
        .alert-ok {
            background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399;
            padding: 12px 14px; border-radius: 10px; margin-bottom: 18px; font-weight: 700;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #fca5a5;
            padding: 12px 14px; border-radius: 10px; margin-bottom: 18px; font-weight: 700;
        }
        @media (max-width: 640px) {
            .leave-card { padding: 18px 14px; }
        }
    </style>
</head>
<body class="dashboard-body">

    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="sidebar-brand">
                <img src="../assets/images/logo.png" alt="Logo" class="sidebar-logo">
                <div class="sidebar-brand-text">
                    <h2>Times Academy</h2>
                    <span>Management Portal</span>
                </div>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="menu-link"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li><a href="teacher-attendance.php" class="menu-link"><i class="fa-solid fa-clipboard-user"></i> <span>Teacher Attendance</span></a></li>
                <li><a href="teacher-leave.php" class="menu-link active"><i class="fa-solid fa-calendar-minus"></i> <span>Teacher Leave</span></a></li>
                <li><a href="dashboard.php" class="menu-link"><i class="fa-solid fa-arrow-left"></i> <span>Back to Dashboard</span></a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="search-box">
                    <h3>Teacher Leave Application Portal</h3>
                </div>
                <a href="logout.php" class="topbar-icon-btn" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </header>

            <div class="leave-container">
                <?php if ($success_msg !== ''): ?>
                    <div class="alert-ok" role="status"><?php echo $success_msg; ?></div>
                <?php endif; ?>

                <?php if ($error_msg !== ''): ?>
                    <div class="alert-err" role="alert"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div class="panel-card leave-card">
                    <h3 style="margin-top: 0; margin-bottom: 6px; color: var(--accent-orange, #f59e0b);">Submit Leave Application</h3>
                    <p style="color: var(--text-muted, #94a3b8); margin-top: 0; margin-bottom: 14px;">
                        Strict Policy: Maximum 2 approved leaves allowed per month per teacher.
                    </p>

                    <div class="policy-note-box">
                        <strong style="color: var(--accent-orange, #f59e0b); display: block; margin-bottom: 6px;">
                            <i class="fa-solid fa-triangle-exclamation"></i> Academy Leave Policy &amp; Submission Rules:
                        </strong>
                        <ul style="margin: 0; padding-left: 20px; list-style-type: disc;">
                            <li>Apply for leave only in case of genuine emergencies or unavoidable circumstances.</li>
                            <li>The detailed reason must not exceed <strong>500 words</strong>.</li>
                            <li>Records older than 30 days are automatically purged to optimize storage.</li>
                        </ul>
                    </div>

                    <form action="teacher-leave.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="action" value="submit_leave">

                        <div class="l-field">
                            <label for="teacher_name">Select Teacher Name *</label>
                            <select id="teacher_name" name="teacher_name" class="l-input" required>
                                <option value="">Select teacher name</option>
                                <?php foreach ($teachers_list as $t): ?>
                                    <option value="<?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="l-field">
                            <label for="subject">Subject *</label>
                            <input
                                id="subject"
                                type="text"
                                name="subject"
                                class="l-input"
                                maxlength="200"
                                required
                                placeholder="e.g. Leave Application for Urgent Personal Work"
                            >
                        </div>

                        <div class="l-field">
                            <label for="reason">Detailed Reason (Maximum 500 words) *</label>
                            <textarea
                                id="reason"
                                name="reason"
                                class="l-input"
                                rows="4"
                                required
                                placeholder="Provide a detailed reason explaining why leave is necessary (Max 500 words)..."
                                style="resize: vertical;"
                            ></textarea>
                            <div id="reasonWordCount" class="word-counter">Words: 0 / 500</div>
                        </div>

                        <div class="l-field" style="margin-bottom: 20px;">
                            <label for="leave_date">Leave Date *</label>
                            <input
                                id="leave_date"
                                type="date"
                                name="leave_date"
                                value="<?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>"
                                class="l-input"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="submit_leave"
                            value="1"
                            style="width: 100%; padding: 12px; background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712; border: none; font-weight: 800; border-radius: 8px; cursor: pointer; font-size: 0.95rem;"
                        >
                            Submit Leave Application
                        </button>
                    </form>
                </div>

                <div class="panel-card leave-card">
                    <h3 style="margin-top: 0; margin-bottom: 6px; color: var(--accent-orange, #f59e0b);">
                        Teacher Leave History Logs &amp; Approval Panel
                    </h3>
                    <p style="color: var(--text-muted, #94a3b8); margin-top: 0; margin-bottom: 16px;">
                        Review applications, approve or reject requests, or remove records safely.
                    </p>

                    <div class="table-responsive">
                        <table class="leave-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Teacher Name</th>
                                    <th>Subject</th>
                                    <th>Reason</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($leave_history)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-muted, #94a3b8); padding: 26px;">
                                            No leave records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($leave_history as $leave): ?>
                                        <?php
                                        $leaveId   = (int)($leave['id'] ?? 0);
                                        $st        = (string)($leave['status'] ?? 'Submitted');
                                        $color     = '#38bdf8';
                                        if ($st === 'Approved') {
                                            $color = '#34d399';
                                        } elseif ($st === 'Rejected') {
                                            $color = '#f87171';
                                        }
                                        $confirmId = 'confirm-leave-' . $leaveId;
                                        ?>
                                        <tr>
                                            <td>#<?php echo $leaveId; ?></td>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?php echo htmlspecialchars((string)($leave['teacher_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($leave['subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td style="max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars((string)($leave['reason'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars((string)($leave['reason'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($leave['leave_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <span style="color: <?php echo $color; ?>; font-weight: 700;">
                                                    <?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-row">
                                                    <?php if ($st !== 'Approved'): ?>
                                                        <form method="POST" action="teacher-leave.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="set_status">
                                                            <input type="hidden" name="leave_id" value="<?php echo $leaveId; ?>">
                                                            <input type="hidden" name="new_status" value="Approved">
                                                            <button type="submit" class="btn-approve"><i class="fa-solid fa-check"></i> Approve</button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($st !== 'Rejected'): ?>
                                                        <form method="POST" action="teacher-leave.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="set_status">
                                                            <input type="hidden" name="leave_id" value="<?php echo $leaveId; ?>">
                                                            <input type="hidden" name="new_status" value="Rejected">
                                                            <button type="submit" class="btn-reject"><i class="fa-solid fa-xmark"></i> Reject</button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($st !== 'Submitted'): ?>
                                                        <form method="POST" action="teacher-leave.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="set_status">
                                                            <input type="hidden" name="leave_id" value="<?php echo $leaveId; ?>">
                                                            <input type="hidden" name="new_status" value="Submitted">
                                                            <button type="submit" class="btn-reset-st">Reset</button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <button
                                                        type="button"
                                                        class="btn-remove-rec js-open-confirm"
                                                        data-target="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>"
                                                    >
                                                        <i class="fa-solid fa-trash"></i> Remove
                                                    </button>

                                                    <div id="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>" class="inline-confirm-box">
                                                        <span class="inline-confirm-label">Remove?</span>
                                                        <form method="POST" action="teacher-leave.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="delete_leave">
                                                            <input type="hidden" name="leave_id" value="<?php echo $leaveId; ?>">
                                                            <button type="submit" class="btn-confirm-rec">Yes, Remove</button>
                                                        </form>
                                                        <button
                                                            type="button"
                                                            class="btn-cancel-rec js-cancel-confirm"
                                                            data-target="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>"
                                                        >Cancel</button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const reasonEl = document.getElementById('reason');
            const counterEl = document.getElementById('reasonWordCount');

            if (reasonEl && counterEl) {
                const updateCount = function () {
                    const text = reasonEl.value.trim();
                    const words = text === '' ? 0 : text.split(/\s+/).length;
                    counterEl.textContent = 'Words: ' + words + ' / 500';
                    counterEl.style.color = words > 500 ? '#f87171' : '#94a3b8';
                };
                reasonEl.addEventListener('input', updateCount);
                updateCount();
            }

            document.querySelectorAll('.js-open-confirm').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    document.querySelectorAll('.inline-confirm-box.is-open').forEach(function (box) {
                        if (box.id !== targetId) {
                            box.classList.remove('is-open');
                        }
                    });
                    const box = document.getElementById(targetId);
                    if (box) {
                        box.classList.toggle('is-open');
                    }
                });
            });

            document.querySelectorAll('.js-cancel-confirm').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const box = document.getElementById(targetId);
                    if (box) {
                        box.classList.remove('is-open');
                    }
                });
            });
        })();
    </script>
</body>
</html>