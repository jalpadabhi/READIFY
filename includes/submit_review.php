<?php
session_start();
include_once(__DIR__ . "/db.php");
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
  echo json_encode(['status'=>'error','message'=>'Login required']); exit;
}

$user_id = $_SESSION['user_id'];
$book_id = intval($_POST['book_id'] ?? 0);
$rating = max(1, min(5, intval($_POST['rating'] ?? 5)));
$review_text = trim($_POST['review_text'] ?? '');

if($book_id <= 0){
  echo json_encode(['status'=>'error','message'=>'Invalid book']); exit;
}

// Check if already reviewed
$check = $conn->prepare("SELECT id FROM book_reviews WHERE user_id=? AND book_id=?");
$check->bind_param("ii", $user_id, $book_id); $check->execute(); $check->store_result();
if($check->num_rows > 0){
  echo json_encode(['status'=>'error','message'=>'You already reviewed this book']); exit;
}
$check->close();

// Insert review
$stmt = $conn->prepare("INSERT INTO book_reviews (user_id, book_id, rating, review_text) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $user_id, $book_id, $rating, $review_text);
if($stmt->execute()){
  // Update book average rating
  $avg = mysqli_query($conn, "SELECT AVG(rating) as ar FROM book_reviews WHERE book_id=$book_id");
  if($avg && $row = mysqli_fetch_assoc($avg)){
    $new_rate = round($row['ar'], 1);
    mysqli_query($conn, "UPDATE books SET rate=$new_rate WHERE id=$book_id");
  }
  echo json_encode(['status'=>'success']);
} else {
  echo json_encode(['status'=>'error','message'=>'Database error']);
}
$stmt->close();
