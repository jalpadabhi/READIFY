<?php
$host = "localhost";    // or 127.0.0.1
$user = "root";         // default in XAMPP/WAMP
$pass = "";             // leave empty if no password
$dbname = "bookstore"; // ✅ FIXED (was bookstore)


// define('RAZORPAY_KEY_ID', 'rzp_test_SMqJLoJYylXADH');    // Your Key ID
// define('RAZORPAY_KEY_SECRET', 'obbPR0G8J6UDlIdADJKnvamT'); // Your Key Secret

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


