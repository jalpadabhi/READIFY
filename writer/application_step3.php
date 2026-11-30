<?php
session_start();
include("../includes/db.php");
include_once("../includes/email_helper.php");

// Must have writer app session
if (!isset($_SESSION['writer_app_id'])) {
    header("Location: register.php");
    exit;
}

$app_id = $_SESSION['writer_app_id'];
$error = $success = '';

// Load application data
$app = [];
$stmt = $conn->prepare("SELECT * FROM writer_applications WHERE id=?");
$stmt->bind_param("i", $app_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $app = $result->fetch_assoc();
}
$stmt->close();

// Must have completed step 2 (pen_name and bio are the required fields from step 2)
if (empty($app['pen_name']) || empty($app['bio'])) {
    header("Location: application_step2.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $agree = isset($_POST['agree_terms']) ? 1 : 0;

    if (!$agree) {
        $error = "You must agree to the Terms & Conditions to submit your application.";
    } else {
        // Update application: mark as submitted
        $status = 'pending';
        $step = 3;
        $upd = $conn->prepare("UPDATE writer_applications SET agreed_terms=?, application_step=?, status=? WHERE id=?");
        $upd->bind_param("iisi", $agree, $step, $status, $app_id);

        if ($upd->execute()) {
            // === SEND EMAIL TO ADMIN ===
            $adminEmail = loadEnv()['SMTP_USER'] ?? 'admin@readify.com';
            $adminLink = 'http://' . $_SERVER['HTTP_HOST'] . '/demo/admin/manage_writer.php';

            $detailsHtml = '
            <table style="width:100%;border-collapse:collapse;margin:16px 0;">
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Full Name</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['full_name']) . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Pen Name</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['pen_name']) . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Email</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['email']) . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Phone</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['phone'] ?? 'N/A') . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Address</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['address'] ?? 'N/A') . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Bio</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['bio']) . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Location</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars(($app['city'] ?? '') . ', ' . ($app['country'] ?? 'N/A')) . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">UPI ID</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['upi_id'] ?? 'N/A') . '</td></tr>
                <tr><td style="padding:8px 12px;font-weight:600;color:#64748B;border-bottom:1px solid #E2E8F0;">Experience</td><td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;">' . htmlspecialchars($app['experience'] ?? 'N/A') . '</td></tr>
            </table>';

            $adminEmailBody = buildEmailTemplate(
                '✍️ New Writer Application — ' . htmlspecialchars($app['full_name']),
                '<p>A new writer has submitted their application on Readify. Please review the details below:</p>'
                . $detailsHtml
                . '<p>Please review and approve or reject this application from the admin panel.</p>',
                'Review Application', $adminLink
            );
            sendEmail($adminEmail, 'New Writer Application — ' . $app['full_name'], $adminEmailBody);

            // Admin notification
            addNotification($conn, null, null, 'info', 'New Writer Application ✍️',
                $app['full_name'] . ' (Pen: ' . $app['pen_name'] . ') has applied to become a writer. Please review.');

            // Writer notification
            addNotification($conn, null, $app_id, 'info', 'Application Submitted ✅',
                'Your writer application has been submitted successfully. Our admin team will review it shortly.');

            // Writer confirmation email
            $writerEmailBody = buildEmailTemplate(
                '📝 Application Received!',
                '<p>Hello ' . htmlspecialchars($app['full_name']) . ',</p>
                <p>Thank you for applying to become a writer on Readify! We have received your application with the following details:</p>
                <p><strong>Pen Name:</strong> ' . htmlspecialchars($app['pen_name']) . '<br>
                <strong>Location:</strong> ' . htmlspecialchars(($app['city'] ?? '') . ', ' . ($app['country'] ?? '')) . '</p>
                <p>Our admin team will review your application and get back to you within 2-3 business days.</p>
                <p style="padding:16px;background:#EFF6FF;border-radius:8px;border-left:4px solid #2563EB;">
                    You will receive an email notification once your application has been reviewed.
                </p>'
            );
            sendEmail($app['email'], 'Writer Application Received — Readify', $writerEmailBody);

            // Clear session
            unset($_SESSION['writer_app_id'], $_SESSION['writer_app_email'], $_SESSION['writer_app_name']);

            $success = "Your application has been submitted successfully! You'll receive an email once our admin team reviews it.";
        } else {
            $error = "Submission failed. Please try again.";
        }
        $upd->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Writer Application — Step 3</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { min-height:100vh; background:linear-gradient(135deg,#0F172A,#1E293B,#312E81); padding:24px 16px; display:flex; justify-content:center; }
  .step-container { max-width:720px; width:100%; margin:0 auto; }

  /* Progress Bar */
  .progress-wrap { display:flex; align-items:center; justify-content:center; gap:0; margin-bottom:32px; padding:24px; background:rgba(255,255,255,0.06); border-radius:var(--radius-xl); backdrop-filter:blur(10px); }
  .p-step { display:flex; align-items:center; gap:8px; }
  .p-step .circle { width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.85rem; font-weight:700; border:2px solid rgba(255,255,255,0.2); color:rgba(255,255,255,0.4); transition:all 0.3s; }
  .p-step.done .circle { background:#10B981; color:#fff; border-color:#10B981; }
  .p-step.active .circle { background:#7C3AED; color:#fff; border-color:#7C3AED; box-shadow:0 0 0 4px rgba(124,58,237,0.3); }
  .p-step .lbl { font-size:0.8rem; color:rgba(255,255,255,0.5); font-weight:500; }
  .p-step.done .lbl, .p-step.active .lbl { color:#fff; }
  .p-line { width:60px; height:2px; background:rgba(255,255,255,0.15); margin:0 8px; }
  .p-line.done { background:#10B981; }

  .form-card { background:var(--bg-card); border-radius:var(--radius-xl); padding:36px; box-shadow:0 25px 50px rgba(0,0,0,0.25); animation:fadeInUp 0.5s ease; }
  .form-card h2 { font-size:1.4rem; margin-bottom:4px; color:var(--text-primary); }
  .form-card .subtitle { color:var(--text-muted); font-size:0.85rem; margin-bottom:28px; }

  .terms-section { margin-bottom:24px; }
  .terms-section h3 { font-size:0.95rem; font-weight:700; color:var(--text-primary); margin-bottom:12px; display:flex; align-items:center; gap:8px; }
  .terms-section h3 i { color:#7C3AED; }
  .terms-box { background:var(--bg-secondary); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:20px; max-height:300px; overflow-y:auto; }
  .terms-box ul { list-style:none; padding:0; margin:0; }
  .terms-box ul li { padding:10px 0; border-bottom:1px solid var(--border-color); font-size:0.85rem; color:var(--text-secondary); display:flex; align-items:flex-start; gap:10px; line-height:1.6; }
  .terms-box ul li:last-child { border-bottom:none; }
  .terms-box ul li i { color:#7C3AED; margin-top:3px; flex-shrink:0; }

  .highlight-box { background:linear-gradient(135deg, rgba(124,58,237,0.08), rgba(79,70,229,0.08)); border:1px solid rgba(124,58,237,0.2); border-radius:var(--radius-md); padding:16px 20px; margin:20px 0; }
  .highlight-box h4 { font-size:0.88rem; font-weight:700; color:#7C3AED; margin-bottom:8px; }
  .highlight-box p { font-size:0.82rem; color:var(--text-secondary); line-height:1.6; margin:0; }

  .agree-wrap { display:flex; align-items:flex-start; gap:12px; padding:20px; background:var(--bg-secondary); border-radius:var(--radius-md); border:1.5px solid var(--border-color); margin:24px 0; transition:all 0.2s; cursor:pointer; }
  .agree-wrap:hover { border-color:#7C3AED; }
  .agree-wrap input[type="checkbox"] { width:20px; height:20px; accent-color:#7C3AED; margin-top:2px; flex-shrink:0; cursor:pointer; }
  .agree-wrap label { font-size:0.88rem; color:var(--text-primary); line-height:1.5; cursor:pointer; }

  .btn-row { display:flex; gap:12px; margin-top:24px; }
  .btn-submit { flex:1; padding:14px; background:linear-gradient(135deg,#7C3AED,#4F46E5); color:#fff; border:none; border-radius:var(--radius-md); font-size:0.95rem; font-weight:700; cursor:pointer; transition:all 0.3s; font-family:var(--font-sans); display:flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 16px rgba(124,58,237,0.3); }
  .btn-submit:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(124,58,237,0.4); }
  .btn-submit:disabled { opacity:0.5; cursor:not-allowed; transform:none; box-shadow:none; }
  .btn-back { padding:14px 24px; background:var(--bg-secondary); color:var(--text-primary); border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.95rem; font-weight:500; cursor:pointer; font-family:var(--font-sans); text-decoration:none; display:flex; align-items:center; gap:6px; }

  .alert { padding:14px 20px; border-radius:var(--radius-md); font-size:0.88rem; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
  .alert-success { background:#D1FAE5; color:#059669; }
  .alert-error { background:#FEE2E2; color:#DC2626; }

  .success-card { text-align:center; padding:48px 32px; }
  .success-card .success-icon { width:72px; height:72px; background:#D1FAE5; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; }
  .success-card .success-icon i { font-size:1.8rem; color:#059669; }
  .success-card h2 { font-size:1.4rem; color:var(--text-primary); margin-bottom:8px; }
  .success-card p { color:var(--text-muted); font-size:0.9rem; line-height:1.6; max-width:500px; margin:0 auto 24px; }
  .success-card a { display:inline-flex; align-items:center; gap:8px; padding:12px 28px; background:#7C3AED; color:#fff; text-decoration:none; border-radius:var(--radius-md); font-weight:600; font-size:0.9rem; transition:all 0.2s; }
  .success-card a:hover { background:#6D28D9; }
</style>
</head>
<body>
<div class="step-container">
  <!-- Progress Bar -->
  <div class="progress-wrap">
    <div class="p-step done"><div class="circle"><i class="fas fa-check"></i></div><span class="lbl">Account</span></div>
    <div class="p-line done"></div>
    <div class="p-step done"><div class="circle"><i class="fas fa-check"></i></div><span class="lbl">Profile & Book</span></div>
    <div class="p-line done"></div>
    <div class="p-step active"><div class="circle">3</div><span class="lbl">Terms</span></div>
  </div>

  <div class="form-card">
    <?php if($success): ?>
      <div class="success-card">
        <div class="success-icon"><i class="fas fa-check"></i></div>
        <h2>Application Submitted! 🎉</h2>
        <p><?= htmlspecialchars($success); ?></p>
        <a href="../pages/home.php"><i class="fas fa-home"></i> Back to Home</a>
      </div>
    <?php else: ?>
      <h2><i class="fas fa-file-signature" style="color:#7C3AED;margin-right:8px;"></i>Step 3: Terms & Submission</h2>
      <p class="subtitle">Review our terms and submit your application</p>

      <?php if($error): ?>
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <div class="terms-section">
        <h3><i class="fas fa-percentage"></i> Commission & Earnings</h3>
        <div class="highlight-box">
          <h4>💰 You Keep 75–80% of Every Sale!</h4>
          <p>Readify charges a platform commission of 20–25% per sale. This covers payment processing, hosting, marketing support, and customer service. You receive the remaining 75-80% as royalties.</p>
        </div>
      </div>

      <div class="terms-section">
        <h3><i class="fas fa-scroll"></i> Platform Rules & Terms</h3>
        <div class="terms-box">
          <ul>
            <li><i class="fas fa-calendar-alt"></i> <strong>Payment Cycle:</strong> Earnings are calculated monthly and paid out by the 10th of each month for the previous month's sales.</li>
            <li><i class="fas fa-wallet"></i> <strong>Minimum Withdrawal:</strong> You must have a minimum balance of ₹500 to request a withdrawal.</li>
            <li><i class="fas fa-money-bill-wave"></i> <strong>Withdrawal Method:</strong> Payments are made via UPI or bank transfer. You can update your payment info from your dashboard.</li>
            <li><i class="fas fa-book-open"></i> <strong>Content Policy:</strong> All books must be original work. Plagiarized or copyrighted content will result in immediate removal and account suspension.</li>
            <li><i class="fas fa-shield-alt"></i> <strong>Review Process:</strong> All submitted books are reviewed by our admin team before being published to ensure quality standards.</li>
            <li><i class="fas fa-ban"></i> <strong>Prohibited Content:</strong> No offensive, illegal, or misleading content. No spam or AI-generated-only content without significant editing.</li>
            <li><i class="fas fa-edit"></i> <strong>Book Updates:</strong> You can request updates to your published books. Changes are reviewed by the admin team before going live.</li>
            <li><i class="fas fa-trash-alt"></i> <strong>Book Removal:</strong> You can request deletion of your books at any time. Pending orders will be fulfilled before removal.</li>
            <li><i class="fas fa-chart-line"></i> <strong>Analytics:</strong> You have access to a dashboard showing sales data, earnings, and reader engagement metrics.</li>
            <li><i class="fas fa-gavel"></i> <strong>Dispute Resolution:</strong> Any disputes regarding payments or content will be handled by the Readify admin team with a fair review process.</li>
          </ul>
        </div>
      </div>

      <form method="POST" id="step3Form">
        <div class="agree-wrap" id="agreeWrap">
          <input type="checkbox" name="agree_terms" id="agree_terms" value="1" onchange="toggleSubmit()">
          <label for="agree_terms">I have read and agree to the <strong>Terms & Conditions</strong>, <strong>Commission Structure (20-25%)</strong>, and <strong>Platform Rules</strong> of Readify. I understand that my application will be reviewed by the admin team.</label>
        </div>

        <div class="btn-row">
          <a href="application_step2.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
          <button type="submit" class="btn-submit" id="submitBtn" disabled><i class="fas fa-paper-plane"></i> Submit Application</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<script>
function toggleSubmit() {
  const cb = document.getElementById('agree_terms');
  const btn = document.getElementById('submitBtn');
  if(btn) btn.disabled = !cb.checked;
}

// Fix: Only toggle checkbox when clicking wrapper div (not the checkbox itself)
document.getElementById('agreeWrap').addEventListener('click', function(e) {
  if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'LABEL') {
    document.getElementById('agree_terms').click();
  }
});

// Client-side validation on form submit
document.getElementById('step3Form').addEventListener('submit', function(e) {
  const cb = document.getElementById('agree_terms');
  if (!cb.checked) {
    e.preventDefault();
    alert('Please accept the Terms & Conditions to submit your application.');
    return false;
  }
});
</script>
</body>
</html>
