<?php
session_start();
require_once("../includes/db.php");
include_once("../includes/email_helper.php");

$error = $success = '';
$showPopup = false;
$redirectTo = '../user/login.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_type = trim($_POST['user_type'] ?? 'user');
    $email = trim($_POST['email'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Set redirect based on account type
    if($user_type === 'writer') $redirectTo = '../writer/login.php';
    elseif($user_type === 'admin') $redirectTo = '../admin/login.php';

    // Validation
    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif(empty($new_password) || strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email exists in the selected table
        $found = false;
        $userName = '';

        if($user_type === 'user') {
            $check = $conn->prepare("SELECT id, full_name FROM users WHERE email=?");
            $check->bind_param("s", $email); $check->execute(); $check->store_result();
            if($check->num_rows > 0) { $check->bind_result($uid, $userName); $check->fetch(); $found = true; }
            $check->close();
        } elseif($user_type === 'writer') {
            $check = $conn->prepare("SELECT id, full_name FROM writer_applications WHERE email=?");
            $check->bind_param("s", $email); $check->execute(); $check->store_result();
            if($check->num_rows > 0) { $check->bind_result($uid, $userName); $check->fetch(); $found = true; }
            $check->close();
        } elseif($user_type === 'admin') {
            $check = $conn->prepare("SELECT id, name FROM admins WHERE email=?");
            $check->bind_param("s", $email); $check->execute(); $check->store_result();
            if($check->num_rows > 0) { $check->bind_result($uid, $userName); $check->fetch(); $found = true; }
            $check->close();
        }

        if(!$found) {
            $error = "No account found with this email address.";
        } else {
            // Update password
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $updated = false;

            if($user_type === 'user') {
                $upd = $conn->prepare("UPDATE users SET password=? WHERE email=?");
                $upd->bind_param("ss", $hashed, $email); $updated = $upd->execute(); $upd->close();
            } elseif($user_type === 'writer') {
                $upd = $conn->prepare("UPDATE writer_applications SET password=? WHERE email=?");
                $upd->bind_param("ss", $hashed, $email); $updated = $upd->execute(); $upd->close();
            } elseif($user_type === 'admin') {
                $upd = $conn->prepare("UPDATE admins SET password=? WHERE email=?");
                $upd->bind_param("ss", $hashed, $email); $updated = $upd->execute(); $upd->close();
            }

            if($updated) {
                $showPopup = true;

                // Send email notification
                $emailBody = buildEmailTemplate(
                    '🔐 Password Changed Successfully',
                    '<p>Hello ' . htmlspecialchars($userName) . ',</p>
                    <p>Your password has been successfully reset.</p>
                    <p style="padding:16px;background:#FEF3C7;border-radius:8px;border-left:4px solid #F59E0B;margin:16px 0;">
                        <strong>⚠️ If this wasn\'t you, please contact support immediately.</strong>
                    </p>
                    <p>You can now log in with your new password.</p>'
                );
                sendEmail($email, 'Password Changed — Readify', $emailBody);
            } else {
                $error = "Failed to update password. Please try again.";
            }
        }
    }
}

// Determine redirect from referrer
$referrer = $_SERVER['HTTP_REFERER'] ?? '';
if(strpos($referrer, 'writer') !== false) $redirectTo = '../writer/login.php';
elseif(strpos($referrer, 'admin') !== false) $redirectTo = '../admin/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  body { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#0F172A 0%,#1E293B 50%,#1E3A5F 100%); padding:24px; }
  .auth-container { display:flex; max-width:900px; width:100%; background:var(--bg-card); border-radius:var(--radius-xl); overflow:hidden; box-shadow:0 25px 50px rgba(0,0,0,0.25); animation:fadeInUp 0.6s ease; }
  .auth-visual { flex:1; background:linear-gradient(135deg,var(--primary) 0%,#7C3AED 100%); padding:48px; display:flex; flex-direction:column; justify-content:center; color:#fff; }
  .auth-visual h2 { color:#fff; font-size:1.8rem; margin-bottom:12px; }
  .auth-visual p { opacity:0.85; font-size:0.92rem; line-height:1.7; margin-bottom:24px; }
  .auth-visual .lock-icon { width:80px; height:80px; background:rgba(255,255,255,0.15); border-radius:50%; display:flex; align-items:center; justify-content:center; margin-bottom:24px; }
  .auth-visual .lock-icon i { font-size:2rem; color:#FCD34D; }
  .auth-visual ul { list-style:none; padding:0; }
  .auth-visual ul li { padding:8px 0; font-size:0.85rem; opacity:0.85; display:flex; align-items:center; gap:10px; }
  .auth-visual ul li i { color:#FCD34D; width:18px; }
  .auth-form-wrap { flex:1; padding:48px; display:flex; flex-direction:column; justify-content:center; }
  .auth-form-wrap .logo { display:flex; align-items:center; gap:8px; margin-bottom:32px; text-decoration:none; }
  .auth-form-wrap .logo .logo-icon { width:32px; height:32px; background:var(--primary); border-radius:var(--radius-sm); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.9rem; }
  .auth-form-wrap .logo span { font-family:var(--font-serif); font-size:1.2rem; font-weight:700; color:var(--text-primary); }
  .auth-form-wrap h2 { font-family:var(--font-sans); font-size:1.5rem; margin-bottom:6px; }
  .auth-form-wrap .subtitle { color:var(--text-muted); font-size:0.88rem; margin-bottom:28px; }
  .auth-field { margin-bottom:20px; }
  .auth-field label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-primary); margin-bottom:6px; }
  .auth-field .input-wrap { position:relative; }
  .auth-field input { width:100%; padding:12px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.9rem; font-family:var(--font-sans); color:var(--text-primary); background:var(--bg-secondary); outline:none; transition:all var(--transition-fast); }
  .auth-field input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.08); }
  .auth-field .toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:1rem; }
  .auth-field select { width:100%; padding:12px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.9rem; font-family:var(--font-sans); color:var(--text-primary); background:var(--bg-secondary); outline:none; cursor:pointer; transition:all var(--transition-fast); appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748B' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 16px center; }
  .auth-field select:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.08); }
  .auth-field select:hover { border-color:var(--primary); }
  .auth-field select option { padding:12px; background:var(--bg-card); color:var(--text-primary); }
  .auth-field select option:hover { background:var(--primary-50); }
  .auth-submit { width:100%; padding:13px; background:var(--primary); color:#fff; border:none; border-radius:var(--radius-md); font-size:0.95rem; font-weight:600; cursor:pointer; transition:all var(--transition-normal); font-family:var(--font-sans); }
  .auth-submit:hover { background:var(--primary-dark); transform:translateY(-1px); }
  .auth-footer { text-align:center; margin-top:24px; font-size:0.85rem; color:var(--text-muted); }
  .auth-footer a { color:var(--primary); font-weight:600; text-decoration:none; }
  .alert { padding:14px 18px; border-radius:var(--radius-md); font-size:0.85rem; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
  .alert-error { background:#FEE2E2; color:#DC2626; }

  /* Success popup */
  .popup-overlay { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(6px); z-index:9999; align-items:center; justify-content:center; }
  .popup-overlay.show { display:flex; }
  .popup-modal { background:var(--bg-card); border-radius:20px; padding:40px; text-align:center; max-width:400px; width:90%; animation:popIn 0.4s cubic-bezier(0.34,1.56,0.64,1); box-shadow:0 25px 60px rgba(0,0,0,0.3); }
  @keyframes popIn { from { opacity:0; transform:scale(0.8); } to { opacity:1; transform:scale(1); } }
  .popup-modal .success-icon { width:64px; height:64px; background:#D1FAE5; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; }
  .popup-modal .success-icon i { color:#059669; font-size:1.5rem; }
  .popup-modal h3 { font-size:1.3rem; margin-bottom:8px; color:var(--text-primary); }
  .popup-modal p { color:var(--text-muted); font-size:0.9rem; margin-bottom:4px; }

  @media (max-width:768px) { .auth-visual { display:none; } .auth-container { max-width:420px; } }
</style>
</head>
<body>

<div class="auth-container">
  <div class="auth-visual">
    <div class="lock-icon"><i class="fas fa-shield-alt"></i></div>
    <h2>Reset Password</h2>
    <p>Reset your password quickly and securely. Just fill in the form and you're good to go!</p>
    <ul>
      <li><i class="fas fa-user-shield"></i> Select your account type</li>
      <li><i class="fas fa-envelope"></i> Enter your registered email</li>
      <li><i class="fas fa-lock"></i> Set a new strong password</li>
      <li><i class="fas fa-check-circle"></i> Instant password update</li>
    </ul>
  </div>

  <div class="auth-form-wrap">
    <a href="../pages/home.php" class="logo">
      <div class="logo-icon"><i class="fas fa-book-open"></i></div>
      <span>Readify</span>
    </a>

    <h2>Reset Password</h2>
    <p class="subtitle">Enter your details and set a new password</p>

    <?php if($error): ?>
      <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <div class="auth-field">
        <label>Account Type</label>
        <select name="user_type" id="accountType">
          <option value="user" <?= (($_POST['user_type']??'')==='user')?'selected':''; ?>>Customer</option>
          <option value="writer" <?= (($_POST['user_type']??'')==='writer')?'selected':''; ?>>Writer</option>
          <option value="admin" <?= (($_POST['user_type']??'')==='admin')?'selected':''; ?>>Admin</option>
        </select>
      </div>
      <div class="auth-field">
        <label>Email Address</label>
        <div class="input-wrap">
          <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
      </div>
      <div class="auth-field">
        <label>New Password</label>
        <div class="input-wrap">
          <input type="password" name="new_password" id="newPw" placeholder="Min 6 characters" required>
          <button type="button" class="toggle-pw" onclick="togglePw('newPw','newIcon')"><i class="far fa-eye" id="newIcon"></i></button>
        </div>
      </div>
      <div class="auth-field">
        <label>Confirm Password</label>
        <div class="input-wrap">
          <input type="password" name="confirm_password" id="confirmPw" placeholder="Re-enter password" required>
          <button type="button" class="toggle-pw" onclick="togglePw('confirmPw','confirmIcon')"><i class="far fa-eye" id="confirmIcon"></i></button>
        </div>
      </div>
      <button type="submit" class="auth-submit"><i class="fas fa-save"></i> Reset Password</button>
    </form>

    <div class="auth-footer">
      <a href="<?= htmlspecialchars($redirectTo); ?>"><i class="fas fa-arrow-left"></i> Back to Login</a>
    </div>
  </div>
</div>

<!-- Success Popup -->
<div class="popup-overlay <?= $showPopup ? 'show' : ''; ?>" id="successPopup">
  <div class="popup-modal">
    <div class="success-icon"><i class="fas fa-check"></i></div>
    <h3>Password Changed Successfully!</h3>
    <p>Your password has been updated.</p>
    <p style="font-size:0.78rem;color:var(--text-muted);">Redirecting in <span id="countdown">5</span> seconds...</p>
  </div>
</div>

<script>
function togglePw(inputId, iconId) {
  const pw = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if(pw.type==='password'){pw.type='text';icon.classList.replace('fa-eye','fa-eye-slash');}
  else{pw.type='password';icon.classList.replace('fa-eye-slash','fa-eye');}
}

<?php if($showPopup): ?>
// Auto-redirect after 5 seconds
let count = 5;
const countdownEl = document.getElementById('countdown');
const timer = setInterval(() => {
  count--;
  countdownEl.textContent = count;
  if(count <= 0) {
    clearInterval(timer);
    window.location.href = '<?= $redirectTo; ?>';
  }
}, 1000);
<?php endif; ?>
</script>
</body>
</html>
