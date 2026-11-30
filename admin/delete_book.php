<?php
session_start();
include("../includes/db.php");
include("../includes/admin_header.php");
include_once("../includes/email_helper.php");

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

if (isset($_GET['id'])) {
    $book_id = (int)$_GET['id'];

    // Get book info before deleting (for writer notification)
    $stmt = $conn->prepare("SELECT title, writer_id, image FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($book) {
        // Set status to deleted instead of hard delete
        $conn->query("UPDATE books SET status='deleted', delete_request=0 WHERE id=$book_id");

        // Notify writer if this is a writer's book
        if ($book['writer_id']) {
            $ws = $conn->prepare("SELECT full_name, email FROM writer_applications WHERE id=?");
            $ws->bind_param("i", $book['writer_id']); $ws->execute();
            $writer = $ws->get_result()->fetch_assoc(); $ws->close();

            if ($writer) {
                $emailBody = emailAdminDeletedBook($writer['full_name'], $book['title']);
                sendAndLog($conn, null, $book['writer_id'], $writer['email'], 'Book Removed — Readify', $emailBody,
                    'warning', 'Book Removed by Admin ⚠️', 'Your book "' . $book['title'] . '" has been removed from the store by an administrator.');
            }
        }
    }

    echo "<script>
            alert('Book deleted successfully!');
            window.location.href='manage_books.php';
          </script>";
    exit;

} else {
    echo "<script>
            alert('No book ID provided.');
            window.location.href='manage_books.php';
          </script>";
    exit;
}
?>
