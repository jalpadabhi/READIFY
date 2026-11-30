<?php
session_start();
require_once("../includes/db.php");
include_once("../includes/email_helper.php");

$email = $_GET['email'] ?? $_POST['email'] ?? '';
$error = $success = '';
$verified = false;

// Handle OTP resend
if (isset($_POST['resend']) && !empty($email)) {
    $otp = rand(100000, 999999);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $stmt = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE email=? AND email_verified=0");
    $stmt->bind_param("sss", $otp, $expiry, $email);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        // Send OTP email
        $userName = '';
        $uq = $conn->prepare("SELECT full_name FROM users WHERE email=?");
        $uq->bind_param("s", $email); $uq->execute(); $uq->bind_result($userName); $uq->fetch(); $uq->close();

        $emailBody = '
        <div style="font-family:Inter,Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;background:#fff;border-radius:16px;">
            <h2 style="color:#1E293B;margin-bottom:8px;">Verify Your Email ✉️</h2>
            <p style="color:#64748B;margin-bottom:24px;">Hi ' . htmlspecialchars($userName) . ', use this code to verify your email:</p>
            <div style="background:linear-gradient(135deg,#2563EB,#7C3AED);color:#fff;font-size:2rem;font-weight:800;text-align:center;padding:20px;border-radius:12px;letter-spacing:8px;margin-bottom:24px;">' . $otp . '</div>
            <p style="color:#94A3B8;font-size:0.85rem;">This code expires in 10 minutes. If you didn\'t create an account, ignore this email.</p>
        </div>';
        sendEmail($email, 'Your Verification Code — Readify', $emailBody);
        $success = 'New OTP sent to your email!';
    } else {
        $error = 'Could not resend OTP. Email may already be verified.';
    }
    $stmt->close();
}

// Handle OTP verification
if (isset($_POST['otp']) && !isset($_POST['resend'])) {
    $otp = trim($_POST['otp']);
    $email = trim($_POST['email']);

    if (strlen($otp) !== 6 || !is_numeric($otp)) {
        $error = 'Please enter a valid 6-digit code';
    } else {
        $stmt = $conn->prepare("SELECT id, otp_code, otp_expiry FROM users WHERE email=? AND email_verified=0");
        $stmt->bind_param("s", $email); $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = 'Account not found or already verified.';
        } elseif ($user['otp_code'] !== $otp) {
            $error = 'Incorrect verification code. Please try again.';
        } elseif (strtotime($user['otp_expiry']) < time()) {
            $error = 'Code has expired. Please request a new one.';
        } else {
            // Verify email
            $update = $conn->prepare("UPDATE users SET email_verified=1, otp_code=NULL, otp_expiry=NULL WHERE id=?");
            $update->bind_param("i", $user['id']); $update->execute(); $update->close();
            $verified = true;
            $success = 'Email verified successfully! Redirecting to login...';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Email — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body {
    min-height:100vh; display:flex; align-items:center; justify-content:center;
    background:linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #1E3A5F 100%);
    padding:24px;
  }
  .verify-container {
    max-width:440px; width:100%; background:var(--bg-card);
    border-radius:var(--radius-xl); padding:48px 40px;
    box-shadow:0 25px 50px rgba(0,0,0,0.25);
    animation:fadeInUp 0.6s ease; text-align:center;
  }
  @keyframes fadeInUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

  .verify-icon {
    width:80px; height:80px; border-radius:50%; margin:0 auto 24px;
    background:linear-gradient(135deg,#2563EB,#7C3AED);
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:2rem;
  }
  .verify-container h2 { font-family:var(--font-sans); font-size:1.4rem; margin-bottom:8px; }
  .verify-container .subtitle { color:var(--text-muted); font-size:0.88rem; margin-bottom:32px; }
  .verify-container .subtitle strong { color:var(--primary); }

  .otp-inputs {
    display:flex; gap:8px; justify-content:center; margin-bottom:24px;
  }
  .otp-inputs input {
    width:48px; height:56px; border:2px solid var(--border-color);
    border-radius:var(--radius-md); text-align:center; font-size:1.3rem;
    font-weight:700; font-family:var(--font-sans); color:var(--text-primary);
    background:var(--bg-secondary); outline:none; transition:all 0.2s;
  }
  .otp-inputs input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.1); }

  .verify-btn {
    width:100%; padding:14px; background:var(--primary); color:#fff;
    border:none; border-radius:var(--radius-md); font-size:0.95rem;
    font-weight:600; cursor:pointer; font-family:var(--font-sans);
    transition:all 0.2s; margin-bottom:16px;
  }
  .verify-btn:hover { background:var(--primary-dark); transform:translateY(-1px); }
  .verify-btn:disabled { opacity:0.5; cursor:not-allowed; }

  .resend-row { display:flex; align-items:center; justify-content:center; gap:8px; font-size:0.85rem; color:var(--text-muted); }
  .resend-row button { background:none; border:none; color:var(--primary); font-weight:600; cursor:pointer; font-family:var(--font-sans); font-size:0.85rem; }
  .resend-row button:hover { text-decoration:underline; }

  .alert { padding:12px 16px; border-radius:var(--radius-md); font-size:0.85rem; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:8px; text-align:left; }
  .alert-success { background:#D1FAE5; color:#059669; }
  .alert-error { background:#FEE2E2; color:#DC2626; }

  .success-check {
    width:80px; height:80px; border-radius:50%; margin:0 auto 24px;
    background:linear-gradient(135deg,#10B981,#059669);
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:2.5rem;
    animation:checkPop 0.5s ease;
  }
  @keyframes checkPop { 0% { transform:scale(0); } 50% { transform:scale(1.2); } 100% { transform:scale(1); } }

  .back-link { display:block; margin-top:20px; color:var(--text-muted); font-size:0.85rem; }
  .back-link a { color:var(--primary); font-weight:600; }
</style>
</head>
<body>

<div class="verify-container">
  <?php if($verified): ?>
    <div class="success-check"><i class="fas fa-check"></i></div>
    <h2>Email Verified! 🎉</h2>
    <p class="subtitle">Your account is all set. You can now sign in.</p>
    <a href="login.php" class="verify-btn" style="display:block;text-align:center;text-decoration:none;">Go to Login</a>
    <script>setTimeout(function(){ window.location.href = 'login.php'; }, 3000);</script>
  <?php else: ?>
    <div class="verify-icon"><i class="fas fa-envelope-open-text"></i></div>
    <h2>Verify Your Email</h2>
    <p class="subtitle">We've sent a 6-digit code to<br><strong><?= htmlspecialchars($email); ?></strong></p>

    <?php if($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error; ?></div><?php endif; ?>
    <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success; ?></div><?php endif; ?>

    <form method="POST" id="otpForm">
      <input type="hidden" name="email" value="<?= htmlspecialchars($email); ?>">
      <input type="hidden" name="otp" id="otpHidden">
      <div class="otp-inputs">
        <input type="text" maxlength="1" class="otp-digit" autofocus>
        <input type="text" maxlength="1" class="otp-digit">
        <input type="text" maxlength="1" class="otp-digit">
        <input type="text" maxlength="1" class="otp-digit">
        <input type="text" maxlength="1" class="otp-digit">
        <input type="text" maxlength="1" class="otp-digit">
      </div>
      <button type="submit" class="verify-btn" id="verifyBtn">Verify Email</button>
    </form>

    <div class="resend-row">
      <span>Didn't receive it?</span>
      <form method="POST" style="display:inline;">
        <input type="hidden" name="email" value="<?= htmlspecialchars($email); ?>">
        <button type="submit" name="resend" value="1">Resend Code</button>
      </form>
    </div>

    <div class="back-link">Already verified? <a href="login.php">Sign in</a></div>
  <?php endif; ?>
</div>

<script>
// Auto-advance OTP inputs
const digits = document.querySelectorAll('.otp-digit');
digits.forEach((input, idx) => {
  input.addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '');
    if (this.value && idx < digits.length - 1) digits[idx + 1].focus();
    updateHidden();
  });
  input.addEventListener('keydown', function(e) {
    if (e.key === 'Backspace' && !this.value && idx > 0) {
      digits[idx - 1].focus();
      digits[idx - 1].value = '';
    }
  });
  input.addEventListener('paste', function(e) {
    e.preventDefault();
    const paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
    for (let i = 0; i < Math.min(paste.length, 6); i++) {
      digits[i].value = paste[i];
    }
    if (paste.length >= 6) digits[5].focus();
    updateHidden();
  });
});

function updateHidden() {
  let otp = '';
  digits.forEach(d => otp += d.value);
  document.getElementById('otpHidden').value = otp;
}

document.getElementById('otpForm')?.addEventListener('submit', function(e) {
  updateHidden();
  if (document.getElementById('otpHidden').value.length !== 6) {
    e.preventDefault();
    alert('Please enter all 6 digits');
  }
});
</script>
</body>
</html>
