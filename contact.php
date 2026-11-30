<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';

// Generate CSRF token if not already set in session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>




<!-- 
  ========================================================================
  WHAT THIS FILE IS (contact.php):
  Yeh Times Academy ka Contact Us page hai. Is mein academy ke contact
  details, opening hours, Google Maps location, aur CSRF-protected online
  inquiry form mojood hai, aur sab tabs direct & fast kaam karte hain.
  ========================================================================
-->




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — Times Academy</title>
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

        * { margin: 0; padding: 0; box-sizing: border-box; }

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

        /* Fluid Background Container with Water-like Motion */
        .liquid-bg-container {
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            z-index: -1; overflow: hidden;
            background: radial-gradient(circle at 50% 30%, #0a192f 0%, #030712 100%);
        }

        .liquid-shape {
            position: absolute; filter: blur(120px); opacity: 0.35;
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

        /* Navigation Bar Integration (Single-Row Responsive Across All Devices) */
        .academy-navbar {
            display: flex; justify-content: space-between; align-items: center;
            background: rgba(11, 22, 38, 0.92); border-bottom: 1px solid rgba(56, 189, 248, 0.25);
            padding: 15px 40px; position: sticky; top: 0; z-index: 1000; backdrop-filter: blur(20px);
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
            gap: 12px;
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
            width: 52px; height: 52px; border-radius: 50%; border: 2px solid var(--gold-primary);
            overflow: hidden; background: #ffffff; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .nav-logo-circle img { width: 100%; height: 100%; object-fit: contain; border-radius: 50%; }

        .nav-tab-item {
            color: var(--text-muted); text-decoration: none; font-weight: 600; font-size: 0.95rem;
            padding: 8px 12px; position: relative; white-space: nowrap; flex-shrink: 0;
            transition: color 0.12s ease;
        }

        .nav-tab-item::after {
            content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2.5px;
            background: linear-gradient(135deg, #f59e0b, #ea580c); transition: width 0.14s ease-out;
        }

        .nav-tab-item:hover, .nav-tab-item.active { color: var(--gold-primary) !important; }
        .nav-tab-item:hover::after, .nav-tab-item.active::after { width: 100%; }

        .contact-container {
            position: relative; z-index: 1; max-width: 1200px; margin: 0 auto; padding: 60px 24px;
        }

        .section-tag {
            font-size: 0.85rem; text-transform: uppercase; letter-spacing: 3px;
            color: var(--gold-primary); margin-bottom: 12px; display: block; font-weight: 700;
        }

        .editorial-heading {
            font-family: 'Playfair Display', serif; font-size: clamp(2.2rem, 3.5vw, 3.5rem);
            font-weight: 600; line-height: 1.2; color: var(--text-main); margin-bottom: 20px;
        }

        .editorial-heading span { color: var(--gold-primary); font-style: italic; }

        .contact-hero {
            text-align: center; max-width: 850px; margin: 0 auto 60px auto; padding: 50px 20px;
            background: var(--bg-card); border: 1px solid var(--border-glass); border-radius: 24px;
            backdrop-filter: blur(12px); box-shadow: 0 20px 40px rgba(0,0,0,0.5);
        }

        .contact-hero p { font-size: 1.15rem; color: var(--text-muted); max-width: 650px; margin: 0 auto; }

        /* Contact Grid Layout */
        .contact-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 60px;
        }

        @media(max-width: 900px) {
            .contact-grid { grid-template-columns: 1fr; }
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

        .contact-info-card, .contact-form-card {
            background: var(--bg-card); border: 1px solid var(--border-glass);
            border-radius: 20px; padding: 35px; backdrop-filter: blur(12px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }

        .info-item {
            display: flex; align-items: flex-start; gap: 20px; margin-bottom: 25px;
        }

        .info-icon {
            width: 45px; height: 45px; background: rgba(245, 158, 11, 0.1); border-radius: 12px;
            display: flex; align-items: center; justify-content: center; color: var(--gold-primary);
            font-size: 1.2rem; flex-shrink: 0;
        }

        .info-content h4 { font-family: 'Playfair Display', serif; font-size: 1.1rem; color: var(--text-main); margin-bottom: 4px; }
        .info-content p, .info-content a { color: var(--text-muted); font-size: 0.95rem; text-decoration: none; transition: color 0.2s; }
        .info-content a:hover { color: var(--gold-primary); }

        /* Form Fields */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 8px; color: var(--text-main); }
        .form-control {
            width: 100%; padding: 12px 16px; background: rgba(3, 7, 18, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 10px;
            color: var(--text-main); font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.95rem;
            transition: border-color 0.3s;
        }
        .form-control:focus { outline: none; border-color: var(--gold-primary); box-shadow: 0 0 10px rgba(245,158,11,0.2); }
        textarea.form-control { resize: vertical; min-height: 120px; }

        /* Honeypot field (hidden from real users) */
        .hp-field { display: none !important; }

        .cta-btn {
            background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712;
            padding: 14px 32px; border-radius: 12px; text-decoration: none; font-weight: 800;
            display: inline-block; width: 100%; border: none; cursor: pointer;
            box-shadow: 0 10px 25px rgba(245, 158, 11, 0.4); transition: var(--transition-smooth);
            text-align: center; font-size: 1rem;
        }
        .cta-btn:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(245, 158, 11, 0.6); }

        /* Map Section */
        .map-card {
            background: var(--bg-card); border: 1px solid var(--border-glass); border-radius: 20px;
            padding: 25px; text-align: center; backdrop-filter: blur(12px);
        }
        .map-btn {
            display: inline-block; margin-top: 15px; padding: 10px 24px; background: rgba(56, 189, 248, 0.1);
            border: 1px solid var(--accent-blue); color: var(--accent-blue); border-radius: 10px;
            text-decoration: none; font-weight: 600; font-size: 0.9rem; transition: background 0.3s;
        }
        .map-btn:hover { background: var(--accent-blue); color: #030712; }
    </style>
</head>
<body>




    <!-- ====================================================================
         1. LIQUID BACKGROUND CONTAINER
         Yeh code page ke peeche smooth water-flow background effect chalata hai.
         ==================================================================== -->
    <div class="liquid-bg-container">
        <div class="liquid-shape shape-1"></div>
        <div class="liquid-shape shape-2"></div>
    </div>




    <!-- ====================================================================
         2. NAVIGATION HEADER BAR
         Pop-up alerts hata kar sab tabs (Home se Contact Us) direct link kiye
         gaye hain taake right-to-left aur left-to-right navigation same ho.
         ==================================================================== -->
    <header class="academy-navbar">
        <div class="nav-brand-group">
            <div class="nav-logo-circle">
                <img src="assets/images/logo.png" alt="Times Academy Logo" onerror="this.src='https://via.placeholder.com/52?text=TA'">
            </div>
            <div>
                <h2 style="color: #f8fafc; margin: 0; font-size: 1.4rem; font-weight: 800;">Times Academy</h2>
                <span style="color: var(--gold-primary); font-size: 0.75rem; letter-spacing: 1.5px; text-transform: uppercase; font-weight: 700;">Excellence &amp; Heritage</span>
            </div>
        </div>
        <nav class="nav-tabs-row" aria-label="Main Navigation">
            <a href="index.php" class="nav-tab-item">Home</a>
            <a href="about.php" class="nav-tab-item">About Us</a>
            <a href="courses.php" class="nav-tab-item">Courses</a>
            <a href="admissions.php" class="nav-tab-item">Admissions</a>
            <a href="faculty.php" class="nav-tab-item" style="display: none;">Faculty</a>
            <a href="gallery.php" class="nav-tab-item">Gallery</a>
            <a href="contact.php" class="nav-tab-item active">Contact Us</a>
        </nav>
    </header>




    <!-- ====================================================================
         3. CONTACT HERO, DETAILS & INQUIRY FORM CONTAINER
         ==================================================================== -->
    <div class="contact-container">

        <!-- Hero Section -->
        <section class="contact-hero">
            <span class="section-tag">Get In Touch</span>
            <h1 class="editorial-heading">Contact <span>Times Academy</span></h1>
            <p>We are here to answer your questions, assist with program enquiries, and support your educational path.</p>
        </section>

        <?php if (isset($_GET['success'])): ?>
            <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399; padding: 20px; border-radius: 12px; margin-bottom: 40px; text-align: center;">
                <i class="fa-solid fa-circle-check" style="font-size: 1.5rem; margin-bottom: 8px; display: block;"></i>
                <strong>Thank you.</strong> Your message has been submitted successfully. Times Academy will review your inquiry and respond through the provided contact details.
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f87171; padding: 20px; border-radius: 12px; margin-bottom: 40px; text-align: center;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.5rem; margin-bottom: 8px; display: block;"></i>
                <strong>Submission Error:</strong> <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="contact-grid">
            <!-- Contact Info & Hours Card -->
            <div class="contact-info-card">
                <span class="section-tag">Information</span>
                <h3 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 25px;">Academy Details</h3>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="info-content">
                        <h4>Address</h4>
                        <p>Times Academy, Sariab Road, Mill, Quetta, Pakistan</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="info-content">
                        <h4>Phone / WhatsApp</h4>
                        <p><a href="tel:+923327800306">+92 332 7800306</a></p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="info-content">
                        <h4>Email Address</h4>
                        <p><a href="mailto:academytimes952@gmail.com">academytimes952@gmail.com</a></p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="info-content">
                        <h4>Opening Hours (Monday – Friday)</h4>
                        <p>Academy Hours: 3:00 PM – 6:00 PM</p>
                        <p style="font-size: 0.85rem; color: var(--gold-light); margin-top: 4px;">
                            Session 1: 3:00 PM – 4:30 PM<br>
                            Session 2: 4:30 PM – 6:00 PM
                        </p>
                    </div>
                </div>
            </div>

            <!-- Contact Form Card -->
            <div class="contact-form-card">
                <span class="section-tag">Send Message</span>
                <h3 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 25px;">Online Inquiry Form</h3>

                <form action="process-contact.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <!-- Honeypot anti-spam field -->
                    <div class="form-group hp-field">
                        <label for="website">Website</label>
                        <input type="text" id="website" name="website" class="form-control" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required maxlength="100" placeholder="Enter your full name">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" required maxlength="30" placeholder="e.g. 03327800306">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" name="email" id="email" class="form-control" required maxlength="150" placeholder="your.email@example.com">
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject / Purpose *</label>
                        <input type="text" id="subject" name="subject" class="form-control" required maxlength="150" placeholder="e.g. Course Inquiry">
                    </div>

                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" class="form-control" required maxlength="2000" placeholder="Write your message here..."></textarea>
                    </div>

                    <button type="submit" class="cta-btn">Send Message</button>
                </form>
            </div>
        </div>

        <!-- Google Maps Location Card -->
        <div class="map-card">
            <span class="section-tag">Find Our Campus</span>
            <h3 style="font-family: 'Playfair Display', serif; font-size: 1.5rem; margin-bottom: 10px;">Quetta Sariab Location</h3>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Sariab Road, Mill, Quetta, Pakistan</p>
            <a href="https://maps.app.goo.gl/KRebvh6DZBjGmJ259?g_st=aw" target="_blank" rel="noopener noreferrer" class="map-btn">
                <i class="fa-solid fa-map-location-dot"></i> Open in Google Maps
            </a>
        </div>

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
                if (!href || href.startsWith('#') || href === 'contact.php') return;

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