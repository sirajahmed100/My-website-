<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();
$admin_name = $_SESSION['admin_name'] ?? 'Administrator';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$success_msg = '';
$error_msg = '';

$student_name   = '';
$father_name    = '';
$course         = '';
$phone          = '';
$email          = '';
$admission_date = date('Y-m-d');

// Ensure students table exists safely with correct student_name column
try {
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
} catch (PDOException $e) {
    error_log('Students table check failed: ' . $e->getMessage());
}

// Handle Student Admission Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $student_name   = trim((string)($_POST['student_name'] ?? ''));
        $father_name    = trim((string)($_POST['father_name'] ?? ''));
        $course         = trim((string)($_POST['course'] ?? ''));
        $phone          = trim((string)($_POST['phone'] ?? ''));
        $email          = trim((string)($_POST['email'] ?? ''));
        $raw_date       = trim((string)($_POST['admission_date'] ?? date('Y-m-d')));

        $date_obj = DateTime::createFromFormat('Y-m-d', $raw_date);
        $valid_date = ($date_obj && $date_obj->format('Y-m-d') === $raw_date);
        $admission_date = $valid_date ? $raw_date : date('Y-m-d');

        if ($student_name === '' || $father_name === '' || $course === '' || $phone === '') {
            $error_msg = 'Please fill in all required fields.';
        } elseif (!$valid_date) {
            $error_msg = 'Please enter a valid admission date.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid email address.';
        } elseif (
            mb_strlen($student_name) > 100 ||
            mb_strlen($father_name) > 100 ||
            mb_strlen($course) > 100 ||
            mb_strlen($phone) > 20 ||
            mb_strlen($email) > 100
        ) {
            $error_msg = 'One or more fields exceed the allowed length.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO students (student_name, father_name, course, phone, email, admission_date) VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$student_name, $father_name, $course, $phone, $email, $admission_date]);
                $success_msg = 'Student admission saved successfully in the database!';

                // Refresh CSRF token and reset form values after successful submission
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $csrf_token = $_SESSION['csrf_token'];
                $student_name   = '';
                $father_name    = '';
                $course         = '';
                $phone          = '';
                $email          = '';
                $admission_date = date('Y-m-d');
            } catch (PDOException $e) {
                error_log('Add student error: ' . $e->getMessage());
                $error_msg = 'Unable to save student admission right now. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <li><a href="view-students.php" class="menu-link"><i class="fa-solid fa-user-graduate"></i> <span>View Students</span></a></li>
                <li><a href="teacher-attendance.php" class="menu-link"><i class="fa-solid fa-clipboard-user"></i> <span>Teacher Attendance</span></a></li>
                <li><a href="teacher-leave.php" class="menu-link"><i class="fa-solid fa-calendar-minus"></i> <span>Teacher Leave</span></a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="search-box">
                    <h3>Add New Student Admission</h3>
                </div>
                <a href="logout.php" class="topbar-icon-btn" title="Logout"><i class="fa-solid fa-power-off"></i></a>
            </header>

            <div class="dashboard-content" style="max-width: 750px; margin: 40px auto;">
                <div class="panel-card" style="padding: 30px;">
                    <h3 style="color: var(--accent-orange, #f59e0b); margin-bottom: 20px;">Student Admission Form</h3>

                    <?php if ($success_msg !== ''): ?>
                        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                            <?php echo htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_msg !== ''): ?>
                        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f87171; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                            <?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form action="add-student.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Student Name *</label>
                            <input type="text" name="student_name" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($student_name, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter student full name" style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Father's Name *</label>
                            <input type="text" name="father_name" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($father_name, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter father's name" style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Course *</label>
                            <input type="text" name="course" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($course, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter course name" style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Phone Number *</label>
                            <input type="text" name="phone" class="form-control" maxlength="20" required value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter contact number" style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email Address</label>
                            <input type="email" name="email" class="form-control" maxlength="100" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter email address (optional)" style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <div class="form-group" style="margin-bottom: 25px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Admission Date *</label>
                            <input type="date" name="admission_date" value="<?php echo htmlspecialchars($admission_date, ENT_QUOTES, 'UTF-8'); ?>" class="form-control" required style="width: 100%; padding: 10px; background: rgba(3,7,18,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #fff;">
                        </div>

                        <button type="submit" class="cta-btn" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712; border: none; font-weight: 800; border-radius: 8px; cursor: pointer;">Save Student Admission</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
