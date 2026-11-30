<?php
session_start();
require_once("../includes/db.php");
include_once("../includes/email_helper.php");

$full_name = $email = $mobile = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['fullname']);
    $email     = trim($_POST['email']);
    $password  = trim($_POST['password']);
    $mobile    = trim($_POST['mobile']);

    if (empty($full_name)) $errors[] = "Full Name is required!";
    if (empty($mobile) || !preg_match("/^[0-9]{10}$/", $mobile)) $errors[] = "Mobile must be 10 digits!";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email!";
    if (empty($password) || !preg_match("/^(?=.*[0-9])(?=.*[\W_]).{6,}$/", $password))
        $errors[] = "Password: min 6 chars, 1 number & 1 special char!";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Email already registered!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, mobile) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $full_name, $email, $hashedPassword, $mobile);

            if ($stmt->execute()) {
                $newUserId = $conn->insert_id;

                // Generate OTP for email verification (#10)
                $otp = rand(100000, 999999);
                $otpExpiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                $otpStmt = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=?, email_verified=0 WHERE id=?");
                $otpStmt->bind_param("ssi", $otp, $otpExpiry, $newUserId);
                $otpStmt->execute();
                $otpStmt->close();

                // Send OTP email
                $otpEmailBody = '
                <div style="font-family:Inter,Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;background:#fff;border-radius:16px;">
                    <h2 style="color:#1E293B;margin-bottom:8px;">Verify Your Email ✉️</h2>
                    <p style="color:#64748B;margin-bottom:24px;">Hi ' . htmlspecialchars($full_name) . ', use this code to verify your email:</p>
                    <div style="background:linear-gradient(135deg,#2563EB,#7C3AED);color:#fff;font-size:2rem;font-weight:800;text-align:center;padding:20px;border-radius:12px;letter-spacing:8px;margin-bottom:24px;">' . $otp . '</div>
                    <p style="color:#94A3B8;font-size:0.85rem;">This code expires in 10 minutes. If you didn\'t create an account, ignore this email.</p>
                </div>';
                @sendEmail($email, 'Your Verification Code — Readify', $otpEmailBody);

                // Redirect to OTP verification page
                echo "<script>window.location.href='verify_otp.php?email=" . urlencode($email) . "';</script>";
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body {
    min-height: 100vh; display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #1E3A5F 100%);
    padding: 24px;
  }
  .auth-container {
    display: flex; max-width: 920px; width: 100%;
    background: var(--bg-card); border-radius: var(--radius-xl);
    overflow: hidden; box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    animation: fadeInUp 0.6s ease;
  }
  .auth-visual {
    flex: 1; background: linear-gradient(135deg, #7C3AED 0%, var(--primary) 100%);
    padding: 48px; display: flex; flex-direction: column; justify-content: center;
    color: #fff;
  }
  .auth-visual h2 { color: #fff; font-size: 1.8rem; margin-bottom: 12px; }
  .auth-visual p { opacity: 0.85; font-size: 0.92rem; line-height: 1.7; margin-bottom: 24px; }
  .auth-visual ul { list-style: none; padding: 0; }
  .auth-visual ul li { padding: 8px 0; font-size: 0.88rem; opacity: 0.9; display: flex; align-items: center; gap: 10px; }
  .auth-visual ul li i { color: var(--accent-light); }
  .auth-form-wrap {
    flex: 1; padding: 40px; display: flex; flex-direction: column; justify-content: center;
  }
  .auth-form-wrap .logo {
    display: flex; align-items: center; gap: 8px; margin-bottom: 24px; text-decoration: none;
  }
  .auth-form-wrap .logo .logo-icon {
    width: 32px; height: 32px; background: var(--primary); border-radius: var(--radius-sm);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 0.9rem;
  }
  .auth-form-wrap .logo span { font-family: var(--font-serif); font-size: 1.2rem; font-weight: 700; color: var(--text-primary); }
  .auth-form-wrap h2 { font-family: var(--font-sans); font-size: 1.4rem; margin-bottom: 4px; }
  .auth-form-wrap .subtitle { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 24px; }
  .auth-field { margin-bottom: 16px; }
  .auth-field label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--text-primary); margin-bottom: 4px; }
  .auth-field .input-wrap { position: relative; }
  .auth-field input {
    width: 100%; padding: 11px 16px; border: 1.5px solid var(--border-color);
    border-radius: var(--radius-md); font-size: 0.88rem; font-family: var(--font-sans);
    color: var(--text-primary); background: var(--bg-secondary); outline: none;
    transition: all var(--transition-fast);
  }
  .auth-field input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.08); }
  .auth-field .toggle-pw {
    position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1rem;
  }
  .pw-strength {
    height: 3px; border-radius: 3px; margin-top: 6px; transition: all 0.3s;
    background: var(--gray-200);
  }
  .pw-strength .bar { height: 100%; border-radius: 3px; transition: width 0.3s, background 0.3s; width: 0; }
  .auth-submit {
    width: 100%; padding: 12px; background: var(--primary); color: #fff; border: none;
    border-radius: var(--radius-md); font-size: 0.92rem; font-weight: 600; cursor: pointer;
    transition: all var(--transition-normal); font-family: var(--font-sans); margin-top: 8px;
  }
  .auth-submit:hover { background: var(--primary-dark); transform: translateY(-1px); }
  .auth-divider { display: flex; align-items: center; gap: 12px; margin: 20px 0; color: var(--text-muted); font-size: 0.82rem; }
  .auth-divider::before, .auth-divider::after { content: ''; flex: 1; height: 1px; background: var(--border-color); }
  .google-btn {
    width: 100%; padding: 11px; background: var(--bg-secondary); border: 1.5px solid var(--border-color);
    border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 500; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    color: var(--text-primary); transition: all var(--transition-fast); font-family: var(--font-sans);
    text-decoration: none;
  }
  .google-btn:hover { border-color: var(--primary); background: var(--primary-50); }
  .auth-footer { text-align: center; margin-top: 20px; font-size: 0.85rem; color: var(--text-muted); }
  .auth-footer a { color: var(--primary); font-weight: 600; }
  .error-msg {
    background: #FEE2E2; color: #DC2626; padding: 10px 16px; border-radius: var(--radius-md);
    font-size: 0.82rem; font-weight: 500; margin-bottom: 12px;
    display: flex; align-items: center; gap: 8px;
  }
  @media (max-width: 768px) { .auth-visual { display: none; } .auth-container { max-width: 440px; } }
</style>
</head>
<body>

<div class="auth-container">
  <div class="auth-visual">
    <h2>Join the Readify Community</h2>
    <p>Create your account and get access to thousands of books from top authors worldwide.</p>
    <ul>
      <li><i class="fas fa-check-circle"></i> Browse 40+ curated books</li>
      <li><i class="fas fa-check-circle"></i> Track orders & manage wishlist</li>
      <li><i class="fas fa-check-circle"></i> Personalized recommendations</li>
      <li><i class="fas fa-check-circle"></i> Become a writer & publish</li>
    </ul>
  </div>

  <div class="auth-form-wrap">
    <a href="../pages/home.php" class="logo">
      <div class="logo-icon"><i class="fas fa-book-open"></i></div>
      <span>Readify</span>
    </a>
    <h2>Create Account</h2>
    <p class="subtitle">Fill in your details to get started</p>

    <?php if(!empty($errors)): ?>
      <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors[0]); ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php" novalidate>
      <div class="auth-field">
        <label>Full Name</label>
        <input type="text" name="fullname" placeholder="John Doe" value="<?= htmlspecialchars($full_name); ?>" required>
      </div>
      <div class="auth-field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($email); ?>" required>
      </div>
      <div class="auth-field">
        <label>Mobile Number</label>
        <input type="tel" name="mobile" placeholder="10-digit mobile number" value="<?= htmlspecialchars($mobile); ?>" required>
      </div>
      <div class="auth-field">
        <label>Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" placeholder="Min 6 chars, 1 number, 1 special char" required oninput="checkStrength(this.value)">
          <button type="button" class="toggle-pw" onclick="togglePw()"><i class="far fa-eye" id="pwIcon"></i></button>
        </div>
        <div class="pw-strength"><div class="bar" id="pwBar"></div></div>
      </div>

      <button type="submit" class="auth-submit">Create Account</button>
    </form>

    <div class="auth-divider">or sign up with</div>
    <a href="google_callback.php" class="google-btn">
      <img src="https://www.svgrepo.com/show/475656/google-color.svg" width="18" height="18" alt="Google">
      Sign up with Google
    </a>
    <div class="auth-footer">Already have an account? <a href="login.php">Sign in</a></div>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('password');
  const icon = document.getElementById('pwIcon');
  if(pw.type==='password'){pw.type='text';icon.classList.replace('fa-eye','fa-eye-slash');}
  else{pw.type='password';icon.classList.replace('fa-eye-slash','fa-eye');}
}
function checkStrength(pw) {
  const bar = document.getElementById('pwBar');
  let s = 0;
  if(pw.length >= 6) s++;
  if(/[0-9]/.test(pw)) s++;
  if(/[\W_]/.test(pw)) s++;
  if(pw.length >= 10) s++;
  const colors = ['#EF4444','#F59E0B','#10B981','#10B981'];
  const widths = ['25%','50%','75%','100%'];
  bar.style.width = widths[Math.max(0,s-1)] || '0';
  bar.style.background = colors[Math.max(0,s-1)] || '#EF4444';
}

// ===== AUTO-SAVE with localStorage =====
const SIGNUP_KEY = 'readify_user_signup';
const signupFields = ['fullname', 'email', 'mobile'];
document.addEventListener('DOMContentLoaded', () => {
  const saved = JSON.parse(localStorage.getItem(SIGNUP_KEY) || '{}');
  signupFields.forEach(name => {
    const el = document.querySelector('[name="'+name+'"]');
    if(el && saved[name] && !el.value) el.value = saved[name];
  });
});
document.querySelector('form').addEventListener('input', () => {
  const data = {};
  signupFields.forEach(name => {
    const el = document.querySelector('[name="'+name+'"]');
    if(el) data[name] = el.value;
  });
  localStorage.setItem(SIGNUP_KEY, JSON.stringify(data));
});
document.querySelector('form').addEventListener('submit', () => {
  localStorage.removeItem(SIGNUP_KEY);
});
</script>
</body>
</html>

