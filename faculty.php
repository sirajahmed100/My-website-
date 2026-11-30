<?php
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty - Times Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-deep: #030712;
            --surface-card: rgba(13, 27, 48, 0.90);
            --accent-blue: #38bdf8;
            --accent-orange: #f59e0b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        body {
            background-color: var(--bg-deep); color: var(--text-main);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0; padding: 0; min-height: 100vh;
            display: flex; flex-direction: column; overflow-x: hidden; position: relative;
        }

        .liquid-bg-container {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            z-index: -1; overflow: hidden;
            background: radial-gradient(circle at 50% 30%, #0a192f 0%, #030712 100%);
            pointer-events: none;
        }
        .liquid-shape {
            position: absolute; filter: blur(80px); opacity: 0.35;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            animation: waterFlowWave 22s infinite alternate ease-in-out;
        }
        .shape-1 { width: 600px; height: 600px; background: #0284c7; top: -150px; left: -100px; }
        .shape-2 { width: 550px; height: 550px; background: #0d9488; bottom: -150px; right: -100px; animation-delay: -4s; }

        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1) rotate(0deg); }
            50% { transform: translateY(20px) translateX(15px) scale(1.04) rotate(3deg); }
            100% { transform: translateY(-15px) translateX(-20px) scale(0.98) rotate(-3deg); }
        }

        .academy-navbar {
            display: flex; justify-content: space-between; align-items: center;
            background: rgba(11, 22, 38, 0.95); border-bottom: 1px solid rgba(56, 189, 248, 0.25);
            padding: 15px 40px; position: sticky; top: 0; z-index: 1000;
            backdrop-filter: blur(10px); flex-wrap: wrap; gap: 15px;
        }
        .nav-logo-circle {
            width: 52px; height: 52px; border-radius: 50%; border: 2px solid var(--accent-orange);
            overflow: hidden; background: #ffffff; display: flex; align-items: center; justify-content: center;
        }
        .nav-logo-circle img { width: 100%; height: 100%; object-fit: contain; border-radius: 50%; }
        .nav-tab-item {
            color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 0.95rem;
            padding: 8px 12px; position: relative;
        }
        .nav-tab-item::after {
            content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2.5px;
            background: linear-gradient(135deg, #f59e0b, #ea580c); transition: width 0.1s ease-in-out;
        }
        .nav-tab-item:hover, .nav-tab-item.active { color: var(--accent-orange) !important; }
        .nav-tab-item:hover::after, .nav-tab-item.active::after { width: 100%; }

        .admin-3d-btn {
            background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712 !important;
            padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: 800; font-size: 0.95rem;
        }

        .main-content {
            flex: 1; display: flex; align-items: center; justify-content: center; padding: 60px 20px;
        }
        .notice-card {
            background: var(--surface-card); border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 20px; padding: 45px 35px; max-width: 650px; width: 100%; text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6); backdrop-filter: blur(15px);
        }
        .notice-icon {
            font-size: 50px; color: var(--accent-orange); margin-bottom: 20px;
            text-shadow: 0 0 20px rgba(245, 158, 11, 0.4);
        }
        .notice-title { font-size: 28px; font-weight: 800; color: #fff; margin-bottom: 15px; }
        .notice-desc { font-size: 16px; color: var(--text-muted); line-height: 1.6; margin-bottom: 30px; }
        .back-home-btn {
            display: inline-block; background: transparent; border: 2px solid var(--accent-blue);
            color: var(--accent-blue); padding: 10px 25px; border-radius: 10px; font-weight: 700;
            text-decoration: none; transition: all 0.2s ease;
        }
        .back-home-btn:hover { background: var(--accent-blue); color: #030712; }

        footer {
            background: rgba(3, 7, 18, 0.95); border-top: 1px solid rgba(245, 158, 11, 0.2);
            padding: 25px; text-align: center; color: var(--text-muted); font-size: 13px;
        }
    </style>
</head>
<body>

    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <!-- Navigation -->
    <header class="academy-navbar">
        <div style="display: flex; align-items: center; gap: 15px;">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.4rem; font-weight: 800;">Times Academy</h2>
                <span style="color: var(--accent-orange); font-size: 0.75rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Sariab Road, Quetta</span>
            </div>
        </div>
        <nav style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
            <a href="index.php" class="nav-tab-item">Home</a>
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item active">Faculty</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>

            <?php if (!isAdminLoggedIn()): ?>
                <a href="admin/login.php" class="admin-3d-btn" style="margin-left: 10px;">Admin Portal</a>
            <?php endif; ?>
        </nav>
    </header>

    <!-- Main Notice Section -->
    <main class="main-content">
        <div class="notice-card">
            <div class="notice-icon"><i class="fas fa-chalkboard-teacher"></i></div>
            <h1 class="notice-title">Faculty Directory Under Optimization</h1>
            <p class="notice-desc">
                In strict accordance with current project instructions, full faculty listings and profiles will be published here once administrative updates are finalized.
            </p>
            <a href="index.php" class="back-home-btn"><i class="fas fa-arrow-left"></i> Back to Homepage</a>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 Times Academy Quetta. All rights reserved. Developed for Local XAMPP Environment.</p>
    </footer>
</body>
</html>