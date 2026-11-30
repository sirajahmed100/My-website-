<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

// Optional database gallery items if table exists
$db_gallery = [];
try {
    $stmt = $pdo->query("SELECT * FROM gallery ORDER BY id DESC");
    $db_gallery = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Randomized & Deduplicated Photo Gallery Catalog
$gallery_items = [
    [
        'title' => 'Plantation & Civic Drive',
        'role_tag' => 'Community & Social Builders',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/social times community club.02.jpg',
        'fallback' => 'assets/images/social times community club.01 .jpg',
        'pos' => 'center 15%',
        'desc' => 'Community members and youth planting trees and promoting environmental care.'
    ],
    [
        'title' => 'Keynote Address at Times Gathering',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/founder.01.jpg',
        'fallback' => 'assets/images/director.01.jpg',
        'pos' => 'center 12%',
        'desc' => 'Speaking with students and community members during an interactive session.'
    ],
    [
        'title' => 'Sir Khaleel Baloch',
        'role_tag' => 'Senior Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Senior Teacher Sir Khaleel Baloch.jpg',
        'fallback' => 'assets/images/teachers.02.jpeg',
        'pos' => 'center 5%',
        'desc' => 'Supporting classroom instruction and core subject mastery at Times Academy.'
    ],
    [
        'title' => 'Strategic Academic Session',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/director.01 (2).jpg',
        'fallback' => 'assets/images/director.03.jpg',
        'pos' => 'center 12%',
        'desc' => 'Focused discussion on institutional standards, student mentorship, and academic planning.'
    ],
    [
        'title' => 'Sir Siraj Ahmed',
        'role_tag' => 'English Teacher & Web Developer',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/WhatsApp Image 2026-11-28 at 10.00.10 AM.jpeg',
        'fallback' => 'assets/images/Youngest English Teacher Sir Siraj Ahmed .jpg',
        'pos' => 'center 10%',
        'desc' => 'Teaching English grammar and developing modern digital platforms for Times Academy.'
    ],
    [
        'title' => 'Cleanliness & Youth Service',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/social times communiy club.04.jpg',
        'fallback' => 'assets/images/social times comunity.05.jpg',
        'pos' => 'center 15%',
        'desc' => 'Students and volunteers working together in cleanliness and community service activities.'
    ],
    [
        'title' => 'Sir Mansab Baloch',
        'role_tag' => 'Senior Teacher & English Lecturer',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Senior teacher @ English lecturar Sir Mansab Baloch.jpg',
        'fallback' => 'assets/images/teachers.01 (4).jpeg',
        'pos' => 'center 10%',
        'desc' => 'Guiding students in English lectures, structured expression, and academic fluency.'
    ],
    [
        'title' => 'Coastal Reflection & Mentorship',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/director.07.jpg',
        'fallback' => 'assets/images/founder.05.png',
        'pos' => 'center 15%',
        'desc' => 'Outdoor scenic moment reflecting balance, clarity, and mentorship vision.'
    ],
    [
        'title' => 'Green Initiative & Awareness',
        'role_tag' => 'Society Builders',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/social times community.06.jpg',
        'fallback' => 'assets/images/social times community club.07.jpg',
        'pos' => 'center 12%',
        'desc' => 'Community awareness session supporting tree plantation and collective responsibility.'
    ],
    [
        'title' => 'Student Motivation & Stage Talk',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/director.02.jpg',
        'fallback' => 'assets/images/director.01.jpg',
        'pos' => 'center 12%',
        'desc' => 'Encouraging learners to build strong communication skills and academic discipline.'
    ],
    [
        'title' => 'Sir Sami Baloch',
        'role_tag' => 'Senior English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Senior English Teacher Sir Sami Baloch.jpg',
        'fallback' => 'assets/images/teachers.02.jpeg',
        'pos' => 'center 10%',
        'desc' => 'Dedicated English instruction focused on clarity, grammar, and confidence.'
    ],
    [
        'title' => 'Mountain & Lakeside Fellowship',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/founder.05.png',
        'fallback' => 'assets/images/founder.06.jpg',
        'pos' => 'center 15%',
        'desc' => 'Collaborative moment alongside colleagues in a scenic highland setting.'
    ],
    [
        'title' => 'Student Community',
        'role_tag' => 'Learning Together',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/students.01.jpg',
        'fallback' => 'assets/images/students.02.jpg',
        'pos' => 'center 15%',
        'desc' => 'Collaborative learning environment among Times Academy students.'
    ],
    [
        'title' => 'Honorary Plaque Presentation',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/founder.02.jpg',
        'fallback' => 'assets/images/founder.03.jpg',
        'pos' => 'center 12%',
        'desc' => 'Presenting a commemorative plaque in recognition of guest participation at Times.'
    ],
    [
        'title' => 'Sir Bahawal Khan',
        'role_tag' => 'Senior English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Senior English Teacher Sir Bahawal khan.jpeg',
        'fallback' => 'assets/images/teachers.05.(1).jpeg',
        'pos' => 'center 10%',
        'desc' => 'Experienced English educator helping learners develop strong language skills.'
    ],
    [
        'title' => 'Executive Office & Administration',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/director.03.jpg',
        'fallback' => 'assets/images/founder.jpg',
        'pos' => 'center 12%',
        'desc' => 'Administrative coordination and academic guidance at Times Academy Quetta.'
    ],
    [
        'title' => 'Faculty Courtyard Sitting',
        'role_tag' => 'Educators & Instructors',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/teachers.01 (4).jpeg',
        'fallback' => 'assets/images/teachers.02.jpeg',
        'pos' => 'center 15%',
        'desc' => 'Teachers gathered together during an informal session at the campus courtyard.'
    ],
    [
        'title' => 'Academy Moments',
        'role_tag' => 'Classroom Activities',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/students.02.jpg',
        'fallback' => 'assets/images/students.04.jpg',
        'pos' => 'center 15%',
        'desc' => 'Everyday learning and classroom participation at the academy.'
    ],
    [
        'title' => 'Commemorative Award Ceremony',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/founder.03.jpg',
        'fallback' => 'assets/images/founder.04.jpg',
        'pos' => 'center 12%',
        'desc' => 'Group ceremony celebrating institutional milestones and community guests.'
    ],
    [
        'title' => 'Sir Farhan Jamaludin',
        'role_tag' => 'English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Sir farhan jamaludin.jpg',
        'fallback' => 'assets/images/Sir Wajid Hussain.jpg',
        'pos' => 'center 10%',
        'desc' => 'Interactive English teaching and practical student guidance.'
    ],
    [
        'title' => 'Forest Trail & Camaraderie',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/founder.06.jpg',
        'fallback' => 'assets/images/founder & director.jpg',
        'pos' => 'center 15%',
        'desc' => 'Shared mentorship and fellowship during an outdoor educational retreat.'
    ],
    [
        'title' => 'Student Activities',
        'role_tag' => 'Co-curricular Engagement',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/sudents.03.jpg',
        'fallback' => 'assets/images/students.04.jpg',
        'pos' => 'center 15%',
        'desc' => 'Engaging student activities beyond routine textbook study.'
    ],
    [
        'title' => 'Sir Wajid Hussain',
        'role_tag' => 'English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Sir Wajid Hussain.jpg',
        'fallback' => 'assets/images/Sir Mehrban.jpg',
        'pos' => 'center 10%',
        'desc' => 'Helping students strengthen spoken and written English foundations.'
    ],
    [
        'title' => 'Times Family & Young Learners',
        'role_tag' => 'Community & Social Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/founder.04.jpg',
        'fallback' => 'assets/images/director.05.jpg',
        'pos' => 'center 15%',
        'desc' => 'Students, families, and mentors gathered together at a Times Academy event.'
    ],
    [
        'title' => 'Institutional Planning & Review',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/director.04.jpg',
        'fallback' => 'assets/images/director.06.jpg',
        'pos' => 'center 12%',
        'desc' => 'Reviewing student progress, learning outcomes, and structured academy programs.'
    ],
    [
        'title' => 'Sir Mehrban',
        'role_tag' => 'English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Sir Mehrban.jpg',
        'fallback' => 'assets/images/Sir Naseeb Langove.jpeg',
        'pos' => 'center 10%',
        'desc' => 'Focused classroom teaching and student support at Times Academy.'
    ],
    [
        'title' => 'Campus Life',
        'role_tag' => 'Times Academy Students',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/students.04.jpg',
        'fallback' => 'assets/images/students.01.jpg',
        'pos' => 'center 15%',
        'desc' => 'Vibrant campus atmosphere on Sariab Road, Quetta.'
    ],
    [
        'title' => 'Cultural & Heritage Visit',
        'role_tag' => 'Society Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/director.10.jpg',
        'fallback' => 'assets/images/director.05.jpg',
        'pos' => 'center 15%',
        'desc' => 'Visiting historical and cultural landmarks with community elders and members.'
    ],
    [
        'title' => 'Sir Naseeb Langove',
        'role_tag' => 'English Teacher',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/Sir Naseeb Langove.jpeg',
        'fallback' => 'assets/images/teacher sir sajjad baloch.jpg',
        'pos' => 'center 10%',
        'desc' => 'Committed English instructor guiding students step by step.'
    ],
    [
        'title' => 'Seaside Leadership Moment',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/founder & director.jpg',
        'fallback' => 'assets/images/director.07.jpg',
        'pos' => 'center 15%',
        'desc' => 'Candid outdoor moment highlighting team bonding and shared vision.'
    ],
    [
        'title' => 'Teaching Team Lineup',
        'role_tag' => 'Educators & Instructors',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/teachers.02.jpeg',
        'fallback' => 'assets/images/teachers.01 (4).jpeg',
        'pos' => 'center 12%',
        'desc' => 'Members of the teaching team standing together in the campus courtyard.'
    ],
    [
        'title' => 'Community Meetup',
        'role_tag' => 'Social Times Club',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/social times community club.01 .jpg',
        'fallback' => 'assets/images/social times community club.02.jpg',
        'pos' => 'center 15%',
        'desc' => 'Social Times Community Club gathering for positive civic engagement.'
    ],
    [
        'title' => 'Custom Apparel Showcase',
        'role_tag' => 'Society Builders',
        'category' => 'events',
        'category_label' => 'Events & Gatherings',
        'file' => 'assets/images/director.08.jpg',
        'fallback' => 'assets/images/director.09.jpg',
        'pos' => 'center 12%',
        'desc' => 'Showcasing printed team apparel and coordination inside the academy office.'
    ],
    [
        'title' => 'Sir Sajjad Baloch',
        'role_tag' => 'Senior Teacher & Mentor',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/teacher sir sajjad baloch.jpg',
        'fallback' => 'assets/images/teachers.05.(1).jpeg',
        'pos' => 'center 10%',
        'desc' => 'Senior mentor supporting academic growth and student discipline.'
    ],
    [
        'title' => 'Leadership Desk & Workspace',
        'role_tag' => 'Leadership & Mentorship',
        'category' => 'leadership',
        'category_label' => 'Leadership & Mentorship',
        'file' => 'assets/images/founder.jpg',
        'fallback' => 'assets/images/director.03.jpg',
        'pos' => 'center 12%',
        'desc' => 'Dedicated administrative office supporting students and educators on Sariab Road.'
    ],
    [
        'title' => 'Club Meetup',
        'role_tag' => 'Special Events',
        'category' => 'campus',
        'category_label' => 'Campus & Community',
        'file' => 'assets/images/social times community club.07.jpg',
        'fallback' => 'assets/images/social times comunity.05.jpg',
        'pos' => 'center 15%',
        'desc' => 'Special community meetup highlighting fellowship and initiative.'
    ],
    [
        'title' => 'Instructors Group Portrait',
        'role_tag' => 'Educators & Instructors',
        'category' => 'instructors',
        'category_label' => 'Educators & Instructors',
        'file' => 'assets/images/teachers.05.(1).jpeg',
        'fallback' => 'assets/images/teachers.02.jpeg',
        'pos' => 'center 12%',
        'desc' => 'Group portrait of instructors standing together near the campus mural wall.'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Gallery — Times Academy</title>
    <!-- International Editorial & Modern Sans Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --bg-deep: #030712;
            --bg-surface: rgba(12, 24, 44, 0.92);
            --border-subtle: rgba(245, 158, 11, 0.24);
            --gold-primary: #f59e0b;
            --gold-light: #fcd34d;
            --accent-blue: #38bdf8;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --transition-smooth: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            background-color: var(--bg-deep);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            line-height: 1.7;
        }

        /* Ambient Background */
        .liquid-bg-container {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            z-index: -1; overflow: hidden;
            background: radial-gradient(circle at 50% 20%, #0b1d38 0%, #030712 100%);
        }

        .liquid-shape {
            position: absolute; filter: blur(125px); opacity: 0.32;
            border-radius: 40% 60% 70% 30% / 40% 50% 60% 50%;
            animation: waterFlowWave 22s infinite alternate ease-in-out;
        }

        .shape-1 { width: 700px; height: 700px; background: #0284c7; top: -200px; left: -150px; }
        .shape-2 { width: 650px; height: 650px; background: #0d9488; bottom: -200px; right: -150px; animation-delay: -6s; }

        @keyframes waterFlowWave {
            0% { transform: translateY(0) translateX(0) scale(1); }
            50% { transform: translateY(30px) translateX(20px) scale(1.06); }
            100% { transform: translateY(-20px) translateX(-25px) scale(0.96); }
        }

        @media (prefers-reduced-motion: reduce) {
            .liquid-shape { animation: none; }
        }

        /* Navigation Bar */
        .academy-navbar {
            display: flex; justify-content: space-between; align-items: center;
            background: rgba(9, 19, 34, 0.94); border-bottom: 1px solid rgba(56, 189, 248, 0.22);
            padding: 15px 40px; position: sticky; top: 0; z-index: 1000; backdrop-filter: blur(20px);
            gap: 16px;
        }

        .nav-brand-group { display: flex; align-items: center; gap: 15px; flex-shrink: 0; }

        .nav-tabs-row {
            display: flex; align-items: center; gap: 12px; flex-wrap: nowrap;
            overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch;
        }

        .nav-tabs-row::-webkit-scrollbar { display: none; }

        .nav-logo-circle {
            width: 52px; height: 52px; border-radius: 50%; border: 2px solid var(--gold-primary);
            overflow: hidden; background: #ffffff; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .nav-logo-circle img { width: 100%; height: 100%; object-fit: contain; border-radius: 50%; }

        .nav-tab-item {
            color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 0.95rem;
            padding: 8px 12px; position: relative; white-space: nowrap; flex-shrink: 0;
            transition: color 0.15s ease;
        }

        .nav-tab-item::after {
            content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2.5px;
            background: linear-gradient(135deg, #f59e0b, #ea580c); transition: width 0.15s ease-out;
        }

        .nav-tab-item:hover, .nav-tab-item.active { color: var(--gold-primary) !important; }
        .nav-tab-item:hover::after, .nav-tab-item.active::after { width: 100%; }

        /* Main Layout */
        .gallery-container {
            position: relative; z-index: 1; max-width: 1260px; margin: 0 auto; padding: 52px 24px 75px;
        }

        .section-eyebrow {
            font-size: 0.8rem; text-transform: uppercase; letter-spacing: 3px;
            color: var(--gold-primary); margin-bottom: 10px; display: inline-flex; align-items: center; gap: 8px; font-weight: 700;
        }

        .editorial-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.4rem, 4.2vw, 3.8rem);
            font-weight: 700; line-height: 1.12; color: var(--text-main); margin-bottom: 16px;
        }

        .editorial-title span {
            color: var(--gold-primary);
            font-style: italic;
        }

        /* Hero Banner */
        .gallery-hero {
            text-align: center; max-width: 920px; margin: 0 auto 38px; padding: 44px 28px;
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 26px;
            backdrop-filter: blur(14px); box-shadow: 0 24px 50px rgba(0, 0, 0, 0.52);
        }

        .gallery-hero p {
            color: var(--text-muted); font-size: 1.04rem; max-width: 720px; margin: 0 auto;
        }

        /* Category Filter Bar */
        .gallery-filter-bar {
            display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;
            margin-bottom: 40px; padding: 14px; border-radius: 18px;
            background: rgba(9, 19, 34, 0.88); border: 1px solid rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(14px);
        }

        .filter-btn {
            background: rgba(13, 27, 48, 0.85); border: 1px solid var(--border-subtle);
            color: var(--text-muted); padding: 10px 20px; border-radius: 12px;
            font-weight: 600; font-size: 0.9rem; cursor: pointer; transition: var(--transition-smooth);
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--gold-primary); color: #030712; border-color: var(--gold-primary);
            box-shadow: 0 8px 22px rgba(245, 158, 11, 0.35); transform: translateY(-2px);
        }

        /* International Gallery Grid */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(315px, 1fr));
            gap: 28px;
        }

        .gallery-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 22px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: var(--transition-smooth);
            backdrop-filter: blur(14px);
            box-shadow: 0 16px 36px rgba(0, 0, 0, 0.45);
        }

        .gallery-card:hover {
            transform: translateY(-7px);
            border-color: var(--gold-primary);
            box-shadow: 0 22px 46px rgba(245, 158, 11, 0.16);
        }

        .gallery-frame {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            background: #071120;
            overflow: hidden;
            cursor: pointer;
        }

        .gallery-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: contrast(1.07) brightness(1.05) saturate(1.06);
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
            display: block;
        }

        .gallery-card:hover .gallery-frame img {
            transform: scale(1.04);
        }

        .gallery-expand-btn {
            position: absolute;
            bottom: 14px;
            right: 14px;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(3, 7, 18, 0.82);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            backdrop-filter: blur(8px);
            transition: var(--transition-smooth);
        }

        .gallery-expand-btn:hover {
            background: var(--gold-primary);
            color: #030712;
            border-color: var(--gold-primary);
        }

        .gallery-details {
            padding: 22px 24px 24px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            flex: 1;
        }

        .gallery-category-label {
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 1.6px;
            color: var(--accent-blue);
            font-weight: 700;
            margin-bottom: 6px;
        }

        .gallery-item-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.2;
            color: var(--text-main);
            margin-bottom: 4px;
        }

        .gallery-item-role {
            font-size: 0.88rem;
            color: var(--gold-light);
            font-weight: 600;
            margin-bottom: 10px;
        }

        .gallery-item-desc {
            font-size: 0.92rem;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* Lightbox Modal */
        .lightbox-overlay {
            position: fixed; inset: 0;
            background: rgba(2, 6, 15, 0.93);
            backdrop-filter: blur(14px);
            z-index: 3000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .lightbox-overlay.active {
            display: flex;
        }

        .lightbox-box {
            background: #091322;
            border: 1px solid var(--gold-primary);
            border-radius: 24px;
            max-width: 900px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.85);
            position: relative;
        }

        .lightbox-close {
            position: absolute; top: 16px; right: 16px; z-index: 10;
            width: 40px; height: 40px; border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(3, 7, 18, 0.85); color: #fff;
            font-size: 1.1rem; cursor: pointer;
        }

        .lightbox-close:hover {
            background: var(--gold-primary); color: #030712;
        }

        .lightbox-img-wrap {
            background: #030712;
            display: flex; align-items: center; justify-content: center;
            max-height: 70vh; overflow: hidden;
        }

        .lightbox-img-wrap img {
            max-width: 100%; max-height: 70vh; object-fit: contain; display: block;
            filter: contrast(1.07) brightness(1.05) saturate(1.06);
        }

        .lightbox-caption {
            padding: 22px 28px;
        }

        @media (max-width: 900px) {
            .academy-navbar {
                flex-direction: column; align-items: flex-start;
                padding: 12px 16px; gap: 10px;
            }
            .nav-tabs-row { width: 100%; gap: 8px; }
            .nav-tab-item { font-size: 0.85rem; padding: 6px 10px; }
        }
    </style>
</head>
<body>

    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>

    <!-- Navigation Bar (Faculty Tab Hidden) -->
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
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item" style="display: none;">Faculty</a>
            <a href="gallery.php" class="nav-tab-item active">Gallery</a>
            <a href="contact.php" class="nav-tab-item">Contact Us</a>
        </nav>
    </header>

    <div class="gallery-container">

        <!-- Editorial Gallery Header -->
        <section class="gallery-hero">
            <span class="section-eyebrow"><i class="fa-solid fa-images"></i> Photo Gallery</span>
            <h1 class="editorial-title">Photo Gallery — <span>Moments, Mentors &amp; Community</span></h1>
            <p>Browse pictures from classroom sessions, mentors, events, and community initiatives across Times Academy.</p>
        </section>

        <!-- Category Filter Bar -->
        <div class="gallery-filter-bar" role="tablist" aria-label="Gallery Categories">
            <button type="button" class="filter-btn active" onclick="filterGallery('all', this)">All Pictures</button>
            <button type="button" class="filter-btn" onclick="filterGallery('campus', this)">Campus &amp; Community</button>
            <button type="button" class="filter-btn" onclick="filterGallery('instructors', this)">Educators &amp; Instructors</button>
            <button type="button" class="filter-btn" onclick="filterGallery('events', this)">Events &amp; Gatherings</button>
            <button type="button" class="filter-btn" onclick="filterGallery('leadership', this)">Leadership &amp; Mentorship</button>
        </div>

        <!-- Gallery Grid -->
        <div class="gallery-grid" id="galleryGrid">
            <?php foreach ($gallery_items as $item): ?>
                <?php $fallback = $item['fallback'] ?? 'https://via.placeholder.com/800x600/0b1626/f59e0b?text=Times+Academy'; ?>
                <article class="gallery-card" data-category="<?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="gallery-frame" onclick="openLightbox(
                        '<?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>',
                        '<?php echo htmlspecialchars($item['role_tag'], ENT_QUOTES, 'UTF-8'); ?>',
                        this.querySelector('img').currentSrc || '<?php echo htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8'); ?>',
                        '<?php echo htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8'); ?>'
                    )">
                        <img
                            src="<?php echo htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($item['title'] . ' — ' . $item['role_tag'], ENT_QUOTES, 'UTF-8'); ?>"
                            style="object-position: <?php echo htmlspecialchars($item['pos'] ?? 'center 12%', ENT_QUOTES, 'UTF-8'); ?>;"
                            loading="lazy"
                            onerror="if (!this.dataset.fb) { this.dataset.fb = '1'; this.src='<?php echo htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8'); ?>'; }"
                        >
                        <button type="button" class="gallery-expand-btn" aria-label="View larger picture">
                            <i class="fa-solid fa-expand"></i>
                        </button>
                    </div>
                    <div class="gallery-details">
                        <div class="gallery-category-label"><?php echo htmlspecialchars($item['category_label'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <h3 class="gallery-item-title"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="gallery-item-role"><?php echo htmlspecialchars($item['role_tag'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <p class="gallery-item-desc"><?php echo htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (!empty($db_gallery)): ?>
                <?php foreach ($db_gallery as $db_item): ?>
                    <?php
                        $rawPath = trim((string)($db_item['image_path'] ?? $db_item['file_path'] ?? ''));
                        if ($rawPath !== '' && strpos($rawPath, 'assets/') !== 0 && strpos($rawPath, 'http') !== 0) {
                            $rawPath = 'assets/images/' . ltrim($rawPath, '/');
                        }
                        $dbTitle = (string)($db_item['title'] ?? 'Academy Picture');
                        $dbCat = strtolower(trim((string)($db_item['category'] ?? 'campus')));
                        $dbRole = (string)($db_item['subtitle'] ?? 'Times Academy');
                        $dbDesc = (string)($db_item['description'] ?? 'Featured picture from Times Academy.');
                    ?>
                    <article class="gallery-card" data-category="<?php echo htmlspecialchars($dbCat, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="gallery-frame" onclick="openLightbox(
                            '<?php echo htmlspecialchars($dbTitle, ENT_QUOTES, 'UTF-8'); ?>',
                            '<?php echo htmlspecialchars($dbRole, ENT_QUOTES, 'UTF-8'); ?>',
                            '<?php echo htmlspecialchars($rawPath, ENT_QUOTES, 'UTF-8'); ?>',
                            '<?php echo htmlspecialchars($dbDesc, ENT_QUOTES, 'UTF-8'); ?>'
                        )">
                            <img
                                src="<?php echo htmlspecialchars($rawPath, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($dbTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                style="object-position: center 12%;"
                                loading="lazy"
                                onerror="this.onerror=null; this.src='https://via.placeholder.com/800x600/0b1626/f59e0b?text=Times+Academy';"
                            >
                            <button type="button" class="gallery-expand-btn" aria-label="View larger picture">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        </div>
                        <div class="gallery-details">
                            <div class="gallery-category-label"><?php echo htmlspecialchars(ucfirst($dbCat), ENT_QUOTES, 'UTF-8'); ?></div>
                            <h3 class="gallery-item-title"><?php echo htmlspecialchars($dbTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                            <div class="gallery-item-role"><?php echo htmlspecialchars($dbRole, ENT_QUOTES, 'UTF-8'); ?></div>
                            <p class="gallery-item-desc"><?php echo htmlspecialchars($dbDesc, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <!-- Clean Lightbox Modal -->
    <div class="lightbox-overlay" id="lightboxOverlay" role="dialog" aria-modal="true" aria-labelledby="lbTitle">
        <div class="lightbox-box">
            <button type="button" class="lightbox-close" onclick="closeLightbox()" aria-label="Close picture preview">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="lightbox-img-wrap">
                <img id="lbImage" src="" alt="">
            </div>
            <div class="lightbox-caption">
                <span class="section-eyebrow" id="lbRole" style="margin-bottom: 4px; font-size: 0.76rem; letter-spacing: 2px;"></span>
                <h2 id="lbTitle" style="font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; color: var(--gold-primary); margin-bottom: 6px;"></h2>
                <p id="lbDesc" style="color: var(--text-muted); font-size: 0.94rem;"></p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background: rgba(3, 7, 18, 0.95); border-top: 1px solid rgba(245, 158, 11, 0.2); padding: 30px; text-align: center; color: var(--text-muted); font-size: 13px; margin-top: 40px;">
        <p>&copy; 2026 Times Academy Quetta. All rights reserved. | Designed &amp; Developed by Siraj Ahmed Gajani</p>
    </footer>

    <script>
        function filterGallery(category, btnEl) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            if (btnEl) btnEl.classList.add('active');

            document.querySelectorAll('#galleryGrid .gallery-card').forEach(card => {
                const cardCat = card.getAttribute('data-category');
                if (category === 'all' || cardCat === category) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function openLightbox(title, roleTag, imgSrc, desc) {
            document.getElementById('lbTitle').innerText = title;
            document.getElementById('lbRole').innerText = roleTag;
            document.getElementById('lbDesc').innerText = desc;
            const imgEl = document.getElementById('lbImage');
            imgEl.src = imgSrc;
            imgEl.alt = title;
            document.getElementById('lightboxOverlay').classList.add('active');
        }

        function closeLightbox() {
            document.getElementById('lightboxOverlay').classList.remove('active');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeLightbox();
        });

        document.getElementById('lightboxOverlay').addEventListener('click', function (e) {
            if (e.target === this) closeLightbox();
        });
    </script>
</body>
</html>