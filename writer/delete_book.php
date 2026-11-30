<?php
session_start();
include("../includes/db.php");
include_once("../includes/email_helper.php");
if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];
$book_id = intval($_GET['id'] ?? 0);

// Instead of deleting, set status to pending_delete
$upd = $conn->prepare("UPDATE books SET status='pending_delete', delete_request=1 WHERE id=? AND writer_id=?");
$upd->bind_param("ii", $book_id, $writer_id);
$upd->execute();

if ($upd->affected_rows > 0) {
    // Get book title for notification
    $bq = $conn->prepare("SELECT title FROM books WHERE id=?");
    $bq->bind_param("i", $book_id); $bq->execute();
    $bq->bind_result($bookTitle); $bq->fetch(); $bq->close();

    // Track writer request
    $reqStmt = $conn->prepare("INSERT INTO writer_requests (writer_id, book_id, request_type, status) VALUES (?, ?, 'delete', 'pending')");
    $reqStmt->bind_param("ii", $writer_id, $book_id);
    @$reqStmt->execute();
    @$reqStmt->close();

    // Writer notification
    addNotification($conn, null, $writer_id, 'info', 'Delete Request Submitted 🗑️',
        'Your request to delete "' . $bookTitle . '" has been submitted for admin review.');

    // Admin notification
    addNotification($conn, null, null, 'warning', 'Book Delete Request',
        'Writer requested deletion of "' . $bookTitle . '". Please review.');
}
$upd->close();

header("Location: dashboard.php?tab=books&msg=delete_requested");
exit;
