<?php




// ========================================================================
// WHAT THIS FILE IS (about.php):
// Yeh Times Academy ka About Us page hai. Is mein academy ki tareekh,
// faculty ke kirdar, aur mukhtalif academic/skill courses ki tafseel
// mojood hai, saath mein smooth navigation aur security headers ke.
// ========================================================================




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
    <title>About Us — Times Academy</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-deep: #030712;
            --bg-card: rgba(13, 27, 48, 0.90);
            --border-glass: rgba(245, 158, 11, 0.25);
            --gold-primary: #f59e0b;
            --gold-light: #fcd34d;
            --accent-blue: #38bdf8;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            line-height: 1.7;
        }

        /* Fluid Background Container */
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

        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1) rotate(0deg); }
            50% { transform: translateY(35px) translateX(25px) scale(1.08) rotate(5deg); }
            100% { transform: translateY(-25px) translateX(-30px) scale(0.95) rotate(-5deg); }
        }

        /* Navigation Bar (Single-Row Responsive Across All Devices) */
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
            border: 2px solid var(--gold-primary);
            overflow: hidden;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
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
            white-space: nowrap;
            flex-shrink: 0;
            transition: color 0.12s ease;
        }

        .nav-tab-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2.5px;
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            transition: width 0.14s ease-out;
        }

        .nav-tab-item:hover, .nav-tab-item.active {
            color: var(--gold-primary) !important;
        }

        .nav-tab-item:hover::after, .nav-tab-item.active::after {
            width: 100%;
        }

        .about-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 80px 24px;
        }

        .section-tag {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            color: var(--gold-primary);
            margin-bottom: 12px;
            display: block;
            font-weight: 700;
        }

        .editorial-heading {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 3.5vw, 3.5rem);
            font-weight: 600;
            line-height: 1.2;
            color: var(--text-main);
            margin-bottom: 24px;
        }

        .editorial-heading span {
            color: var(--gold-primary);
            font-style: italic;
        }

        /* Hero Intro */
        .about-hero {
            text-align: center;
            max-width: 900px;
            margin: 0 auto 80px auto;
            padding: 60px 30px;
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            border-radius: 24px;
            backdrop-filter: blur(12px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }

        .about-hero-logo {
            width: 90px;
            height: 90px;
            margin: 0 auto 24px auto;
            object-fit: contain;
            filter: drop-shadow(0 0 15px rgba(245, 158, 11, 0.3));
        }

        .section-divider {
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold-primary), transparent);
            margin: 70px 0;
            opacity: 0.3;
        }

        /* Story Grid */
        .story-section {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 50px;
            align-items: center;
            margin-bottom: 80px;
        }

        .story-content p {
            color: var(--text-muted);
            margin-bottom: 20px;
            font-size: 1.05rem;
        }

        .story-card {
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            padding: 40px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }

        .story-points {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .story-point {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            font-size: 0.95rem;
            color: var(--text-main);
        }

        .story-point i {
            color: var(--gold-primary);
            margin-top: 5px;
        }

        /* Education & Courses Grid */
        .education-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 40px;
        }

        .edu-card {
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            border-radius: 20px;
            padding: 35px;
            transition: transform 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .edu-card:hover {
            transform: translateY(-6px);
            border-color: var(--gold-primary);
        }

        .edu-icon {
            width: 50px;
            height: 50px;
            background: rgba(245, 158, 11, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold-primary);
            font-size: 1.2rem;
            margin-bottom: 20px;
        }

        .edu-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            margin-bottom: 12px;
        }

        .edu-card p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        @media(max-width: 1024px) {
            .story-section { grid-template-columns: 1fr; }
            .education-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media(max-width: 900px) {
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
        }

        @media(max-width: 768px) {
            .education-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>




    <!-- ====================================================================
         1. FLUID FLOW BACKGROUND
         Yeh code page ke peeche smooth water-flow background effect chalata hai.
         ==================================================================== -->
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>




    <!-- ====================================================================
         2. NAVIGATION HEADER BAR
         Single-row responsive tabs jo har device par smooth aur direct kaam
         karte hain.
         ==================================================================== -->
    <header class="academy-navbar">
        <div class="nav-brand-group">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Times Academy Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.4rem; font-weight: 800;">Times Academy</h2>
                <span style="color: var(--gold-primary); font-size: 0.75rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Sariab Road, Quetta</span>
            </div>
        </div>
        <nav class="nav-tabs-row" aria-label="Main Navigation">
            <a href="index.php" class="nav-tab-item">Home</a>
            <a href="about.php" class="nav-tab-item active">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item" style="display: none;">Faculty</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>
        </nav>
    </header>




    <!-- ====================================================================
         3. ABOUT US MAIN CONTENT (HERO, STORY & COURSES)
         ==================================================================== -->
    <div class="about-container">

        <!-- HERO SECTION -->
        <section class="about-hero">
            <img src="assets/images/logo.png" alt="Times Academy Logo" class="about-hero-logo" onerror="this.src='https://via.placeholder.com/90?text=TA'">
            <span class="section-tag">The Legacy of Excellence</span>
            <h1 class="editorial-heading">About <span>Times Academy</span></h1>
            <p style="font-size: 1.15rem; color: var(--text-muted); max-width: 750px; margin: 0 auto; line-height: 1.8;">
                Nestled along Sariab Road in Quetta, Times Academy stands as a legendary symbol of academic brilliance, resilience, and all-rounded educational growth. As the oldest and most trusted educational pillar in the region, it continues to inspire generations of eager minds.
            </p>
        </section>

        <!-- THE STORY & TEACHERS' CONTRIBUTION -->
        <section class="story-section">
            <div class="story-content">
                <span class="section-tag">Our Journey &amp; Roots</span>
                <h2 class="editorial-heading">From a Linguistic Pioneer to an <span>All-Rounded Hub</span></h2>
                <p>
                    Every great institution begins with a vision and an unwavering commitment to transforming lives through education. Years ago, Times Academy started with a very focused mission: it was primarily recognized as the pioneering English language institute in the region. At a time when learning English and mastering communication posed significant barriers for local students, this foundation stepped forward to bridge the gap.
                </p>
                <p>
                    Behind this monumental success lies the relentless contribution of its exceptional faculty and senior teachers. It is not merely a place of classrooms and books; it is a sanctuary nurtured by passionate educators who have consistently poured their hearts into guiding students, offering not just academic knowledge, but building unshakeable confidence, discipline, and a true love for learning.
                </p>
            </div>
            <div class="story-card">
                <h3 style="font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 20px; color: var(--gold-light);">Why We Are The Top Choice</h3>
                <div class="story-points">
                    <div class="story-point">
                        <i class="fa-solid fa-check-circle"></i>
                        <span><strong>Oldest &amp; Most Trusted:</strong> The pioneering and most recommended academy on Sariab Road, Quetta.</span>
                    </div>
                    <div class="story-point">
                        <i class="fa-solid fa-check-circle"></i>
                        <span><strong>Exceptional Faculty:</strong> Guided by dedicated mentors committed to student success.</span>
                    </div>
                    <div class="story-point">
                        <i class="fa-solid fa-check-circle"></i>
                        <span><strong>History of Toppers:</strong> Countless students have topped prestigious exams and board results under our guidance.</span>
                    </div>
                    <div class="story-point">
                        <i class="fa-solid fa-check-circle"></i>
                        <span><strong>Overwhelming Student Rush:</strong> A vibrant hub witnessing high demand due to unmatched educational quality.</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="section-divider"></div>

        <!-- A TO Z COURSES & PROGRAMS -->
        <section style="margin-bottom: 60px;">
            <div style="text-align: center; max-width: 750px; margin: 0 auto 50px auto;">
                <span class="section-tag">Comprehensive Programs</span>
                <h2 class="editorial-heading">Education &amp; Courses We <span>Provide</span></h2>
                <p style="color: var(--text-muted); font-size: 1.05rem;">
                    Times Academy offers an extensive range of programs designed for every stage of a student's journey, from complete beginners up to advanced levels (Level 1 to 6) and modern technological mastery.
                </p>
            </div>

            <div class="education-grid">
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-language"></i></div>
                    <h3>English Language &amp; Spoken</h3>
                    <p>Building foundational communication, fluency, and linguistic confidence from scratch to advanced mastery.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-pen-nib"></i></div>
                    <h3>Essay &amp; Content Writing</h3>
                    <p>Professional training in structured essay writing, creative expression, and digital content creation.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-laptop-code"></i></div>
                    <h3>Web Development</h3>
                    <p>Comprehensive frontend and backend coding foundations, user interface design, and practical web projects.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-brain"></i></div>
                    <h3>Artificial Intelligence (AI)</h3>
                    <p>Exploring modern technological frameworks, smart prompting, and AI-driven workflow optimization.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-chart-line"></i></div>
                    <h3>AI Trading &amp; Commerce</h3>
                    <p>Introducing contemporary digital business models, e-commerce strategies, and financial-market trading fundamentals.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-video"></i></div>
                    <h3>YouTube Monetization</h3>
                    <p>Expert guidance on digital content creation, channel growth strategies, and effective monetization policies.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-book-open"></i></div>
                    <h3>Tuitions (Physics, Math, Chem)</h3>
                    <p>Rigorous academic tutoring covering Physics, Chemistry, Mathematics, and all school/college subjects.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-layer-group"></i></div>
                    <h3>Beginner to Advanced Levels</h3>
                    <p>Structured learning paths from Level 1 through Level 6 ensuring continuous growth and skill enhancement.</p>
                </div>
                <div class="edu-card">
                    <div class="edu-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <h3>A to Z Academic Support</h3>
                    <p>Everything a student needs for absolute academic excellence, competitive exam preparation, and a bright future.</p>
                </div>
            </div>
        </section>

    </div>




    <!-- ====================================================================
         4. FOOTER SECTION
         ==================================================================== -->
    <footer style="background: rgba(3, 7, 18, 0.95); border-top: 1px solid rgba(245, 158, 11, 0.2); padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px; margin-top: 50px;">
        <p>&copy; 2026 Times Academy Quetta. All rights reserved. | Designed &amp; Developed by Siraj Ahmed Gajani</p>
    </footer>




    <!-- ====================================================================
         5. INSTANT TAB PREFETCH SCRIPT
         Yeh script hover ya touch par aglay tab ko pehle se ready rakhta hai
         taake tab switching bilkul fast aur smooth ho.
         ==================================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const prefetched = new Set();
            document.querySelectorAll('.nav-tabs-row .nav-tab-item').forEach(function (link) {
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href === 'about.php') return;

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
        });
    </script>
</body>
</html>
