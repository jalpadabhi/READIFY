<?php
// login.php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Simple validation
    if (empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif ($email === "test@example.com" && $password === "Book_Admin@123") {
        $_SESSION['user'] = $email;
        header("Location: welcome.php");
        exit();
    } else {
        $error = "Invalid Email or Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Page</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100vh;
    }
    .login-card {
        background: #fff;
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0px 0px 30px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 400px;
    }
    .login-form a .form-control{
        font-size: 12px;
    }
    .form-control {
        border: none;
        border-bottom: 2px solid #ccc;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        font-size: 12px;
        font-weight: 500;
    }
    .form-control:focus {
        border-bottom: 2px solid #0d6efd;
        box-shadow: none;
    }
    .login-btn {
        width: 100%;
    }
    .options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
    }
    .signup-link {
        display: block;
        text-align: center;
        margin-top: 15px;
        font-size: 14px;
    }
  </style>
</head>
<body>

  <div class="login-card">
    <h3 class="text-center mb-4">Login</h3>
    
    <?php if (!empty($error)) { ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php } ?>

    <form method="POST" action="">
        <div class="mb-3">
            <input type="text" name="name" class="form-control" placeholder="Full Name" required>
        </div>
        <div class="mb-3">
            <input type="email" name="email" class="form-control" placeholder="Email address" required>
        </div>
        <div class="mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
        </div>

        <!-- <div class="options mb-3">
            <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember">
            <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <a href="#">Forgot password?</a>
        </div> -->

        <button type="submit" class="btn btn-primary login-btn">Sign Up</button>
    </form>

    <!-- <a href="signup.php" class="signup-link">Don’t have an account? Sign up</a> -->
  </div>

</body>
</html>
