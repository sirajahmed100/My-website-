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
$csrf_token = $_SESSION['csrf_token'];

$allowed_categories = [
    'english'  => 'English Language Program',
    'computer' => 'Computer & IT Programs',
    'digital'  => 'Digital Skills & Technology',
    'academic' => 'Science & Academic Subjects',
    'tuition'  => 'Tuition Classes',
];

$success_msg = '';
$error_msg = '';

$course_name = '';
$category = '';
$description = '';
$fees = '';

// Ensure courses table exists safely
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(150) NOT NULL,
        category VARCHAR(50) NOT NULL,
        description TEXT,
        fees VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {
    error_log('Courses table check failed: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = trim((string)($_POST['action'] ?? 'add_course'));

        if ($action === 'remove_course') {
            $course_id = (int)($_POST['course_id'] ?? 0);
            if ($course_id <= 0) {
                $error_msg = 'Invalid course selected for removal.';
            } else {
                try {
                    $delStmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
                    $delStmt->execute([$course_id]);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: add-course.php?status=removed');
                    exit;
                } catch (PDOException $e) {
                    error_log('Remove course error: ' . $e->getMessage());
                    $error_msg = 'Unable to remove course right now. Please try again.';
                }
            }
        } elseif ($action === 'edit_course') {
            $course_id   = (int)($_POST['course_id'] ?? 0);
            $edit_name   = trim((string)($_POST['course_name'] ?? ''));
            $edit_cat    = trim((string)($_POST['category'] ?? ''));
            $edit_fees   = trim((string)($_POST['fees'] ?? ''));
            $edit_desc   = trim((string)($_POST['description'] ?? ''));

            if ($course_id <= 0 || $edit_name === '' || $edit_cat === '' || $edit_fees === '') {
                $error_msg = 'Please provide valid course details (Course Name, Category, and Fees).';
            } elseif (!array_key_exists($edit_cat, $allowed_categories)) {
                $error_msg = 'Please select a valid course category.';
            } elseif (mb_strlen($edit_name) > 150 || mb_strlen($edit_fees) > 100) {
                $error_msg = 'Course Name or Fees exceeds maximum allowed length.';
            } else {
                try {
                    $updStmt = $pdo->prepare(
                        "UPDATE courses SET course_name = ?, category = ?, fees = ?, description = ? WHERE id = ?"
                    );
                    $updStmt->execute([$edit_name, $edit_cat, $edit_fees, $edit_desc, $course_id]);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: add-course.php?status=updated');
                    exit;
                } catch (PDOException $e) {
                    error_log('Update course error: ' . $e->getMessage());
                    $error_msg = 'Unable to update course right now. Please try again.';
                }
            }
        } else {
            $course_name = trim((string)($_POST['course_name'] ?? ''));
            $category    = trim((string)($_POST['category'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $fees        = trim((string)($_POST['fees'] ?? ''));

            if ($course_name === '' || $category === '' || $fees === '') {
                $error_msg = 'Please fill in all required fields (Course Name, Category, and Fees).';
            } elseif (!array_key_exists($category, $allowed_categories)) {
                $error_msg = 'Please select a valid course category.';
            } elseif (mb_strlen($course_name) > 150 || mb_strlen($fees) > 100) {
                $error_msg = 'Course Name or Fees exceeds maximum allowed length.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        "INSERT INTO courses (course_name, category, description, fees) VALUES (?, ?, ?, ?)"
                    );
                    $stmt->execute([$course_name, $category, $description, $fees]);
                    $success_msg = 'Course added successfully to the database and published!';

                    // Regenerate CSRF token and clear form values after success
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_token'];
                    $course_name = '';
                    $category = '';
                    $description = '';
                    $fees = '';
                } catch (PDOException $e) {
                    error_log('Add course error: ' . $e->getMessage());
                    $error_msg = 'Unable to save course right now. Please try again.';
                }
            }
        }
    }
}

if ($success_msg === '' && isset($_GET['status'])) {
    if ($_GET['status'] === 'removed') {
        $success_msg = 'Course removed successfully from the database.';
    } elseif ($_GET['status'] === 'updated') {
        $success_msg = 'Course updated successfully.';
    }
}

$courses_list = [];
try {
    $cStmt = $pdo->query("SELECT id, course_name, category, description, fees FROM courses ORDER BY id DESC");
    $courses_list = $cStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Fetch courses error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - Times Academy Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .course-form-wrap {
            max-width: 820px;
            margin: 28px auto;
            padding: 0 16px 40px;
        }
        .course-card {
            padding: 28px;
        }
        .field-group {
            margin-bottom: 16px;
        }
        .field-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
        }
        .field-input {
            width: 100%;
            padding: 11px 12px;
            background: rgba(3, 7, 18, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 8px;
            color: #f8fafc;
            font-size: 0.95rem;
            box-sizing: border-box;
        }
        .field-input:focus {
            outline: none;
            border-color: #f59e0b;
        }
        .submit-course-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            border: none;
            font-weight: 800;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.98rem;
        }
        .alert-ok {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid #10b981;
            color: #34d399;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid #ef4444;
            color: #f87171;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .courses-list-box {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
        }
        .course-row-item {
            padding: 14px;
            border-radius: 10px;
            background: rgba(3, 7, 18, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.09);
            margin-bottom: 12px;
        }
        .course-row-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .course-row-title {
            font-weight: 700;
            color: #f8fafc;
            font-size: 0.96rem;
        }
        .course-row-meta {
            color: var(--text-muted, #94a3b8);
            font-size: 0.82rem;
            margin-top: 3px;
        }
        .course-row-desc {
            color: #cbd5e1;
            font-size: 0.85rem;
            margin-top: 6px;
        }
        .course-row-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-edit-course, .btn-remove-course, .btn-confirm-course, .btn-cancel-course, .btn-save-edit {
            padding: 6px 11px;
            border-radius: 7px;
            font-weight: 700;
            font-size: 0.78rem;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-edit-course {
            background: rgba(56, 189, 248, 0.14);
            color: #7dd3fc;
            border-color: rgba(56, 189, 248, 0.35);
        }
        .btn-edit-course:hover {
            background: #0284c7;
            color: #ffffff;
        }
        .btn-remove-course {
            background: rgba(239, 68, 68, 0.14);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.38);
        }
        .btn-remove-course:hover {
            background: #dc2626;
            color: #ffffff;
        }
        .inline-confirm-box {
            display: none;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            border-radius: 8px;
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.45);
        }
        .inline-confirm-box.is-open {
            display: inline-flex;
        }
        .btn-confirm-course {
            background: #dc2626;
            color: #ffffff;
        }
        .btn-cancel-course {
            background: rgba(15, 23, 42, 0.85);
            color: #e2e8f0;
            border-color: rgba(255, 255, 255, 0.2);
        }
        .inline-edit-box {
            display: none;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .inline-edit-box.is-open {
            display: block;
        }
        .btn-save-edit {
            background: #f59e0b;
            color: #030712;
        }
        @media (max-width: 600px) {
            .course-card {
                padding: 20px 16px;
            }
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
                <img src="../assets/images/logo.png" alt="Times Academy Logo" class="sidebar-logo">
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
                    <h3>Add New Course</h3>
                </div>
                <a href="logout.php" class="topbar-icon-btn" title="Logout" aria-label="Logout"><i class="fa-solid fa-power-off"></i></a>
            </header>

            <div class="course-form-wrap">
                <div class="panel-card course-card">
                    <h3 style="color: var(--accent-orange, #f59e0b); margin-bottom: 20px;">Course Registration Form</h3>

                    <?php if ($success_msg !== ''): ?>
                        <div class="alert-ok" role="status">
                            <?php echo htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error_msg !== ''): ?>
                        <div class="alert-err" role="alert">
                            <?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form action="add-course.php" method="POST" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="action" value="add_course">

                        <div class="field-group">
                            <label for="course_name">Course Name *</label>
                            <input
                                id="course_name"
                                type="text"
                                name="course_name"
                                class="field-input"
                                maxlength="150"
                                required
                                value="<?php echo htmlspecialchars($course_name, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="e.g. Professional Video Production"
                            >
                        </div>

                        <div class="field-group">
                            <label for="category">Category *</label>
                            <select id="category" name="category" class="field-input" required>
                                <option value="">-- Select Course Category --</option>
                                <?php foreach ($allowed_categories as $catKey => $catLabel): ?>
                                    <option value="<?php echo htmlspecialchars($catKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($category === $catKey) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="fees">Fees (in PKR) *</label>
                            <input
                                id="fees"
                                type="text"
                                name="fees"
                                class="field-input"
                                maxlength="100"
                                required
                                value="<?php echo htmlspecialchars($fees, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="e.g. Rs. 5,000"
                            >
                        </div>

                        <div class="field-group" style="margin-bottom: 24px;">
                            <label for="description">Course Description</label>
                            <textarea
                                id="description"
                                name="description"
                                class="field-input"
                                rows="4"
                                style="resize: vertical;"
                                placeholder="Brief summary of what students will learn..."
                            ><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>

                        <button type="submit" class="submit-course-btn">Save Course</button>
                    </form>

                    <div class="courses-list-box">
                        <h4 style="color: var(--accent-orange, #f59e0b); margin: 0 0 14px;">Available Courses (<?php echo count($courses_list); ?>)</h4>

                        <?php if (empty($courses_list)): ?>
                            <p style="color: var(--text-muted, #94a3b8); margin: 0;">No courses available yet.</p>
                        <?php else: ?>
                            <?php foreach ($courses_list as $cItem): ?>
                                <?php
                                $cId        = (int)($cItem['id'] ?? 0);
                                $cName      = (string)($cItem['course_name'] ?? '');
                                $cCatKey    = (string)($cItem['category'] ?? '');
                                $cCatLabel  = $allowed_categories[$cCatKey] ?? $cCatKey;
                                $cFees      = (string)($cItem['fees'] ?? '');
                                $cDesc      = (string)($cItem['description'] ?? '');
                                $confirmBox = 'confirm-course-' . $cId;
                                $editBox    = 'edit-course-' . $cId;
                                ?>
                                <div class="course-row-item">
                                    <div class="course-row-top">
                                        <div>
                                            <div class="course-row-title"><?php echo htmlspecialchars($cName, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div class="course-row-meta">
                                                <?php echo htmlspecialchars($cCatLabel, ENT_QUOTES, 'UTF-8'); ?> • Fees: <?php echo htmlspecialchars($cFees, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <?php if ($cDesc !== ''): ?>
                                                <div class="course-row-desc"><?php echo htmlspecialchars($cDesc, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="course-row-actions">
                                            <button
                                                type="button"
                                                class="btn-edit-course js-open-edit"
                                                data-target="<?php echo htmlspecialchars($editBox, ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </button>

                                            <button
                                                type="button"
                                                class="btn-remove-course js-open-confirm"
                                                data-target="<?php echo htmlspecialchars($confirmBox, ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                                <i class="fa-solid fa-trash"></i> Remove
                                            </button>

                                            <div id="<?php echo htmlspecialchars($confirmBox, ENT_QUOTES, 'UTF-8'); ?>" class="inline-confirm-box">
                                                <span style="font-size: 0.76rem; font-weight: 700; color: #fca5a5;">Remove?</span>
                                                <form method="POST" action="add-course.php" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="action" value="remove_course">
                                                    <input type="hidden" name="course_id" value="<?php echo $cId; ?>">
                                                    <button type="submit" class="btn-confirm-course">Yes, Remove</button>
                                                </form>
                                                <button
                                                    type="button"
                                                    class="btn-cancel-course js-cancel-confirm"
                                                    data-target="<?php echo htmlspecialchars($confirmBox, ENT_QUOTES, 'UTF-8'); ?>"
                                                >Cancel</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="<?php echo htmlspecialchars($editBox, ENT_QUOTES, 'UTF-8'); ?>" class="inline-edit-box">
                                        <form method="POST" action="add-course.php" autocomplete="off">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="action" value="edit_course">
                                            <input type="hidden" name="course_id" value="<?php echo $cId; ?>">

                                            <div class="field-group">
                                                <label>Course Name *</label>
                                                <input type="text" name="course_name" class="field-input" maxlength="150" required value="<?php echo htmlspecialchars($cName, ENT_QUOTES, 'UTF-8'); ?>">
                                            </div>

                                            <div class="field-group">
                                                <label>Category *</label>
                                                <select name="category" class="field-input" required>
                                                    <?php foreach ($allowed_categories as $catKey => $catLabel): ?>
                                                        <option value="<?php echo htmlspecialchars($catKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($cCatKey === $catKey) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="field-group">
                                                <label>Fees (in PKR) *</label>
                                                <input type="text" name="fees" class="field-input" maxlength="100" required value="<?php echo htmlspecialchars($cFees, ENT_QUOTES, 'UTF-8'); ?>">
                                            </div>

                                            <div class="field-group">
                                                <label>Course Description</label>
                                                <textarea name="description" class="field-input" rows="2" style="resize: vertical;"><?php echo htmlspecialchars($cDesc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                            </div>

                                            <div class="course-row-actions">
                                                <button type="submit" class="btn-save-edit">Save Changes</button>
                                                <button type="button" class="btn-cancel-course js-cancel-edit" data-target="<?php echo htmlspecialchars($editBox, ENT_QUOTES, 'UTF-8'); ?>">Cancel</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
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

            document.querySelectorAll('.js-open-edit').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    document.querySelectorAll('.inline-edit-box.is-open').forEach(function (box) {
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

            document.querySelectorAll('.js-cancel-edit').forEach(function (btn) {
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
