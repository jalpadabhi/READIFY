<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();
header('Content-Type: application/json');
unset($_SESSION['sub_return_book_id']);
echo json_encode(['status' => 'ok']);
