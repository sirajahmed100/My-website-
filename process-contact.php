<?php




// ========================================================================
// WHAT THIS FILE IS (process-contact.php):
// Yeh Times Academy ke Contact Us form ka backend security & database
// processor hai. Yeh CSRF, honeypot aur rate-limit check karta hai, input
// validate karta hai, aur message ko `contact_messages` table mein save
// karta hai bina database structure badlay.
// ========================================================================




header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';

// Auto-locate db.php across includes, config, or project root
$dbCandidates = [
    __DIR__ . '/includes/db.php',
    __DIR__ . '/config/db.php',
    __DIR__ . '/config/database.php',
    __DIR__ . '/db.php',
];

$dbLoaded = false;
foreach ($dbCandidates as $candidate) {
    if (is_file($candidate)) {
        require_once $candidate;
        $dbLoaded = true;
        break;
    }
}

if (!$dbLoaded || !isset($pdo) || !($pdo instanceof PDO)) {
    error_log("Contact form DB error: PDO connection file not found.");
    header("Location: contact.php?error=" . urlencode("Database connection is currently unavailable."));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: contact.php");
    exit;
}

// 1. CSRF Verification
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken  = $_POST['csrf_token'] ?? '';
if (empty($sessionToken) || !is_string($postedToken) || !hash_equals($sessionToken, $postedToken)) {
    header("Location: contact.php?error=" . urlencode("Invalid security token. Please try again."));
    exit;
}

// 2. Honeypot Spam Check
if (!empty($_POST['website'])) {
    header("Location: contact.php?success=1");
    exit;
}

// 3. Rate Limiting Check (60-second session cooldown)
if (isset($_SESSION['last_submission_time']) && (time() - (int)$_SESSION['last_submission_time'] < 60)) {
    header("Location: contact.php?error=" . urlencode("Please wait a minute before submitting another message."));
    exit;
}

// 4. Sanitize and Validate Inputs
$full_name = trim((string)($_POST['full_name'] ?? ''));
$phone     = trim((string)($_POST['phone'] ?? ''));
$emailRaw  = trim((string)($_POST['email'] ?? ''));
$email     = filter_var($emailRaw, FILTER_SANITIZE_EMAIL);
$subject   = trim((string)($_POST['subject'] ?? ''));
$message   = trim((string)($_POST['message'] ?? ''));

if ($full_name === '' || $phone === '' || $email === '' || $subject === '' || $message === '') {
    header("Location: contact.php?error=" . urlencode("All required fields must be filled out."));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: contact.php?error=" . urlencode("Invalid email address format provided."));
    exit;
}

// 5. Database Insertion (Private + Pending status by default)
try {
    $stmt = $pdo->prepare(
        "INSERT INTO contact_messages (full_name, phone, email, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())"
    );
    $stmt->execute([$full_name, $phone, $email, $subject, $message]);

    $_SESSION['last_submission_time'] = time();

    // 6. Safe Email Notification (Header Injection Protected)
    $cleanEmail   = str_replace(["\r", "\n"], '', $email);
    $cleanSubject = str_replace(["\r", "\n"], '', $subject);
    $to           = "academytimes952@gmail.com";
    $emailSubject = "New Contact Inquiry: " . $cleanSubject;
    $emailBody    = "You have received a new message from the Times Academy website:\n\n"
                  . "Name: " . $full_name . "\n"
                  . "Phone: " . $phone . "\n"
                  . "Email: " . $cleanEmail . "\n"
                  . "Subject: " . $cleanSubject . "\n\n"
                  . "Message:\n" . $message . "\n\n"
                  . "Log in to your admin dashboard to review and manage this inquiry.";

    $headers  = "From: no-reply@timesacademy.edu.pk\r\n";
    $headers .= "Reply-To: " . $cleanEmail . "\r\n";
    $headers .= "X-Mailer: PHP/" . PHP_VERSION;

    @mail($to, $emailSubject, $emailBody, $headers);

    header("Location: contact.php?success=1");
    exit;
} catch (PDOException $e) {
    error_log("Contact form database error: " . $e->getMessage());
    header("Location: contact.php?error=" . urlencode("An unexpected error occurred. Please try again later."));
    exit;
}