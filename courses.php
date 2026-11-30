<?php
/**
 * Times Academy - Courses & Learning Programs Tab
 * Professional, dynamic liquid design with interactive category filtering,
 * centralized course catalog data, and secure query-string routing to admissions.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

// Fetch dynamic courses added from admin panel (existing functionality preserved)
$db_courses = [];
try {
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY id DESC");
    $db_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Group database courses by category for seamless rendering in respective sections
$grouped_db_courses = [];
foreach ($db_courses as $c) {
    $catKey = strtolower(trim((string)($c['category'] ?? '')));
    if ($catKey !== '') {
        $grouped_db_courses[$catKey][] = $c;
    }
}

// Centralized Course & Tuition Fee Catalog (Exact Fee Structure)
$courses_catalog = [
    'english' => [
        'title' => 'English Language Courses',
        'tag' => '01 — English Language',
        'subtitle' => 'Structured English levels with optional course books at Rs. 200 per level.',
        'book_note' => 'Optional Book Charge: Rs. 200 per level (Books are optional; both Without Book and With Book fees are shown below).',
        'items' => [
            'beginner' => [
                'no' => '01',
                'name' => 'Beginner',
                'desc' => 'Foundational English speaking, reading, and basic grammar stage.',
                'fee_without_book' => 'Rs. 1,500',
                'fee_with_book' => 'Rs. 1,700',
                'fee' => 'Without Book: Rs. 1,500 | With Book: Rs. 1,700 (Book: +Rs. 200)'
            ],
            'level-one' => [
                'no' => '02',
                'name' => 'Level 1',
                'desc' => 'Building everyday vocabulary, sentence formation, and listening comprehension.',
                'fee_without_book' => 'Rs. 1,700',
                'fee_with_book' => 'Rs. 1,900',
                'fee' => 'Without Book: Rs. 1,700 | With Book: Rs. 1,900 (Book: +Rs. 200)'
            ],
            'level-two' => [
                'no' => '03',
                'name' => 'Level 2',
                'desc' => 'Practical communication, structured grammar, and daily conversational confidence.',
                'fee_without_book' => 'Rs. 1,800',
                'fee_with_book' => 'Rs. 2,000',
                'fee' => 'Without Book: Rs. 1,800 | With Book: Rs. 2,000 (Book: +Rs. 200)'
            ],
            'level-three' => [
                'no' => '04',
                'name' => 'Level 3',
                'desc' => 'Developing speaking fluency, paragraph writing, and grammar accuracy.',
                'fee_without_book' => 'Rs. 2,000',
                'fee_with_book' => 'Rs. 2,200',
                'fee' => 'Without Book: Rs. 2,000 | With Book: Rs. 2,200 (Book: +Rs. 200)'
            ],
            'level-four' => [
                'no' => '05',
                'name' => 'Level 4',
                'desc' => 'Intermediate mastery focusing on accuracy, comprehension, and active expression.',
                'fee_without_book' => 'Rs. 2,500',
                'fee_with_book' => 'Rs. 2,700',
                'fee' => 'Without Book: Rs. 2,500 | With Book: Rs. 2,700 (Book: +Rs. 200)'
            ],
            'level-five' => [
                'no' => '06',
                'name' => 'Level 5',
                'desc' => 'Upper-intermediate communication, structured writing, and confident public speaking.',
                'fee_without_book' => 'Rs. 3,000',
                'fee_with_book' => 'Rs. 3,200',
                'fee' => 'Without Book: Rs. 3,000 | With Book: Rs. 3,200 (Book: +Rs. 200)'
            ],
            'advanced' => [
                'no' => '07',
                'name' => 'Advanced',
                'desc' => 'Refined fluency, analytical expression, and high-level English proficiency.',
                'fee_without_book' => 'Rs. 4,000',
                'fee_with_book' => 'Rs. 4,200',
                'fee' => 'Without Book: Rs. 4,000 | With Book: Rs. 4,200 (Book: +Rs. 200)'
            ]
        ]
    ],
    'computer' => [
        'title' => 'Computer Courses',
        'tag' => '02 — Computer Education',
        'subtitle' => 'Practical computer and IT courses with monthly tuition fees.',
        'items' => [
            'cit' => [
                'no' => '01',
                'name' => 'CIT',
                'full_name' => 'Certificate in Information Technology',
                'desc' => 'Essential computer fundamentals, operating systems, and office productivity skills.',
                'icon' => 'fa-desktop',
                'fee' => 'Rs. 1,000 / month'
            ],
            'dit' => [
                'no' => '02',
                'name' => 'DIT',
                'full_name' => 'Diploma in Information Technology',
                'desc' => 'Comprehensive IT applications, software tools, and core computing concepts.',
                'icon' => 'fa-laptop-code',
                'fee' => 'Rs. 1,000 / month'
            ],
            'adit-idit' => [
                'no' => '03',
                'name' => 'ADIT / IDIT',
                'full_name' => 'Advanced / Integrated Diploma in Information Technology',
                'desc' => 'Expanded technical modules, practical workflows, and structured IT training.',
                'icon' => 'fa-microchip',
                'fee' => 'Rs. 1,500 / month'
            ],
            'typing-course' => [
                'no' => '04',
                'name' => 'Typing Course',
                'full_name' => 'Typing & Speed Accuracy Course',
                'desc' => 'Structured keyboard mastery focused on typing speed, accuracy, and consistency.',
                'icon' => 'fa-keyboard',
                'fee' => 'Rs. 1,000 / month'
            ]
        ]
    ],
    'digital' => [
        'title' => 'Professional and Modern Skills Courses',
        'tag' => '03 — Modern & Digital Skills',
        'subtitle' => 'All courses in this category have a monthly fee of Rs. 2,000.',
        'items' => [
            'youtube-monetization' => [
                'no' => '01',
                'name' => 'YouTube Monetization',
                'desc' => 'Channel setup, content strategy, audience retention, and monetization guidelines.',
                'icon' => 'fa-video',
                'fee' => 'Rs. 2,000 / month'
            ],
            'artificial-intelligence' => [
                'no' => '02',
                'name' => 'Artificial Intelligence (AI)',
                'desc' => 'Practical AI workflows, prompt engineering, and modern productivity tools.',
                'icon' => 'fa-brain',
                'fee' => 'Rs. 2,000 / month'
            ],
            'web-development' => [
                'no' => '03',
                'name' => 'Web Development',
                'desc' => 'Hands-on website design and development fundamentals for modern web projects.',
                'icon' => 'fa-code',
                'fee' => 'Rs. 2,000 / month'
            ],
            'trading' => [
                'no' => '04',
                'name' => 'Trading',
                'desc' => 'Market structure, chart reading basics, risk awareness, and trading discipline.',
                'icon' => 'fa-chart-line',
                'fee' => 'Rs. 2,000 / month'
            ],
            'e-commerce' => [
                'no' => '05',
                'name' => 'E-Commerce',
                'desc' => 'Online store setup, product research, sourcing basics, and digital selling.',
                'icon' => 'fa-cart-shopping',
                'fee' => 'Rs. 2,000 / month'
            ],
            'cinematic-video-production' => [
                'no' => '06',
                'name' => 'Cinematic Camera Shooting & Video Production Master Class',
                'desc' => 'Framing, lighting, camera movement, shooting techniques, and video production.',
                'icon' => 'fa-film',
                'fee' => 'Rs. 2,000 / month'
            ]
        ]
    ],
    'tuition' => [
        'title' => 'Tuition Classes (Class 1 to 8)',
        'tag' => '04 — School Tuition (1–8)',
        'subtitle' => 'Clear monthly tuition fees — All Subjects for Class 1 to 3, and Per Subject for Classes 3 to 8.',
        'items' => [
            'class-1-to-3' => [
                'no' => '01',
                'name' => 'Class 1 to 3',
                'billing_type' => 'All Subjects',
                'desc' => 'Rs. 1,000 per month for all subjects combined.',
                'icon' => 'fa-book-reader',
                'fee' => 'Rs. 1,000 / month (All Subjects)'
            ],
            'class-3-to-5' => [
                'no' => '02',
                'name' => 'Class 3 to 5',
                'billing_type' => 'Per Subject',
                'desc' => 'Rs. 600 per subject per month.',
                'icon' => 'fa-pencil-alt',
                'fee' => 'Rs. 600 / month (Per Subject)'
            ],
            'class-5-to-8' => [
                'no' => '03',
                'name' => 'Class 5 to 8',
                'billing_type' => 'Per Subject',
                'desc' => 'Rs. 800 per subject per month.',
                'icon' => 'fa-user-graduate',
                'fee' => 'Rs. 800 / month (Per Subject)'
            ]
        ]
    ],
    'academic' => [
        'title' => 'Secondary & Higher Secondary Classes (Class 9 to 12)',
        'tag' => '05 — Class 9 to 12 (Matric & FSc)',
        'subtitle' => 'Monthly Fee: Rs. 1,000 per subject per month for Class 9, Class 10, Class 11 (FSc), and Class 12 (FSc).',
        'classes_list' => ['Class 9', 'Class 10', 'Class 11 (FSc)', 'Class 12 (FSc)'],
        'items' => [
            'biology' => [
                'no' => '01',
                'name' => 'Biology',
                'classes' => 'Class 9, Class 10, Class 11 (FSc), Class 12 (FSc)',
                'desc' => 'Concept clarity, diagrams, and exam preparation — Rs. 1,000 per subject per month.',
                'icon' => 'fa-dna',
                'fee' => 'Rs. 1,000 / subject / month'
            ],
            'physics' => [
                'no' => '02',
                'name' => 'Physics',
                'classes' => 'Class 9, Class 10, Class 11 (FSc), Class 12 (FSc)',
                'desc' => 'Core laws, numericals, and board exam practice — Rs. 1,000 per subject per month.',
                'icon' => 'fa-atom',
                'fee' => 'Rs. 1,000 / subject / month'
            ],
            'mathematics' => [
                'no' => '03',
                'name' => 'Mathematics',
                'classes' => 'Class 9, Class 10, Class 11 (FSc), Class 12 (FSc)',
                'desc' => 'Step-by-step problem solving and exam drills — Rs. 1,000 per subject per month.',
                'icon' => 'fa-square-root-variable',
                'fee' => 'Rs. 1,000 / subject / month'
            ],
            'chemistry' => [
                'no' => '04',
                'name' => 'Chemistry',
                'classes' => 'Class 9, Class 10, Class 11 (FSc), Class 12 (FSc)',
                'desc' => 'Equations, concepts, and structured revision — Rs. 1,000 per subject per month.',
                'icon' => 'fa-flask',
                'fee' => 'Rs. 1,000 / subject / month'
            ]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses & Programs — Times Academy</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-deep: #030712;
            --bg-card: rgba(13, 27, 48, 0.88);
            --border-glass: rgba(245, 158, 11, 0.25);
            --gold-primary: #f59e0b;
            --gold-light: #fcd34d;
            --accent-blue: #38bdf8;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --transition-smooth: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            line-height: 1.7;
        }

        /* Fluid Background Container with Water-like Motion */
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
            opacity: 0.35;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            animation: waterFlowWave 20s infinite alternate ease-in-out;
        }

        .shape-1 { width: 700px; height: 700px; background: #0284c7; top: -200px; left: -150px; }
        .shape-2 { width: 650px; height: 650px; background: #0d9488; bottom: -200px; right: -150px; animation-delay: -5s; }

        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1) rotate(0deg); }
            50% { transform: translateY(35px) translateX(25px) scale(1.08) rotate(5deg); }
            100% { transform: translateY(-25px) translateX(-30px) scale(0.95) rotate(-5deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .liquid-shape { animation: none; }
        }

        /* Navigation Bar Integration */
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
            transition: color 0.2s ease;
        }

        .nav-tab-item:hover, .nav-tab-item.active {
            color: var(--gold-primary) !important;
        }

        .courses-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 24px;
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
            margin-bottom: 20px;
        }

        .editorial-heading span {
            color: var(--gold-primary);
            font-style: italic;
        }

        /* Hero Section */
        .courses-hero {
            text-align: center;
            max-width: 850px;
            margin: 0 auto 60px auto;
            padding: 50px 20px;
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            border-radius: 24px;
            backdrop-filter: blur(12px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }

        .courses-hero p {
            font-size: 1.15rem;
            color: var(--text-muted);
            max-width: 650px;
            margin: 0 auto 25px auto;
        }

        .scroll-indicator {
            font-size: 0.85rem;
            color: var(--gold-primary);
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 700;
            display: inline-block;
            animation: bounceIndicator 2s infinite;
        }

        @keyframes bounceIndicator {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-6px); }
            60% { transform: translateY(-3px); }
        }

        /* Category Selector Bar */
        .category-filter-bar {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 60px;
            position: sticky;
            top: 90px;
            z-index: 900;
            background: rgba(3, 7, 18, 0.85);
            backdrop-filter: blur(15px);
            padding: 15px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .filter-btn {
            background: rgba(13, 27, 48, 0.8);
            border: 1px solid var(--border-glass);
            color: var(--text-muted);
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-smooth);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.9rem;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--gold-primary);
            color: #030712;
            border-color: var(--gold-primary);
            box-shadow: 0 5px 20px rgba(245, 158, 11, 0.4);
            transform: translateY(-2px);
        }

        /* Course Section Styling */
        .course-category-section {
            margin-bottom: 90px;
            transition: var(--transition-smooth);
        }

        .category-header {
            margin-bottom: 28px;
            border-left: 3px solid var(--gold-primary);
            padding-left: 15px;
        }

        .fee-rule-banner {
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.35);
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 24px;
            font-size: 0.92rem;
            color: var(--gold-light);
        }

        .fee-table-wrap {
            width: 100%;
            overflow-x: auto;
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            border-radius: 16px;
            margin-bottom: 28px;
        }

        .fee-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }

        .fee-table th, .fee-table td {
            padding: 13px 16px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
        }

        .fee-table th {
            background: rgba(6, 14, 28, 0.95);
            color: var(--gold-primary);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .fee-table tr:last-child td {
            border-bottom: none;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
        }

        /* Course Card Style */
        .course-card {
            background: var(--bg-card);
            border: 1px solid var(--border-glass);
            border-radius: 18px;
            padding: 30px;
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            cursor: pointer;
        }

        .course-card:hover {
            transform: translateY(-8px) scale(1.01);
            border-color: var(--gold-primary);
            box-shadow: 0 15px 35px rgba(245, 158, 11, 0.2);
        }

        .course-icon-wrap {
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
            transition: transform 0.3s ease;
        }

        .course-card:hover .course-icon-wrap {
            transform: scale(1.1);
        }

        .course-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.35rem;
            margin-bottom: 10px;
            color: var(--text-main);
        }

        .course-card p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 20px;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 15px;
            font-size: 0.85rem;
            color: var(--accent-blue);
            font-weight: 600;
            gap: 10px;
        }

        .class-chips-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 22px;
        }

        .class-chip {
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: var(--accent-blue);
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        /* Modal Overlay */
        .course-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(3, 7, 18, 0.8);
            backdrop-filter: blur(10px);
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .course-modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .course-modal {
            background: #0b1626;
            border: 1px solid var(--gold-primary);
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            padding: 35px;
            position: relative;
            box-shadow: 0 25px 50px rgba(0,0,0,0.8);
            transform: scale(0.95);
            transition: transform 0.3s ease;
        }

        .course-modal-overlay.active .course-modal {
            transform: scale(1);
        }

        .modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .modal-close:hover { color: var(--gold-primary); }

        /* Action Buttons */
        .cta-btn {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: #030712;
            padding: 12px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 800;
            display: inline-block;
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4);
            transition: var(--transition-smooth);
            text-align: center;
            border: none;
            cursor: pointer;
        }

        .cta-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(245, 158, 11, 0.6);
        }

        /* Admission CTA Box */
        .admission-cta {
            text-align: center;
            background: linear-gradient(135deg, rgba(13, 27, 48, 0.95), rgba(10, 25, 47, 0.95));
            border: 1px solid var(--gold-primary);
            border-radius: 24px;
            padding: 50px 30px;
            margin-top: 90px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.6);
        }

        @media(max-width: 768px) {
            .academy-navbar { padding: 15px 20px; }
        }
    </style>
</head>
<body>

    <!-- Water-like Fluid Background Container -->
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <!-- Navigation Bar -->
    <header class="academy-navbar">
        <div style="display: flex; align-items: center; gap: 15px;">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Times Academy Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.4rem; font-weight: 800;">Times Academy</h2>
                <span style="color: var(--gold-primary); font-size: 0.75rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Excellence & Heritage</span>
            </div>
        </div>
        <nav style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="index.php" class="nav-tab-item">Home</a>
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item active">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item" style="display: none;">Faculty</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>
        </nav>
    </header>

    <div class="courses-container">

        <!-- Page Hero -->
        <section class="courses-hero">
            <span class="section-tag">Times Academy</span>
            <h1 class="editorial-heading">Courses & <span>Tuition Fee Structure</span></h1>
            <p>"Build your knowledge. Develop practical skills. Prepare for what comes next."</p>
            <span class="scroll-indicator">Explore Courses & Fees ↓</span>
        </section>

        <!-- Category Selector Bar -->
        <div class="category-filter-bar">
            <button class="filter-btn active" onclick="filterCourses('all', this)">All Courses</button>
            <button class="filter-btn" onclick="filterCourses('english', this)">English Language</button>
            <button class="filter-btn" onclick="filterCourses('computer', this)">Computer Courses</button>
            <button class="filter-btn" onclick="filterCourses('digital', this)">Skills & Tech</button>
            <button class="filter-btn" onclick="filterCourses('tuition', this)">Tuition (Class 1–8)</button>
            <button class="filter-btn" onclick="filterCourses('academic', this)">Class 9–12 (FSc)</button>
        </div>

        <!-- 01 / ENGLISH LANGUAGE COURSES -->
        <section class="course-category-section" data-category="english">
            <div class="category-header">
                <span class="section-tag"><?php echo htmlspecialchars($courses_catalog['english']['tag']); ?></span>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem;"><?php echo htmlspecialchars($courses_catalog['english']['title']); ?></h2>
                <p style="color: var(--text-muted);"><?php echo htmlspecialchars($courses_catalog['english']['subtitle']); ?></p>
            </div>

            <div class="fee-rule-banner">
                <strong>Book Policy:</strong> <?php echo htmlspecialchars($courses_catalog['english']['book_note']); ?>
            </div>

            <div class="fee-table-wrap">
                <table class="fee-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Level</th>
                            <th>Fee Without Book</th>
                            <th>Fee With Book (+Rs. 200)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses_catalog['english']['items'] as $prog_id => $prog): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($prog['no']); ?></strong></td>
                                <td><strong><?php echo htmlspecialchars($prog['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($prog['fee_without_book']); ?></td>
                                <td style="color: var(--gold-light); font-weight: 700;"><?php echo htmlspecialchars($prog['fee_with_book']); ?></td>
                                <td>
                                    <button type="button" class="filter-btn" style="padding: 6px 14px; font-size: 0.82rem;"
                                        onclick="openModal('<?php echo htmlspecialchars($prog['name'], ENT_QUOTES); ?>', 'English Language Courses', '<?php echo htmlspecialchars($prog['desc'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($prog['fee'], ENT_QUOTES); ?>', 'english', '<?php echo $prog_id; ?>')">
                                        Details
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($grouped_db_courses['english'])): ?>
                <div class="courses-grid">
                    <?php foreach ($grouped_db_courses['english'] as $db_c): ?>
                        <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($db_c['course_name'], ENT_QUOTES); ?>', 'English Language Courses', '<?php echo htmlspecialchars($db_c['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($db_c['fees'], ENT_QUOTES); ?>', 'english', 'db_<?php echo $db_c['id']; ?>')">
                            <div>
                                <div class="course-icon-wrap"><i class="fa-solid fa-language"></i></div>
                                <h3><?php echo htmlspecialchars($db_c['course_name']); ?> <span style="font-size: 0.75rem; background: rgba(245,158,11,0.2); color: #f59e0b; padding: 2px 6px; border-radius: 4px;">New</span></h3>
                                <p><?php echo htmlspecialchars($db_c['description']); ?></p>
                            </div>
                            <div class="course-meta">
                                <span><?php echo htmlspecialchars($db_c['fees']); ?></span>
                                <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 02 / COMPUTER COURSES -->
        <section class="course-category-section" data-category="computer">
            <div class="category-header">
                <span class="section-tag"><?php echo htmlspecialchars($courses_catalog['computer']['tag']); ?></span>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem;"><?php echo htmlspecialchars($courses_catalog['computer']['title']); ?></h2>
                <p style="color: var(--text-muted);"><?php echo htmlspecialchars($courses_catalog['computer']['subtitle']); ?></p>
            </div>

            <div class="courses-grid">
                <?php foreach ($courses_catalog['computer']['items'] as $prog_id => $prog): ?>
                    <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($prog['name'], ENT_QUOTES); ?>', 'Computer Courses', '<?php echo htmlspecialchars($prog['desc'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($prog['fee'], ENT_QUOTES); ?>', 'computer', '<?php echo $prog_id; ?>')">
                        <div>
                            <div class="course-icon-wrap"><i class="fa-solid <?php echo htmlspecialchars($prog['icon']); ?>"></i></div>
                            <h3><?php echo htmlspecialchars($prog['no'] . '. ' . $prog['name']); ?></h3>
                            <?php if (!empty($prog['full_name'])): ?>
                                <p style="color: var(--gold-light); font-size: 0.85rem; font-weight: 600; margin-bottom: 8px;"><?php echo htmlspecialchars($prog['full_name']); ?></p>
                            <?php endif; ?>
                            <p><?php echo htmlspecialchars($prog['desc']); ?></p>
                        </div>
                        <div class="course-meta">
                            <span><?php echo htmlspecialchars($prog['fee']); ?></span>
                            <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($grouped_db_courses['computer'])): ?>
                    <?php foreach ($grouped_db_courses['computer'] as $db_c): ?>
                        <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($db_c['course_name'], ENT_QUOTES); ?>', 'Computer Courses', '<?php echo htmlspecialchars($db_c['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($db_c['fees'], ENT_QUOTES); ?>', 'computer', 'db_<?php echo $db_c['id']; ?>')">
                            <div>
                                <div class="course-icon-wrap"><i class="fa-solid fa-laptop-code"></i></div>
                                <h3><?php echo htmlspecialchars($db_c['course_name']); ?> <span style="font-size: 0.75rem; background: rgba(245,158,11,0.2); color: #f59e0b; padding: 2px 6px; border-radius: 4px;">New</span></h3>
                                <p><?php echo htmlspecialchars($db_c['description']); ?></p>
                            </div>
                            <div class="course-meta">
                                <span><?php echo htmlspecialchars($db_c['fees']); ?></span>
                                <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- 03 / PROFESSIONAL AND MODERN SKILLS COURSES -->
        <section class="course-category-section" data-category="digital">
            <div class="category-header">
                <span class="section-tag"><?php echo htmlspecialchars($courses_catalog['digital']['tag']); ?></span>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem;"><?php echo htmlspecialchars($courses_catalog['digital']['title']); ?></h2>
                <p style="color: var(--text-muted);"><?php echo htmlspecialchars($courses_catalog['digital']['subtitle']); ?></p>
            </div>

            <div class="courses-grid">
                <?php foreach ($courses_catalog['digital']['items'] as $prog_id => $prog): ?>
                    <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($prog['name'], ENT_QUOTES); ?>', 'Professional and Modern Skills Courses', '<?php echo htmlspecialchars($prog['desc'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($prog['fee'], ENT_QUOTES); ?>', 'digital', '<?php echo $prog_id; ?>')">
                        <div>
                            <div class="course-icon-wrap"><i class="fa-solid <?php echo htmlspecialchars($prog['icon']); ?>"></i></div>
                            <h3><?php echo htmlspecialchars($prog['no'] . '. ' . $prog['name']); ?></h3>
                            <p><?php echo htmlspecialchars($prog['desc']); ?></p>
                        </div>
                        <div class="course-meta">
                            <span><?php echo htmlspecialchars($prog['fee']); ?></span>
                            <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($grouped_db_courses['digital'])): ?>
                    <?php foreach ($grouped_db_courses['digital'] as $db_c): ?>
                        <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($db_c['course_name'], ENT_QUOTES); ?>', 'Professional and Modern Skills Courses', '<?php echo htmlspecialchars($db_c['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($db_c['fees'], ENT_QUOTES); ?>', 'digital', 'db_<?php echo $db_c['id']; ?>')">
                            <div>
                                <div class="course-icon-wrap"><i class="fa-solid fa-microchip"></i></div>
                                <h3><?php echo htmlspecialchars($db_c['course_name']); ?> <span style="font-size: 0.75rem; background: rgba(245,158,11,0.2); color: #f59e0b; padding: 2px 6px; border-radius: 4px;">New</span></h3>
                                <p><?php echo htmlspecialchars($db_c['description']); ?></p>
                            </div>
                            <div class="course-meta">
                                <span><?php echo htmlspecialchars($db_c['fees']); ?></span>
                                <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- 04 / TUITION CLASSES (CLASS 1 TO 8) -->
        <section class="course-category-section" data-category="tuition">
            <div class="category-header">
                <span class="section-tag"><?php echo htmlspecialchars($courses_catalog['tuition']['tag']); ?></span>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem;"><?php echo htmlspecialchars($courses_catalog['tuition']['title']); ?></h2>
                <p style="color: var(--text-muted);"><?php echo htmlspecialchars($courses_catalog['tuition']['subtitle']); ?></p>
            </div>

            <div class="fee-table-wrap">
                <table class="fee-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Class Range</th>
                            <th>Fee Basis</th>
                            <th>Monthly Fee</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses_catalog['tuition']['items'] as $prog_id => $prog): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($prog['no']); ?></strong></td>
                                <td><strong><?php echo htmlspecialchars($prog['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($prog['billing_type']); ?></td>
                                <td style="color: var(--gold-light); font-weight: 700;"><?php echo htmlspecialchars($prog['fee']); ?></td>
                                <td>
                                    <button type="button" class="filter-btn" style="padding: 6px 14px; font-size: 0.82rem;"
                                        onclick="openModal('<?php echo htmlspecialchars($prog['name'], ENT_QUOTES); ?>', 'Tuition Classes (Class 1 to 8)', '<?php echo htmlspecialchars($prog['desc'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($prog['fee'], ENT_QUOTES); ?>', 'tuition', '<?php echo $prog_id; ?>')">
                                        Details
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($grouped_db_courses['tuition'])): ?>
                <div class="courses-grid">
                    <?php foreach ($grouped_db_courses['tuition'] as $db_c): ?>
                        <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($db_c['course_name'], ENT_QUOTES); ?>', 'Tuition Classes (Class 1 to 8)', '<?php echo htmlspecialchars($db_c['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($db_c['fees'], ENT_QUOTES); ?>', 'tuition', 'db_<?php echo $db_c['id']; ?>')">
                            <div>
                                <div class="course-icon-wrap"><i class="fa-solid fa-user-graduate"></i></div>
                                <h3><?php echo htmlspecialchars($db_c['course_name']); ?> <span style="font-size: 0.75rem; background: rgba(245,158,11,0.2); color: #f59e0b; padding: 2px 6px; border-radius: 4px;">New</span></h3>
                                <p><?php echo htmlspecialchars($db_c['description']); ?></p>
                            </div>
                            <div class="course-meta">
                                <span><?php echo htmlspecialchars($db_c['fees']); ?></span>
                                <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 05 / SECONDARY AND HIGHER SECONDARY CLASSES (CLASS 9 TO 12) -->
        <section class="course-category-section" data-category="academic">
            <div class="category-header">
                <span class="section-tag"><?php echo htmlspecialchars($courses_catalog['academic']['tag']); ?></span>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem;"><?php echo htmlspecialchars($courses_catalog['academic']['title']); ?></h2>
                <p style="color: var(--text-muted);"><?php echo htmlspecialchars($courses_catalog['academic']['subtitle']); ?></p>
            </div>

            <div class="class-chips-row">
                <?php foreach ($courses_catalog['academic']['classes_list'] as $clsName): ?>
                    <span class="class-chip"><i class="fa-solid fa-graduation-cap"></i> <?php echo htmlspecialchars($clsName); ?></span>
                <?php endforeach; ?>
            </div>

            <div class="courses-grid">
                <?php foreach ($courses_catalog['academic']['items'] as $prog_id => $prog): ?>
                    <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($prog['name'], ENT_QUOTES); ?>', 'Class 9 to 12 (Matric & FSc)', '<?php echo htmlspecialchars($prog['desc'] . ' Available for: ' . $prog['classes'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($prog['fee'], ENT_QUOTES); ?>', 'academic', '<?php echo $prog_id; ?>')">
                        <div>
                            <div class="course-icon-wrap"><i class="fa-solid <?php echo htmlspecialchars($prog['icon']); ?>"></i></div>
                            <h3><?php echo htmlspecialchars($prog['no'] . '. ' . $prog['name']); ?></h3>
                            <p style="color: var(--gold-light); font-size: 0.84rem; font-weight: 600; margin-bottom: 8px;"><?php echo htmlspecialchars($prog['classes']); ?></p>
                            <p><?php echo htmlspecialchars($prog['desc']); ?></p>
                        </div>
                        <div class="course-meta">
                            <span><?php echo htmlspecialchars($prog['fee']); ?></span>
                            <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($grouped_db_courses['academic'])): ?>
                    <?php foreach ($grouped_db_courses['academic'] as $db_c): ?>
                        <div class="course-card" onclick="openModal('<?php echo htmlspecialchars($db_c['course_name'], ENT_QUOTES); ?>', 'Class 9 to 12 (Matric & FSc)', '<?php echo htmlspecialchars($db_c['description'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($db_c['fees'], ENT_QUOTES); ?>', 'academic', 'db_<?php echo $db_c['id']; ?>')">
                            <div>
                                <div class="course-icon-wrap"><i class="fa-solid fa-atom"></i></div>
                                <h3><?php echo htmlspecialchars($db_c['course_name']); ?> <span style="font-size: 0.75rem; background: rgba(245,158,11,0.2); color: #f59e0b; padding: 2px 6px; border-radius: 4px;">New</span></h3>
                                <p><?php echo htmlspecialchars($db_c['description']); ?></p>
                            </div>
                            <div class="course-meta">
                                <span><?php echo htmlspecialchars($db_c['fees']); ?></span>
                                <span>Explore <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Admission CTA -->
        <div class="admission-cta">
            <span class="section-tag">Ready to Start Learning?</span>
            <h2 style="font-family: 'Playfair Display', serif; font-size: 2.2rem; margin: 15px 0;">Explore the right program for your goals.</h2>
            <p style="color: var(--text-muted); max-width: 600px; margin: 0 auto;">Contact Times Academy or visit our campus in Quetta Sariab to begin your academic journey.</p>
            <a href="admissions.php" class="cta-btn" style="margin-top: 20px;">Start Admission Enquiry</a>
        </div>

    </div>

    <!-- Course Detail Modal -->
    <div class="course-modal-overlay" id="courseModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="course-modal">
            <button class="modal-close" onclick="closeModal()" aria-label="Close modal"><i class="fa-solid fa-xmark"></i></button>
            <span class="section-tag" id="modalCategory" style="margin-bottom: 5px;">Category</span>
            <h2 id="modalTitle" style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 15px; color: var(--gold-primary);">Course Title</h2>
            <p id="modalDesc" style="color: var(--text-muted); margin-bottom: 25px; line-height: 1.6;">Description goes here...</p>
            <div style="background: rgba(255,255,255,0.03); padding: 15px; border-radius: 10px; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.05);">
                <p style="font-size: 0.9rem; color: var(--text-main); margin-bottom: 5px;"><strong>Official Fee / Details:</strong></p>
                <p id="modalFee" style="font-size: 0.9rem; color: var(--gold-light);">Contact Academy for Details</p>
            </div>
            <a href="#" id="modalAdmissionBtn" class="cta-btn" style="display: block; text-align: center; margin-top: 0;">Start Admission</a>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: rgba(3, 7, 18, 0.95); border-top: 1px solid rgba(245, 158, 11, 0.2); padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px; margin-top: 50px;">
        <p>&copy; 2026 Times Academy Quetta. All rights reserved. Developed for Local XAMPP Environment.</p>
    </footer>

    <!-- Interactive Filtering & Modal Script with Query Routing -->
    <script>
        function filterCourses(category, btnEl) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            if (btnEl) {
                btnEl.classList.add('active');
            }

            document.querySelectorAll('.course-category-section').forEach(section => {
                if (category === 'all' || section.getAttribute('data-category') === category) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        }

        function openModal(title, category, desc, fee, catKey, progId) {
            document.getElementById('modalTitle').innerText = title;
            document.getElementById('modalCategory').innerText = category;
            document.getElementById('modalDesc').innerText = desc;
            document.getElementById('modalFee').innerText = fee;

            const admissionUrl = `admissions.php?category=${encodeURIComponent(catKey)}&program=${encodeURIComponent(progId)}`;
            document.getElementById('modalAdmissionBtn').setAttribute('href', admissionUrl);

            document.getElementById('courseModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('courseModal').classList.remove('active');
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        window.onclick = function(event) {
            const modal = document.getElementById('courseModal');
            if (event.target === modal) {
                closeModal();
            }
        };
    </script>
</body>
</html>