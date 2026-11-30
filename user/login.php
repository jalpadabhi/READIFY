<?php
session_start();
include("../includes/db.php");

$redirect = isset($_GET['redirect']) && !empty($_GET['redirect']) ? $_GET['redirect'] : '../pages/home.php';
$email = $password = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid Email required!";
    if (empty($password)) $errors[] = "Password is required!";

    if (empty($errors)) {
        $email = strtolower($email);

        // Admin login
        if ($email === "admin123@gmail.com" && $password === "Book_Admin@123") {
            $_SESSION['admin'] = true;
            $_SESSION['full_name'] = "Admin";
            header("Location: ../admin/dashboard.php");
            exit;
        }

        // Normal user login
        $stmt = $conn->prepare("SELECT id, full_name, password, email_verified FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $full_name, $hashedPassword, $emailVerified);
            $stmt->fetch();

            if (password_verify($password, $hashedPassword)) {
                // Check email verification (#10)
                if (isset($emailVerified) && $emailVerified == 0) {
                    // Generate new OTP and redirect to verify
                    include_once("../includes/email_helper.php");
                    $otp = rand(100000, 999999);
                    $otpExpiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    $otpStmt = $conn->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?");
                    $otpStmt->bind_param("ssi", $otp, $otpExpiry, $id);
                    $otpStmt->execute(); $otpStmt->close();

                    $otpEmailBody = '<div style="font-family:Inter,Arial,sans-serif;max-width:480px;margin:0 auto;padding:32px;background:#fff;border-radius:16px;"><h2 style="color:#1E293B;margin-bottom:8px;">Verify Your Email ✉️</h2><p style="color:#64748B;margin-bottom:24px;">Hi ' . htmlspecialchars($full_name) . ', use this code to verify your email:</p><div style="background:linear-gradient(135deg,#2563EB,#7C3AED);color:#fff;font-size:2rem;font-weight:800;text-align:center;padding:20px;border-radius:12px;letter-spacing:8px;margin-bottom:24px;">' . $otp . '</div><p style="color:#94A3B8;font-size:0.85rem;">This code expires in 10 minutes.</p></div>';
                    @sendEmail($email, 'Your Verification Code — Readify', $otpEmailBody);

                    echo "<script>alert('Please verify your email first. We\\'ve sent a new code.');window.location.href='verify_otp.php?email=" . urlencode($email) . "';</script>";
                    exit;
                }

                $_SESSION['user_id'] = $id;
                $_SESSION['full_name'] = $full_name;

                $ip = $_SERVER['REMOTE_ADDR'];
                $agent = $_SERVER['HTTP_USER_AGENT'];
                $log_stmt = $conn->prepare("INSERT INTO user_logs (user_id, email, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                $log_stmt->bind_param("isss", $id, $email, $ip, $agent);
                $log_stmt->execute();
                $_SESSION['log_id'] = $conn->insert_id;
                $log_stmt->close();

                echo "<script>window.location.href='".htmlspecialchars($redirect)."';</script>";
                exit;
            } else {
                $errors[] = "Incorrect password!";
            }
        } else {
            echo "<script>alert('No account found. Please sign up first!');window.location.href='signup.php';</script>";
            exit;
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
<title>Login — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0F172A 0%, #1E293B 50%, #1E3A5F 100%);
    padding: 24px;
  }
  .auth-container {
    display: flex;
    max-width: 900px;
    width: 100%;
    background: var(--bg-card);
    border-radius: var(--radius-xl);
    overflow: hidden;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    animation: fadeInUp 0.6s ease;
  }
  .auth-visual {
    flex: 1;
    background: linear-gradient(135deg, var(--primary) 0%, #7C3AED 100%);
    padding: 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: #fff;
    min-height: 500px;
  }
  .auth-visual h2 { color: #fff; font-size: 2rem; margin-bottom: 12px; }
  .auth-visual p { opacity: 0.85; font-size: 0.95rem; line-height: 1.7; margin-bottom: 32px; }
  .auth-visual .stats-row { display: flex; gap: 24px; }
  .auth-visual .stat { text-align: center; }
  .auth-visual .stat h3 { color: #fff; font-family: var(--font-sans); font-size: 1.5rem; margin-bottom: 2px; }
  .auth-visual .stat p { font-size: 0.78rem; opacity: 0.7; margin: 0; }

  .auth-form-wrap {
    flex: 1;
    padding: 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .auth-form-wrap .logo {
    display: flex; align-items: center; gap: 8px;
    margin-bottom: 32px; text-decoration: none;
  }
  .auth-form-wrap .logo .logo-icon {
    width: 32px; height: 32px;
    background: var(--primary); border-radius: var(--radius-sm);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 0.9rem;
  }
  .auth-form-wrap .logo span {
    font-family: var(--font-serif); font-size: 1.2rem; font-weight: 700; color: var(--text-primary);
  }
  .auth-form-wrap h2 {
    font-family: var(--font-sans); font-size: 1.5rem; margin-bottom: 6px;
  }
  .auth-form-wrap .subtitle {
    color: var(--text-muted); font-size: 0.88rem; margin-bottom: 28px;
  }
  .auth-field {
    margin-bottom: 20px;
  }
  .auth-field label {
    display: block; font-size: 0.82rem; font-weight: 600;
    color: var(--text-primary); margin-bottom: 6px;
  }
  .auth-field .input-wrap {
    position: relative;
  }
  .auth-field input {
    width: 100%; padding: 12px 16px;
    border: 1.5px solid var(--border-color);
    border-radius: var(--radius-md);
    font-size: 0.9rem; font-family: var(--font-sans);
    color: var(--text-primary); background: var(--bg-secondary);
    outline: none; transition: all var(--transition-fast);
  }
  .auth-field input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.08);
  }
  .auth-field .toggle-pw {
    position: absolute; right: 12px; top: 50%;
    transform: translateY(-50%); background: none; border: none;
    color: var(--text-muted); cursor: pointer; font-size: 1rem;
  }
  .auth-options {
    display: flex; justify-content: space-between; align-items: center;
    font-size: 0.82rem; margin-bottom: 24px;
  }
  .auth-options label { display: flex; align-items: center; gap: 6px; color: var(--text-secondary); cursor: pointer; }
  .auth-options a { color: var(--primary); font-weight: 500; }
  .auth-submit {
    width: 100%; padding: 13px;
    background: var(--primary); color: #fff; border: none;
    border-radius: var(--radius-md); font-size: 0.95rem; font-weight: 600;
    cursor: pointer; transition: all var(--transition-normal);
    font-family: var(--font-sans);
  }
  .auth-submit:hover { background: var(--primary-dark); transform: translateY(-1px); }
  .auth-divider {
    display: flex; align-items: center; gap: 12px;
    margin: 24px 0; color: var(--text-muted); font-size: 0.82rem;
  }
  .auth-divider::before, .auth-divider::after {
    content: ''; flex: 1; height: 1px; background: var(--border-color);
  }
  .google-btn {
    width: 100%; padding: 12px;
    background: var(--bg-secondary);
    border: 1.5px solid var(--border-color);
    border-radius: var(--radius-md);
    font-size: 0.88rem; font-weight: 500;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 10px;
    color: var(--text-primary);
    transition: all var(--transition-fast);
    font-family: var(--font-sans);
    text-decoration: none;
  }
  .google-btn:hover { border-color: var(--primary); background: var(--primary-50); }
  .auth-footer {
    text-align: center; margin-top: 24px;
    font-size: 0.85rem; color: var(--text-muted);
  }
  .auth-footer a { color: var(--primary); font-weight: 600; }
  .error-msg {
    background: #FEE2E2; color: #DC2626;
    padding: 10px 16px; border-radius: var(--radius-md);
    font-size: 0.82rem; font-weight: 500; margin-bottom: 16px;
    display: flex; align-items: center; gap: 8px;
  }
  @media (max-width: 768px) {
    .auth-visual { display: none; }
    .auth-container { max-width: 420px; }
  }
</style>
</head>
<body>

<div class="auth-container">
  <div class="auth-visual">
    <h2>Welcome Back to Readify</h2>
    <p>Log in to access your library, track orders, manage your wishlist, and discover personalized book recommendations.</p>
    <div class="stats-row">
      <div class="stat"><h3>40+</h3><p>Books</p></div>
      <div class="stat"><h3>10K+</h3><p>Readers</p></div>
      <div class="stat"><h3>50+</h3><p>Authors</p></div>
    </div>
  </div>

  <div class="auth-form-wrap">
    <a href="../pages/home.php" class="logo">
      <div class="logo-icon"><i class="fas fa-book-open"></i></div>
      <span>Readify</span>
    </a>

    <h2>Sign In</h2>
    <p class="subtitle">Enter your credentials to access your account</p>

    <?php if(!empty($errors)): ?>
      <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors[0]); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" novalidate>
      <div class="auth-field">
        <label>Email Address</label>
        <div class="input-wrap">
          <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($email ?? ''); ?>" required>
        </div>
      </div>

      <div class="auth-field">
        <label>Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" placeholder="••••••••" required>
          <button type="button" class="toggle-pw" onclick="togglePw()"><i class="far fa-eye" id="pwIcon"></i></button>
        </div>
      </div>

      <div class="auth-options">
        <label><input type="checkbox" name="remember"> Remember me</label>
        <a href="forgot_password.php">Forgot password?</a>
      </div>

      <button type="submit" class="auth-submit">Sign In</button>
    </form>

    <div class="auth-divider">or continue with</div>
    <a href="google_callback.php" class="google-btn">
      <img src="https://www.svgrepo.com/show/475656/google-color.svg" width="18" height="18" alt="Google">
      Sign in with Google
    </a>

    <div class="auth-footer">
      Don't have an account? <a href="signup.php">Create one</a>
    </div>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('password');
  const icon = document.getElementById('pwIcon');
  if(pw.type === 'password') { pw.type = 'text'; icon.classList.replace('fa-eye','fa-eye-slash'); }
  else { pw.type = 'password'; icon.classList.replace('fa-eye-slash','fa-eye'); }
}
</script>
</body>
</html>
