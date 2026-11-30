<?php
declare(strict_types=1);

/**
 * Times Academy - Admin Contact Messages Moderation Panel
 * Restricted to authenticated administrators. Manages private inquiry states.
 */

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/../includes/auth.php';

if (function_exists('requireAdminLogin')) {
    requireAdminLogin();
} elseif (!function_exists('isAdminLoggedIn') || !isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} elseif (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/db.php';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = (string)$_SESSION['csrf_token'];

$allowed_statuses = ['pending', 'approved', 'rejected', 'archived'];
$status_filter    = strtolower(trim((string)($_GET['status'] ?? 'all')));
if ($status_filter !== 'all' && !in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = 'all';
}

$search_query = trim((string)($_GET['q'] ?? ''));
$notice_msg   = '';
$error_msg    = '';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $error_msg = 'Database connection is unavailable.';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $posted_token  = (string)($_POST['csrf_token'] ?? '');
        $session_token = (string)($_SESSION['csrf_token'] ?? '');

        if ($posted_token === '' || $session_token === '' || !hash_equals($session_token, $posted_token)) {
            $error_msg = 'Invalid security token. Please refresh and try again.';
        } else {
            $msg_id = (int)($_POST['msg_id'] ?? 0);
            $action = strtolower(trim((string)($_POST['action'] ?? '')));

            if ($msg_id <= 0) {
                $error_msg = 'Invalid message ID.';
            } elseif (in_array($action, $allowed_statuses, true)) {
                try {
                    $stmt = $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
                    $stmt->execute([
                        ':status' => $action,
                        ':id'     => $msg_id,
                    ]);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $redirectUrl = 'messages.php?status=' . urlencode($status_filter);
                    if ($search_query !== '') {
                        $redirectUrl .= '&q=' . urlencode($search_query);
                    }
                    header('Location: ' . $redirectUrl);
                    exit;
                } catch (PDOException $e) {
                    error_log('Message status update error: ' . $e->getMessage());
                    $error_msg = 'Could not update message status.';
                }
            } elseif ($action === 'delete') {
                try {
                    $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
                    $stmt->execute([':id' => $msg_id]);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $redirectUrl = 'messages.php?status=' . urlencode($status_filter);
                    if ($search_query !== '') {
                        $redirectUrl .= '&q=' . urlencode($search_query);
                    }
                    header('Location: ' . $redirectUrl);
                    exit;
                } catch (PDOException $e) {
                    error_log('Message delete error: ' . $e->getMessage());
                    $error_msg = 'Could not delete message.';
                }
            } else {
                $error_msg = 'Unsupported moderation action.';
            }
        }
    }
}

$messages = [];
$counts   = [
    'all'      => 0,
    'pending'  => 0,
    'approved' => 0,
    'rejected' => 0,
    'archived' => 0,
];

if (isset($pdo) && ($pdo instanceof PDO)) {
    try {
        $countStmt = $pdo->query('SELECT status, COUNT(*) AS cnt FROM contact_messages GROUP BY status');
        while ($cRow = $countStmt->fetch(PDO::FETCH_ASSOC)) {
            $st = strtolower(trim((string)($cRow['status'] ?? 'pending')));
            $n  = (int)($cRow['cnt'] ?? 0);
            $counts['all'] += $n;
            if (isset($counts[$st])) {
                $counts[$st] += $n;
            }
        }

        $sql    = 'SELECT id, full_name, phone, email, subject, message, status, created_at FROM contact_messages';
        $where  = [];
        $params = [];

        if ($status_filter !== 'all') {
            $where[]           = 'LOWER(status) = :status';
            $params[':status'] = $status_filter;
        }

        if ($search_query !== '') {
            $like = '%' . $search_query . '%';
            $where[]         = '(full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3 OR subject LIKE :q4 OR message LIKE :q5)';
            $params[':q1']   = $like;
            $params[':q2']   = $like;
            $params[':q3']   = $like;
            $params[':q4']   = $like;
            $params[':q5']   = $like;
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Contact messages fetch error: ' . $e->getMessage());
        if ($error_msg === '') {
            $error_msg = 'Unable to load contact messages right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages — Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-deep: #030712;
            --bg-card: rgba(13, 27, 48, 0.94);
            --gold-primary: #f59e0b;
            --gold-secondary: #ea580c;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }
        * { box-sizing: border-box; }
        html, body {
            max-width: 100%;
            overflow-x: hidden;
            margin: 0;
            background: var(--bg-deep);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .container {
            max-width: 1220px;
            margin: 0 auto;
            padding: 24px 16px 40px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0 0 4px;
            font-size: 1.4rem;
        }
        .header p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--gold-primary), var(--gold-secondary));
            color: #030712;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 800;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            background: var(--bg-card);
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .tab-link {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            color: var(--text-muted);
            background: rgba(3, 7, 18, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .tab-link.active {
            background: rgba(245, 158, 11, 0.18);
            color: var(--gold-primary);
            border-color: rgba(245, 158, 11, 0.45);
        }
        .search-form {
            display: flex;
            gap: 8px;
            flex: 1 1 240px;
            max-width: 360px;
        }
        .search-input {
            width: 100%;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(3, 7, 18, 0.8);
            color: var(--text-main);
            font-size: 0.86rem;
        }
        .search-btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: none;
            background: var(--gold-primary);
            color: #030712;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.84rem;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.16);
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            background: var(--bg-card);
            border-radius: 12px;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        table {
            width: 100%;
            min-width: 780px;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.88rem;
            vertical-align: top;
        }
        th {
            background: rgba(11, 22, 38, 0.98);
            color: var(--gold-primary);
            font-weight: 700;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-pending  { background: rgba(245, 158, 11, 0.2); color: #f59e0b; }
        .badge-approved { background: rgba(16, 185, 129, 0.2); color: #34d399; }
        .badge-rejected { background: rgba(239, 68, 68, 0.2); color: #f87171; }
        .badge-archived { background: rgba(100, 116, 139, 0.2); color: #cbd5e1; }
        .action-group {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .btn-action {
            padding: 6px 10px;
            border-radius: 6px;
            border: none;
            font-weight: 700;
            cursor: pointer;
            font-size: 0.78rem;
        }
        .btn-approve { background: #10b981; color: #030712; }
        .btn-reject  { background: #ef4444; color: #ffffff; }
        .btn-archive { background: #64748b; color: #ffffff; }
        .btn-delete  { background: #334155; color: #fca5a5; }
        a.contact-link {
            color: var(--gold-primary);
            text-decoration: none;
            font-size: 0.84rem;
        }
        a.contact-link:hover { text-decoration: underline; }
        @media (max-width: 640px) {
            .container { padding: 16px 12px 32px; }
            .header h2 { font-size: 1.2rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h2>Contact Messages Moderation</h2>
                <p>Review, approve, archive, or remove visitor inquiries securely.</p>
            </div>
            <a href="dashboard.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <?php if ($error_msg !== ''): ?>
            <div class="alert-err" role="alert"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="toolbar">
            <div class="filter-tabs">
                <?php
                $tabs = [
                    'all'      => 'All (' . $counts['all'] . ')',
                    'pending'  => 'Pending (' . $counts['pending'] . ')',
                    'approved' => 'Approved (' . $counts['approved'] . ')',
                    'rejected' => 'Rejected (' . $counts['rejected'] . ')',
                    'archived' => 'Archived (' . $counts['archived'] . ')',
                ];
                foreach ($tabs as $key => $label):
                    $href = 'messages.php?status=' . urlencode($key);
                    if ($search_query !== '') {
                        $href .= '&q=' . urlencode($search_query);
                    }
                    $isActive = ($status_filter === $key) ? 'active' : '';
                ?>
                    <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="tab-link <?php echo $isActive; ?>">
                        <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="messages.php" class="search-form">
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter, ENT_QUOTES, 'UTF-8'); ?>">
                <input
                    type="text"
                    name="q"
                    class="search-input"
                    placeholder="Search name, email, phone, subject..."
                    value="<?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?>"
                >
                <button type="submit" class="search-btn">Search</button>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID &amp; Date</th>
                        <th>Sender &amp; Contact</th>
                        <th>Subject &amp; Message</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($messages)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 30px;">
                                No contact messages found for this filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <?php
                            $msgId     = (int)($msg['id'] ?? 0);
                            $rawStatus = strtolower(trim((string)($msg['status'] ?? 'pending')));
                            $safeStatus = in_array($rawStatus, $allowed_statuses, true) ? $rawStatus : 'pending';
                            $phoneVal  = trim((string)($msg['phone'] ?? ''));
                            $emailVal  = trim((string)($msg['email'] ?? ''));
                            ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo $msgId; ?></strong><br>
                                    <span style="font-size: 0.76rem; color: var(--text-muted);">
                                        <?php echo htmlspecialchars((string)($msg['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars((string)($msg['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <?php if ($phoneVal !== ''): ?>
                                        <a href="tel:<?php echo htmlspecialchars($phoneVal, ENT_QUOTES, 'UTF-8'); ?>" class="contact-link">
                                            <?php echo htmlspecialchars($phoneVal, ENT_QUOTES, 'UTF-8'); ?>
                                        </a><br>
                                    <?php endif; ?>
                                    <?php if ($emailVal !== ''): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8'); ?>" class="contact-link">
                                            <?php echo htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color: var(--gold-primary);">
                                        <?php echo htmlspecialchars((string)($msg['subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                    </strong>
                                    <p style="margin: 6px 0 0; color: var(--text-muted); font-size: 0.85rem; max-width: 380px; word-break: break-word;">
                                        <?php echo nl2br(htmlspecialchars((string)($msg['message'] ?? ''), ENT_QUOTES, 'UTF-8')); ?>
                                    </p>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo htmlspecialchars($safeStatus, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($safeStatus, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="messages.php?status=<?php echo urlencode($status_filter); ?>&amp;q=<?php echo urlencode($search_query); ?>" class="action-group">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="msg_id" value="<?php echo $msgId; ?>">

                                        <?php if ($safeStatus !== 'approved'): ?>
                                            <button type="submit" name="action" value="approved" class="btn-action btn-approve" title="Approve">Approve</button>
                                        <?php endif; ?>
                                        <?php if ($safeStatus !== 'rejected'): ?>
                                            <button type="submit" name="action" value="rejected" class="btn-action btn-reject" title="Reject">Reject</button>
                                        <?php endif; ?>
                                        <?php if ($safeStatus !== 'archived'): ?>
                                            <button type="submit" name="action" value="archived" class="btn-action btn-archive" title="Archive">Archive</button>
                                        <?php endif; ?>
                                        <button
                                            type="submit"
                                            name="action"
                                            value="delete"
                                            class="btn-action btn-delete"
                                            onclick="return confirm('Are you sure you want to delete this message?');"
                                            title="Delete"
                                        >Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>