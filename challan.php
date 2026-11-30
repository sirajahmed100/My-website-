<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/includes/auth.php';

function generateUniqueChallanId(string $prefix = 'TA'): string
{
    $datePart   = date('Ymd');
    $randomPart = strtoupper(bin2hex(random_bytes(4)));
    $microPart  = substr(str_replace('.', '', (string)microtime(true)), -4);
    return $prefix . '-' . $datePart . '-' . $randomPart . $microPart;
}

$freshChallanId = generateUniqueChallanId('TA');
$_SESSION['last_generated_challan_id'] = $freshChallanId;

$challanId      = htmlspecialchars($freshChallanId, ENT_QUOTES, 'UTF-8');
$jazzcashNumber = '03047973761';
$jazzcashName   = 'Siraj Ahmed';

$studentName  = trim((string)($_GET['name'] ?? ''));
$fatherName   = trim((string)($_GET['father'] ?? ''));
$phoneNumber  = trim((string)($_GET['phone'] ?? ''));
$programSlug  = trim((string)($_GET['program'] ?? 'beginner'));
$feeAmountRaw = trim((string)($_GET['fee'] ?? '1500'));
$feeAmount    = is_numeric($feeAmountRaw) ? number_format((float)$feeAmountRaw, 0) : htmlspecialchars($feeAmountRaw, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Challan — Times Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #030712;
            color: #f8fafc;
            padding: 28px 16px;
        }
        .challan-wrapper {
            max-width: 740px;
            margin: 0 auto;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            border: none;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-gold { background: linear-gradient(135deg, #f59e0b, #ea580c); color: #030712; }
        .btn-dark { background: #0d1b30; color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); }

        .slip-card {
            background: #0d1b30;
            border: 2px solid #f59e0b;
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.6);
        }

        .top-academy-header {
            display: grid;
            grid-template-columns: 84px 1fr 84px;
            align-items: center;
            gap: 12px;
            padding-bottom: 16px;
            margin-bottom: 18px;
            border-bottom: 2px solid rgba(245, 158, 11, 0.55);
        }
        .challan-logo-box {
            width: 80px;
            height: 80px;
            border-radius: 14px;
            background: #ffffff;
            border: 2px solid #f59e0b;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .challan-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .academy-center-title {
            text-align: center;
        }
        .academy-title-main {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 900;
            color: #f8fafc;
        }
        .academy-sub-institute {
            margin-top: 4px;
            font-size: 0.9rem;
            font-weight: 700;
            color: #fbbf24;
        }
        .academy-location-line {
            margin-top: 2px;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .slip-meta-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px dashed rgba(148, 163, 184, 0.35);
            padding-bottom: 14px;
            margin-bottom: 20px;
            gap: 12px;
        }
        .challan-id-row {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 4px;
        }
        .challan-id-text {
            font-size: 1.05rem;
            font-weight: 800;
            color: #f59e0b;
        }
        .copy-challan-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid rgba(245, 158, 11, 0.45);
            background: rgba(245, 158, 11, 0.14);
            color: #fbbf24;
            cursor: pointer;
            font-size: 0.82rem;
            padding: 0;
        }
        .copy-challan-btn:hover {
            background: #f59e0b;
            color: #030712;
        }
        .copy-feedback {
            font-size: 0.75rem;
            color: #34d399;
            font-weight: 700;
            min-height: 16px;
            margin-top: 2px;
        }

        .slip-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 20px;
        }
        .info-box {
            background: rgba(3, 7, 18, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 12px 14px;
        }
        .info-label { font-size: 0.76rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-val { font-size: 0.98rem; font-weight: 700; margin-top: 4px; color: #f8fafc; }
        .fee-highlight { color: #fbbf24; font-size: 1.2rem; }
        .note-box {
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.4);
            border-radius: 12px;
            padding: 14px;
            font-size: 0.86rem;
            color: #fde68a;
            line-height: 1.6;
        }

        @media (max-width: 640px) {
            .top-academy-header {
                grid-template-columns: 64px 1fr 64px;
            }
            .challan-logo-box {
                width: 64px;
                height: 64px;
            }
            .academy-title-main {
                font-size: 1.35rem;
            }
            .slip-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page { margin: 12mm; }
            body { background: #ffffff; color: #000000; padding: 0; }
            .no-print, .copy-challan-btn, .copy-feedback { display: none !important; }
            .slip-card {
                background: #ffffff;
                color: #000000;
                border: 2px solid #000000;
                box-shadow: none;
                border-radius: 6px;
                padding: 20px;
            }
            .top-academy-header {
                border-bottom: 2px solid #000000;
            }
            .academy-title-main, .academy-sub-institute, .academy-location-line {
                color: #000000;
            }
            .challan-logo-box {
                border: 1.5px solid #000000;
                background: #ffffff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .info-box { background: #f8fafc; border-color: #cbd5e1; }
            .info-val, .fee-highlight, .note-box { color: #000000; background: #f1f5f9; border-color: #94a3b8; }
        }
    </style>
</head>
<body>
<div class="challan-wrapper">
    <div class="toolbar no-print">
        <a href="admissions.php" class="btn btn-dark">
            <i class="fa-solid fa-arrow-left"></i> Back to Admission Form
        </a>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query($_GET), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-dark">
                <i class="fa-solid fa-rotate"></i> Generate New ID
            </a>
            <button type="button" onclick="window.print();" class="btn btn-gold">
                <i class="fa-solid fa-print"></i> Print Challan Slip
            </button>
        </div>
    </div>

    <div class="slip-card">
        <div class="top-academy-header">
            <div class="challan-logo-box">
                <img
                    src="assets/images/times-academy-logo.png"
                    alt="Times Academy Logo"
                    onerror="if(!this.dataset.fb){this.dataset.fb='1';this.src='assets/images/logo.png';}else{this.style.display='none';}"
                >
            </div>
            <div class="academy-center-title">
                <h1 class="academy-title-main">Times Academy</h1>
                <div class="academy-sub-institute">Times School &amp; Academy • English Language Institute</div>
                <div class="academy-location-line">Sariab Road, Quetta</div>
            </div>
            <div></div>
        </div>

        <div class="slip-meta-bar">
            <div>
                <div style="font-size: 1.02rem; font-weight: 800; color: #38bdf8;">One-Time Fee Challan Slip</div>
                <div style="font-size: 0.8rem; color: #94a3b8; margin-top: 2px;">Status: Unpaid / Pending Verification</div>
            </div>
            <div style="text-align: right;">
                <div class="info-label">Challan ID</div>
                <div class="challan-id-row">
                    <span class="challan-id-text" id="challanIdValue"><?php echo $challanId; ?></span>
                    <button type="button" class="copy-challan-btn" id="copyChallanBtn" title="Copy Challan ID" aria-label="Copy Challan ID">
                        <i class="fa-regular fa-copy" id="copyChallanIcon"></i>
                    </button>
                </div>
                <div class="copy-feedback" id="copyFeedback"></div>
            </div>
        </div>

        <div class="slip-grid">
            <div class="info-box">
                <div class="info-label">Official JazzCash Account</div>
                <div class="info-val"><?php echo htmlspecialchars($jazzcashNumber, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($jazzcashName, ENT_QUOTES, 'UTF-8'); ?>)</div>
            </div>
            <div class="info-box">
                <div class="info-label">Fee Amount</div>
                <div class="info-val fee-highlight">Rs. <?php echo $feeAmount; ?></div>
            </div>
            <div class="info-box">
                <div class="info-label">Student Name</div>
                <div class="info-val"><?php echo $studentName !== '' ? htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') : '______________________'; ?></div>
            </div>
            <div class="info-box">
                <div class="info-label">Father Name</div>
                <div class="info-val"><?php echo $fatherName !== '' ? htmlspecialchars($fatherName, ENT_QUOTES, 'UTF-8') : '______________________'; ?></div>
            </div>
            <div class="info-box">
                <div class="info-label">Phone / WhatsApp</div>
                <div class="info-val"><?php echo $phoneNumber !== '' ? htmlspecialchars($phoneNumber, ENT_QUOTES, 'UTF-8') : '______________________'; ?></div>
            </div>
            <div class="info-box">
                <div class="info-label">Course / Level</div>
                <div class="info-val"><?php echo htmlspecialchars(strtoupper($programSlug), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        </div>

        <div class="note-box">
            <strong>Payment Note:</strong> Pay the fee to <strong>JazzCash <?php echo htmlspecialchars($jazzcashNumber, ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($jazzcashName, ENT_QUOTES, 'UTF-8'); ?>)</strong>, enter Challan ID <strong><?php echo $challanId; ?></strong> (or TID) with receipt proof in the admission form, and wait for admin verification.
        </div>
    </div>
</div>

<script>
(function () {
    const copyBtn = document.getElementById('copyChallanBtn');
    const idEl = document.getElementById('challanIdValue');
    const iconEl = document.getElementById('copyChallanIcon');
    const feedbackEl = document.getElementById('copyFeedback');

    if (!copyBtn || !idEl) return;

    function showCopiedState() {
        if (iconEl) iconEl.className = 'fa-solid fa-check';
        if (feedbackEl) feedbackEl.textContent = 'Copied';
        setTimeout(function () {
            if (iconEl) iconEl.className = 'fa-regular fa-copy';
            if (feedbackEl) feedbackEl.textContent = '';
        }, 1800);
    }

    copyBtn.addEventListener('click', function () {
        const text = (idEl.textContent || '').trim();
        if (!text) return;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(showCopiedState).catch(function () {
                fallbackCopy(text);
            });
        } else {
            fallbackCopy(text);
        }
    });

    function fallbackCopy(text) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.setAttribute('readonly', '');
        temp.style.position = 'absolute';
        temp.style.left = '-9999px';
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            showCopiedState();
        } catch (e) {}
        document.body.removeChild(temp);
    }
})();
</script>
</body>
</html>
