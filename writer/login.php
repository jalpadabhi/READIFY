<?php
session_start();
include("../includes/db.php");

if(isset($_SESSION['writer_id'])) { header("Location: dashboard.php"); exit; }

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if(empty($email) || empty($password)) { $error = "Email and password required"; }
    else {
        // Check writer_applications table for approved writers
        $stmt = $conn->prepare("SELECT id, full_name, password, status FROM writer_applications WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows > 0) {
            $stmt->bind_result($wid, $wname, $hashed_pw, $status);
            $stmt->fetch();

            if($status === 'pending') {
                $error = "Your application is still under review. Please wait for admin approval.";
            } elseif($status === 'rejected') {
                $error = "Your application was not approved. Contact support for details.";
            } elseif(!password_verify($password, $hashed_pw)) {
                $error = "Incorrect password.";
            } else {
                $_SESSION['writer_id'] = $wid;
                $_SESSION['writer_name'] = $wname;
                header("Location: dashboard.php");
                exit;
            }
        } else {
            $error = "No writer account found. Please register first.";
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
<title>Writer Login — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#0F172A,#1E293B,#312E81); padding:24px; }
  .auth-container { display:flex; max-width:900px; width:100%; background:var(--bg-card); border-radius:var(--radius-xl); overflow:hidden; box-shadow:0 25px 50px rgba(0,0,0,0.25); animation:fadeInUp 0.6s ease; }
  .auth-visual { flex:1; background:linear-gradient(135deg,#7C3AED,#4F46E5); padding:48px; display:flex; flex-direction:column; justify-content:center; color:#fff; }
  .auth-visual h2 { color:#fff; font-size:1.8rem; margin-bottom:12px; }
  .auth-visual p { opacity:0.85; font-size:0.92rem; line-height:1.7; margin-bottom:24px; }
  .auth-visual .stats-row { display:flex; gap:24px; }
  .auth-visual .stat { text-align:center; }
  .auth-visual .stat h3 { color:#fff; font-size:1.5rem; margin-bottom:2px; }
  .auth-visual .stat p { font-size:0.78rem; opacity:0.7; margin:0; }
  .auth-form-wrap { flex:1; padding:48px; display:flex; flex-direction:column; justify-content:center; }
  .auth-form-wrap .logo { display:flex; align-items:center; gap:8px; margin-bottom:32px; text-decoration:none; }
  .auth-form-wrap .logo .logo-icon { width:32px; height:32px; background:#7C3AED; border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.9rem; }
  .auth-form-wrap .logo span { font-family:var(--font-serif); font-size:1.2rem; font-weight:700; color:var(--text-primary); }
  .auth-form-wrap h2 { font-family:var(--font-sans); font-size:1.5rem; margin-bottom:6px; }
  .auth-form-wrap .subtitle { color:var(--text-muted); font-size:0.88rem; margin-bottom:28px; }
  .auth-field { margin-bottom:20px; }
  .auth-field label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-primary); margin-bottom:6px; }
  .auth-field .input-wrap { position:relative; }
  .auth-field input { width:100%; padding:12px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.9rem; font-family:var(--font-sans); color:var(--text-primary); background:var(--bg-secondary); outline:none; transition:all var(--transition-fast); }
  .auth-field input:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.08); }
  .auth-field .toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:1rem; }
  .auth-submit { width:100%; padding:13px; background:#7C3AED; color:#fff; border:none; border-radius:var(--radius-md); font-size:0.95rem; font-weight:600; cursor:pointer; transition:all var(--transition-normal); font-family:var(--font-sans); }
  .auth-submit:hover { background:#6D28D9; transform:translateY(-1px); }
  .auth-footer { text-align:center; margin-top:24px; font-size:0.85rem; color:var(--text-muted); }
  .auth-footer a { color:#7C3AED; font-weight:600; }
  .error-msg { background:#FEE2E2; color:#DC2626; padding:10px 16px; border-radius:var(--radius-md); font-size:0.82rem; font-weight:500; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
  .warning-msg { background:#FEF3C7; color:#D97706; padding:10px 16px; border-radius:var(--radius-md); font-size:0.82rem; font-weight:500; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
  @media (max-width:768px) { .auth-visual { display:none; } .auth-container { max-width:420px; } }
</style>
</head>
<body>
<div class="auth-container">
  <div class="auth-visual">
    <h2>Welcome Back, Author</h2>
    <p>Access your dashboard to manage books, track sales, and grow your readership.</p>
    <div class="stats-row">
      <div class="stat"><h3>500+</h3><p>Books Published</p></div>
      <div class="stat"><h3>10K+</h3><p>Readers</p></div>
      <div class="stat"><h3>50+</h3><p>Active Writers</p></div>
    </div>
  </div>

  <div class="auth-form-wrap">
    <a href="../pages/home.php" class="logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><span>Writer Portal</span></a>
    <h2>Writer Login</h2>
    <p class="subtitle">Sign in to your writer dashboard</p>

    <?php if($error): ?>
      <?php if(strpos($error, 'review') !== false || strpos($error, 'pending') !== false): ?>
        <div class="warning-msg"><i class="fas fa-clock"></i> <?= htmlspecialchars($error); ?></div>
      <?php else: ?>
        <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
      <?php endif; ?>
    <?php endif; ?>

    <form method="POST" novalidate>
      <div class="auth-field">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="your@email.com" required>
      </div>
      <div class="auth-field">
        <label>Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" placeholder="••••••••" required>
          <button type="button" class="toggle-pw" onclick="const p=document.getElementById('password');const i=this.querySelector('i');if(p.type==='password'){p.type='text';i.classList.replace('fa-eye','fa-eye-slash');}else{p.type='password';i.classList.replace('fa-eye-slash','fa-eye');}"><i class="far fa-eye"></i></button>
        </div>
      </div>
      <div style="text-align:right;margin-bottom:16px;"><a href="../user/forgot_password.php?type=writer" style="font-size:0.82rem;color:#7C3AED;text-decoration:none;">Forgot Password?</a></div>
      <button type="submit" class="auth-submit"><i class="fas fa-sign-in-alt"></i> Login to Dashboard</button>
    </form>

    <div class="auth-footer">
      <p>Not a writer yet? <a href="register.php">Apply Now</a></p>
      <p style="margin-top:8px;"><a href="../user/login.php" style="color:var(--text-muted);">← User Login</a></p>
    </div>
  </div>
</div>
</body>
</html>
