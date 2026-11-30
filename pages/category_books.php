<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";

$cat_id = $_GET['cat_id'] ?? '';
if(empty($cat_id)) {
  header("Location: categories.php");
  exit;
}

// Fetch books in this category
$stmt = $conn->prepare("SELECT * FROM books WHERE category=? AND (status='approved' OR status IS NULL) ORDER BY id DESC");
$stmt->bind_param("s", $cat_id);
$stmt->execute();
$result = $stmt->get_result();

$books = [];
while($row = $result->fetch_assoc()) {
  $books[] = $row;
}
$stmt->close();

$bookCount = count($books);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($cat_id); ?> Books — Readify</title>
<meta name="description" content="Browse all <?= htmlspecialchars($cat_id); ?> books on Readify. Find your next great read.">
<style>
  .catbooks-page { padding: 48px 0 80px; }
  .catbooks-header {
    margin-bottom: 40px;
  }
  .catbooks-header h1 {
    font-size: 2rem;
    font-weight: 800;
    margin-bottom: 6px;
  }
  .catbooks-header p {
    color: var(--text-secondary);
    font-size: 0.95rem;
  }
  .catbooks-header .cat-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: var(--primary-50);
    color: var(--primary);
    border-radius: var(--radius-full);
    font-size: 0.82rem;
    font-weight: 600;
    margin-bottom: 12px;
  }

  .catbooks-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 24px;
  }

  .catbooks-grid .book-card {
    min-width: unset;
    max-width: unset;
  }

  .login-gate-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(6px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
  }
  .login-gate-overlay.show { display: flex; }
  .login-gate-modal {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 24px;
    padding: 48px;
    text-align: center;
    max-width: 420px;
    width: 90%;
    animation: popIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 25px 60px rgba(0,0,0,0.3);
  }
  .login-gate-modal i.gate-icon {
    font-size: 3rem;
    color: var(--primary);
    margin-bottom: 16px;
    display: block;
  }
  .login-gate-modal h2 { font-size: 1.3rem; margin-bottom: 8px; }
  .login-gate-modal p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px; }
  .login-gate-modal .gate-btns { display: flex; gap: 12px; justify-content: center; }
  .login-gate-modal .gate-btns a {
    padding: 12px 28px;
    border-radius: var(--radius-md);
    font-weight: 700;
    font-size: 0.9rem;
    text-decoration: none;
    transition: all 0.3s;
  }
  .login-gate-modal .btn-login { background: var(--primary); color: #fff; }
  .login-gate-modal .btn-login:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37,99,235,0.3); }
  .login-gate-modal .btn-cancel { background: var(--gray-100); color: var(--text-secondary); }
  @keyframes popIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }

  @media (max-width: 768px) {
    .catbooks-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .catbooks-header h1 { font-size: 1.5rem; }
  }
  @media (max-width: 480px) {
    .catbooks-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<section class="catbooks-page">
  <div class="container">
    <!-- Breadcrumb -->
    <div style="margin-bottom:24px;font-size:0.85rem;color:var(--text-muted);">
      <a href="home.php" style="color:var(--text-muted);">Home</a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <a href="categories.php" style="color:var(--text-muted);">Categories</a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <span style="color:var(--text-primary);font-weight:500;"><?= htmlspecialchars($cat_id); ?></span>
    </div>

    <div class="catbooks-header">
      <div class="cat-badge"><i class="fas fa-bookmark"></i> <?= htmlspecialchars($cat_id); ?></div>
      <h1><?= htmlspecialchars($cat_id); ?> Books</h1>
      <p><?= $bookCount; ?> book<?= $bookCount !== 1 ? 's' : ''; ?> found in this category</p>
    </div>

    <?php if(empty($books)): ?>
      <div style="text-align:center;padding:64px;color:var(--text-muted);">
        <i class="fas fa-book-open" style="font-size:3rem;margin-bottom:16px;display:block;"></i>
        <h3>No books found</h3>
        <p>There are no books in <?= htmlspecialchars($cat_id); ?> category yet.</p>
        <a href="categories.php" class="btn btn-primary btn-sm" style="margin-top:16px;">Browse Other Categories</a>
      </div>
    <?php else: ?>
      <div class="catbooks-grid">
        <?php foreach($books as $book):
          $rating = !empty($book['rate']) ? $book['rate'] : 0;
          $rounded = round($rating);
          $hasPdf = !empty($book['pdf_file']);
        ?>
        <div class="book-card">
          <div class="book-image">
            <a href="book_details.php?id=<?= $book['id']; ?>">
              <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
            </a>
            <div class="book-overlay">
              <div class="overlay-actions">
                <?php if($hasPdf): ?>
                  <button class="btn btn-primary btn-sm" style="flex:1;" onclick="event.stopPropagation();openBook(<?= $book['id']; ?>)"><i class="fas fa-book-reader"></i> Read Preview</button>
                <?php else: ?>
                  <a href="book_details.php?id=<?= $book['id']; ?>" class="btn btn-primary btn-sm" style="flex:1;text-decoration:none;text-align:center;">View Details</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <a href="book_details.php?id=<?= $book['id']; ?>" style="text-decoration:none;color:inherit;">
          <div class="book-info">
            <div class="book-category"><?= htmlspecialchars($book['category']); ?></div>
            <div class="book-title"><?= htmlspecialchars($book['title']); ?></div>
            <div class="book-author"><?= htmlspecialchars($book['author']); ?></div>
            <div class="star-rating">
              <?php for($i=1;$i<=5;$i++): ?>
                <span class="star <?= $i<=$rounded?'filled':''; ?>">&#9733;</span>
              <?php endfor; ?>
              <span class="rating-text"><?= number_format($rating,1); ?></span>
            </div>
            <div class="book-meta">
              <span class="book-price">₹<?= number_format($book['price'],0); ?></span>
            </div>
          </div>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Login Gate Popup -->
<div class="login-gate-overlay" id="loginGate">
  <div class="login-gate-modal">
    <i class="fas fa-lock gate-icon"></i>
    <h2>Login Required</h2>
    <p>Please log in to read this book.</p>
    <div class="gate-btns">
      <a href="../user/login.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="javascript:void(0)" onclick="document.getElementById('loginGate').classList.remove('show')" class="btn-cancel">Cancel</a>
    </div>
  </div>
</div>

<?php include "../includes/footer.php"; ?>

<script>
function openBook(bookId) {
  <?php if(!isset($_SESSION['user_id'])): ?>
    document.getElementById('loginGate').classList.add('show');
  <?php else: ?>
    window.location.href = 'read_book.php?book_id=' + bookId;
  <?php endif; ?>
}
</script>
</body>
</html>
