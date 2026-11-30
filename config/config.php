<?php

$host = "localhost";    // or 127.0.0.1
$user = "root";         // default in XAMPP/WAMP
$pass = "";             // leave empty if no password
$dbname = "bookstore"; // ✅ FIXED (was bookstore)


define('RAZORPAY_KEY_ID', 'rzp_test_SMqJLoJYylXADH');    // Your Key ID
define('RAZORPAY_KEY_SECRET', 'obbPR0G8J6UDlIdADJKnvamT'); // Your Key Secret

$conn = mysqli_connect("localhost", "root", "", "bookstore");

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

?>