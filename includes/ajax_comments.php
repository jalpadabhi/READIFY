<?php
/**
 * Readify — Comment System AJAX Handler
 * Handles: fetch_comments, fetch_replies, add_comment, edit_comment, delete_comment, like_dislike
 */
session_start();
include_once(__DIR__ . "/db.php");
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$userId = $_SESSION['user_id'] ?? null;

// Helper: time ago
function commentTimeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff/60) . ' min ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    if ($diff < 172800) return 'Yesterday';
    if ($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M d, Y', strtotime($datetime));
}

switch ($action) {

    // ============ FETCH PARENT COMMENTS (paginated) ============
    case 'fetch_comments':
        $bookId = intval($_GET['book_id'] ?? 0);
        $offset = intval($_GET['offset'] ?? 0);
        $limit = intval($_GET['limit'] ?? 3);
        if (!$bookId) { echo json_encode(['status'=>'error','message'=>'Invalid book']); exit; }

        // Total parent comments count
        $cntStmt = $conn->prepare("SELECT COUNT(*) FROM comments WHERE book_id=? AND parent_id IS NULL");
        $cntStmt->bind_param("i", $bookId); $cntStmt->execute();
        $cntStmt->bind_result($totalComments); $cntStmt->fetch(); $cntStmt->close();

        // Fetch parent comments
        $sql = "SELECT c.id, c.user_id, c.comment, c.created_at, u.full_name,
                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=c.id AND type='like'),0) as likes,
                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=c.id AND type='dislike'),0) as dislikes,
                COALESCE((SELECT COUNT(*) FROM comments WHERE parent_id=c.id),0) as reply_count" .
                ($userId ? ", (SELECT type FROM comment_likes WHERE comment_id=c.id AND user_id=$userId LIMIT 1) as user_reaction" : ", NULL as user_reaction") .
                " FROM comments c JOIN users u ON c.user_id=u.id WHERE c.book_id=? AND c.parent_id IS NULL ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $bookId, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $comments = [];
        while ($row = $result->fetch_assoc()) {
            $row['time_ago'] = commentTimeAgo($row['created_at']);
            $row['is_owner'] = ($userId && $userId == $row['user_id']) ? true : false;
            $comments[] = $row;
        }
        $stmt->close();

        echo json_encode([
            'status' => 'success',
            'comments' => $comments,
            'total' => (int)$totalComments,
            'offset' => $offset,
            'has_more' => ($offset + $limit) < $totalComments
        ]);
        break;

    // ============ FETCH REPLIES ============
    case 'fetch_replies':
        $parentId = intval($_GET['parent_id'] ?? 0);
        if (!$parentId) { echo json_encode(['status'=>'error','message'=>'Invalid parent']); exit; }

        $sql = "SELECT c.id, c.user_id, c.comment, c.created_at, c.parent_id, u.full_name,
                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=c.id AND type='like'),0) as likes,
                COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=c.id AND type='dislike'),0) as dislikes" .
                ($userId ? ", (SELECT type FROM comment_likes WHERE comment_id=c.id AND user_id=$userId LIMIT 1) as user_reaction" : ", NULL as user_reaction") .
                " FROM comments c JOIN users u ON c.user_id=u.id WHERE c.parent_id=? ORDER BY c.created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $parentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $replies = [];
        while ($row = $result->fetch_assoc()) {
            $row['time_ago'] = commentTimeAgo($row['created_at']);
            $row['is_owner'] = ($userId && $userId == $row['user_id']) ? true : false;
            $replies[] = $row;
        }
        $stmt->close();

        echo json_encode(['status'=>'success', 'replies'=>$replies]);
        break;

    // ============ ADD COMMENT / REPLY ============
    case 'add_comment':
        if (!$userId) { echo json_encode(['status'=>'error','message'=>'Please login to comment']); exit; }
        $bookId = intval($_POST['book_id'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $parentId = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

        if (!$bookId || empty($comment)) { echo json_encode(['status'=>'error','message'=>'Comment cannot be empty']); exit; }

        $stmt = $conn->prepare("INSERT INTO comments (user_id, book_id, comment, parent_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisi", $userId, $bookId, $comment, $parentId);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        // Fetch the newly created comment
        $stmt2 = $conn->prepare("SELECT c.id, c.user_id, c.comment, c.created_at, c.parent_id, u.full_name FROM comments c JOIN users u ON c.user_id=u.id WHERE c.id=?");
        $stmt2->bind_param("i", $newId); $stmt2->execute();
        $newComment = $stmt2->get_result()->fetch_assoc();
        $stmt2->close();
        $newComment['time_ago'] = 'Just now';
        $newComment['likes'] = 0;
        $newComment['dislikes'] = 0;
        $newComment['reply_count'] = 0;
        $newComment['user_reaction'] = null;
        $newComment['is_owner'] = true;

        echo json_encode(['status'=>'success', 'comment'=>$newComment]);
        break;

    // ============ EDIT COMMENT ============
    case 'edit_comment':
        if (!$userId) { echo json_encode(['status'=>'error','message'=>'Not authorized']); exit; }
        $commentId = intval($_POST['comment_id'] ?? 0);
        $newText = trim($_POST['comment'] ?? '');
        if (!$commentId || empty($newText)) { echo json_encode(['status'=>'error','message'=>'Invalid data']); exit; }

        // Verify ownership
        $chk = $conn->prepare("SELECT user_id FROM comments WHERE id=?");
        $chk->bind_param("i", $commentId); $chk->execute();
        $chk->bind_result($ownerId); $chk->fetch(); $chk->close();
        if ($ownerId != $userId) { echo json_encode(['status'=>'error','message'=>'Not your comment']); exit; }

        $stmt = $conn->prepare("UPDATE comments SET comment=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sii", $newText, $commentId, $userId);
        $stmt->execute(); $stmt->close();

        echo json_encode(['status'=>'success', 'comment'=>$newText]);
        break;

    // ============ DELETE COMMENT ============
    case 'delete_comment':
        if (!$userId) { echo json_encode(['status'=>'error','message'=>'Not authorized']); exit; }
        $commentId = intval($_POST['comment_id'] ?? 0);
        if (!$commentId) { echo json_encode(['status'=>'error','message'=>'Invalid comment']); exit; }

        // Verify ownership
        $chk = $conn->prepare("SELECT user_id FROM comments WHERE id=?");
        $chk->bind_param("i", $commentId); $chk->execute();
        $chk->bind_result($ownerId); $chk->fetch(); $chk->close();
        if ($ownerId != $userId) { echo json_encode(['status'=>'error','message'=>'Not your comment']); exit; }

        // Delete likes on replies first
        $conn->query("DELETE cl FROM comment_likes cl JOIN comments c ON cl.comment_id=c.id WHERE c.parent_id=$commentId");
        // Delete replies
        $conn->query("DELETE FROM comments WHERE parent_id=$commentId");
        // Delete likes on parent
        $conn->query("DELETE FROM comment_likes WHERE comment_id=$commentId");
        // Delete the comment
        $stmt = $conn->prepare("DELETE FROM comments WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $commentId, $userId); $stmt->execute(); $stmt->close();

        echo json_encode(['status'=>'success']);
        break;

    // ============ LIKE / DISLIKE ============
    case 'like_dislike':
        if (!$userId) { echo json_encode(['status'=>'error','message'=>'Please login to react']); exit; }
        $commentId = intval($_POST['comment_id'] ?? 0);
        $type = $_POST['type'] ?? '';
        if (!$commentId || !in_array($type, ['like','dislike'])) {
            echo json_encode(['status'=>'error','message'=>'Invalid reaction']);
            exit;
        }

        // Check existing reaction
        $chk = $conn->prepare("SELECT id, type FROM comment_likes WHERE user_id=? AND comment_id=?");
        $chk->bind_param("ii", $userId, $commentId); $chk->execute();
        $existing = $chk->get_result()->fetch_assoc(); $chk->close();

        if ($existing) {
            if ($existing['type'] === $type) {
                // Same reaction → remove it (toggle off)
                $del = $conn->prepare("DELETE FROM comment_likes WHERE id=?");
                $del->bind_param("i", $existing['id']); $del->execute(); $del->close();
            } else {
                // Different reaction → update
                $upd = $conn->prepare("UPDATE comment_likes SET type=? WHERE id=?");
                $upd->bind_param("si", $type, $existing['id']); $upd->execute(); $upd->close();
            }
        } else {
            // No existing → insert
            $ins = $conn->prepare("INSERT INTO comment_likes (user_id, comment_id, type) VALUES (?, ?, ?)");
            $ins->bind_param("iis", $userId, $commentId, $type); $ins->execute(); $ins->close();
        }

        // Get updated counts
        $likes = 0; $dislikes = 0; $userReaction = null;
        $cq = $conn->prepare("SELECT
            COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=? AND type='like'),0),
            COALESCE((SELECT COUNT(*) FROM comment_likes WHERE comment_id=? AND type='dislike'),0),
            (SELECT type FROM comment_likes WHERE comment_id=? AND user_id=? LIMIT 1)");
        $cq->bind_param("iiii", $commentId, $commentId, $commentId, $userId);
        $cq->execute();
        $cq->bind_result($likes, $dislikes, $userReaction);
        $cq->fetch(); $cq->close();

        echo json_encode([
            'status' => 'success',
            'likes' => (int)$likes,
            'dislikes' => (int)$dislikes,
            'user_reaction' => $userReaction
        ]);
        break;

    default:
        echo json_encode(['status'=>'error','message'=>'Unknown action']);
}
?>
