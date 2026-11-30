<?php
session_start();
header('Content-Type: application/json');
include("../includes/db.php");

if (!isset($_SESSION['writer_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$writer_id = $_SESSION['writer_id'];
$book_id = intval($_POST['book_id'] ?? 0);
$stock = max(0, intval($_POST['stock'] ?? 0));

if (!$book_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid book ID']);
    exit;
}

// Verify ownership
$stmt = $conn->prepare("UPDATE books SET stock=? WHERE id=? AND writer_id=?");
$stmt->bind_param("iii", $stock, $book_id, $writer_id);
$stmt->execute();

if ($stmt->affected_rows >= 0) {
    echo json_encode(['status' => 'ok', 'stock' => $stock]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Book not found or not yours']);
}
$stmt->close();
