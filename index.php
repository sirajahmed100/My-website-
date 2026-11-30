<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Times Academy - Official Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-deep: #030712;
            --surface-card: rgba(13, 27, 48, 0.92);
            --accent-blue: #38bdf8;
            --accent-orange: #f59e0b;
            --accent-red-orange: #ea580c;
            --gold-glow: rgba(245, 158, 11, 0.4);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        html {
            scroll-behavior: smooth;
        }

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
        }

        .liquid-shape {
            position: absolute;
            filter: blur(120px);
            opacity: 0.4;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            animation: waterFlowWave 18s infinite alternate ease-in-out;
        }

        .shape-1 { width: 700px; height: 700px; background: #0284c7; top: -200px; left: -150px; }
        .shape-2 { width: 650px; height: 650px; background: #0d9488; bottom: -200px; right: -150px; animation-delay: -4s; }
        .shape-3 { width: 500px; height: 500px; background: #2563eb; top: 30%; left: 40%; opacity: 0.2; animation-delay: -8s; }

        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1) rotate(0deg); }
            50% { transform: translateY(35px) translateX(25px) scale(1.08) rotate(5deg); }
            100% { transform: translateY(-25px) translateX(-30px) scale(0.95) rotate(-5deg); }
        }

        @keyframes rightToLeftMarquee {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }

        .times-marquee-container {
            display: flex;
            width: max-content;
            animation: rightToLeftMarquee 60s linear infinite;
        }

        .times-marquee-container:hover {
            animation-play-state: paused;
        }

        .academy-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(11, 22, 38, 0.92);
            border-bottom: 1px solid rgba(56, 189, 248, 0.25);
            padding: 15px 40px;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            gap: 16px;
        }

        .nav-brand-group {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-shrink: 0;
        }

        .nav-tabs-row {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: nowrap;
            overflow-x: auto;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 2px;
        }

        .nav-tabs-row::-webkit-scrollbar {
            display: none;
        }

        .nav-logo-circle {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            border: 2px solid var(--accent-orange);
            overflow: hidden;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 15px var(--gold-glow);
            flex-shrink: 0;
        }

        .nav-logo-circle img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }

        .nav-tab-item {
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 8px 12px;
            position: relative;
            background: transparent !important;
            border: none !important;
            white-space: nowrap;
            flex-shrink: 0;
            transition: color 0.12s ease !important;
        }

        .nav-tab-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2.5px;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            transition: width 0.14s ease-out !important;
        }

        .nav-tab-item:hover {
            color: #f59e0b !important;
        }

        .nav-tab-item:hover::after,
        .nav-tab-item.active::after {
            width: 100% !important;
        }

        .nav-tab-item.active {
            color: #f59e0b !important;
            font-weight: 700;
        }

        .times-cinematic-hero {
            position: relative;
            width: 100%;
            height: 560px;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 28px 65px rgba(0, 0, 0, 0.92), 0 0 40px rgba(56, 189, 248, 0.14);
        }

        .times-slide-item {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1.5s ease-in-out, transform 6.5s ease-in-out;
            transform: scale(1);
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }

        .times-slide-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 15%;
            filter: contrast(1.06) saturate(1.08);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.85);
        }

        .times-slide-item.active {
            opacity: 1;
            transform: scale(1.04);
        }

        .times-middle-overlay {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateZ(20px);
            width: 90%;
            max-width: 820px;
            background: rgba(11, 22, 38, 0.88);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(245, 158, 11, 0.45);
            border-radius: 18px;
            padding: 18px 28px;
            box-shadow: 0 22px 50px rgba(0, 0, 0, 0.88), 0 8px 24px rgba(245, 158, 11, 0.18);
            text-align: center;
            z-index: 10;
        }

        .times-section-title {
            color: var(--accent-orange);
            text-align: center;
            margin: 60px 0 30px;
            font-size: 28px;
            font-weight: 800;
            text-shadow: 0 10px 25px rgba(0, 0, 0, 0.8), 0 0 18px rgba(245, 158, 11, 0.35);
        }

        .times-grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 28px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 44px;
            perspective: 1200px;
        }

        .times-card {
            background: linear-gradient(160deg, rgba(17, 35, 62, 0.96), rgba(7, 15, 29, 0.98));
            border: 1px solid rgba(56, 189, 248, 0.28);
            border-radius: 18px;
            overflow: hidden;
            box-shadow:
                0 22px 45px -10px rgba(0, 0, 0, 0.92),
                0 10px 24px rgba(2, 132, 199, 0.22),
                inset 0 1px 0 rgba(255, 255, 255, 0.12);
            transform: translateY(0) scale(1);
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .times-card:hover {
            transform: translateY(-12px) scale(1.035);
            box-shadow:
                0 34px 65px -8px rgba(0, 0, 0, 0.96),
                0 16px 36px rgba(245, 158, 11, 0.34),
                0 0 24px rgba(56, 189, 248, 0.22);
            border-color: rgba(245, 158, 11, 0.75);
        }

        .times-card-img-wrap {
            width: 100%;
            height: 290px;
            overflow: hidden;
            position: relative;
            background: #ffffff;
            box-shadow: inset 0 -12px 20px rgba(0, 0, 0, 0.25);
        }

        .times-card-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 12%;
            filter: contrast(1.05) saturate(1.05);
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .times-card:hover .times-card-img-wrap img {
            transform: scale(1.06);
        }

        .times-card-body {
            padding: 20px;
            background: linear-gradient(180deg, rgba(13, 27, 48, 0.96), rgba(3, 7, 18, 0.98));
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
        }

        .main-footer {
            background: linear-gradient(180deg, rgba(11, 22, 38, 0.95) 0%, rgba(3, 7, 18, 0.98) 100%);
            border-top: 2px solid rgba(245, 158, 11, 0.3);
            padding: 70px 40px 30px 40px;
            margin-top: 80px;
            box-shadow: 0 -20px 40px rgba(0,0,0,0.6);
            position: relative;
            z-index: 10;
        }

        .footer-content-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
        }

        .footer-col h3 {
            color: var(--accent-orange);
            font-size: 1.5rem;
            margin-bottom: 20px;
            font-weight: 800;
            border-bottom: 2px solid rgba(245, 158, 11, 0.3);
            padding-bottom: 10px;
            display: inline-block;
        }

        .footer-info-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 18px;
        }

        .footer-info-icon {
            width: 38px;
            height: 38px;
            background: rgba(245, 158, 11, 0.15);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-orange);
            font-size: 1rem;
            flex-shrink: 0;
        }

        .footer-info-text h5 {
            color: var(--text-main);
            margin: 0 0 4px 0;
            font-size: 1rem;
        }

        .footer-info-text p, .footer-info-text a {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.95rem;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-info-text a:hover {
            color: var(--accent-orange);
        }

        .footer-social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-icon-btn {
            width: 42px;
            height: 42px;
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-blue);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-icon-btn:hover {
            background: var(--accent-orange);
            color: #030712;
            border-color: var(--accent-orange);
            transform: translateY(-3px);
        }

        .footer-bottom-bar {
            max-width: 1200px;
            margin: 0 auto;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Professional Times Academy Assistant Widget */
        .ta-chat-fab {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 9999;
            width: 58px;
            height: 58px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.22);
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            font-size: 1.35rem;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.52);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .ta-chat-fab:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(245, 158, 11, 0.35);
        }
        .ta-chat-panel {
            position: fixed;
            right: 20px;
            bottom: 90px;
            z-index: 9999;
            width: min(395px, calc(100vw - 24px));
            max-height: 78vh;
            background: linear-gradient(180deg, rgba(13, 27, 48, 0.98), rgba(6, 13, 25, 0.99));
            color: var(--text-main);
            border: 1px solid rgba(245, 158, 11, 0.42);
            border-radius: 18px;
            box-shadow: 0 22px 48px rgba(0, 0, 0, 0.72);
            display: none;
            flex-direction: column;
            overflow: hidden;
            backdrop-filter: blur(18px);
        }
        .ta-chat-panel.is-open { display: flex; }
        .ta-chat-head {
            padding: 12px 14px;
            background: rgba(11, 22, 38, 0.98);
            border-bottom: 1px solid rgba(56, 189, 248, 0.18);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .ta-chat-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .ta-chat-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.16);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: var(--accent-orange);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }
        .ta-chat-head-title { font-weight: 800; font-size: 0.92rem; color: var(--accent-orange); line-height: 1.2; }
        .ta-chat-head-sub { font-size: 0.72rem; color: var(--text-muted); line-height: 1.2; }
        .ta-chat-head-actions { display: flex; gap: 6px; align-items: center; }
        .ta-chat-mini-btn {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-main);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            padding: 5px 8px;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
        }
        .ta-chat-mini-btn.is-active {
            background: rgba(16, 185, 129, 0.2);
            border-color: #10b981;
            color: #34d399;
        }
        .ta-chat-quick {
            padding: 8px 12px;
            background: rgba(7, 15, 29, 0.85);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .ta-chip-btn {
            padding: 4px 9px;
            border-radius: 999px;
            border: 1px solid rgba(56, 189, 248, 0.28);
            background: rgba(56, 189, 248, 0.09);
            color: var(--accent-blue);
            font-size: 0.73rem;
            font-weight: 600;
            cursor: pointer;
        }
        .ta-chip-btn:hover {
            background: rgba(245, 158, 11, 0.16);
            border-color: rgba(245, 158, 11, 0.45);
            color: var(--accent-orange);
        }
        .ta-chat-body {
            padding: 12px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }
        .ta-msg {
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 0.86rem;
            line-height: 1.5;
            max-width: 90%;
            word-break: break-word;
            white-space: pre-line;
        }
        .ta-msg-bot {
            align-self: flex-start;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.09);
        }
        .ta-msg-user {
            align-self: flex-end;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            font-weight: 600;
        }
        .ta-chat-foot {
            padding: 10px;
            background: rgba(11, 22, 38, 0.98);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .ta-chat-input {
            flex: 1;
            min-width: 0;
            padding: 9px 11px;
            border-radius: 9px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            background: #030712;
            color: var(--text-main);
            font-size: 0.85rem;
        }
        .ta-chat-send, .ta-chat-mic {
            border: none;
            border-radius: 9px;
            padding: 9px 11px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.85rem;
        }
        .ta-chat-mic { background: rgba(255, 255, 255, 0.1); color: var(--text-main); }
        .ta-chat-mic.is-listening { background: #ef4444; color: #ffffff; }
        .ta-chat-send { background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712; }

        @media (max-width: 900px) {
            .times-cinematic-hero {
                height: 360px;
            }
            .times-middle-overlay {
                padding: 14px 16px;
                bottom: 18px;
            }
            .academy-navbar {
                flex-direction: column;
                align-items: flex-start;
                padding: 12px 16px;
                gap: 10px;
            }
            .nav-tabs-row {
                width: 100%;
                gap: 8px;
            }
            .nav-tab-item {
                font-size: 0.85rem;
                padding: 6px 10px;
            }
            .main-footer {
                padding: 50px 20px 25px 20px;
            }
            .ta-chat-fab {
                right: 14px;
                bottom: 14px;
                width: 52px;
                height: 52px;
            }
            .ta-chat-panel {
                right: 12px;
                bottom: 76px;
            }
        }
    </style>
</head>
<body>

    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
        <div class="liquid-shape shape-3"></div>
    </div>

    <!-- 1. TOP ANNOUNCEMENT BANNER -->
    <div style="width: 100%; overflow: hidden; background: linear-gradient(90deg, #0284c7, #38bdf8, #0ea5e9, #38bdf8, #0284c7); border-bottom: 2px solid rgba(255, 255, 255, 0.5); padding: 13px 0; position: relative; z-index: 1100; box-shadow: 0 4px 25px rgba(56, 189, 248, 0.5);">
        <div class="times-marquee-container">
            <div style="display: flex; align-items: center; white-space: nowrap;">
                <span style="font-size: 1rem; font-weight: 800; color: #030712; padding: 0 45px; letter-spacing: 0.8px; display: inline-flex; align-items: center; gap: 12px; text-shadow: 0 1px 3px rgba(255,255,255,0.6);">
                    A Modern & Dynamic Digital Experience <span style="color: #080f1e; font-weight: 900;">— Designed & Developed by Siraj Ahmed Gajani | Contact Us: 0304 7973761</span>
                </span>
                <span style="font-size: 1rem; font-weight: 800; color: #030712; padding: 0 45px; letter-spacing: 0.8px; display: inline-flex; align-items: center; gap: 12px; text-shadow: 0 1px 3px rgba(255,255,255,0.6);">
                    A Modern & Dynamic Digital Experience <span style="color: #080f1e; font-weight: 900;">— Designed & Developed by Siraj Ahmed Gajani | Contact Us: 0304 7973761</span>
                </span>
            </div>
        </div>
    </div>

    <!-- 2. NAVIGATION BAR -->
    <header class="academy-navbar">
        <div class="nav-brand-group">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Times Academy Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.4rem; font-weight: 800; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">Times Academy</h2>
                <span style="color: var(--accent-orange); font-size: 0.75rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Sariab Road, Quetta</span>
            </div>
        </div>

        <nav class="nav-tabs-row" aria-label="Main Navigation">
            <a href="index.php" class="nav-tab-item active">Home</a>
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item" style="display: none;">Faculty</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>
        </nav>
    </header>

    <!-- FULL-SCREEN SMOOTH ONE-BY-ONE SLIDESHOW -->
    <section class="times-cinematic-hero" id="timesHeroSlider" aria-label="Student Activities and Social Times Community Club Showcase">
        <div class="times-slide-item active"><img src="assets/images/students.01.jpg" alt="Student Community" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/students.02.jpg" alt="Academy Moments" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/sudents.03.jpg" alt="Student Activities" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/students.04.jpg" alt="Campus Life" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times community club.01 .jpg" alt="Community 01" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times community club.02.jpg" alt="Community 02" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times communiy club.04.jpg" alt="Community 04" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times comunity.05.jpg" alt="Community 05" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times community.06.jpg" alt="Community 06" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>
        <div class="times-slide-item"><img src="assets/images/social times community club.07.jpg" alt="Community 07" onerror="this.src='https://via.placeholder.com/1280x560?text=Image+Not+Found'"></div>

        <div class="times-middle-overlay">
            <h1 style="margin: 0 0 6px; font-size: clamp(1.35rem, 3vw, 2.1rem); font-weight: 900; color: var(--accent-orange);">
                Times Academy — Sariab Road, Quetta
            </h1>
            <p id="heroSlideCaption" style="margin: 0; font-size: 0.98rem; font-weight: 700; color: var(--text-main);">
                Student Activities &amp; Gallery — Learning Together
            </p>
        </div>
    </section>

    <!-- 6. FACULTY & ENGLISH TEACHERS SECTION -->
    <h2 class="times-section-title">Faculty & English Teachers</h2>
    <div style="text-align: center; max-width: 800px; margin: -15px auto 30px; padding: 0 20px;">
        <p style="color: var(--text-muted); font-size: 15px;">Meet the dedicated English teachers and faculty members who guide our students.</p>
    </div>

    <div class="times-grid-container">
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Senior teacher @ English lecturar Sir Mansab Baloch.jpg" alt="Sir Mansab Baloch" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Mansab Baloch</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Senior Teacher & English Lecturer</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Senior Teacher Sir Khaleel Baloch.jpg" alt="Sir Khaleel Baloch" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Khaleel Baloch</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Senior Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Senior English Teacher Sir Sami Baloch.jpg" alt="Sir Sami Baloch" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Sami Baloch</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Senior English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Senior English Teacher Sir Bahawal khan.jpeg" alt="Sir Bahawal Khan" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Bahawal Khan</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Senior English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Sir farhan jamaludin.jpg" alt="Sir Farhan Jamaludin" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Farhan Jamaludin</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Sir Wajid Hussain.jpg" alt="Sir Wajid Hussain" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Wajid Hussain</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Sir Mehrban.jpg" alt="Sir Mehrban" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Mehrban</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/Sir Naseeb Langove.jpeg" alt="Sir Naseeb Langove" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Naseeb Langove</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">English Teacher</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/teacher sir sajjad baloch.jpg" alt="Sir Sajjad Baloch" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Sajjad Baloch</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Senior Teacher & Mentor</p>
            </div>
        </div>

        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/WhatsApp Image 2026-11-28 at 10.00.10 AM.jpeg" alt="Sir Siraj Ahmed" onerror="this.src='assets/images/Youngest English Teacher Sir Siraj Ahmed .jpg'" loading="lazy"></div>
            <div class="times-card-body">
                <h4 style="margin:0; color:var(--accent-orange);">Sir Siraj Ahmed</h4>
                <p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Youngest English Teacher & Web Developer</p>
            </div>
        </div>
    </div>

    <!-- 7. STUDENT ACTIVITIES & GALLERY -->
    <h2 class="times-section-title">Student Activities & Gallery</h2>
    <div style="text-align: center; max-width: 800px; margin: -15px auto 30px; padding: 0 20px;">
        <p style="color: var(--text-muted); font-size: 15px;">Capturing moments of learning, collaboration, and student community life.</p>
    </div>

    <div class="times-grid-container">
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/students.01.jpg" alt="Student Community" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Student Community</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Learning Together</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/students.02.jpg" alt="Academy Moments" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Academy Moments</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Classroom Activities</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/sudents.03.jpg" alt="Student Activities" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Student Activities</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Co-curricular Engagement</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/students.04.jpg" alt="Campus Life" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Campus Life</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Times Academy Students</p></div>
        </div>
    </div>

    <!-- 8. SOCIAL TIMES COMMUNITY & CLUB -->
    <h2 class="times-section-title">Social Times Community & Club</h2>
    <div style="text-align: center; max-width: 800px; margin: -15px auto 30px; padding: 0 20px;">
        <p style="color: var(--text-muted); font-size: 15px;">Community events, club gatherings, and social cultural moments at Times Academy.</p>
    </div>

    <div class="times-grid-container">
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times community club.01 .jpg" alt="Community 01" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Community Meetup</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Social Times Club</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times community club.02.jpg" alt="Community 02" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Community Gathering</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Social Times Club</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times communiy club.04.jpg" alt="Community 04" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Club Activities</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Group Sessions</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times comunity.05.jpg" alt="Community 05" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Social Moments</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Academy Culture</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times community.06.jpg" alt="Community 06" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Community Interaction</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Collaborative Programs</p></div>
        </div>
        <div class="times-card">
            <div class="times-card-img-wrap"><img src="assets/images/social times community club.07.jpg" alt="Community 07" onerror="this.src='https://via.placeholder.com/300x290?text=Image+Not+Found'" loading="lazy"></div>
            <div class="times-card-body"><h4 style="margin:0; color:var(--accent-orange);">Club Meetup</h4><p style="margin:5px 0 0; font-size:13px; color:var(--text-muted);">Special Events</p></div>
        </div>
    </div>

    <!-- 9. LARGE PROFESSIONAL FOOTER SECTION -->
    <footer class="main-footer">
        <div class="footer-content-grid">
            <div class="footer-col">
                <h3>Times Academy</h3>
                <p style="color: var(--text-muted); font-size: 0.95rem; line-height: 1.6; margin-bottom: 20px;">
                    Empowering students through quality education, professional English lectures, dynamic skill programs, and an encouraging community environment on Sariab Road, Quetta.
                </p>
                <div class="footer-social-links">
                    <a href="https://wa.me/923047973761" target="_blank" rel="noopener noreferrer" class="social-icon-btn" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    <a href="tel:+923047973761" class="social-icon-btn" title="Phone"><i class="fa-solid fa-phone"></i></a>
                    <a href="mailto:academytimes952@gmail.com" class="social-icon-btn" title="Email"><i class="fa-solid fa-envelope"></i></a>
                    <a href="contact.php" class="social-icon-btn" title="Contact"><i class="fa-solid fa-location-dot"></i></a>
                </div>
            </div>

            <div class="footer-col">
                <h3>Academy Details</h3>

                <div class="footer-info-item">
                    <div class="footer-info-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="footer-info-text">
                        <h5>Address</h5>
                        <p>Times Academy, Sariab Road, Mill, Quetta, Pakistan</p>
                    </div>
                </div>

                <div class="footer-info-item">
                    <div class="footer-info-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="footer-info-text">
                        <h5>Phone / WhatsApp</h5>
                        <p><a href="tel:+923047973761">+92 304 7973761</a></p>
                    </div>
                </div>

                <div class="footer-info-item">
                    <div class="footer-info-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="footer-info-text">
                        <h5>Email Address</h5>
                        <p><a href="mailto:academytimes952@gmail.com">academytimes952@gmail.com</a></p>
                    </div>
                </div>
            </div>

            <div class="footer-col">
                <h3>Opening Hours</h3>
                <div class="footer-info-item">
                    <div class="footer-info-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="footer-info-text">
                        <h5>Monday – Friday</h5>
                        <p>Academy Hours: 3:00 PM – 6:00 PM</p>
                        <p style="font-size: 0.85rem; color: var(--accent-orange); margin-top: 4px;">
                            Session 3:00 PM – 4:30 PM<br>
                            Session 4:30 PM – 6:00 PM<br>
                            Session 6:00 PM – 7:00 PM
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom-bar">
            <div>
                &copy; 2026 Times Academy Quetta. All rights reserved.
            </div>
            <div>
                Designed & Developed by <strong>Siraj Ahmed Gajani</strong> | Contact: <a href="tel:+923047973761" style="color: var(--accent-blue); text-decoration: none;">0304 7973761</a>
            </div>
        </div>
    </footer>

    <!-- Professional Times Academy Assistant -->
    <button type="button" class="ta-chat-fab" id="taChatToggle" aria-label="Open Times Academy Assistant" title="Times Academy Assistant">
        <i class="fa-solid fa-comments"></i>
    </button>

    <div class="ta-chat-panel" id="taChatPanel" role="dialog" aria-modal="false" aria-label="Times Academy Assistant">
        <div class="ta-chat-head">
            <div class="ta-chat-brand">
                <div class="ta-chat-avatar"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <div class="ta-chat-head-title">Times Academy Assistant</div>
                    <div class="ta-chat-head-sub">Official Portal Guide • Voice Manual</div>
                </div>
            </div>
            <div class="ta-chat-head-actions">
                <button type="button" class="ta-chat-mini-btn" id="taVoiceToggle" title="Toggle voice playback manually">Voice: OFF</button>
                <button type="button" class="ta-chat-mini-btn" id="taChatClose" aria-label="Close Assistant">✕</button>
            </div>
        </div>

        <div class="ta-chat-quick" aria-label="Quick Website Topics">
            <button type="button" class="ta-chip-btn" data-q="Courses">Courses</button>
            <button type="button" class="ta-chip-btn" data-q="Fee details">Fee Info</button>
            <button type="button" class="ta-chip-btn" data-q="Admissions">Admissions</button>
            <button type="button" class="ta-chip-btn" data-q="Timings and Faculty">Timings &amp; Faculty</button>
        </div>

        <div class="ta-chat-body" id="taChatBody">
            <div class="ta-msg ta-msg-bot">Welcome to Times Academy! Ask anything about our courses, fee policy, admissions, sessions, faculty, or location in English, Roman Urdu, Urdu, or your preferred language.</div>
        </div>

        <form class="ta-chat-foot" id="taChatForm">
            <input type="text" class="ta-chat-input" id="taChatInput" placeholder="Ask about Times Academy..." autocomplete="off" maxlength="400" required>
            <button type="button" class="ta-chat-mic" id="taChatMic" title="Speak your question"><i class="fa-solid fa-microphone"></i></button>
            <button type="submit" class="ta-chat-send" title="Send message"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const slides = document.querySelectorAll('#timesHeroSlider .times-slide-item');
            const captionEl = document.getElementById('heroSlideCaption');
            const captions = [
                'Student Activities & Gallery — Learning Together',
                'Student Activities & Gallery — Academy Moments',
                'Student Activities & Gallery — Classroom & Co-curricular Activities',
                'Student Activities & Gallery — Campus Life',
                'Social Times Community & Club — Community Meetup',
                'Social Times Community & Club — Community Gathering',
                'Social Times Community & Club — Club Activities',
                'Social Times Community & Club — Social Moments',
                'Social Times Community & Club — Community Interaction',
                'Social Times Community & Club — Club Meetup'
            ];

            if (slides.length > 1) {
                let currentIdx = 0;
                setInterval(function () {
                    slides[currentIdx].classList.remove('active');
                    currentIdx = (currentIdx + 1) % slides.length;
                    slides[currentIdx].classList.add('active');
                    if (captionEl && captions[currentIdx]) {
                        captionEl.textContent = captions[currentIdx];
                    }
                }, 4200);
            }

            const prefetched = new Set();
            document.querySelectorAll('.nav-tabs-row .nav-tab-item').forEach(function (link) {
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href === 'index.php') return;

                const prefetch = function () {
                    if (prefetched.has(href)) return;
                    prefetched.add(href);
                    const el = document.createElement('link');
                    el.rel = 'prefetch';
                    el.href = href;
                    document.head.appendChild(el);
                };

                link.addEventListener('pointerenter', prefetch, { passive: true });
                link.addEventListener('touchstart', prefetch, { passive: true });
            });

            // Controlled Times Academy Assistant
            const toggleBtn = document.getElementById('taChatToggle');
            const closeBtn  = document.getElementById('taChatClose');
            const panel     = document.getElementById('taChatPanel');
            const bodyEl    = document.getElementById('taChatBody');
            const formEl    = document.getElementById('taChatForm');
            const inputEl   = document.getElementById('taChatInput');
            const micBtn    = document.getElementById('taChatMic');
            const voiceBtn  = document.getElementById('taVoiceToggle');
            const quickBtns = document.querySelectorAll('.ta-chip-btn');

            if (!toggleBtn || !closeBtn || !panel || !bodyEl || !formEl || !inputEl || !voiceBtn) return;

            // Voice output stays OFF by default and only turns ON when manually toggled
            let voiceEnabled = false;

            function stopSpeech() {
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                }
            }

            toggleBtn.addEventListener('click', function () {
                panel.classList.toggle('is-open');
                if (panel.classList.contains('is-open')) {
                    inputEl.focus();
                } else {
                    stopSpeech();
                }
            });

            closeBtn.addEventListener('click', function () {
                panel.classList.remove('is-open');
                stopSpeech();
                toggleBtn.focus();
            });

            voiceBtn.addEventListener('click', function () {
                voiceEnabled = !voiceEnabled;
                voiceBtn.textContent = voiceEnabled ? 'Voice: ON' : 'Voice: OFF';
                voiceBtn.classList.toggle('is-active', voiceEnabled);
                if (!voiceEnabled) {
                    stopSpeech();
                }
            });

            function speakIfEnabled(text) {
                if (!voiceEnabled || !('speechSynthesis' in window)) return;
                stopSpeech();
                const utter = new SpeechSynthesisUtterance(text);
                utter.lang = /[\u0600-\u06FF]/.test(text) ? 'ur-PK' : 'en-US';
                window.speechSynthesis.speak(utter);
            }

            function appendMsg(text, sender) {
                const div = document.createElement('div');
                div.className = 'ta-msg ' + (sender === 'user' ? 'ta-msg-user' : 'ta-msg-bot');
                div.textContent = text;
                bodyEl.appendChild(div);
                bodyEl.scrollTop = bodyEl.scrollHeight;
            }

            function isGreeting(q, low) {
                return /^(hi|hello|hey|salam|assalam|assalamu|assalam-o-alaikum|asalam|aoa|good morning|good afternoon|good evening|namaste|hola)\b/i.test(low) ||
                    /^(سلام|السلام|ہیلو|ہائے|آداب)/.test(q.trim());
            }

            function isRomanUrdu(text) {
                return /\b(kya|kaise|kahan|kitna|kitni|kab|aur|hain|hai|hy|mein|main|ke|ki|ka|ko|se|ap|aap|batao|bataen|chahiye|fee|fees|admission|course|courses|timing|timings|teacher|teachers|discount|kam)\b/i.test(text);
            }

            function isOffTopic(q, low) {
                const websiteKeywords = /(times academy|academy|course|courses|english|grammar|skill|admission|admissions|enroll|register|fee|fees|book fee|jazzcash|timing|timings|time|hour|hours|session|sessions|schedule|faculty|teacher|teachers|sir|mansab|khaleel|sami|bahawal|farhan|wajid|mehrban|naseeb|sajjad|siraj|gallery|photo|photos|club|social times|community|event|events|address|location|where|quetta|sariab|mill|contact|phone|call|email|whatsapp|portal|website|page|pages|discount)/i;
                const urduWebsiteKeywords = /(ٹائمز|اکیڈمی|کورس|انگلش|داخلہ|ایڈمیشن|فیس|بک|ٹائمنگ|وقت|سیشن|استاد|اساتذہ|ٹیچر|سر|گیلری|کلب|پتہ|مقام|رابطہ|فون|ای میل|واٹس ایپ|ویب سائٹ|رعایت|ڈسکاؤنٹ)/;
                if (isGreeting(q, low)) return false;
                return !websiteKeywords.test(low) && !urduWebsiteKeywords.test(q);
            }

            function buildReply(rawQ) {
                const q = rawQ.trim();
                const low = q.toLowerCase();
                const hasUrdu = /[\u0600-\u06FF]/.test(q);
                const isRoman = !hasUrdu && isRomanUrdu(low);

                if (isGreeting(q, low)) {
                    if (hasUrdu) {
                        return 'وعلیکم السلام! ٹائمز اکیڈمی کوئٹہ میں خوش آمدید۔ میں کورسز، فیس کی تفصیل، داخلے، ٹائمنگز، فیکلٹی، اور اس ویب سائٹ کی معلومات میں آپ کی مدد کے لیے حاضر ہوں۔ میں آپ کی کیا مدد کر سکتا ہوں؟';
                    }
                    if (isRoman) {
                        return 'Assalam-o-Alaikum! Times Academy Quetta mein khush amdeed. Main courses, fee details, admissions, timings, faculty, aur is website ki maloomat mein aap ki madad kar sakta hoon. Main aap ki kya madad karoon?';
                    }
                    return 'Assalam-o-Alaikum! Welcome to Times Academy Quetta. How can I help you today with our courses, fee information, admissions, session timings, faculty, or website sections?';
                }

                if (isOffTopic(q, low)) {
                    if (hasUrdu) {
                        return 'معذرت، میرے پاس اس موضوع کے بارے میں معلومات نہیں ہیں۔ آپ کوئی مختلف سوال کر سکتے ہیں جو اس ویب سائٹ اور ٹائمز اکیڈمی سے متعلق ہو؛ مجھے صرف اس ویب سائٹ میں موجود معلومات کے ذریعے آپ کی مدد کرنے تک رسائی حاصل ہے۔';
                    }
                    if (isRoman) {
                        return 'Sorry, mujhe is baray mein maloomat nahi hain. Aap koi mukhtalif sawal try kar sakte hain jo is website aur Times Academy ke mutabiq ho; mujhe sirf is website mein mojood cheezon ke zariye aap ki madad karne ki access hai.';
                    }
                    return 'Sorry, I do not have information about this. You can try something different related to this website and Times Academy; I just have access to assist you with whatever is present on this website.';
                }

                if (/(discount|kam|off|waiver|concession|رعایت|ڈسکاؤنٹ)/i.test(low) || /(رعایت|ڈسکاؤنٹ|کم)/.test(q)) {
                    if (hasUrdu) {
                        return 'ٹائمز اکیڈمی میں فیس اور بک فیس کی پالیسی طے شدہ قواعد کے مطابق ہے اور کسی قسم کا ڈسکاؤنٹ یا رعایت نہیں دی جاتی۔ مکمل کورسز اور داخلے کی تفصیل کے لیے Courses اور Admissions پیجز دیکھیں یا اکیڈمی سے رابطہ کریں۔';
                    }
                    if (isRoman) {
                        return 'Times Academy mein fee aur book fee policy muqarrara usoolon ke mutabiq hai aur kisi qisam ka discount nahi diya jata. Mukammal courses aur admission ki tafseel ke liye Courses aur Admissions pages check karein ya academy se rabta karein.';
                    }
                    return 'Fee and book fee at Times Academy follow standard academy policy with no discounts offered. Please check the Courses and Admissions pages or contact the academy for complete details.';
                }

                if (/(fee|fees|book|jazzcash|payment|paisay|paise|charges|فیس|بک|جاز کیش)/.test(low) || /(فیس|بک|جاز کیش)/.test(q)) {
                    if (hasUrdu) {
                        return 'کورسز اور بک فیس کی تفصیل کے لیے Courses اور Admissions پیجز دیکھیں، یا اکیڈمی کے آفیشل رابطہ نمبر (+92 304 7973761) پر رابطہ کریں۔ فیس طے شدہ پالیسی کے مطابق لاگو ہوتی ہے اور اس میں کوئی ڈسکاؤنٹ نہیں ہوتا۔';
                    }
                    if (isRoman) {
                        return 'Courses aur book fee ki tafseel ke liye Courses aur Admissions pages dekhein ya +92 304 7973761 par rabta karein. Fee muqarrara policy ke mutabiq hoti hai aur is mein koi discount nahi hota.';
                    }
                    return 'For course and book fee details, please visit the Courses and Admissions pages or reach out via +92 304 7973761. Standard fee policy applies without discounts.';
                }

                if (/(course|courses|english|grammar|it|computer|science|skill|program|کورس|پروگرام|انگلش)/.test(low) || /(کورس|پروگرام|انگلش)/.test(q)) {
                    if (hasUrdu) {
                        return 'ٹائمز اکیڈمی کوئٹہ میں انگلش لیکچرز، اسکل پروگرامز اور تعلیمی کورسز کروائے جاتے ہیں۔ تمام کورسز کی فہرست اور تفصیل کے لیے ویب سائٹ کا Courses پیج اور Admissions پیج دیکھیں۔';
                    }
                    if (isRoman) {
                        return 'Times Academy Quetta mein English lectures, skill programs aur academic courses karwaye jatay hain. Tamam courses ki list aur tafseel ke liye Courses aur Admissions pages check karein.';
                    }
                    return 'Times Academy Quetta offers English lectures, skill programs, and academic courses. Visit the Courses and Admissions pages for full program details.';
                }

                if (/(admission|admissions|apply|enroll|register|dakhla|ایڈمیشن|داخلہ)/.test(low) || /(ایڈمیشن|داخلہ)/.test(q)) {
                    if (hasUrdu) {
                        return 'داخلے کے لیے ویب سائٹ کے Admissions پیج پر جائیں یا ٹائمز اکیڈمی کے آفیشل رابطہ ذرائع (+92 304 7973761 / academytimes952@gmail.com) سے رہنمائی حاصل کریں۔';
                    }
                    if (isRoman) {
                        return 'Admission ke liye website ke Admissions page par jayein ya +92 304 7973761 / academytimes952@gmail.com par rabta karein.';
                    }
                    return 'To apply or learn about enrollment, visit the Admissions page or contact Times Academy via +92 304 7973761 or academytimes952@gmail.com.';
                }

                if (/(timing|timings|time|hour|hours|session|sessions|open|schedule|ٹائمنگ|وقت|سیشن)/.test(low) || /(ٹائمنگ|وقت|سیشن)/.test(q)) {
                    if (hasUrdu) {
                        return 'ٹائمز اکیڈمی پیر سے جمعہ تک کھلی رہتی ہے (3:00 PM تا 6:00 PM)۔ سیشنز کے اوقات: 3:00 PM – 4:30 PM، 4:30 PM – 6:00 PM، اور 6:00 PM – 7:00 PM ہیں۔';
                    }
                    if (isRoman) {
                        return 'Times Academy Monday to Friday (3:00 PM - 6:00 PM) open hoti hai. Sessions: 3:00 PM - 4:30 PM, 4:30 PM - 6:00 PM, aur 6:00 PM - 7:00 PM.';
                    }
                    return 'Times Academy is open Monday to Friday (3:00 PM - 6:00 PM), with sessions at 3:00 PM - 4:30 PM, 4:30 PM - 6:00 PM, and 6:00 PM - 7:00 PM.';
                }

                if (/(faculty|teacher|teachers|sir|mansab|khaleel|sami|bahawal|farhan|wajid|mehrban|naseeb|sajjad|siraj|استاد|اساتذہ|ٹیچر|سر)/.test(low) || /(استاد|اساتذہ|ٹیچر|سر)/.test(q)) {
                    if (hasUrdu) {
                        return 'ویب سائٹ کے مطابق ٹائمز اکیڈمی کی فیکلٹی میں سر منصب بلوچ، سر خلیل بلوچ، سر سمیع بلوچ، سر بہاول خان، سر فرحان جمال الدین، سر واجد حسین، سر مہربان، سر نصیب لانگو، سر سجاد بلوچ اور سر سراج احمد شامل ہیں۔';
                    }
                    if (isRoman) {
                        return 'Website ke mutabiq Times Academy ki faculty mein Sir Mansab Baloch, Sir Khaleel Baloch, Sir Sami Baloch, Sir Bahawal Khan, Sir Farhan Jamaludin, Sir Wajid Hussain, Sir Mehrban, Sir Naseeb Langove, Sir Sajjad Baloch aur Sir Siraj Ahmed shamil hain.';
                    }
                    return 'According to the portal, Times Academy faculty includes Sir Mansab Baloch, Sir Khaleel Baloch, Sir Sami Baloch, Sir Bahawal Khan, Sir Farhan Jamaludin, Sir Wajid Hussain, Sir Mehrban, Sir Naseeb Langove, Sir Sajjad Baloch, and Sir Siraj Ahmed.';
                }

                if (/(gallery|photo|photos|club|social times|community|event|events|گیلری|کلب)/.test(low) || /(گیلری|کلب)/.test(q)) {
                    if (hasUrdu) {
                        return 'ویب سائٹ کے ہوم پیج اور Gallery پیج پر اسٹوڈنٹ ایکٹیویٹیز اور Social Times Community & Club کی سرگرمیوں کی تصاویر اور جھلکیاں موجود ہیں۔';
                    }
                    if (isRoman) {
                        return 'Website ke Home aur Gallery page par Student Activities aur Social Times Community & Club ki gatherings aur events ki tasaveer mojood hain.';
                    }
                    return 'You can explore student activities and Social Times Community & Club events in the showcase sections on Home and the Gallery page.';
                }

                if (hasUrdu) {
                    return 'ٹائمز اکیڈمی سریاب روڈ، مل، کوئٹہ میں واقع ہے۔ مزید معلومات کے لیے آپ Home، About Us، Courses، Admissions، Gallery، اور Contact Us پیجز استعمال کر سکتے ہیں یا +92 304 7973761 پر رابطہ کر سکتے ہیں۔';
                }
                if (isRoman) {
                    return 'Times Academy Sariab Road, Mill, Quetta mein hai. Mazeed maloomat ke liye Home, About Us, Courses, Admissions, Gallery aur Contact Us pages dekhein ya +92 304 7973761 par rabta karein.';
                }
                return 'Times Academy is located on Sariab Road, Mill, Quetta. You can explore Home, About Us, Courses, Admissions, Gallery, and Contact Us pages, or reach out via +92 304 7973761.';
            }

            function handleQuery(text) {
                const clean = text.trim();
                if (!clean) return;
                appendMsg(clean, 'user');
                const reply = buildReply(clean);
                appendMsg(reply, 'bot');
                speakIfEnabled(reply);
            }

            formEl.addEventListener('submit', function (e) {
                e.preventDefault();
                const val = inputEl.value.trim();
                if (!val) return;
                inputEl.value = '';
                handleQuery(val);
            });

            quickBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const qText = btn.getAttribute('data-q') || '';
                    if (qText) {
                        handleQuery(qText);
                    }
                });
            });

            const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (SpeechRec && micBtn) {
                const rec = new SpeechRec();
                rec.interimResults = false;
                rec.maxAlternatives = 1;

                micBtn.addEventListener('click', function () {
                    try {
                        rec.lang = /[\u0600-\u06FF]/.test(inputEl.value) ? 'ur-PK' : 'en-US';
                        micBtn.classList.add('is-listening');
                        rec.start();
                    } catch (err) {
                        micBtn.classList.remove('is-listening');
                    }
                });

                rec.addEventListener('result', function (event) {
                    const transcript = event.results && event.results[0] && event.results[0][0]
                        ? event.results[0][0].transcript
                        : '';
                    if (transcript) {
                        inputEl.value = transcript;
                        handleQuery(transcript);
                        inputEl.value = '';
                    }
                });

                rec.addEventListener('end', function () {
                    micBtn.classList.remove('is-listening');
                });

                rec.addEventListener('error', function () {
                    micBtn.classList.remove('is-listening');
                });
            } else if (micBtn) {
                micBtn.style.display = 'none';
            }
        });
    </script>
</body>
</html>