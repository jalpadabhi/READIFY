<?php
/**
 * Library Action Handler
 * Actions: download, remove, list
 */
session_start();
include("db.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$book_id = intval($_POST['book_id'] ?? $_GET['book_id'] ?? 0);

switch($action) {
    case 'download':
        if(!$book_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid book']);
            exit;
        }
        
        // Check if book exists in library and is purchased
        $chk = $conn->prepare("SELECT is_purchased, is_downloaded FROM user_library WHERE user_id=? AND book_id=?");
        $chk->bind_param("ii", $user_id, $book_id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();
        
        if(!$row) {
            echo json_encode(['status' => 'error', 'message' => 'Book not in library']);
            exit;
        }
        
        if(!$row['is_purchased']) {
            echo json_encode(['status' => 'error', 'message' => 'Only purchased books can be downloaded']);
            exit;
        }
        
        if($row['is_downloaded']) {
            echo json_encode(['status' => 'error', 'message' => 'Already downloaded']);
            exit;
        }
        
        // Mark as downloaded
        $upd = $conn->prepare("UPDATE user_library SET is_downloaded=1, download_date=NOW() WHERE user_id=? AND book_id=?");
        $upd->bind_param("ii", $user_id, $book_id);
        $upd->execute();
        $upd->close();
        
        echo json_encode(['status' => 'success', 'message' => 'Book downloaded to your library']);
        break;
        
    case 'remove':
        if(!$book_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid book']);
            exit;
        }
        
        $del = $conn->prepare("DELETE FROM user_library WHERE user_id=? AND book_id=?");
        $del->bind_param("ii", $user_id, $book_id);
        $del->execute();
        $del->close();
        
        // Also remove from subscription_books
        $conn->query("DELETE FROM subscription_books WHERE user_id=$user_id AND book_id=$book_id");
        
        echo json_encode(['status' => 'success', 'message' => 'Book removed from library']);
        break;
        
    case 'list':
        $tab = $_GET['tab'] ?? 'all';
        
        // Check active subscription
        $hasActiveSub = false;
        $sq = $conn->prepare("SELECT id FROM subscriptions WHERE user_id=? AND status='active' AND end_date >= CURDATE() LIMIT 1");
        $sq->bind_param("i", $user_id);
        $sq->execute();
        $sq->store_result();
        $hasActiveSub = $sq->num_rows > 0;
        $sq->close();
        
        $where = "ul.user_id = $user_id";
        if($tab === 'downloaded') {
            $where .= " AND ul.is_downloaded = 1";
        } else {
            // All books: purchased OR (subscription + active sub)
            if($hasActiveSub) {
                $where .= " AND (ul.is_purchased = 1 OR ul.is_subscription = 1)";
            } else {
                $where .= " AND ul.is_purchased = 1";
            }
        }
        
        $sql = "SELECT ul.*, b.title, b.author, b.image, b.price, b.pdf_file 
                FROM user_library ul 
                JOIN books b ON ul.book_id = b.id 
                WHERE $where 
                ORDER BY ul.last_opened DESC";
        
        $result = $conn->query($sql);
        $books = [];
        while($row = $result->fetch_assoc()) {
            // Check if subscription book is still accessible
            $accessible = true;
            if($row['is_subscription'] && !$row['is_purchased'] && !$hasActiveSub) {
                $accessible = false;
            }
            $row['accessible'] = $accessible;
            $books[] = $row;
        }
        
        echo json_encode(['status' => 'success', 'books' => $books, 'has_active_sub' => $hasActiveSub]);
        break;
        
    default:
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
?>
