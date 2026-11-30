<?php
session_start();
include("../includes/db.php");
if(isset($_SESSION['admin'])) { header("Location: dashboard.php"); exit; }

$error = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = "All fields are required!";
    } else {
        $loggedIn = false;
        // Check admin in admins table
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email=?");
        if($stmt) {
            $stmt->bind_param("s", $email); $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();
                if (password_verify($password, $admin['password'])) {
                    $_SESSION['admin'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $loggedIn = true;
                } else { $error = "Invalid password!"; }
            }
            $stmt->close();
        }

        // Fallback — static admin login bypass
        if (!$loggedIn && empty($error)) {
            if ($email === 'admin@readify.com' && $password === 'Admin_Readify@123') {
                // Auto-insert admin if not in DB
                $hash = password_hash('Admin_Readify@123', PASSWORD_DEFAULT);
                $conn->query("INSERT IGNORE INTO admins (name, email, password) VALUES ('Admin', 'admin@readify.com', '$hash')");
                $aid = $conn->insert_id ?: 1;
                $_SESSION['admin'] = true;
                $_SESSION['admin_id'] = $aid;
                $_SESSION['admin_name'] = 'Admin';
                $_SESSION['admin_email'] = $email;
                $loggedIn = true;
            } else {
                $error = "Invalid credentials!";
            }
        }

        if ($loggedIn) {
            header("Location: dashboard.php"); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Readify</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Inter',sans-serif; min-height:100vh; display:flex; background:#0F172A; overflow:hidden; }
  .login-left {
    flex:1; display:flex; flex-direction:column; justify-content:center; align-items:center;
    background:linear-gradient(135deg, #1E293B 0%, #0F172A 50%, #1E1B4B 100%);
    position:relative; padding:48px;
  }
  .login-left::before {
    content:''; position:absolute; top:-50%; right:-50%; width:100%; height:100%;
    background:radial-gradient(circle, rgba(99,102,241,0.15) 0%, transparent 70%);
  }
  .login-left .brand { text-align:center; position:relative; z-index:1; }
  .login-left .brand .icon {
    width:72px; height:72px; background:linear-gradient(135deg,#2563EB,#7C3AED);
    border-radius:18px; display:flex; align-items:center; justify-content:center;
    margin:0 auto 20px; font-size:1.8rem; color:#fff; box-shadow:0 8px 32px rgba(99,102,241,0.4);
  }
  .login-left .brand h1 { font-size:2.2rem; color:#F1F5F9; margin-bottom:8px; }
  .login-left .brand h1 span { color:#818CF8; }
  .login-left .brand p { color:#94A3B8; font-size:0.95rem; max-width:400px; line-height:1.6; }
  .login-left .features { margin-top:48px; display:flex; flex-direction:column; gap:16px; position:relative; z-index:1; }
  .login-left .features .feat { display:flex; align-items:center; gap:12px; color:#CBD5E1; font-size:0.88rem; }
  .login-left .features .feat i { color:#818CF8; width:20px; text-align:center; }

  .login-right {
    width:480px; display:flex; flex-direction:column; justify-content:center;
    padding:48px; background:#fff;
  }
  .login-right h2 { font-size:1.6rem; font-weight:800; color:#1E293B; margin-bottom:4px; }
  .login-right .subtitle { color:#64748B; font-size:0.9rem; margin-bottom:32px; }
  .form-group { margin-bottom:20px; }
  .form-group label { display:block; font-size:0.82rem; font-weight:600; color:#374151; margin-bottom:6px; }
  .form-group .input-wrap {
    display:flex; align-items:center; gap:10px; border:1.5px solid #E2E8F0;
    border-radius:12px; padding:12px 16px; background:#F8FAFC; transition:all 0.2s;
  }
  .form-group .input-wrap:focus-within { border-color:#818CF8; box-shadow:0 0 0 3px rgba(99,102,241,0.1); background:#fff; }
  .form-group .input-wrap i { color:#94A3B8; font-size:0.9rem; width:18px; text-align:center; }
  .form-group .input-wrap input { border:none; background:none; outline:none; flex:1; font-size:0.9rem; font-family:inherit; color:#1E293B; }
  .login-btn {
    width:100%; padding:14px; border:none; border-radius:12px;
    background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff;
    font-size:0.95rem; font-weight:700; cursor:pointer; font-family:inherit;
    box-shadow:0 4px 16px rgba(37,99,235,0.3); transition:all 0.3s;
  }
  .login-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(37,99,235,0.4); }
  .error-msg { background:#FEF2F2; color:#DC2626; padding:12px 16px; border-radius:10px; font-size:0.85rem; margin-bottom:20px; border:1px solid #FECACA; display:flex; align-items:center; gap:8px; }
  .back-link { text-align:center; margin-top:24px; }
  .back-link a { color:#64748B; font-size:0.85rem; text-decoration:none; transition:color 0.2s; }
  .back-link a:hover { color:#2563EB; }
  @media(max-width:768px) { .login-left { display:none; } .login-right { width:100%; } }
</style>
</head>
<body>
  <div class="login-left">
    <div class="brand">
      <div class="icon"><i class="fas fa-book-open"></i></div>
      <h1>Read<span>ify</span> Admin</h1>
      <p>Manage your bookstore, track orders, approve writers, and control everything from one powerful dashboard.</p>
    </div>
    <div class="features">
      <div class="feat"><i class="fas fa-chart-line"></i> Real-time analytics & sales tracking</div>
      <div class="feat"><i class="fas fa-users-cog"></i> Complete user & writer management</div>
      <div class="feat"><i class="fas fa-boxes-stacked"></i> Full inventory & order control</div>
      <div class="feat"><i class="fas fa-shield-halved"></i> Secure session-based authentication</div>
    </div>
  </div>

  <div class="login-right">
    <h2>Welcome back</h2>
    <p class="subtitle">Sign in to the admin dashboard</p>

    <?php if(!empty($error)): ?>
    <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-wrap">
          <i class="fas fa-envelope"></i>
          <input type="email" name="email" placeholder="admin@readify.com" required>
          <!-- <input type="email" name="email" placeholder="admin@readify.com" required value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"> -->
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" id="adminPw" placeholder="Enter your password" required>
          <button type="button" onclick="toggleAdminPw()" style="background:none;border:none;color:#94A3B8;cursor:pointer;font-size:1rem;padding:0 4px;"><i class="far fa-eye" id="adminPwIcon"></i></button>
        </div>
      </div>
      <div style="text-align:right;margin-bottom:16px;"><a href="../user/forgot_password.php?type=admin" style="font-size:0.82rem;color:#818CF8;text-decoration:none;">Forgot Password?</a></div>
      <button type="submit" class="login-btn"><i class="fas fa-arrow-right-to-bracket"></i> Sign In</button>
    </form>
    <div class="back-link"><a href="../pages/home.php"><i class="fas fa-arrow-left"></i> Back to website</a></div>
  </div>
<script>
function toggleAdminPw() {
  const pw = document.getElementById('adminPw');
  const icon = document.getElementById('adminPwIcon');
  if(pw.type==='password'){pw.type='text';icon.classList.replace('fa-eye','fa-eye-slash');}
  else{pw.type='password';icon.classList.replace('fa-eye-slash','fa-eye');}
}
</script>
</body>
</html>
