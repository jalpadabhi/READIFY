<?php
$plainPassword = "Book_Admin@123"; // your chosen password
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
echo $hashedPassword;
?>