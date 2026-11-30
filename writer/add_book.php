<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include("../includes/db.php");
if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];
$writer_name = $_SESSION['writer_name'];

$error = $success = '';
$redirectToBooks = false;

// Get categories
$cats = [];
$cr = mysqli_query($conn, "SELECT DISTINCT category FROM books ORDER BY category");
while($c = mysqli_fetch_assoc($cr)) $cats[] = $c['category'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 1 fields
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $new_cat = trim($_POST['new_category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $author = $writer_name;

    // Step 2 fields
    $publisher_name = trim($_POST['publisher_name'] ?? '');
    $pages = intval($_POST['pages'] ?? 0);
    $isbn = trim($_POST['isbn'] ?? '');

    if($new_cat) $category = $new_cat;

    if (empty($title)) $error = 'Title is required';
    elseif (empty($category)) $error = 'Category is required';
    elseif ($price <= 0) $error = 'Price must be greater than 0';
    else {
        // Ensure upload directories exist
        $img_dir = __DIR__ . '/../assets/images/';
        $pdf_dir = __DIR__ . '/../assets/book_pdf/';
        if (!is_dir($img_dir)) mkdir($img_dir, 0755, true);
        if (!is_dir($pdf_dir)) mkdir($pdf_dir, 0755, true);

        // Handle cover image
        $image_path = '../assets/images/default.jpg';
        if (!empty($_FILES['cover_image']['name']) && $_FILES['cover_image']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $img_filename = 'book_' . time() . '_' . rand(100,999) . '.' . $ext;
                $image_path = '../assets/images/' . $img_filename;
                move_uploaded_file($_FILES['cover_image']['tmp_name'], $img_dir . $img_filename);
            }
        }

        // Handle PDF upload
        $pdf_path = null;
        $pdf_link = trim($_POST['pdf_link'] ?? '');
        if (!empty($pdf_link) && filter_var($pdf_link, FILTER_VALIDATE_URL)) {
            $pdf_path = $pdf_link;
        }
        if (!empty($_FILES['pdf_file']['name']) && $_FILES['pdf_file']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $pdf_filename = 'book_' . time() . '_' . rand(100,999) . '.pdf';
                $pdf_path = '../assets/book_pdf/' . $pdf_filename;
                move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdf_dir . $pdf_filename);
            }
        }

        // Lookup or create category_id
        $category_id = 0;
        $cat_stmt = $conn->prepare("SELECT id FROM categories WHERE name=?");
        $cat_stmt->bind_param("s", $category); $cat_stmt->execute();
        $cat_result = $cat_stmt->get_result();
        if ($cat_row = $cat_result->fetch_assoc()) {
            $category_id = $cat_row['id'];
        } else {
            $ins_cat = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $ins_cat->bind_param("s", $category); $ins_cat->execute();
            $category_id = $conn->insert_id;
            $ins_cat->close();
        }
        $cat_stmt->close();

        // Insert book with new fields
        $stmt = $conn->prepare("INSERT INTO books (category_id, title, author, category, price, image, description, pdf_file, writer_id, status, rate, purchase_count, publisher_name, pages, isbn, reader_count, stock) VALUES (?,?,?,?,?,?,?,?,?,'pending',0,0,?,?,?,0,?)");
        if (!$stmt) {
            $error = "Prepare failed: " . $conn->error;
        } else {
        $pagesVal = ($pages > 0) ? $pages : null;
        $stockVal = max(0, intval($_POST['stock'] ?? rand(45, 60)));
        $stmt->bind_param("isssdsssisisi", $category_id, $title, $author, $category, $price, $image_path, $description, $pdf_path, $writer_id, $publisher_name, $pagesVal, $isbn, $stockVal);

        if ($stmt->execute()) {
            $newBookId = $conn->insert_id;
            $success = "Book submitted for review! Redirecting to My Books...";
            $redirectToBooks = true;

            // Also insert into book_info for full_description display
            $biStmt = $conn->prepare("INSERT INTO book_info (book_id, category_id, publisher, pages, isbn, full_description) VALUES (?,?,?,?,?,?)");
            $biStmt->bind_param("iisiss", $newBookId, $category_id, $publisher_name, $pagesVal, $isbn, $description);
            @$biStmt->execute();
            @$biStmt->close();

            // Track writer request
            $reqStmt = $conn->prepare("INSERT INTO writer_requests (writer_id, book_id, request_type, status) VALUES (?, ?, 'add', 'pending')");
            $reqStmt->bind_param("ii", $writer_id, $newBookId);
            @$reqStmt->execute();
            @$reqStmt->close();

            // Load email helper for notifications
            include_once("../includes/email_helper.php");

            // Writer notification
            addNotification($conn, null, $writer_id, 'info', 'Book Under Review 📖',
                'Your book "' . $title . '" has been submitted and is pending admin review.');

            // Admin notification
            addNotification($conn, null, null, 'info', 'New Book Uploaded 📚',
                $writer_name . ' uploaded a new book: "' . $title . '". Please review it.');
        } else {
            $error = "Execute failed: " . $stmt->error;
        }
        $stmt->close();
        } // end of prepare success block
    }
}

// Notification count for writer (for sidebar badge)
$writerNotifCount = 0;
$nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE writer_id=? AND is_read=0");
$nq->bind_param("i", $writer_id); $nq->execute(); $nq->bind_result($writerNotifCount); $nq->fetch(); $nq->close();

$tab = 'add_book'; // Current active tab
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Book — Writer Dashboard</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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

  .add-book-page { max-width:760px; margin:0 auto; }
  .form-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:32px; }

  /* Progress indicator */
  .step-progress { display:flex; align-items:center; justify-content:center; gap:0; margin-bottom:32px; }
  .step-dot { display:flex; align-items:center; gap:8px; }
  .step-dot .dot { width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.85rem; font-weight:700; border:2px solid var(--border-color); color:var(--text-muted); transition:all 0.3s; }
  .step-dot.active .dot { background:#7C3AED; color:#fff; border-color:#7C3AED; box-shadow:0 0 0 4px rgba(124,58,237,0.15); }
  .step-dot.completed .dot { background:#10B981; color:#fff; border-color:#10B981; }
  .step-dot .step-label { font-size:0.8rem; color:var(--text-muted); font-weight:500; }
  .step-dot.active .step-label, .step-dot.completed .step-label { color:var(--text-primary); font-weight:600; }
  .step-line { width:60px; height:2px; background:var(--border-color); margin:0 8px; transition:background 0.3s; }
  .step-line.done { background:#10B981; }

  .form-step { display:none; animation:fadeInUp 0.4s ease; }
  .form-step.active { display:block; }
  @keyframes fadeInUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  .form-group { margin-bottom:20px; }
  .form-group label { display:block; font-size:0.82rem; font-weight:600; color:var(--text-primary); margin-bottom:6px; }
  .form-group input, .form-group select, .form-group textarea { width:100%; padding:11px 16px; border:1.5px solid var(--border-color); border-radius:var(--radius-md); font-size:0.88rem; font-family:var(--font-sans); background:var(--bg-secondary); color:var(--text-primary); outline:none; transition:all 0.2s; }
  .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.08); }
  .form-group textarea { min-height:120px; resize:vertical; }
  .upload-area { border:2px dashed var(--border-color); border-radius:var(--radius-md); padding:32px; text-align:center; cursor:pointer; transition:all 0.2s; }
  .upload-area:hover { border-color:#7C3AED; background:rgba(124,58,237,0.02); }
  .upload-area i { font-size:2rem; color:var(--text-muted); margin-bottom:8px; }
  .upload-area p { font-size:0.85rem; color:var(--text-muted); }
  .alert { padding:12px 16px; border-radius:var(--radius-md); font-size:0.85rem; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
  .alert-success { background:#D1FAE5; color:#059669; }
  .alert-error { background:#FEE2E2; color:#DC2626; }
  .preview-img { max-width:200px; margin-top:12px; border-radius:var(--radius-md); display:none; }

  .btn-row { display:flex; gap:12px; margin-top:8px; }
  .btn-step { padding:13px 28px; border:none; border-radius:var(--radius-md); font-size:0.9rem; font-weight:600; cursor:pointer; transition:all 0.2s; font-family:var(--font-sans); display:inline-flex; align-items:center; gap:8px; }
  .btn-next { background:#7C3AED; color:#fff; }
  .btn-next:hover { background:#6D28D9; transform:translateY(-1px); }
  .btn-back { background:var(--bg-secondary); color:var(--text-primary); border:1.5px solid var(--border-color) !important; }
  .btn-back:hover { border-color:#7C3AED !important; }
  .btn-submit { flex:1; background:linear-gradient(135deg,#7C3AED,#6D28D9); color:#fff; }
  .btn-submit:hover { transform:translateY(-1px); box-shadow:0 4px 16px rgba(124,58,237,0.3); }

  .optional-badge { display:inline-block; font-size:0.7rem; padding:2px 8px; background:#EDE9FE; color:#7C3AED; border-radius:var(--radius-full); margin-left:6px; font-weight:600; }

  .mobile-toggle { display:none; background:none; border:none; font-size:1.3rem; color:var(--text-primary); cursor:pointer; }

  @media (max-width:992px) { .writer-sidebar { transform:translateX(-100%); transition:transform 0.3s; } .writer-sidebar.open { transform:translateX(0); } .writer-main { margin-left:0; } .mobile-toggle { display:block; } }
  @media (max-width:576px) { .form-row { grid-template-columns:1fr; } .writer-content { padding:16px; } }
</style>
</head>
<body>
<div class="writer-layout">
  <!-- Sidebar (same as dashboard) -->
  <aside class="writer-sidebar" id="writerSidebar">
    <a href="dashboard.php" class="sidebar-logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><div class="logo-text">Writer<span>Hub</span></div></a>

    <div class="sidebar-label">Main</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=dashboard"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
      <li><a href="dashboard.php?tab=books"><i class="fas fa-book"></i> My Books</a></li>
      <li><a href="dashboard.php?tab=reviews"><i class="fas fa-star"></i> Reviews</a></li>
      <li><a href="dashboard.php?tab=orders"><i class="fas fa-shopping-bag"></i> Orders</a></li>
      <li><a href="add_book.php" class="active"><i class="fas fa-plus-circle"></i> Add Book</a></li>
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
        <h2>Add New Book</h2>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <a href="../pages/home.php" style="font-size:0.85rem;color:#7C3AED;text-decoration:none;"><i class="fas fa-external-link-alt"></i> View Store</a>
      </div>
    </div>

    <div class="writer-content">
      <div class="add-book-page">

  <?php if($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success; ?></div><?php endif; ?>
  <?php if($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error; ?></div><?php endif; ?>

  <!-- Step Progress -->
  <div class="step-progress">
    <div class="step-dot active" id="stepDot1"><div class="dot">1</div><span class="step-label">Basic Info</span></div>
    <div class="step-line" id="stepLine1"></div>
    <div class="step-dot" id="stepDot2"><div class="dot">2</div><span class="step-label">Details & Upload</span></div>
  </div>

  <div class="form-card">
    <form method="POST" enctype="multipart/form-data" id="addBookForm">

      <!-- ========== STEP 1: Basic Info ========== -->
      <div class="form-step active" id="step1">
        <div class="form-group">
          <label>Book Title *</label>
          <input type="text" name="title" id="bookTitle" placeholder="Enter book title" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Category *</label>
            <select name="category" id="bookCategory">
              <option value="">Select category</option>
              <?php foreach($cats as $c): ?><option value="<?= htmlspecialchars($c); ?>"><?= htmlspecialchars($c); ?></option><?php endforeach; ?>
              <option value="__new__">+ Add New Category</option>
            </select>
          </div>
          <div class="form-group" id="newCatGroup" style="display:none;">
            <label>New Category Name</label>
            <input type="text" name="new_category" placeholder="Enter new category">
          </div>
          <div class="form-group">
            <label>Price (₹) *</label>
            <input type="number" name="price" id="bookPrice" placeholder="e.g. 299" min="1" required>
          </div>
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" placeholder="Write a compelling book description..."></textarea>
        </div>
        <div class="form-group">
          <label>Cover Image *</label>
          <div class="upload-area" onclick="document.getElementById('coverInput').click();">
            <i class="fas fa-image"></i>
            <p>Click to upload cover</p>
            <p style="font-size:0.75rem;">JPG, PNG, GIF (max 5MB)</p>
          </div>
          <input type="file" name="cover_image" id="coverInput" accept="image/*" style="display:none;" onchange="previewCover(this);">
          <img id="coverPreview" class="preview-img">
        </div>

        <div class="btn-row" style="justify-content:flex-end;">
          <button type="button" class="btn-step btn-next" onclick="goToStep(2)"><i class="fas fa-arrow-right"></i> Next: Details & Upload</button>
        </div>
      </div>

      <!-- ========== STEP 2: Details & Upload ========== -->
      <div class="form-step" id="step2">
        <div class="form-row">
          <div class="form-group">
            <label>Publisher Name <span class="optional-badge">Optional</span></label>
            <input type="text" name="publisher_name" placeholder="e.g. Penguin Books">
          </div>
          <div class="form-group">
            <label>Number of Pages <span class="optional-badge">Optional</span></label>
            <input type="number" name="pages" placeholder="e.g. 320" min="1">
          </div>
        </div>
        <div class="form-group">
          <label>ISBN <span class="optional-badge">Optional</span></label>
          <input type="text" name="isbn" placeholder="e.g. 978-3-16-148410-0">
        </div>
        <div class="form-group">
          <label>Stock Quantity <span class="optional-badge">Optional</span></label>
          <input type="number" name="stock" placeholder="e.g. 50 (default: 45-60)" min="0">
          <p style="font-size:0.72rem;color:var(--text-muted);margin-top:4px;">Leave empty for auto-set (45-60 units)</p>
        </div>
        <div class="form-group">
          <label>PDF File (for eBook reading) <span class="optional-badge">Optional</span></label>
          <div class="upload-area" onclick="document.getElementById('pdfInput').click();">
            <i class="fas fa-file-pdf"></i>
            <p>Click to upload PDF</p>
            <p style="font-size:0.75rem;">PDF only (max 20MB)</p>
          </div>
          <input type="file" name="pdf_file" id="pdfInput" accept=".pdf" style="display:none;">
          <p id="pdfName" style="font-size:0.82rem;color:var(--text-muted);margin-top:8px;"></p>
          <div style="margin-top:12px;">
            <label style="font-size:0.82rem;font-weight:600;display:block;margin-bottom:6px;">Or paste PDF Link (URL) <span class="optional-badge">Optional</span></label>
            <input type="url" name="pdf_link" placeholder="https://example.com/book.pdf">
            <p style="font-size:0.75rem;color:var(--text-muted);margin-top:4px;">Optional — paste a direct link to the ebook PDF</p>
          </div>
        </div>

        <div class="btn-row">
          <button type="button" class="btn-step btn-back" onclick="goToStep(1)"><i class="fas fa-arrow-left"></i> Back</button>
          <button type="submit" class="btn-step btn-submit"><i class="fas fa-paper-plane"></i> Submit for Review</button>
          <a href="dashboard.php?tab=books" class="btn-step btn-back" style="text-decoration:none;">Cancel</a>
        </div>
      </div>

    </form>
  </div>
      </div>
    </div>
  </main>
</div>

<script>
// Category selector
document.querySelector('select[name="category"]').addEventListener('change', function() {
  document.getElementById('newCatGroup').style.display = this.value === '__new__' ? 'block' : 'none';
});

// Cover preview
function previewCover(input) {
  if(input.files[0]) { const r=new FileReader(); r.onload=function(e){const p=document.getElementById('coverPreview');p.src=e.target.result;p.style.display='block';}; r.readAsDataURL(input.files[0]); }
}

// PDF name display
document.getElementById('pdfInput').addEventListener('change', function() {
  document.getElementById('pdfName').textContent = this.files[0] ? '📄 ' + this.files[0].name : '';
});

// Step navigation
function goToStep(step) {
  if (step === 2) {
    const title = document.getElementById('bookTitle').value.trim();
    const category = document.getElementById('bookCategory').value;
    const price = document.getElementById('bookPrice').value;
    if (!title) { alert('Please enter a book title'); return; }
    if (!category || category === '') { alert('Please select a category'); return; }
    if (!price || parseFloat(price) <= 0) { alert('Please enter a valid price'); return; }
  }

  document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
  document.getElementById('step' + step).classList.add('active');

  const dot1 = document.getElementById('stepDot1');
  const dot2 = document.getElementById('stepDot2');
  const line1 = document.getElementById('stepLine1');

  if (step === 1) {
    dot1.className = 'step-dot active';
    dot2.className = 'step-dot';
    line1.className = 'step-line';
  } else {
    dot1.className = 'step-dot completed';
    dot1.querySelector('.dot').innerHTML = '<i class="fas fa-check"></i>';
    dot2.className = 'step-dot active';
    line1.className = 'step-line done';
  }

  window.scrollTo({top: 0, behavior: 'smooth'});
}

// Redirect to My Books after successful submission (#3)
<?php if($redirectToBooks): ?>
setTimeout(function() {
  window.location.href = 'dashboard.php?tab=books';
}, 2000);
<?php endif; ?>
</script>
</body>
</html>
