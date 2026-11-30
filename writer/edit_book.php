<?php
session_start();
include("../includes/db.php");
include_once("../includes/email_helper.php");
if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];
$writer_name = $_SESSION['writer_name'];
$book_id = intval($_GET['id'] ?? 0);

// Verify ownership
$stmt = $conn->prepare("SELECT b.*, bi.publisher, bi.pages as bi_pages, bi.isbn as bi_isbn, bi.full_description FROM books b LEFT JOIN book_info bi ON b.id = bi.book_id WHERE b.id=? AND b.writer_id=?");
$stmt->bind_param("ii", $book_id, $writer_id); $stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$book) { echo "<script>alert('Book not found');window.location='dashboard.php?tab=books';</script>"; exit; }

$cats = [];
$cr = mysqli_query($conn, "SELECT DISTINCT category FROM books ORDER BY category");
while($c = mysqli_fetch_assoc($cr)) $cats[] = $c['category'];

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']); $category = trim($_POST['category']);
    $price = floatval($_POST['price']); $description = trim($_POST['description'] ?? '');
    $new_cat = trim($_POST['new_category'] ?? '');
    $publisher_name = trim($_POST['publisher_name'] ?? '');
    $pages = intval($_POST['pages'] ?? 0);
    $isbn = trim($_POST['isbn'] ?? '');
    if($new_cat) $category = $new_cat;

    $image_name = $book['image'];
    if (!empty($_FILES['cover_image']['name']) && $_FILES['cover_image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $img_filename = 'book_' . time() . '_' . rand(100,999) . '.' . $ext;
            $image_name = '../assets/images/' . $img_filename;
            $img_dir = __DIR__ . '/../assets/images/';
            if (!is_dir($img_dir)) mkdir($img_dir, 0755, true);
            move_uploaded_file($_FILES['cover_image']['tmp_name'], $img_dir . $img_filename);
        }
    }
    $pdf_file = $book['pdf_file'];
    if (!empty($_FILES['pdf_file']['name']) && $_FILES['pdf_file']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $pdf_filename = 'book_' . time() . '_' . rand(100,999) . '.pdf';
            $pdf_file = '../assets/book_pdf/' . $pdf_filename;
            $pdf_dir = __DIR__ . '/../assets/book_pdf/';
            if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0755, true);
            move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdf_dir . $pdf_filename);
        }
    }
    $pagesVal = ($pages > 0) ? $pages : null;
    $stock = max(0, intval($_POST['stock'] ?? $book['stock'] ?? 0));

    $upd = $conn->prepare("UPDATE books SET title=?, category=?, price=?, description=?, image=?, pdf_file=?, publisher_name=?, pages=?, isbn=?, stock=?, status='pending_update' WHERE id=? AND writer_id=?");
    $upd->bind_param("ssdssssissii", $title, $category, $price, $description, $image_name, $pdf_file, $publisher_name, $pagesVal, $isbn, $stock, $book_id, $writer_id);
    if($upd->execute()) {
        $success = "Book update submitted for admin review!";
        $book['title']=$title; $book['category']=$category; $book['price']=$price; $book['description']=$description; $book['image']=$image_name;
        $book['publisher_name']=$publisher_name; $book['pages']=$pagesVal; $book['isbn']=$isbn;

        $biCheck = $conn->prepare("SELECT id FROM book_info WHERE book_id=?");
        $biCheck->bind_param("i", $book_id); $biCheck->execute();
        if ($biCheck->get_result()->num_rows > 0) {
            $biUpd = $conn->prepare("UPDATE book_info SET publisher=?, pages=?, isbn=?, full_description=? WHERE book_id=?");
            $biUpd->bind_param("sissi", $publisher_name, $pagesVal, $isbn, $description, $book_id);
            @$biUpd->execute(); @$biUpd->close();
        } else {
            $category_id = $book['category_id'] ?? 0;
            $biIns = $conn->prepare("INSERT INTO book_info (book_id, category_id, publisher, pages, isbn, full_description) VALUES (?,?,?,?,?,?)");
            $biIns->bind_param("iisiss", $book_id, $category_id, $publisher_name, $pagesVal, $isbn, $description);
            @$biIns->execute(); @$biIns->close();
        }
        $biCheck->close();

        $reqStmt = $conn->prepare("INSERT INTO writer_requests (writer_id, book_id, request_type, status) VALUES (?, ?, 'update', 'pending')");
        $reqStmt->bind_param("ii", $writer_id, $book_id);
        @$reqStmt->execute(); @$reqStmt->close();

        addNotification($conn, null, $writer_id, 'info', 'Book Under Review ✏️', 'Your update for "' . $title . '" has been submitted for admin review.');
        addNotification($conn, null, null, 'info', 'Book Update Request', 'Writer updated "' . $title . '". Please review the changes.');
    }
    else $error = "Update failed";
    $upd->close();
}

$tab = 'edit_book';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Book — Writer Dashboard</title>
<link rel="stylesheet" href="../assets/css/theme.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:var(--font-sans); background:var(--bg-primary); color:var(--text-primary); }
  .writer-layout { display:flex; min-height:100vh; }
  .writer-sidebar {
    width:260px; background:#1E1B4B; color:#E0E7FF;
    padding:0; position:fixed; top:0; left:0; bottom:0;
    overflow-y:auto; z-index:100; display:flex; flex-direction:column;
  }
  .sidebar-logo { display:flex; align-items:center; gap:10px; padding:20px 24px; text-decoration:none; border-bottom:1px solid rgba(255,255,255,0.06); }
  .sidebar-logo .logo-icon { width:36px; height:36px; background:#7C3AED; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.9rem; }
  .sidebar-logo .logo-text { font-family:var(--font-serif); font-size:1.2rem; font-weight:700; color:#E0E7FF; }
  .sidebar-logo .logo-text span { color:#A78BFA; }
  .sidebar-label { font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#64748B; padding:16px 24px 8px; }
  .sidebar-nav { list-style:none; padding:0; }
  .sidebar-nav li a { display:flex; align-items:center; gap:12px; padding:11px 24px; font-size:0.88rem; font-weight:500; color:#94A3B8; text-decoration:none; transition:all 0.2s; border-left:3px solid transparent; }
  .sidebar-nav li a:hover, .sidebar-nav li a.active { color:#E0E7FF; background:rgba(124,58,237,0.15); border-left-color:#7C3AED; }
  .sidebar-nav li a i { width:18px; text-align:center; }
  .sidebar-bottom { margin-top:auto; padding:16px 24px; border-top:1px solid rgba(255,255,255,0.06); }
  .sidebar-user { display:flex; align-items:center; gap:10px; }
  .sidebar-user .avatar { width:36px; height:36px; background:#7C3AED; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.85rem; }
  .sidebar-user .user-info { flex:1; }
  .sidebar-user .user-info .name { font-size:0.85rem; font-weight:600; color:#E0E7FF; }
  .sidebar-user .user-info .role { font-size:0.7rem; color:#64748B; }
  .writer-main { flex:1; margin-left:260px; }
  .writer-topbar { height:64px; background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:0 32px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:50; }
  .writer-topbar h2 { font-family:var(--font-sans); font-size:1.2rem; }
  .writer-content { padding:32px; }
  .edit-book-page { max-width:720px; margin:0 auto; }
  .form-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  .form-group { margin-bottom:20px; }
  .form-group label { display:block; font-size:0.82rem; font-weight:600; margin-bottom:6px; }
  .form-group input,.form-group select,.form-group textarea { width:100%; padding:11px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); outline:none; transition:all 0.2s; }
  .form-group input:focus,.form-group select:focus,.form-group textarea:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.08); }
  .form-group textarea { min-height:120px; resize:vertical; }
  .alert { padding:12px 16px; border-radius:var(--radius-md); font-size:0.85rem; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
  .alert-success { background:#D1FAE5; color:#059669; }
  .alert-error { background:#FEE2E2; color:#DC2626; }
  .current-img { width:100px; border-radius:var(--radius-md); margin-bottom:8px; }
  .optional-badge { display:inline-block; font-size:0.7rem; padding:2px 8px; background:#EDE9FE; color:#7C3AED; border-radius:var(--radius-full); margin-left:6px; font-weight:600; }
  .section-divider { font-size:0.88rem; font-weight:700; color:#7C3AED; margin:24px 0 16px; padding-bottom:8px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; gap:8px; }
  .mobile-toggle { display:none; background:none; border:none; font-size:1.3rem; color:var(--text-primary); cursor:pointer; }
  @media(max-width:992px){.writer-sidebar{transform:translateX(-100%);transition:transform 0.3s;}.writer-sidebar.open{transform:translateX(0);}.writer-main{margin-left:0;}.mobile-toggle{display:block;}}
  @media(max-width:576px){.form-row{grid-template-columns:1fr;}.writer-content{padding:16px;}}
</style></head><body>
<div class="writer-layout">
  <aside class="writer-sidebar" id="writerSidebar">
    <a href="dashboard.php" class="sidebar-logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><div class="logo-text">Writer<span>Hub</span></div></a>
    <div class="sidebar-label">Main</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=dashboard"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
      <li><a href="dashboard.php?tab=books" class="active"><i class="fas fa-book"></i> My Books</a></li>
      <li><a href="dashboard.php?tab=reviews"><i class="fas fa-star"></i> Reviews</a></li>
      <li><a href="dashboard.php?tab=orders"><i class="fas fa-shopping-bag"></i> Orders</a></li>
      <li><a href="add_book.php"><i class="fas fa-plus-circle"></i> Add Book</a></li>
    </ul>
    <div class="sidebar-label">Finance</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=earnings"><i class="fas fa-wallet"></i> Wallet & Earnings</a></li>
    </ul>
    <div class="sidebar-label">Account</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=profile"><i class="fas fa-user"></i> My Profile</a></li>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
    <div class="sidebar-bottom">
      <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($writer_name,0,1)); ?></div>
        <div class="user-info"><div class="name"><?= htmlspecialchars($writer_name); ?></div><div class="role">Writer</div></div>
      </div>
    </div>
  </aside>

  <main class="writer-main">
    <div class="writer-topbar">
      <div style="display:flex;align-items:center;gap:16px;">
        <button class="mobile-toggle" onclick="document.getElementById('writerSidebar').classList.toggle('open');"><i class="fas fa-bars"></i></button>
        <h2>Edit Book</h2>
      </div>
      <a href="../pages/home.php" style="font-size:0.85rem;color:#7C3AED;text-decoration:none;"><i class="fas fa-external-link-alt"></i> View Store</a>
    </div>
    <div class="writer-content">
      <div class="edit-book-page">
  <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success; ?></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error; ?></div><?php endif; ?>
  <div class="form-card">
    <form method="POST" enctype="multipart/form-data">
      <div class="section-divider"><i class="fas fa-book"></i> Basic Information</div>
      <div class="form-group"><label>Title</label><input name="title" value="<?= htmlspecialchars($book['title']); ?>" required></div>
      <div class="form-row">
        <div class="form-group"><label>Category</label>
          <select name="category"><?php foreach($cats as $c): ?><option value="<?= htmlspecialchars($c); ?>" <?= $book['category']===$c?'selected':''; ?>><?= htmlspecialchars($c); ?></option><?php endforeach; ?><option value="__new__">+ New</option></select>
        </div>
        <div class="form-group" id="newCatGrp" style="display:none;"><label>New Category</label><input name="new_category"></div>
        <div class="form-group"><label>Price (₹)</label><input type="number" name="price" value="<?= $book['price']; ?>" min="1" required></div>
      </div>
      <div class="form-group"><label>Description</label><textarea name="description"><?= htmlspecialchars($book['description'] ?? $book['full_description'] ?? ''); ?></textarea></div>

      <div class="section-divider"><i class="fas fa-info-circle"></i> Additional Details</div>
      <div class="form-row">
        <div class="form-group"><label>Publisher Name <span class="optional-badge">Optional</span></label><input name="publisher_name" value="<?= htmlspecialchars($book['publisher_name'] ?? $book['publisher'] ?? ''); ?>" placeholder="e.g. Penguin Books"></div>
        <div class="form-group"><label>Pages <span class="optional-badge">Optional</span></label><input type="number" name="pages" value="<?= $book['pages'] ?? $book['bi_pages'] ?? ''; ?>" min="1" placeholder="e.g. 320"></div>
      </div>
      <div class="form-group"><label>ISBN <span class="optional-badge">Optional</span></label><input name="isbn" value="<?= htmlspecialchars($book['isbn'] ?? $book['bi_isbn'] ?? ''); ?>" placeholder="e.g. 978-3-16-148410-0"></div>
      <div class="form-group"><label>Stock Quantity</label><input type="number" name="stock" value="<?= intval($book['stock'] ?? 0); ?>" min="0" placeholder="e.g. 50"></div>

      <div class="section-divider"><i class="fas fa-upload"></i> Files</div>
      <div class="form-row">
        <div class="form-group"><label>Cover Image</label>
        <img src="<?= htmlspecialchars($book['image']); ?>" class="current-img" onerror="this.src='../assets/images/default.jpg'"><input type="file" name="cover_image" accept="image/*"></div>
        <div class="form-group"><label>PDF File</label><?php if($book['pdf_file']): ?><p style="font-size:0.82rem;color:var(--success);margin-bottom:6px;">📄 Current: <?= basename($book['pdf_file']); ?></p><?php endif; ?><input type="file" name="pdf_file" accept=".pdf"></div>
      </div>
      <div style="display:flex;gap:12px;margin-top:8px;">
        <button type="submit" class="btn btn-primary btn-lg" style="flex:1;background:#7C3AED;"><i class="fas fa-save"></i> Submit Update for Review</button>
        <a href="dashboard.php?tab=books" class="btn btn-secondary btn-lg">Cancel</a>
      </div>
    </form>
  </div>
      </div>
    </div>
  </main>
</div>
<script>document.querySelector('select[name="category"]').addEventListener('change',function(){document.getElementById('newCatGrp').style.display=this.value==='__new__'?'block':'none';});</script>
</body></html>
