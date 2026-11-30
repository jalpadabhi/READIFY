<?php
/**
 * Google OAuth 2.0 Callback Handler
 * Handles the redirect from Google after user authorizes
 */
session_start();
require_once("../includes/db.php");

// Read credentials from .env
$envFile = __DIR__ . '/../includes/.env';
$client_id = '';
$client_secret = '';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (strpos($line, '#') === 0)
            continue;
        if (strpos($line, 'GOOGLE_CLIENT_ID=') === 0)
            $client_id = trim(substr($line, strlen('GOOGLE_CLIENT_ID=')));
        if (strpos($line, 'GOOGLE_CLIENT_SECRET=') === 0)
            $client_secret = trim(substr($line, strlen('GOOGLE_CLIENT_SECRET=')));
    }
}

$redirect_uri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/google_callback.php';

// ===== STEP 1: If no code, redirect to Google OAuth =====
if (!isset($_GET['code'])) {
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'online',
        'prompt' => 'select_account'
    ]);
    header("Location: $auth_url");
    exit;
}

// ===== STEP 2: Exchange code for access token =====
$code = $_GET['code'];

$token_url = 'https://oauth2.googleapis.com/token';
$token_data = [
    'code' => $code,
    'client_id' => $client_id,
    'client_secret' => $client_secret,
    'redirect_uri' => $redirect_uri,
    'grant_type' => 'authorization_code'
];

$ch = curl_init($token_url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($token_data),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
]);
$token_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200 || !$token_response) {
    echo "<script>alert('Google authentication failed. Please try again.');window.location.href='login.php';</script>";
    exit;
}

$token_json = json_decode($token_response, true);
$access_token = $token_json['access_token'] ?? '';

if (empty($access_token)) {
    echo "<script>alert('Failed to get access token from Google.');window.location.href='login.php';</script>";
    exit;
}

// ===== STEP 3: Get user info from Google =====
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $access_token"]
]);
$user_response = curl_exec($ch);
curl_close($ch);

$google_user = json_decode($user_response, true);
$google_email = $google_user['email'] ?? '';
$google_name = $google_user['name'] ?? '';
$google_id = $google_user['id'] ?? '';

if (empty($google_email)) {
    echo "<script>alert('Could not retrieve your Google account email.');window.location.href='login.php';</script>";
    exit;
}

// ===== STEP 4: Check if user exists in DB =====
$stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email=?");
$stmt->bind_param("s", $google_email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Existing user — log them in
    $stmt->bind_result($user_id, $full_name);
    $stmt->fetch();
    $stmt->close();

    // Update google_id if not set
    $conn->query("UPDATE users SET google_id='$google_id' WHERE id=$user_id");
}
else {
    // New user — auto-register
    $stmt->close();
    $random_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $mobile = '';

    $ins = $conn->prepare("INSERT INTO users (full_name, email, password, mobile, google_id) VALUES (?, ?, ?, ?, ?)");
    $ins->bind_param("sssss", $google_name, $google_email, $random_password, $mobile, $google_id);
    $ins->execute();
    $user_id = $conn->insert_id;
    $full_name = $google_name;
    $ins->close();

    // Create welcome notification
    $welcome_title = "Welcome to Readify! 🎉";
    $welcome_msg = "Your account has been created successfully via Google Sign-In. Start exploring our collection of books!";
    $ntype = 'success';
    $nstmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $nstmt->bind_param("isss", $user_id, $welcome_title, $welcome_msg, $ntype);
    $nstmt->execute();
    $nstmt->close();
}

// ===== STEP 5: Set session and redirect =====
$_SESSION['user_id'] = $user_id;
$_SESSION['full_name'] = $full_name;

// Log the login
$ip = $_SERVER['REMOTE_ADDR'];
$agent = $_SERVER['HTTP_USER_AGENT'];
$log_stmt = $conn->prepare("INSERT INTO user_logs (user_id, email, ip_address, user_agent) VALUES (?, ?, ?, ?)");
$log_stmt->bind_param("isss", $user_id, $google_email, $ip, $agent);
$log_stmt->execute();
$_SESSION['log_id'] = $conn->insert_id;
$log_stmt->close();

header("Location: ../pages/home.php");
exit;
