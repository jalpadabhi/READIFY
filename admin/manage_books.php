<?php
$pageTitle = 'Manage Books';
include("../includes/admin_header.php");
include_once("../includes/email_helper.php");

// Helper to get writer info from book
function getWriterInfo($conn, $writerId) {
    if (!$writerId) return null;
    $ws = $conn->prepare("SELECT id, full_name, email FROM writer_applications WHERE id=?");
    $ws->bind_param("i", $writerId); $ws->execute();
    $result = $ws->get_result();
    $data = $result->fetch_assoc();
    $ws->close();
    return $data;
}

// ============ ACTIONS ============

// Approve book (pending → approved)
if(isset($_GET['approve'])) {
    $bid = intval($_GET['approve']);
    $conn->query("UPDATE books SET status='approved' WHERE id=$bid");
    // Set release_date to current date on first approval only (NULL → CURDATE)
    $conn->query("UPDATE book_info SET release_date = CURDATE() WHERE book_id = $bid AND release_date IS NULL");
    // If no book_info row exists yet, create one with release_date
    if ($conn->affected_rows === 0) {
        $biCheck = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM book_info WHERE book_id = $bid"));
        if (!$biCheck) {
            $catId = mysqli_fetch_assoc(mysqli_query($conn, "SELECT category_id FROM books WHERE id = $bid"))['category_id'] ?? 0;
            $conn->query("INSERT INTO book_info (book_id, category_id, release_date) VALUES ($bid, $catId, CURDATE())");
        }
    }
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookApproved($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Approved — Readify', $emailBody,
                'success', 'Book Approved! 📖', 'Your book "' . $book['title'] . '" has been approved and is now live on the store.');
        }
    }
    // Notify all subscribers about new book
    if ($book) {
        notifySubscribers($conn, 'info', '📚 New Book Available!', 'A new book "' . $book['title'] . '" by ' . $book['author'] . ' is now available on Readify!', '../pages/book_details.php?id=' . $bid, 'book');
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Reject book (pending → rejected)
if(isset($_GET['reject'])) {
    $bid = intval($_GET['reject']);
    $conn->query("UPDATE books SET status='rejected' WHERE id=$bid");
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookRejected($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Review Update — Readify', $emailBody,
                'warning', 'Book Rejected', 'Your book "' . $book['title'] . '" was not approved. Please review and resubmit.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Approve book update (pending_update → approved)
if(isset($_GET['approve_update'])) {
    $bid = intval($_GET['approve_update']);
    $conn->query("UPDATE books SET status='approved' WHERE id=$bid");
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookUpdateApproved($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Update Approved — Readify', $emailBody,
                'success', 'Book Update Approved ✏️', 'Your update for "' . $book['title'] . '" has been approved and is now live.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Reject book update (pending_update → approved, keep old data)
if(isset($_GET['reject_update'])) {
    $bid = intval($_GET['reject_update']);
    $conn->query("UPDATE books SET status='approved' WHERE id=$bid");
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookUpdateRejected($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Update Rejected — Readify', $emailBody,
                'warning', 'Book Update Rejected', 'Your update for "' . $book['title'] . '" was rejected. Original data remains unchanged.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Approve book delete (pending_delete → deleted)
if(isset($_GET['approve_delete'])) {
    $bid = intval($_GET['approve_delete']);
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    $conn->query("UPDATE books SET status='deleted', delete_request=0 WHERE id=$bid");
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookDeleteApproved($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Deletion Approved — Readify', $emailBody,
                'info', 'Book Deleted 🗑️', 'Your request to delete "' . $book['title'] . '" has been approved.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Reject book delete (pending_delete → approved)
if(isset($_GET['reject_delete'])) {
    $bid = intval($_GET['reject_delete']);
    $conn->query("UPDATE books SET status='approved', delete_request=0 WHERE id=$bid");
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailBookDeleteRejected($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Deletion Rejected — Readify', $emailBody,
                'warning', 'Delete Request Rejected', 'Your request to delete "' . $book['title'] . '" was rejected. The book remains live.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Admin direct delete (→ deleted + email writer)
if(isset($_GET['delete'])) {
    $bid = intval($_GET['delete']);
    $book = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM books WHERE id=$bid"));
    $conn->query("UPDATE books SET status='deleted', delete_request=0 WHERE id=$bid");
    if ($book && $book['writer_id']) {
        $writer = getWriterInfo($conn, $book['writer_id']);
        if ($writer) {
            $emailBody = emailAdminDeletedBook($writer['full_name'], $book['title']);
            sendAndLog($conn, null, $writer['id'], $writer['email'], 'Book Removed — Readify', $emailBody,
                'warning', 'Book Removed by Admin ⚠️', 'Your book "' . $book['title'] . '" has been removed from the store by an administrator.');
        }
    }
    echo "<script>window.location='manage_books.php';</script>"; exit;
}

// Tab filter — map dashboard shortcut links to requests page
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'new';
$reqTab = $_GET['req'] ?? 'add';

// Auto-redirect dashboard links (filter=pending, pending_update, pending_delete) to requests view
if ($filter === 'pending') { $filter = 'requests'; $reqTab = 'add'; }
elseif ($filter === 'pending_update') { $filter = 'requests'; $reqTab = 'update'; }
elseif ($filter === 'pending_delete') { $filter = 'requests'; $reqTab = 'delete'; }

// ========== ALL BOOKS: approved only, with search + sort ==========
$allBooks = [];
if ($filter === 'all' || $filter === 'approved') {
    $allQuery = "SELECT b.*, wa.full_name as writer_name, COALESCE(b.rate, 0) as book_rate, bi.release_date as book_release_date
        FROM books b LEFT JOIN writer_applications wa ON b.writer_id = wa.id
        LEFT JOIN book_info bi ON b.id = bi.book_id
        WHERE b.status='approved'";
    if (!empty($search)) {
        $esc = $conn->real_escape_string($search);
        $allQuery .= " AND (b.title LIKE '%$esc%' OR wa.full_name LIKE '%$esc%' OR b.author LIKE '%$esc%')";
    }
    switch($sort) {
        case 'old': $allQuery .= " ORDER BY b.id ASC"; break;
        case 'az': $allQuery .= " ORDER BY b.title ASC"; break;
        case 'za': $allQuery .= " ORDER BY b.title DESC"; break;
        default: $allQuery .= " ORDER BY b.id DESC"; break;
    }
    $abq = mysqli_query($conn, $allQuery);
    if($abq) while($ab = mysqli_fetch_assoc($abq)) $allBooks[] = $ab;
}

// ========== REQUESTS: show pending + processed ==========
$addRequests = []; $updateRequests = []; $deleteRequests = [];
if ($filter === 'requests') {
    $aq = mysqli_query($conn, "SELECT b.*, wa.full_name as writer_name FROM books b LEFT JOIN writer_applications wa ON b.writer_id=wa.id WHERE b.status IN ('pending','rejected') ORDER BY b.id DESC");
    if($aq) while($a = mysqli_fetch_assoc($aq)) $addRequests[] = $a;
    $uq = mysqli_query($conn, "SELECT b.*, wa.full_name as writer_name FROM books b LEFT JOIN writer_applications wa ON b.writer_id=wa.id WHERE b.status='pending_update' ORDER BY b.id DESC");
    if($uq) while($u = mysqli_fetch_assoc($uq)) $updateRequests[] = $u;
    $dq = mysqli_query($conn, "SELECT b.*, wa.full_name as writer_name FROM books b LEFT JOIN writer_applications wa ON b.writer_id=wa.id WHERE b.status='pending_delete' ORDER BY b.id DESC");
    if($dq) while($d = mysqli_fetch_assoc($dq)) $deleteRequests[] = $d;
}

// Counts for request tabs (include processed)
$countPending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status IN ('pending','rejected')"))['c'] ?? 0;
$countUpdate = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending_update'"))['c'] ?? 0;
$countDelete = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending_delete'"))['c'] ?? 0;
$countApproved = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='approved'"))['c'] ?? 0;
?>
<style>
  .content-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 16px; font-size:0.75rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); background:var(--gray-50); }
  tbody td { padding:12px 16px; font-size:0.85rem; border-bottom:1px solid var(--border-color); }
  tbody tr:hover { background:var(--gray-50); }
  .book-cell { display:flex; align-items:center; gap:10px; }
  .book-cell img { width:40px; height:54px; object-fit:cover; border-radius:4px; }
  .action-btn { padding:5px 10px; border-radius:var(--radius-sm); font-size:0.75rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; display:inline-flex; align-items:center; gap:4px; text-decoration:none; }
  .action-btn.approve { background:#D1FAE5; color:#059669; } .action-btn.approve:hover { background:#059669; color:#fff; }
  .action-btn.reject { background:#FEE2E2; color:#DC2626; } .action-btn.reject:hover { background:#DC2626; color:#fff; }
  .action-btn.delete { background:#FEE2E2; color:#DC2626; } .action-btn.delete:hover { background:#DC2626; color:#fff; }
  .page-tabs { display:flex; gap:4px; margin-bottom:24px; }
  .page-tabs a { padding:10px 24px; border-radius:var(--radius-md); font-size:0.88rem; font-weight:700; color:var(--text-secondary); text-decoration:none; transition:all 0.2s; border:1.5px solid var(--border-color); background:var(--bg-card); }
  .page-tabs a.active { background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border-color:transparent; box-shadow:0 4px 12px rgba(37,99,235,0.25); }
  .page-tabs a .badge-count { background:#EF4444; color:#fff; font-size:0.65rem; padding:2px 7px; border-radius:var(--radius-full); margin-left:6px; }
  .req-tabs { display:flex; gap:4px; margin-bottom:20px; background:var(--gray-50); border-radius:var(--radius-md); padding:4px; }
  .req-tabs a { padding:8px 16px; border-radius:var(--radius-sm); font-size:0.82rem; font-weight:600; color:var(--text-secondary); text-decoration:none; transition:all 0.2s; }
  .req-tabs a.active { background:var(--bg-card); color:var(--primary); box-shadow:var(--shadow-sm); }
  .search-bar { display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap; align-items:center; }
  .search-input { padding:10px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); outline:none; width:300px; transition:border-color 0.2s; }
  .search-input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.08); }
  .sort-select { padding:10px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.85rem; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); outline:none; cursor:pointer; }
</style>

<!-- Page Tabs: All Books | Requests -->
<!-- <div class="page-tabs">
  <a href="?filter=all" class="<?= ($filter==='all'||$filter==='approved')?'active':''; ?>"><i class="fas fa-book"></i> All Books (<?= $countApproved; ?>)</a>
  <a href="?filter=requests&req=add" class="<?= $filter==='requests'?'active':''; ?>"><i class="fas fa-inbox"></i> Requests <?php if(($countPending+$countUpdate+$countDelete)>0): ?><span class="badge-count"><?= $countPending+$countUpdate+$countDelete; ?></span><?php endif; ?></a>
</div> -->

<?php if($filter !== 'requests'): ?>
<!-- ============ ALL BOOKS PAGE ============ -->
<div class="search-bar">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <input type="hidden" name="filter" value="all">
    <input type="text" name="search" class="search-input" placeholder="Search book name or writer..." value="<?= htmlspecialchars($search); ?>">
    <select name="sort" class="sort-select" onchange="this.form.submit();">
      <option value="new" <?= $sort==='new'?'selected':''; ?>>New First</option>
      <option value="old" <?= $sort==='old'?'selected':''; ?>>Old First</option>
      <option value="az" <?= $sort==='az'?'selected':''; ?>>A-Z</option>
      <option value="za" <?= $sort==='za'?'selected':''; ?>>Z-A</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
    <?php if($search): ?><a href="?filter=all" class="btn btn-ghost btn-sm"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
  </form>
</div>

<div style="margin-bottom:16px;"><h3><?= count($allBooks); ?> Approved Books</h3></div>

<div class="content-card">
  <table>
    <thead><tr><th>Book Name</th><th>Writer</th><th>Price</th><th>Rate</th><th>Quantity</th><th>Readers</th><th>Purchases</th><th>Release Date</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach($allBooks as $b): ?>
      <tr>
        <td><div class="book-cell"><img src="<?= htmlspecialchars($b['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><strong><?= htmlspecialchars($b['title']); ?></strong><br><span style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['author']); ?></span></div></div></td>
        <td><?= htmlspecialchars($b['writer_name'] ?? 'Admin'); ?></td>
        <td>₹<?= number_format($b['price'],0); ?></td>
        <td><span style="color:#F59E0B;">★</span> <?= number_format($b['book_rate'] ?? $b['rate'] ?? 0, 1); ?></td>
        <td><?= intval($b['stock'] ?? 0); ?></td>
        <td><?= number_format($b['reader_count'] ?? 0); ?></td>
        <td><strong><?= number_format($b['purchase_count'] ?? 0); ?></strong></td>
        <td><?= !empty($b['book_release_date']) ? date('M d, Y', strtotime($b['book_release_date'])) : '<span style="color:var(--text-muted);">—</span>'; ?></td>
        <td>
          <a href="?delete=<?= $b['id']; ?>&filter=all" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this book? It will be removed from DB, User Panel, and Writer Dashboard.');" title="Delete"><i class="fas fa-trash"></i> Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($allBooks)): ?><tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-muted);">No approved books found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php else: ?>
<!-- ============ REQUESTS PAGE ============ -->
<div class="req-tabs">
  <a href="?filter=requests&req=add" class="<?= $reqTab==='add'?'active':''; ?>">Add Requests <?php if($countPending>0): ?><span class="badge-count"><?= $countPending; ?></span><?php endif; ?></a>
  <a href="?filter=requests&req=update" class="<?= $reqTab==='update'?'active':''; ?>">Update Requests <?php if($countUpdate>0): ?><span class="badge-count"><?= $countUpdate; ?></span><?php endif; ?></a>
  <a href="?filter=requests&req=delete" class="<?= $reqTab==='delete'?'active':''; ?>">Delete Requests <?php if($countDelete>0): ?><span class="badge-count"><?= $countDelete; ?></span><?php endif; ?></a>
</div>

<?php if($reqTab === 'add'): ?>
<!-- Add Requests -->
<div class="content-card">
  <table>
    <thead><tr><th>Book</th><th>Writer</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($addRequests as $b): ?>
      <tr>
        <td><div class="book-cell"><img src="<?= htmlspecialchars($b['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><strong><?= htmlspecialchars($b['title']); ?></strong><br><span style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['author']); ?></span></div></div></td>
        <td><?= htmlspecialchars($b['writer_name'] ?? 'N/A'); ?></td>
        <td><?= htmlspecialchars($b['category']); ?></td>
        <td>₹<?= number_format($b['price'],0); ?></td>
        <td><?= intval($b['stock'] ?? 0); ?></td>
        <td><span class="badge <?= $b['status']==='pending'?'badge-warning':'badge-danger'; ?>"><?= ucfirst($b['status']); ?></span></td>
        <td style="display:flex;gap:6px;">
          <?php if($b['status'] === 'pending'): ?>
            <a href="?approve=<?= $b['id']; ?>" class="action-btn approve" onclick="return confirm('Approve this book? It will be visible everywhere.');"><i class="fas fa-check"></i> Approve</a>
            <a href="?reject=<?= $b['id']; ?>" class="action-btn reject" onclick="return confirm('Reject this book?');"><i class="fas fa-times"></i> Reject</a>
          <?php elseif($b['status'] === 'rejected'): ?>
            <a href="?approve=<?= $b['id']; ?>" class="action-btn approve" onclick="return confirm('Re-approve this book?');"><i class="fas fa-redo"></i> Re-Approve</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($addRequests)): ?><tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-muted);"><i class="fas fa-inbox" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No add requests</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php elseif($reqTab === 'update'): ?>
<!-- Update Requests -->
<div class="content-card">
  <table>
    <thead><tr><th>Book</th><th>Writer</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($updateRequests as $b): ?>
      <tr>
        <td><div class="book-cell"><img src="<?= htmlspecialchars($b['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><strong><?= htmlspecialchars($b['title']); ?></strong><br><span style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['author']); ?></span></div></div></td>
        <td><?= htmlspecialchars($b['writer_name'] ?? 'N/A'); ?></td>
        <td><?= htmlspecialchars($b['category']); ?></td>
        <td>₹<?= number_format($b['price'],0); ?></td>
        <td><?= intval($b['stock'] ?? 0); ?></td>
        <td style="display:flex;gap:6px;">
          <a href="?approve_update=<?= $b['id']; ?>" class="action-btn approve" onclick="return confirm('Approve this update? Changes will be live everywhere.');"><i class="fas fa-check"></i> Approve</a>
          <a href="?reject_update=<?= $b['id']; ?>" class="action-btn reject" onclick="return confirm('Reject this update? Original data will remain.');"><i class="fas fa-times"></i> Reject</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($updateRequests)): ?><tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted);"><i class="fas fa-inbox" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No pending update requests</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php elseif($reqTab === 'delete'): ?>
<!-- Delete Requests -->
<div class="content-card">
  <table>
    <thead><tr><th>Book</th><th>Writer</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($deleteRequests as $b): ?>
      <tr>
        <td><div class="book-cell"><img src="<?= htmlspecialchars($b['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><strong><?= htmlspecialchars($b['title']); ?></strong><br><span style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['author']); ?></span></div></div></td>
        <td><?= htmlspecialchars($b['writer_name'] ?? 'N/A'); ?></td>
        <td><?= htmlspecialchars($b['category']); ?></td>
        <td>₹<?= number_format($b['price'],0); ?></td>
        <td style="display:flex;gap:6px;">
          <a href="?approve_delete=<?= $b['id']; ?>" class="action-btn approve" onclick="return confirm('Approve deletion? Book will be removed everywhere.');"><i class="fas fa-check"></i> Approve</a>
          <a href="?reject_delete=<?= $b['id']; ?>" class="action-btn reject" onclick="return confirm('Reject deletion? Book will remain live.');"><i class="fas fa-times"></i> Reject</a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($deleteRequests)): ?><tr><td colspan="5" style="text-align:center;padding:32px;color:var(--text-muted);"><i class="fas fa-inbox" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No pending delete requests</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php endif; ?>

    </div></main></div>
</body></html>

