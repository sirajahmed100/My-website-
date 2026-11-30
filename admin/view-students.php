<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../config/db.php';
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
$error_msg   = '';
$success_msg = '';

$search_q      = trim((string)($_GET['q'] ?? ''));
$course_filter = trim((string)($_GET['course'] ?? ''));

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $error_msg = 'Database connection is unavailable.';
} else {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_name VARCHAR(100) NOT NULL,
            father_name VARCHAR(100) NOT NULL,
            course VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            email VARCHAR(100) DEFAULT '',
            admission_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_student_course (course),
            INDEX idx_student_name (student_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (PDOException $e) {
        error_log('Students table check error: ' . $e->getMessage());
        $error_msg = 'Unable to verify students table right now.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error_msg === '') {
        $posted_token  = (string)($_POST['csrf_token'] ?? '');
        $session_token = (string)($_SESSION['csrf_token'] ?? '');

        if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
            $error_msg = 'Invalid security token. Please refresh and try again.';
        } else {
            $action = trim((string)($_POST['action'] ?? ''));
            if ($action === 'remove_student') {
                $student_id   = (int)($_POST['student_id'] ?? 0);
                $student_name = trim((string)($_POST['student_name'] ?? ''));

                if ($student_id <= 0) {
                    $error_msg = 'Invalid student record selected.';
                } else {
                    try {
                        $delStmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
                        $delStmt->execute([':id' => $student_id]);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        $csrf_token = (string)$_SESSION['csrf_token'];

                        $redirect = 'view-students.php?removed=1';
                        if ($search_q !== '') {
                            $redirect .= '&q=' . urlencode($search_q);
                        }
                        if ($course_filter !== '') {
                            $redirect .= '&course=' . urlencode($course_filter);
                        }
                        header('Location: ' . $redirect);
                        exit;
                    } catch (PDOException $e) {
                        error_log('Remove student error: ' . $e->getMessage());
                        $error_msg = 'Could not remove student record. Please try again.';
                    }
                }
            }
        }
    }
}

if (isset($_GET['removed']) && (string)$_GET['removed'] === '1') {
    $success_msg = 'Student record removed successfully.';
}

$courses_list  = [];
$students_list = [];

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $cStmt = $pdo->query("SELECT DISTINCT course FROM students WHERE course != '' ORDER BY course ASC");
        $courses_list = array_values(array_map('strval', $cStmt->fetchAll(PDO::FETCH_COLUMN)));
    } catch (PDOException $e) {
        error_log('Fetch courses filter error: ' . $e->getMessage());
    }

    try {
        $sql    = 'SELECT id, student_name, father_name, course, phone, email, admission_date FROM students';
        $where  = [];
        $params = [];

        if ($course_filter !== '') {
            $where[]           = 'course = :course';
            $params[':course'] = $course_filter;
        }

        if ($search_q !== '') {
            $like = '%' . $search_q . '%';
            $where[]       = '(student_name LIKE :q1 OR father_name LIKE :q2 OR course LIKE :q3 OR phone LIKE :q4 OR email LIKE :q5)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $students_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Fetch students error: ' . $e->getMessage());
        if ($error_msg === '') {
            $error_msg = 'Unable to load student records right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Directory - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        html, body { max-width: 100%; overflow-x: hidden; }
        .dir-container { max-width: 1100px; margin: 28px auto; padding: 0 16px 40px; }
        .dir-card { padding: 24px; border-radius: 16px; }
        .dir-header {
            display: flex; justify-content: space-between; align-items: center;
            gap: 14px; flex-wrap: wrap; margin-bottom: 18px;
        }
        .btn-add-stu {
            display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px;
            background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712;
            text-decoration: none; font-weight: 800; border-radius: 9px; font-size: 0.9rem;
        }
        .filter-bar {
            display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px;
        }
        .f-input, .f-select {
            padding: 9px 12px; border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(3, 7, 18, 0.78); color: #f8fafc; font-size: 0.88rem;
        }
        .f-input { flex: 1 1 220px; }
        .f-select { min-width: 170px; }
        .f-btn {
            padding: 9px 16px; border-radius: 8px; border: none;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712; font-weight: 800; cursor: pointer; font-size: 0.88rem;
        }
        .f-reset {
            display: inline-flex; align-items: center; padding: 9px 13px; border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16); background: rgba(15, 23, 42, 0.75);
            color: #cbd5e1; text-decoration: none; font-size: 0.86rem; font-weight: 600;
        }
        .table-responsive { width: 100%; overflow-x: auto; border-radius: 12px; }
        .students-table {
            width: 100%; min-width: 740px; border-collapse: collapse;
            background: rgba(13, 27, 48, 0.88); border-radius: 12px; overflow: hidden;
        }
        .students-table th, .students-table td {
            padding: 13px 15px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.88rem; vertical-align: middle;
        }
        .students-table th {
            background: rgba(11, 22, 38, 0.96); color: var(--accent-orange, #f59e0b); font-weight: 700;
        }
        .action-row { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .btn-remove-stu, .btn-confirm-stu, .btn-cancel-stu {
            padding: 6px 11px; border-radius: 7px; font-weight: 700; font-size: 0.78rem;
            cursor: pointer; border: 1px solid transparent; transition: all 0.2s;
        }
        .btn-remove-stu {
            background: rgba(239, 68, 68, 0.14); color: #fca5a5; border-color: rgba(239, 68, 68, 0.38);
        }
        .btn-remove-stu:hover { background: #dc2626; color: #ffffff; }
        .inline-confirm-box {
            display: none; align-items: center; gap: 6px; padding: 4px 8px;
            border-radius: 8px; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.45);
        }
        .inline-confirm-box.is-open { display: inline-flex; }
        .inline-confirm-label { font-size: 0.76rem; font-weight: 700; color: #fca5a5; }
        .btn-confirm-stu { background: #dc2626; color: #ffffff; padding: 5px 10px; font-size: 0.76rem; }
        .btn-cancel-stu {
            background: rgba(15, 23, 42, 0.85); color: #e2e8f0;
            border-color: rgba(255, 255, 255, 0.2); padding: 5px 9px; font-size: 0.76rem;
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
            .dir-card { padding: 18px 14px; }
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
                <li><a href="view-students.php" class="menu-link active"><i class="fa-solid fa-user-graduate"></i> <span>View Students</span></a></li>
                <li><a href="teacher-attendance.php" class="menu-link"><i class="fa-solid fa-clipboard-user"></i> <span>Teacher Attendance</span></a></li>
                <li><a href="teacher-leave.php" class="menu-link"><i class="fa-solid fa-calendar-minus"></i> <span>Teacher Leave</span></a></li>
                <li><a href="dashboard.php" class="menu-link"><i class="fa-solid fa-arrow-left"></i> <span>Back to Dashboard</span></a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="search-box">
                    <h3>Student Directory &amp; Records</h3>
                </div>
                <a href="logout.php" class="topbar-icon-btn" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </header>

            <div class="dir-container">
                <div class="panel-card dir-card">
                    <div class="dir-header">
                        <div>
                            <h3 style="color: var(--accent-orange, #f59e0b); margin: 0 0 4px;">Registered Students List</h3>
                            <p style="color: var(--text-muted, #94a3b8); margin: 0; font-size: 0.9rem;">
                                All student admissions stored securely in the MySQL database (Total shown: <?php echo count($students_list); ?>).
                            </p>
                        </div>
                        <a href="add-student.php" class="btn-add-stu">
                            <i class="fa-solid fa-user-plus"></i> Add New Student
                        </a>
                    </div>

                    <?php if ($success_msg !== ''): ?>
                        <div class="alert-ok" role="status"><?php echo htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>

                    <?php if ($error_msg !== ''): ?>
                        <div class="alert-err" role="alert"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>

                    <form method="GET" action="view-students.php" class="filter-bar">
                        <input
                            type="text"
                            name="q"
                            class="f-input"
                            placeholder="Search student, father name, phone, email..."
                            value="<?php echo htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8'); ?>"
                        >
                        <select name="course" class="f-select">
                            <option value="">All Courses</option>
                            <?php foreach ($courses_list as $cName): ?>
                                <option value="<?php echo htmlspecialchars($cName, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($course_filter === $cName) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cName, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="f-btn"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
                        <?php if ($search_q !== '' || $course_filter !== ''): ?>
                            <a href="view-students.php" class="f-reset">Reset</a>
                        <?php endif; ?>
                    </form>

                    <div class="table-responsive">
                        <table class="students-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Student Name</th>
                                    <th>Father's Name</th>
                                    <th>Course</th>
                                    <th>Phone</th>
                                    <th>Admission Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students_list)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-muted, #94a3b8); padding: 28px;">
                                            No student records found matching your filter.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students_list as $student): ?>
                                        <?php
                                        $sId       = (int)($student['id'] ?? 0);
                                        $sName     = (string)($student['student_name'] ?? '');
                                        $confirmId = 'confirm-student-' . $sId;
                                        ?>
                                        <tr>
                                            <td>#<?php echo $sId; ?></td>
                                            <td style="font-weight: 600; color: #fff;">
                                                <?php echo htmlspecialchars($sName, ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($student['father_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <span style="color: #38bdf8; font-weight: 600;">
                                                    <?php echo htmlspecialchars((string)($student['course'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars((string)($student['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo htmlspecialchars((string)($student['admission_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>
                                                <div class="action-row">
                                                    <button
                                                        type="button"
                                                        class="btn-remove-stu js-open-confirm"
                                                        data-target="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>"
                                                    >
                                                        <i class="fa-solid fa-trash"></i> Remove
                                                    </button>

                                                    <div id="<?php echo htmlspecialchars($confirmId, ENT_QUOTES, 'UTF-8'); ?>" class="inline-confirm-box">
                                                        <span class="inline-confirm-label">Remove?</span>
                                                        <form method="POST" action="view-students.php?q=<?php echo urlencode($search_q); ?>&amp;course=<?php echo urlencode($course_filter); ?>" style="display: inline;">
                                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <input type="hidden" name="action" value="remove_student">
                                                            <input type="hidden" name="student_id" value="<?php echo $sId; ?>">
                                                            <input type="hidden" name="student_name" value="<?php echo htmlspecialchars($sName, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button type="submit" class="btn-confirm-stu">Yes, Remove</button>
                                                        </form>
                                                        <button
                                                            type="button"
                                                            class="btn-cancel-stu js-cancel-confirm"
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