<?php
session_start();
include("../includes/db.php");

// If already logged in as writer, go to dashboard
if(isset($_SESSION['writer_id'])) { header("Location: dashboard.php"); exit; }

// If writer session exists from stage 1, redirect to step 2
if(isset($_SESSION['writer_app_id']) && !isset($_POST['full_name'])) {
    header("Location: application_step2.php"); exit;
}

$error = $success = '';
$full_name = $email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($full_name)) $error = "Name is required";
    elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Valid email required";
    elseif (empty($password) || strlen($password) < 6) $error = "Password must be at least 6 characters";
    else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id, status, application_step FROM writer_applications WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $check->bind_result($existingId, $existingStatus, $existingStep);
            $check->fetch();
            if ($existingStatus === 'approved') {
                $error = "You're already approved! <a href='login.php' style='color:#7C3AED;font-weight:600;'>Login here</a>";
            } elseif ($existingStatus === 'pending' && $existingStep >= 3) {
                $error = "Your application is already under review. Please wait for admin approval.";
            } else {
                // Resume incomplete application
                $_SESSION['writer_app_id'] = $existingId;
                $_SESSION['writer_app_email'] = $email;
                $_SESSION['writer_app_name'] = $full_name;
                header("Location: application_step2.php");
                exit;
            }
        }
        $check->close();

        if (empty($error)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $step = 1;
            $ins = $conn->prepare("INSERT INTO writer_applications (full_name, email, password, application_step) VALUES (?,?,?,?)");
            $ins->bind_param("sssi", $full_name, $email, $hashed, $step);

            if ($ins->execute()) {
                $_SESSION['writer_app_id'] = $conn->insert_id;
                $_SESSION['writer_app_email'] = $email;
                $_SESSION['writer_app_name'] = $full_name;
                header("Location: application_step2.php");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
            $ins->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Become a Writer — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#0F172A,#1E293B,#312E81); padding:24px; }
  .auth-container { display:flex; max-width:960px; width:100%; background:var(--bg-card); border-radius:var(--radius-xl); overflow:hidden; box-shadow:0 25px 50px rgba(0,0,0,0.25); animation:fadeInUp 0.6s ease; }
  .auth-visual { flex:1; background:linear-gradient(135deg,#7C3AED,#4F46E5); padding:48px; display:flex; flex-direction:column; justify-content:center; color:#fff; min-width:320px; }
  .auth-visual h2 { color:#fff; font-size:1.8rem; margin-bottom:12px; }
  .auth-visual p { opacity:0.85; font-size:0.92rem; line-height:1.7; margin-bottom:24px; }
  .auth-visual ul { list-style:none; padding:0; }
  .auth-visual ul li { padding:8px 0; font-size:0.88rem; opacity:0.9; display:flex; align-items:center; gap:10px; }
  .auth-visual ul li i { color:#FCD34D; }

  /* Progress Bar */
  .progress-bar { display:flex; align-items:center; gap:0; margin-bottom:28px; }
  .progress-step { display:flex; align-items:center; gap:8px; }
  .progress-step .step-circle { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.8rem; font-weight:700; border:2px solid rgba(255,255,255,0.3); color:rgba(255,255,255,0.5); transition:all 0.3s; }
  .progress-step.active .step-circle { background:#fff; color:#7C3AED; border-color:#fff; }
  .progress-step.completed .step-circle { background:#10B981; color:#fff; border-color:#10B981; }
  .progress-step .step-label { font-size:0.75rem; color:rgba(255,255,255,0.5); font-weight:500; }
  .progress-step.active .step-label { color:#fff; font-weight:700; }
  .progress-line { width:40px; height:2px; background:rgba(255,255,255,0.2); margin:0 4px; }

  .auth-form-wrap { flex:1.2; padding:40px; display:flex; flex-direction:column; justify-content:center; overflow-y:auto; max-height:95vh; }
  .auth-form-wrap .logo { display:flex; align-items:center; gap:8px; margin-bottom:24px; text-decoration:none; }
  .auth-form-wrap .logo .logo-icon { width:32px; height:32px; background:#7C3AED; border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.9rem; }
  .auth-form-wrap .logo span { font-family:var(--font-serif); font-size:1.2rem; font-weight:700; color:var(--text-primary); }
  .auth-form-wrap h2 { font-family:var(--font-sans); font-size:1.4rem; margin-bottom:4px; }
  .auth-form-wrap .subtitle { color:var(--text-muted); font-size:0.85rem; margin-bottom:24px; }
  .auth-field { margin-bottom:16px; }
  .auth-field label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-primary); margin-bottom:4px; }
  .auth-field .input-wrap { position:relative; }
  .auth-field input { width:100%; padding:11px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-family:var(--font-sans); color:var(--text-primary); background:var(--bg-secondary); outline:none; transition:all var(--transition-fast); }
  .auth-field input:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.08); }
  .auth-field .toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:1rem; }
  .auth-submit { width:100%; padding:12px; background:#7C3AED; color:#fff; border:none; border-radius:var(--radius-md); font-size:0.92rem; font-weight:600; cursor:pointer; transition:all var(--transition-normal); font-family:var(--font-sans); margin-top:8px; }
  .auth-submit:hover { background:#6D28D9; transform:translateY(-1px); }
  .auth-divider { display:flex; align-items:center; gap:12px; margin:20px 0; color:var(--text-muted); font-size:0.82rem; }
  .auth-divider::before, .auth-divider::after { content:''; flex:1; height:1px; background:var(--border-color); }
  .google-btn { width:100%; padding:12px; background:var(--bg-secondary); border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-weight:500; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px; color:var(--text-primary); transition:all var(--transition-fast); font-family:var(--font-sans); text-decoration:none; }
  .google-btn:hover { border-color:#7C3AED; background:rgba(124,58,237,0.04); }
  .auth-footer { text-align:center; margin-top:20px; font-size:0.85rem; color:var(--text-muted); }
  .auth-footer a { color:#7C3AED; font-weight:600; }
  .alert { padding:12px 16px; border-radius:var(--radius-md); font-size:0.82rem; font-weight:500; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
  .alert-success { background:#D1FAE5; color:#059669; }
  .alert-error { background:#FEE2E2; color:#DC2626; }
  @media (max-width:768px) { .auth-visual { display:none; } .auth-container { max-width:480px; } }
</style>
</head>
<body>
<div class="auth-container">
  <div class="auth-visual">
    <div class="progress-bar">
      <div class="progress-step active"><div class="step-circle">1</div><span class="step-label">Account</span></div>
      <div class="progress-line"></div>
      <div class="progress-step"><div class="step-circle">2</div><span class="step-label">Profile & Book</span></div>
      <div class="progress-line"></div>
      <div class="progress-step"><div class="step-circle">3</div><span class="step-label">Terms</span></div>
    </div>
    <h2>Publish with Readify</h2>
    <p>Share your stories with thousands of readers worldwide. Our platform makes it easy to publish, sell, and earn from your books.</p>
    <ul>
      <li><i class="fas fa-check-circle"></i> Publish unlimited books</li>
      <li><i class="fas fa-check-circle"></i> Earn up to 75-80% royalties</li>
      <li><i class="fas fa-check-circle"></i> Sales analytics & dashboard</li>
      <li><i class="fas fa-check-circle"></i> Build your author brand</li>
    </ul>
  </div>

  <div class="auth-form-wrap">
    <a href="../pages/home.php" class="logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><span>Writer Portal</span></a>
    <h2>Step 1: Create Account</h2>
    <p class="subtitle">Sign up to start your writer application</p>

    <?php if($success): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success; ?></div>
    <?php endif; ?>
    <?php if($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error; ?></div>
    <?php endif; ?>

    <a href="google_callback.php" class="google-btn">
      <img src="https://www.svgrepo.com/show/475656/google-color.svg" width="18" height="18" alt="Google">
      Continue with Google
    </a>

    <div class="auth-divider">or sign up with email</div>

    <form method="POST" novalidate>
      <div class="auth-field">
        <label>Full Name *</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($full_name); ?>" placeholder="Your full name" required>
      </div>
      <div class="auth-field">
        <label>Email Address *</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email); ?>" placeholder="you@example.com" required>
      </div>
      <div class="auth-field">
        <label>Password *</label>
        <div class="input-wrap">
          <input type="password" name="password" id="password" placeholder="Min 6 characters" required>
          <button type="button" class="toggle-pw" onclick="togglePw()"><i class="far fa-eye" id="pwIcon"></i></button>
        </div>
      </div>

      <button type="submit" class="auth-submit"><i class="fas fa-arrow-right"></i> Continue to Step 2</button>
    </form>

    <div class="auth-footer">
      <p>Already approved? <a href="login.php">Login here</a></p>
      <p style="margin-top:6px;"><a href="../pages/home.php" style="color:var(--text-muted);">← Back to Home</a></p>
    </div>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('password');
  const icon = document.getElementById('pwIcon');
  if(pw.type==='password'){pw.type='text';icon.classList.replace('fa-eye','fa-eye-slash');}
  else{pw.type='password';icon.classList.replace('fa-eye-slash','fa-eye');}
}
</script>
</body>
</html>
