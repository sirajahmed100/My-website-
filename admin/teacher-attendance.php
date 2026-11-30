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

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $error_msg = 'Database connection is unavailable.';
} else {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS academy_teachers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_name VARCHAR(120) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $countTeachers = (int)$pdo->query("SELECT COUNT(*) FROM academy_teachers")->fetchColumn();
        if ($countTeachers === 0) {
            $seedTeacher = $pdo->prepare("INSERT IGNORE INTO academy_teachers (teacher_name) VALUES (:name)");
            foreach ($default_teachers as $tName) {
                $seedTeacher->execute([':name' => $tName]);
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS teacher_attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            teacher_name VARCHAR(120) NOT NULL,
            status ENUM('Present', 'Absent') NOT NULL,
            attendance_date DATE NOT NULL,
            marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_att_date (attendance_date),
            INDEX idx_att_teacher_date (teacher_name, attendance_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cleanup_stmt = $pdo->prepare("DELETE FROM teacher_attendance WHERE attendance_date < DATE_SUB(CURDATE(), INTERVAL 35 DAY)");
        $cleanup_stmt->execute();
    } catch (PDOException $e) {
        error_log('Teacher attendance init error: ' . $e->getMessage());
        $error_msg = 'Unable to initialize attendance tables.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error_msg === '') {
        $posted_token  = (string)($_POST['csrf_token'] ?? '');
        $session_token = (string)($_SESSION['csrf_token'] ?? '');

        if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
            $error_msg = 'Invalid security token. Please refresh and try again.';
        } else {
            $action = trim((string)($_POST['action'] ?? ''));

            try {
                if ($action === 'mark_attendance') {
                    $teacher_name = trim((string)($_POST['teacher_name'] ?? ''));
                    $status       = trim((string)($_POST['status'] ?? ''));

                    if ($teacher_name === '' || !in_array($status, ['Present', 'Absent'], true)) {
                        $error_msg = 'Please select a valid teacher and status.';
                    } else {
                        $checkStmt = $pdo->prepare("SELECT id FROM teacher_attendance WHERE teacher_name = :name AND attendance_date = :d LIMIT 1");
                        $checkStmt->execute([
                            ':name' => $teacher_name,
                            ':d'    => $today,
                        ]);
                        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

                        if ($existing) {
                            $update = $pdo->prepare("UPDATE teacher_attendance SET status = :status, marked_at = NOW() WHERE id = :id");
                            $update->execute([
                                ':status' => $status,
                                ':id'     => (int)$existing['id'],
                            ]);
                        } else {
                            $insert = $pdo->prepare("INSERT INTO teacher_attendance (teacher_name, status, attendance_date) VALUES (:name, :status, :d)");
                            $insert->execute([
                                ':name'   => $teacher_name,
                                ':status' => $status,
                                ':d'      => $today,
                            ]);
                        }
                        $success_msg = 'Attendance saved as ' . $status . ' for ' . htmlspecialchars($teacher_name, ENT_QUOTES, 'UTF-8') . '.';
                    }
                } elseif ($action === 'clear_attendance') {
                    $teacher_name = trim((string)($_POST['teacher_name'] ?? ''));
                    if ($teacher_name === '') {
                        $error_msg = 'Teacher name is required to clear today\'s attendance.';
                    } else {
                        $del = $pdo->prepare("DELETE FROM teacher_attendance WHERE teacher_name = :name AND attendance_date = :d");
                        $del->execute([
                            ':name' => $teacher_name,
                            ':d'    => $today,
                        ]);
                        $success_msg = 'Today\'s attendance record removed for ' . htmlspecialchars($teacher_name, ENT_QUOTES, 'UTF-8') . '.';
                    }
                } elseif ($action === 'add_teacher') {
                    $new_teacher = trim((string)($_POST['new_teacher_name'] ?? ''));
                    if ($new_teacher === '') {
                        $error_msg = 'Please enter a teacher name to add.';
                    } else {
                        $cleanTeacher = mb_substr($new_teacher, 0, 120);
                        $dupStmt = $pdo->prepare("SELECT id FROM academy_teachers WHERE LOWER(teacher_name) = LOWER(:name) LIMIT 1");
                        $dupStmt->execute([':name' => $cleanTeacher]);
                        if ($dupStmt->fetch()) {
                            $error_msg = 'This teacher is already in the list.';
                        } else {
                            $insTeacher = $pdo->prepare("INSERT INTO academy_teachers (teacher_name) VALUES (:name)");
                            $insTeacher->execute([':name' => $cleanTeacher]);
                            $success_msg = 'Teacher "' . htmlspecialchars($cleanTeacher, ENT_QUOTES, 'UTF-8') . '" added to the list.';
                        }
                    }
                } elseif ($action === 'remove_teacher') {
                    $teacher_id   = (int)($_POST['teacher_id'] ?? 0);
                    $teacher_name = trim((string)($_POST['teacher_name'] ?? ''));

                    if ($teacher_id > 0) {
                        $rem = $pdo->prepare("DELETE FROM academy_teachers WHERE id = :id");
                        $rem->execute([':id' => $teacher_id]);
                        $success_msg = 'Teacher "' . htmlspecialchars($teacher_name, ENT_QUOTES, 'UTF-8') . '" removed from the list.';
                    } else {
                        $error_msg = 'Invalid teacher selected for removal.';
                    }
                } elseif ($action === 'delete_log') {
                    $log_id = (int)($_POST['log_id'] ?? 0);
                    if ($log_id > 0) {
                        $delLog = $pdo->prepare("DELETE FROM teacher_attendance WHERE id = :id");
                        $delLog->execute([':id' => $log_id]);
                        $success_msg = 'Attendance history entry #' . $log_id . ' removed.';
                    }
                }

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $csrf_token = (string)$_SESSION['csrf_token'];
            } catch (PDOException $e) {
                error_log('Teacher attendance action error: ' . $e->getMessage());
                $error_msg = 'Could not complete the requested action. Please try again.';
            }
        }
    }
}

$teachers_rows = [];
$attendance_records = [];
$history_logs = [];

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $tStmt = $pdo->query("SELECT id, teacher_name FROM academy_teachers ORDER BY id ASC");
        $teachers_rows = $tStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Fetch teachers error: ' . $e->getMessage());
    }

    try {
        $stmt = $pdo->prepare("SELECT teacher_name, status FROM teacher_attendance WHERE attendance_date = :d");
        $stmt->execute([':d' => $today]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $attendance_records[(string)$row['teacher_name']] = (string)$row['status'];
        }
    } catch (PDOException $e) {
        error_log('Fetch today attendance error: ' . $e->getMessage());
    }

    try {
        $history_stmt = $pdo->query("SELECT id, teacher_name, status, attendance_date FROM teacher_attendance ORDER BY attendance_date DESC, id DESC");
        $history_logs = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Fetch attendance history error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Attendance Database - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        .att-container { max-width: 1020px; margin: 28px auto; padding: 0 16px 40px; }
        .att-card { padding: 24px; border-radius: 16px; margin-bottom: 26px; }
        .add-teacher-row { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
        .add-teacher-input {
            flex: 1 1 240px; padding: 10px 12px; border-radius: 9px;
            border: 1px solid rgba(255, 255, 255, 0.16); background: rgba(3, 7, 18, 0.78);
            color: #f8fafc; font-size: 0.92rem;
        }
        .btn-add-teacher {
            padding: 10px 16px; border-radius: 9px; border: none;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712; font-weight: 800; cursor: pointer; font-size: 0.9rem;
        }
        .table-responsive { width: 100%; overflow-x: auto; border-radius: 12px; }
        .attendance-table {
            width: 100%; min-width: 620px; border-collapse: collapse;
            background: rgba(13, 27, 48, 0.88); border-radius: 12px; overflow: hidden;
        }
        .attendance-table th, .attendance-table td {
            padding: 13px 15px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.9rem; vertical-align: middle;
        }
        .attendance-table th {
            background: rgba(11, 22, 38, 0.96); color: var(--accent-orange, #f59e0b); font-weight: 700;
        }
        .action-btns { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; align-items: center; }
        .btn-present, .btn-absent, .btn-clear, .btn-remove, .btn-confirm-del, .btn-cancel-del {
            padding: 7px 12px; border-radius: 8px; cursor: pointer; font-weight: 700;
            font-size: 0.82rem; border: 1px solid transparent; transition: all 0.2s;
        }
        .btn-present { background: rgba(16, 185, 129, 0.18); color: #34d399; border-color: #10b981; }
        .btn-present.active, .btn-present:hover { background: #10b981; color: #030712; }
        .btn-absent { background: rgba(239, 68, 68, 0.18); color: #f87171; border-color: #ef4444; }
        .btn-absent.active, .btn-absent:hover { background: #ef4444; color: #030712; }
        .btn-clear { background: rgba(148, 163, 184, 0.16); color: #e2e8f0; border-color: rgba(148, 163, 184, 0.4); }
        .btn-clear:hover { background: #475569; color: #ffffff; }
        .btn-remove { background: rgba(239, 68, 68, 0.12); color: #fca5a5; border-color: rgba(239, 68, 68, 0.35); }
        .btn-remove:hover { background: #dc2626; color: #ffffff; }
        .inline-confirm-box {
            display: none; align-items: center; gap: 6px; padding: 4px 8px;
            border-radius: 8px; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.45);
        }
        .inline-confirm-box.is-open { display: inline-flex; }
        .inline-confirm-label { font-size: 0.78rem; font-weight: 700; color: #fca5a5; }
        .btn-confirm-del { background: #dc2626; color: #ffffff; padding: 5px 10px; font-size: 0.78rem; }
        .btn-cancel-del {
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
            .att-card { padding: 18px 14px; }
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
                <li><a href="teacher-attendance.php" class="menu-link active"><i class="fa-solid fa-clipboard-user"></i> <span>Teacher Attendance</span></a></li>
                <li><a href="teacher-leave.php" class="menu-link"><i class="fa-solid fa-calendar-minus"></i> <span>Teacher Leave</span></a></li>
                <li><a href="dashboard.php" class="menu-link"><i class="fa-solid fa-arrow-left"></i> <span>Back to Dashboard</span></a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="search-box">
                    <h3>Teacher Attendance &amp; 35-Day Storage Log</h3>
                </div>
                <a href="logout.php" class="topbar-icon-btn" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </header>

            <div class="att-container">
                <?php if ($success_msg !== ''): ?>
                    <div class="alert-ok" role="status"><?php echo $success_msg; ?></div>
                <?php endif; ?>

                <?php if ($error_msg !== ''): ?>
                    <div class="alert-err" role="alert"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div class="panel-card att-card">
                    <h3 style="margin-top: 0; margin-bottom: 6px; color: var(--accent-orange, #f59e0b);">
                        Mark Today's Attendance (Date: <?php echo htmlspecialchars($today, ENT_QUOTES, 'UTF-8'); ?>)
                    </h3>
                    <p style="color: var(--text-muted, #94a3b8); margin-top: 0; margin-bottom: 16px;">
                        Add or remove teachers anytime, and save or clear Present / Absent status.
                    </p>

                    <form method="POST" action="teacher-attendance.php" class="add-teacher-row">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="action" value="add_teacher">
                        <input
                            type="text"
                            name="new_teacher_name"
                            class="add-teacher-input"
                            placeholder="Add new teacher name (e.g., Sir Tariq)"
                            maxlength="120"
                            required
                        >
                        <button type="submit" class="btn-add-teacher"><i class="fa-solid fa-user-plus"></i> Add Teacher</button>
                    </form>

                    <div class="table-responsive">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>Teacher Name</th>
                                    <th>Today's Status</th>
                                    <th style="text-align: center;">Attendance &amp; List Controls</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($teachers_rows)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: var(--text-muted, #94a3b8); padding: 24px;">
                                            No teachers in list. Add a teacher above to start marking attendance.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($teachers_rows as $tRow): ?>
                                        <?php
                                        $tId            = (int)($tRow['id'] ?? 0);
                                        $tName          = (string)($tRow['teacher_name'] ?? '');
                                        $current_status = $attendance_records[$tName] ?? 'Not Marked';
                                        $statusColor    = ($current_status === 'Present')
                                            ? '#34d399'
                                            : (($current_status === 'Absent') ? '#f87171' : '#94a3b8');
                                        $confirmId      = 'confirm-teacher-' . $tId;
                                        ?>
                                        <tr>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.9rem; font-weight: 700; color: <?php echo $statusColor; ?>;">
                                                    <?php echo htmlspecialchars($current_status, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-btns">
                                                    <form method="POST" action="teacher-attendance.php" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden" name="action" value="mark_attendance">
                                                        <input type="hidden" name="teacher_name" value="<?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden" name="status" value="Present">
                                                        <button type="submit" class="btn-present <?php echo ($current_status === 'Present') ? 'active' : ''; ?>">
                                                            <i class="fa-solid fa-check"></i> Present
                                                        </button>
                                                    </form>

                                                    <form method="POST" action="teacher-attendance.php" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden" name="action" value="mark_attendance">
                                                        <input type="hidden" name="teacher_name" value="<?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden" name="status" value="Absent">
                                                        <button type="submit" class="btn-absent <?php echo ($current_status === 'Absent') ? 'active' : ''; ?>">
                                                            <i class="fa-solid fa-xmark"></i> Absent
                                                        </button>
                                                    </form>

                                                    <?php if ($current_status !== 'Not Marked'): ?>
                                                        <form method="POST" action="teacher-attendance.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="clear_attendance">
                                                            <input type="hidden" name="teacher_name" value="<?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button type="submit" class="btn-clear" title="Remove today's marked status">
                                                                <i class="fa-solid fa-rotate-left"></i> Clear
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <button
                                                        type="button"
                                                        class="btn-remove js-open-confirm"
                                                        data-target="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>"
                                                        title="Remove teacher"
                                                    >
                                                        <i class="fa-solid fa-trash"></i> Remove
                                                    </button>

                                                    <div id="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>" class="inline-confirm-box">
                                                        <span class="inline-confirm-label">Remove?</span>
                                                        <form method="POST" action="teacher-attendance.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="remove_teacher">
                                                            <input type="hidden" name="teacher_id" value="<?php echo $tId; ?>">
                                                            <input type="hidden" name="teacher_name" value="<?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button type="submit" class="btn-confirm-del">Yes, Remove</button>
                                                        </form>
                                                        <button
                                                            type="button"
                                                            class="btn-cancel-del js-cancel-confirm"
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

                <div class="panel-card att-card">
                    <h3 style="margin-top: 0; margin-bottom: 6px; color: var(--accent-orange, #f59e0b);">
                        Attendance History (Last 35 Days Rolling Records)
                    </h3>
                    <p style="color: var(--text-muted, #94a3b8); margin-top: 0; margin-bottom: 16px;">
                        Records older than 35 days are automatically purged to optimize hosting storage.
                    </p>

                    <div class="table-responsive">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Teacher Name</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th style="text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history_logs)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--text-muted, #94a3b8); padding: 24px;">
                                            No attendance history logs found within the last 35 days.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($history_logs as $log): ?>
                                        <?php
                                        $logId        = (int)($log['id'] ?? 0);
                                        $logStatus    = (string)($log['status'] ?? 'Present');
                                        $logColor     = ($logStatus === 'Present') ? '#34d399' : '#f87171';
                                        $logConfirmId = 'confirm-log-' . $logId;
                                        ?>
                                        <tr>
                                            <td>#<?php echo $logId; ?></td>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?php echo htmlspecialchars((string)($log['teacher_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td>
                                                <span style="font-weight: 700; color: <?php echo $logColor; ?>;">
                                                    <?php echo htmlspecialchars($logStatus, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($log['attendance_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <div class="action-btns">
                                                    <button
                                                        type="button"
                                                        class="btn-remove js-open-confirm"
                                                        data-target="<?php echo htmlspecialchars($logConfirmId, ENT_QUOTES, 'UTF-8'); ?>"
                                                        title="Delete log"
                                                    >
                                                        <i class="fa-solid fa-trash"></i> Delete
                                                    </button>

                                                    <div id="<?php echo htmlspecialchars($logConfirmId, ENT_QUOTES, 'UTF-8'); ?>" class="inline-confirm-box">
                                                        <span class="inline-confirm-label">Delete?</span>
                                                        <form method="POST" action="teacher-attendance.php" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="delete_log">
                                                            <input type="hidden" name="log_id" value="<?php echo $logId; ?>">
                                                            <button type="submit" class="btn-confirm-del">Yes, Delete</button>
                                                        </form>
                                                        <button
                                                            type="button"
                                                            class="btn-cancel-del js-cancel-confirm"
                                                            data-target="<?php echo htmlspecialchars($logConfirmId, ENT_QUOTES, 'UTF-8'); ?>"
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
            document.querySelectorAll('.js-open-confirm').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetId = this.getAttribute('data-target');
                    document.querySelectorAll('.inline-confirm-box.is-open').forEach(function (box) {
                        if (box.id !== targetId) {
                            box.classList.remove('is-open');
                        }
                    });
                    var box = document.getElementById(targetId);
                    if (box) {
                        box.classList.toggle('is-open');
                    }
                });
            });

            document.querySelectorAll('.js-cancel-confirm').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetId = this.getAttribute('data-target');
                    var box = document.getElementById(targetId);
                    if (box) {
                        box.classList.remove('is-open');
                    }
                });
            });
        })();
    </script>
</body>
</html>