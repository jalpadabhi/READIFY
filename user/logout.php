

<?php
session_start();
include("../includes/db.php"); // Database connection

// ===== 1️⃣ Update logout time if log_id exists =====
if (isset($_SESSION['log_id'])) {
    $log_id = $_SESSION['log_id'];
    $stmt = $conn->prepare("UPDATE user_logs SET logout_time = NOW() WHERE id = ?");
    $stmt->bind_param("i", $log_id);
    $stmt->execute();
    $stmt->close();
}

// ===== 2️⃣ Remove ONLY login-related session values =====
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['log_id']);

// DO NOT DESTROY SESSION → keep cart safe
// session_destroy(); ❌ DON'T USE
// session_unset(); ❌ REMOVE

// ===== 3️⃣ Redirect to home page =====
header("Location: ../pages/home.php");
exit();
?>
