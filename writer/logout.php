<?php
session_start();
unset($_SESSION['writer_id']);
unset($_SESSION['writer_name']);
header("Location: login.php");
exit;
?>
