<?php
declare(strict_types=1);

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();
$admin_name = (string)($_SESSION['admin_name'] ?? 'Administrator');

$total_students     = 0;
$total_teachers     = 0;
$active_courses     = 0;
$pending_admissions = 0;
$unseen_admissions  = 0;

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM students");
        $total_students = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Dashboard students count warning: ' . $e->getMessage());
        $total_students = 0;
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM teachers");
        $total_teachers = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Dashboard teachers count warning: ' . $e->getMessage());
        $total_teachers = 0;
    }

    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM courses");
        $active_courses = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Dashboard courses count warning: ' . $e->getMessage());
        $active_courses = 0;
    }

    try {
        $stmt = $pdo->query("SELECT
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_cnt,
            SUM(CASE WHEN admin_seen = 0 THEN 1 ELSE 0 END) AS unseen_cnt
            FROM admissions");
        $admStats = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($admStats) {
            $pending_admissions = (int)($admStats['pending_cnt'] ?? 0);
            $unseen_admissions  = (int)($admStats['unseen_cnt'] ?? 0);
        }
    } catch (PDOException $e) {
        error_log('Dashboard admissions count warning: ' . $e->getMessage());
        $pending_admissions = 0;
        $unseen_admissions = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel - Times Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }
        .adm-pill {
            display: inline-block;
            background: #ef4444;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
            margin-left: 6px;
        }
        .history-nav-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .history-arrow-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid rgba(56, 189, 248, 0.35);
            background: rgba(13, 27, 48, 0.9);
            color: #f8fafc;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.15s ease;
        }
        .history-arrow-btn:hover {
            border-color: #f59e0b;
            color: #f59e0b;
            transform: translateY(-1px);
        }
        .topbar-left-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
        }
        .topbar-search-box {
            flex: 1;
            max-width: 380px;
            min-width: 0;
        }
        .topbar-search-box input {
            width: 100%;
            min-width: 0;
        }
        .topbar-right-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .action-link-btn {
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 86px;
            padding: 14px 10px;
            text-align: center;
        }
        .dashboard-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        a.stat-card-link {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            color: inherit;
            min-width: 0;
            cursor: pointer;
            padding: 18px;
            border-radius: 16px;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        a.stat-card-link:hover {
            transform: translateY(-4px);
            border-color: #f59e0b;
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.35);
        }
        a.stat-card-link:focus-visible {
            outline: 2px solid #f59e0b;
            outline-offset: 2px;
        }
        a.stat-card-link .stat-icon {
            flex-shrink: 0;
        }
        a.stat-card-link .stat-details {
            min-width: 0;
            flex: 1;
        }
        a.stat-card-link .stat-details h3,
        a.stat-card-link .stat-details .stat-num,
        a.stat-card-link .stat-details .stat-trend {
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .stat-card-action {
            margin-left: auto;
            color: #94a3b8;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        a.stat-card-link:hover .stat-card-action {
            color: #f59e0b;
        }

        @media (max-width: 1100px) {
            .dashboard-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 900px) {
            .admin-wrapper {
                flex-direction: column;
                min-height: 100vh;
            }
            .admin-sidebar {
                width: 100% !important;
                max-width: 100% !important;
                height: auto !important;
                position: relative !important;
            }
            .sidebar-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                padding: 10px 12px;
            }
            .sidebar-menu li {
                flex: 0 1 auto;
            }
            .sidebar-menu .menu-link {
                padding: 8px 12px;
                font-size: 0.85rem;
            }
            .admin-main {
                width: 100% !important;
                min-width: 0;
            }
        }

        @media (max-width: 640px) {
            .admin-topbar {
                flex-wrap: wrap;
                gap: 10px;
                padding: 12px 14px;
            }
            .topbar-left-group {
                width: 100%;
                flex: none;
            }
            .topbar-search-box {
                max-width: 100%;
                flex: 1;
            }
            .topbar-right-actions {
                width: 100%;
                justify-content: flex-end;
            }
            .dashboard-content {
                padding: 14px;
            }
            .welcome-banner {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding: 18px 16px;
            }
            .welcome-banner h1 {
                font-size: 1.35rem;
            }
            .dashboard-stats-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
            }
            a.stat-card-link {
                padding: 15px 14px;
                gap: 12px;
            }
            .quick-actions-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 10px !important;
            }
            .panel-card {
                padding: 16px 14px;
            }
        }

        @media (max-width: 400px) {
            .quick-actions-grid {
                grid-template-columns: minmax(0, 1fr) !important;
            }
        }
    </style>
</head>
<body class="dashboard-body">

    <!-- Dynamic Liquid Background Animation Shapes -->
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
        <div class="liquid-shape shape-3"></div>
    </div>

    <div class="admin-wrapper">
        <!-- SIDEBAR WITH LOGO & CORE ADMIN MODULES -->
        <aside class="admin-sidebar">
            <div class="sidebar-brand">
                <img src="../assets/images/logo.png" alt="Times Academy Logo" class="sidebar-logo">
                <div class="sidebar-brand-text">
                    <h2>Times Academy</h2>
                    <span>Management Portal</span>
                </div>
            </div>

            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="menu-link active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
                <li>
                    <a href="admissions.php" class="menu-link">
                        <i class="fa-solid fa-clipboard-check"></i>
                        <span>Online Admissions</span>
                        <?php if ($unseen_admissions > 0): ?>
                            <span class="adm-pill"><?php echo (int)$unseen_admissions; ?> NEW</span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="view-students.php" class="menu-link"><i class="fa-solid fa-user-graduate"></i> <span>View Students</span></a></li>
                <li><a href="add-student.php" class="menu-link"><i class="fa-solid fa-user-plus"></i> <span>Add Student</span></a></li>
                <li><a href="add-course.php" class="menu-link"><i class="fa-solid fa-book-medical"></i> <span>Add Course</span></a></li>
                <li><a href="teacher-attendance.php" class="menu-link"><i class="fa-solid fa-clipboard-user"></i> <span>Teacher Attendance</span></a></li>
                <li><a href="teacher-leave.php" class="menu-link"><i class="fa-solid fa-calendar-minus"></i> <span>Teacher Leave</span></a></li>
                <li><a href="settings.php" class="menu-link"><i class="fa-solid fa-gear"></i> <span>Settings</span></a></li>
                <li><a href="../index.php" class="menu-link"><i class="fa-solid fa-globe"></i> <span>Public Website</span></a></li>
            </ul>

            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Secure Logout</span></a>
            </div>
        </aside>

        <!-- MAIN AREA -->
        <main class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-left-group">
                    <div class="history-nav-group">
                        <button type="button" class="history-arrow-btn" onclick="window.history.back();" title="Step Back (1 step)" aria-label="Step Back">
                            <i class="fa-solid fa-arrow-left"></i>
                        </button>
                        <button type="button" class="history-arrow-btn" onclick="window.history.forward();" title="Step Forward (1 step)" aria-label="Step Forward">
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                    <div class="search-box topbar-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="dashboardFilterInput" placeholder="Filter actions or stats...">
                    </div>
                </div>

                <div class="topbar-right-actions">
                    <a href="../index.php" class="topbar-icon-btn" title="View Public Website" aria-label="View Public Website"><i class="fa-solid fa-globe"></i></a>
                    <a href="admissions.php" class="topbar-icon-btn" title="Unseen / Pending Admissions" aria-label="Admissions Notifications" style="position: relative; text-decoration: none;">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ($unseen_admissions > 0): ?>
                            <span class="adm-pill" style="position: absolute; top: -4px; right: -4px; margin: 0;"><?php echo (int)$unseen_admissions; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="settings.php" class="topbar-icon-btn" title="Settings" aria-label="Settings"><i class="fa-solid fa-gear"></i></a>
                    <a href="logout.php" class="topbar-icon-btn" title="Logout" aria-label="Logout"><i class="fa-solid fa-power-off"></i></a>
                </div>
            </header>

            <div class="dashboard-content">
                <div class="welcome-banner">
                    <div class="banner-text">
                        <h1>Welcome back, <?php echo htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8'); ?>!</h1>
                        <p>Times Academy Administrative Control Center is active and secured.</p>
                    </div>
                    <div class="banner-action">
                        <span class="live-clock" id="liveClock">Live System</span>
                    </div>
                </div>

                <!-- DYNAMIC CLICKABLE STATS -->
                <div class="dashboard-stats-grid" id="dashboardStatsGrid">
                    <a href="view-students.php" class="stat-card stat-card-link" data-search="total students database connected view students">
                        <div class="stat-icon"><i class="fa-solid fa-user-graduate"></i></div>
                        <div class="stat-details">
                            <h3>Total Students</h3>
                            <p class="stat-num"><?php echo (int)$total_students; ?></p>
                            <span class="stat-trend">Database Connected</span>
                        </div>
                        <i class="fa-solid fa-chevron-right stat-card-action" aria-hidden="true"></i>
                    </a>

                    <a href="teacher-attendance.php" class="stat-card stat-card-link" data-search="total teachers faculty database connected attendance">
                        <div class="stat-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
                        <div class="stat-details">
                            <h3>Total Teachers</h3>
                            <p class="stat-num"><?php echo (int)$total_teachers; ?></p>
                            <span class="stat-trend">Database Connected</span>
                        </div>
                        <i class="fa-solid fa-chevron-right stat-card-action" aria-hidden="true"></i>
                    </a>

                    <a href="add-course.php" class="stat-card stat-card-link" data-search="active courses programs add course">
                        <div class="stat-icon"><i class="fa-solid fa-book-open"></i></div>
                        <div class="stat-details">
                            <h3>Active Courses</h3>
                            <p class="stat-num"><?php echo (int)$active_courses; ?></p>
                            <span class="stat-trend">Database Connected</span>
                        </div>
                        <i class="fa-solid fa-chevron-right stat-card-action" aria-hidden="true"></i>
                    </a>

                    <a href="admissions.php" class="stat-card stat-card-link" data-search="pending admissions verify now">
                        <div class="stat-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                        <div class="stat-details">
                            <h3>Pending Admissions</h3>
                            <p class="stat-num"><?php echo (int)$pending_admissions; ?></p>
                            <span class="stat-trend">Verify Now</span>
                        </div>
                        <i class="fa-solid fa-chevron-right stat-card-action" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- QUICK ACTIONS & ACTIVITY -->
                <div class="grid-section-2">
                    <div class="panel-card">
                        <div class="panel-header">
                            <h3>Quick Actions</h3>
                        </div>
                        <div class="quick-actions-grid" id="dashboardActionsGrid">
                            <a href="admissions.php" class="action-btn action-link-btn" data-search="verify admissions online new">
                                <i class="fa-solid fa-clipboard-check"></i>
                                <span>Verify Admissions<?php echo $unseen_admissions > 0 ? ' (' . (int)$unseen_admissions . ' New)' : ''; ?></span>
                            </a>
                            <a href="add-student.php" class="action-btn action-link-btn" data-search="add student admission">
                                <i class="fa-solid fa-user-plus"></i>
                                <span>Add Student</span>
                            </a>
                            <a href="view-students.php" class="action-btn action-link-btn" data-search="view students list">
                                <i class="fa-solid fa-users"></i>
                                <span>View Students</span>
                            </a>
                            <a href="add-course.php" class="action-btn action-link-btn" data-search="add course program">
                                <i class="fa-solid fa-book-medical"></i>
                                <span>Add Course</span>
                            </a>
                            <a href="teacher-attendance.php" class="action-btn action-link-btn" data-search="teacher attendance">
                                <i class="fa-solid fa-clipboard-user"></i>
                                <span>Teacher Attendance</span>
                            </a>
                            <a href="teacher-leave.php" class="action-btn action-link-btn" data-search="teacher leave">
                                <i class="fa-solid fa-calendar-minus"></i>
                                <span>Teacher Leave</span>
                            </a>
                            <a href="settings.php" class="action-btn action-link-btn" data-search="settings email password academy">
                                <i class="fa-solid fa-gear"></i>
                                <span>Settings</span>
                            </a>
                        </div>
                    </div>

                    <div class="panel-card">
                        <div class="panel-header">
                            <h3>Recent Activity</h3>
                        </div>
                        <div class="activity-timeline">
                            <div class="activity-item">
                                <div class="activity-dot"></div>
                                <div class="activity-info">
                                    <p>System Admin logged into control panel</p>
                                    <small>Active session</small>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-dot"></div>
                                <div class="activity-info">
                                    <p>Database connection verified</p>
                                    <small>Ready</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        (function () {
            const clockEl = document.getElementById('liveClock');
            if (clockEl) {
                const updateClock = () => {
                    const now = new Date();
                    clockEl.textContent = now.toLocaleDateString() + ' ' + now.toLocaleTimeString();
                };
                updateClock();
                setInterval(updateClock, 1000);
            }

            const filterInput = document.getElementById('dashboardFilterInput');
            if (filterInput) {
                filterInput.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    document.querySelectorAll('#dashboardStatsGrid .stat-card, #dashboardActionsGrid .action-btn').forEach(el => {
                        const hay = (el.getAttribute('data-search') || el.textContent || '').toLowerCase();
                        el.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
                    });
                });
            }
        })();
    </script>
</body>
</html>