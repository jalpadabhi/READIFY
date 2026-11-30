<?php
require_once("../includes/db.php");

$email = $new_password = $confirm_password = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email            = trim($_POST['email']);
    $new_password     = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid Email required!";
    if (empty($new_password) || !preg_match("/^(?=.*[0-9])(?=.*[\W_]).{6,}$/", $new_password)) 
        $errors[] = "Password must be 6+ chars, include number & special char!";
    if ($new_password !== $confirm_password) $errors[] = "Passwords do not match!";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
            $update->bind_param("ss", $hashedPassword, $email);

            if ($update->execute()) {
                echo "<script>
                        alert('Password reset successful! You can login now.');
                        window.location.href='login.php';
                      </script>";
                exit;
            } else {
                echo "<script>alert('Error updating password!');</script>";
            }
            $update->close();
        } else {
            echo "<script>alert('No account found with this email!');</script>";
        }
        $stmt->close();
    } else {
        echo "<script>alert('" . $errors[0] . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style_form.css">
<style>.options-row { display: flex; justify-content: space-between; align-items: center; margin: 8px 0; }</style>
</head>
<body>

<div class="login-card">
    <h3 class="text-center mb-4">Reset Password</h3>

    <form method="POST" action="forget_password.php" novalidate>
        <!-- Email -->
        <div class="form-group">
            <input type="email" name="email" class="form-control" placeholder=" " 
                   value="<?php echo htmlspecialchars($email ?? ''); ?>">
            <label>Email</label>
        </div>

        <!-- New Password -->
        <div class="form-group">
            <input type="password" id="new_password" name="new_password" class="form-control" placeholder=" ">
            <label>New Password</label>
            <span class="password-toggle" onclick="togglePassword('new_password','toggleIcon2')">
                <i id="toggleIcon2" class="bi bi-eye"></i>
            </span>
        </div>

        <!-- Confirm Password -->
        <div class="form-group">
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder=" ">
            <label>Confirm Password</label>
            <span class="password-toggle" onclick="togglePassword('confirm_password','toggleIcon3')">
                <i id="toggleIcon3" class="bi bi-eye"></i>
            </span>
        </div>

        <!-- Options -->
        <div class="options-row">
            <label><input type="checkbox" name="remember"> Remember Me</label>
        </div>

        <button type="submit" class="btn login-btn">Reset Password</button>
    </form><br>

    <p class="signup-link"><a href="login.php">Back to Login</a></p>
</div>

<script>
function togglePassword(inputId, iconId) {
    const pw = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (pw.type === 'password') {
        pw.type = 'text';
        icon.classList.replace('bi-eye','bi-eye-slash');
    } else {
        pw.type = 'password';
        icon.classList.replace('bi-eye-slash','bi-eye');
    }
}
</script>

</body>
</html>
