<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";

if(!isset($_GET['id'])){
  header("Location: books.php");
  exit;
}

$book_id = intval($_GET['id']);

// Fetch book details
$stmt = $conn->prepare("SELECT b.*, bi.publisher, bi.language, bi.pages, bi.isbn, bi.release_date, bi.availability, bi.full_description FROM books b LEFT JOIN book_info bi ON b.id = bi.book_id WHERE b.id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0){
  echo "<div class='container section' style='text-align:center;'><h2>Book not found</h2><a href='books.php' class='btn btn-primary'>Browse Books</a></div>";
  include "../includes/footer.php";
  exit;
}

$book = $result->fetch_assoc();
$stmt->close();

$rating = !empty($book['rate']) ? $book['rate'] : 0;
$rounded = round($rating);

// Track recently viewed
if(isset($_SESSION['user_id'])){
  $rv_uid = $_SESSION['user_id'];
  $rvs = $conn->prepare("INSERT INTO recently_viewed (user_id, book_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE viewed_at=CURRENT_TIMESTAMP");
  $rvs->bind_param("ii", $rv_uid, $book_id); $rvs->execute(); $rvs->close();
}

// Check if user has PURCHASED this book (via order_items + orders)
$hasPurchased = false;
if(isset($_SESSION['user_id'])){
  $pq = $conn->prepare("SELECT oi.id FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id=? AND oi.book_id=? AND (o.payment_status='completed' OR o.payment_method='cod') LIMIT 1");
  $pq->bind_param("ii", $_SESSION['user_id'], $book_id);
  $pq->execute();
  $pq->store_result();
  $hasPurchased = $pq->num_rows > 0;
  $pq->close();
}

// Check if user has active subscription + credit-based access
$hasActiveSub = false;
$subAccessAllowed = false;
if(isset($_SESSION['user_id'])){
  $sq = $conn->prepare("SELECT s.id, s.plan_name, s.books_used, s.books_limit, s.price_limit FROM subscriptions s WHERE s.user_id=? AND s.status='active' AND s.end_date >= CURDATE() ORDER BY s.id DESC LIMIT 1");
  $sq->bind_param("i", $_SESSION['user_id']); $sq->execute();
  $subRow = $sq->get_result()->fetch_assoc(); $sq->close();
  if($subRow) {
    $hasActiveSub = true;
    // Check if already accessed or would be allowed
    $abq = $conn->prepare("SELECT id FROM subscription_books WHERE subscription_id=? AND book_id=?");
    $abq->bind_param("ii", $subRow['id'], $book_id); $abq->execute(); $abq->store_result();
    if($abq->num_rows > 0) {
      $subAccessAllowed = true;
    } else {
      $subAccessAllowed = ($subRow['books_used'] < $subRow['books_limit'] && $book['price'] <= $subRow['price_limit']);
    }
    $abq->close();
  }
}

$hasPdf = !empty($book['pdf_file']);
$fullAccess = ($hasPurchased || $subAccessAllowed);


// Related books
$related = mysqli_query($conn, "SELECT * FROM books WHERE category='" . mysqli_real_escape_string($conn, $book['category']) . "' AND id != $book_id LIMIT 6");

// Fetch reviews for this specific book from book_reviews table
$reviews = [];
$rv = mysqli_query($conn, "SELECT r.*, u.full_name FROM book_reviews r JOIN users u ON r.user_id = u.id WHERE r.book_id = $book_id ORDER BY r.created_at DESC LIMIT 10");
if($rv){ while($r = mysqli_fetch_assoc($rv)) $reviews[] = $r; }

// Compute average rating from reviews
$avg_rating = $rating;
$total_reviews = count($reviews);
$avg_q = mysqli_query($conn, "SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM book_reviews WHERE book_id=$book_id");
if($avg_q && $avg_row = mysqli_fetch_assoc($avg_q)){
  if($avg_row['cnt'] > 0) { $avg_rating = round($avg_row['avg_r'], 1); $total_reviews = $avg_row['cnt']; }
}

// Check if current user already reviewed
$user_reviewed = false;
if(isset($_SESSION['user_id'])){
  $chr = $conn->prepare("SELECT id FROM book_reviews WHERE user_id=? AND book_id=?");
  $chr->bind_param("ii", $_SESSION['user_id'], $book_id); $chr->execute(); $chr->store_result();
  $user_reviewed = $chr->num_rows > 0; $chr->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($book['title']); ?> — Readify</title>
<meta name="description" content="<?= htmlspecialchars(substr($book['full_description'] ?? $book['title'], 0, 160)); ?>">
<style>
  .book-detail-section { padding: 48px 0; }
  .book-detail-layout {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 48px;
    align-items: start;
  }
  /* Cover */
  .book-cover-wrap {
    position: sticky;
    top: calc(var(--nav-height) + 24px);
  }
  .book-cover-main {
    width: 100%;
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-xl);
    background: var(--gray-100);
  }
  .book-cover-main img {
    width: 100%;
    height: auto;
    min-height: 450px;
    object-fit: cover;
    display: block;
  }
  .cover-actions {
    display: flex;
    gap: 12px;
    margin-top: 20px;
  }
  .cover-actions .btn { flex: 1; padding: 14px; font-size: 0.95rem; }

  /* Details */
  .book-detail-info .book-category-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 14px;
    background: var(--primary-50);
    color: var(--primary);
    border-radius: var(--radius-full);
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
  }
  .book-detail-info h1 {
    font-size: 2.2rem;
    margin-bottom: 8px;
    line-height: 1.2;
  }
  .book-detail-info .author-line {
    font-size: 1.05rem;
    color: var(--text-secondary);
    margin-bottom: 16px;
  }
  .book-detail-info .author-line a { color: var(--primary); font-weight: 600; }
  .book-detail-info .price-section {
    display: flex;
    align-items: baseline;
    gap: 12px;
    margin-bottom: 20px;
  }
  .price-section .current-price {
    font-size: 2rem;
    font-weight: 800;
    color: var(--text-primary);
    font-family: var(--font-sans);
  }
  .price-section .original-price {
    font-size: 1.1rem;
    color: var(--text-muted);
    text-decoration: line-through;
  }
  .price-section .discount-badge {
    padding: 4px 10px;
    background: #FEF3C7;
    color: #D97706;
    border-radius: var(--radius-full);
    font-size: 0.78rem;
    font-weight: 700;
  }
  .rating-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
  }
  .rating-row .rating-num {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--accent);
  }
  .rating-row .rating-count {
    font-size: 0.88rem;
    color: var(--text-muted);
  }

  /* Info table */
  .book-info-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 32px;
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    overflow: hidden;
  }
  .book-info-table tr { border-bottom: 1px solid var(--border-color); }
  .book-info-table tr:last-child { border-bottom: none; }
  .book-info-table td {
    padding: 12px 16px;
    font-size: 0.9rem;
  }
  .book-info-table td:first-child {
    font-weight: 600;
    color: var(--text-secondary);
    width: 140px;
    background: var(--gray-50);
  }
  .book-info-table td:last-child { color: var(--text-primary); }
  .avail-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 10px;
    border-radius: var(--radius-full);
    font-size: 0.78rem;
    font-weight: 600;
  }
  .avail-badge.in-stock { background: #D1FAE5; color: #059669; }
  .avail-badge.out-stock { background: #FEE2E2; color: #DC2626; }

  /* Description */
  .book-description h3 { margin-bottom: 12px; }
  .book-description p {
    color: var(--text-secondary);
    line-height: 1.8;
    font-size: 0.95rem;
  }

  /* Author preview */
  .author-preview {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: var(--gray-50);
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-color);
    margin-bottom: 32px;
  }
  .author-preview .author-av {
    width: 56px; height: 56px;
    border-radius: var(--radius-full);
    background: var(--primary-100);
    display: flex; align-items: center; justify-content: center;
    color: var(--primary); font-size: 1.3rem; font-weight: 700;
    flex-shrink: 0;
  }
  .author-preview h4 { font-family: var(--font-sans); font-size: 1rem; margin-bottom: 2px; }
  .author-preview p { font-size: 0.82rem; color: var(--text-muted); }

  /* Related books */
  .related-section { margin-top: 64px; }

  /* Reviews section */
  .reviews-section { margin-top: 48px; }
  .reviews-list { display: flex; flex-direction: column; gap: 16px; }

  /* Buy Now button */
  .buy-now-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    color: #fff;
    border: none;
    border-radius: var(--radius-md);
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    font-family: var(--font-sans);
    text-decoration: none;
    transition: all 0.3s;
  }
  .buy-now-btn:hover {
    transform: translateY(-2px);
    /* box-shadow: 0 8px 24px rgba(37,99,235,0.35); */
    color: #fff;
  }

  /* Read Preview button */
  .read-preview-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #059669, #10B981);
    color: #fff !important;
    border: none;
    border-radius: var(--radius-md);
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    font-family: var(--font-sans);
    text-decoration: none;
    transition: all 0.3s;
    margin-top: 12px;
  }
  .read-preview-btn:hover {
    transform: translateY(-2px);
    /* box-shadow: 0 8px 24px rgba(5,150,105,0.35); */
    color: #fff;
  }

  @media (max-width: 992px) {
    .book-detail-layout { grid-template-columns: 1fr; }
    .book-cover-wrap { position: static; max-width: 380px; margin: 0 auto; }
    .book-detail-info h1 { font-size: 1.8rem; }
  }
</style>
</head>
<body>

<section class="book-detail-section">
  <div class="container">
    <!-- Breadcrumb -->
    <div style="margin-bottom:24px;font-size:0.85rem;color:var(--text-muted);">
      <a href="home.php" style="color:var(--text-muted);">Home</a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <a href="books.php" style="color:var(--text-muted);">Books</a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <a href="books.php?category=<?= urlencode($book['category']); ?>" style="color:var(--text-muted);"><?= htmlspecialchars($book['category']); ?></a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <span style="color:var(--text-primary);font-weight:500;"><?= htmlspecialchars($book['title']); ?></span>
    </div>

    <div class="book-detail-layout">
      <!-- Cover Column -->
      <div class="book-cover-wrap">
        <div class="book-cover-main">
          <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
        </div>

        <!-- Buy Now Button -->
        <a href="checkout.php?book_id=<?= $book['id']; ?>" class="buy-now-btn" style="margin-top:20px; color:#fff;">
          <i class="fas fa-shopping-bag"></i> Buy Now — ₹<?= number_format($book['price'],0); ?>
        </a>

        <!-- Read Preview Button -->
        <?php if($hasPdf): ?>
          <?php if(isset($_SESSION['user_id'])): ?>
            <a href="read_book.php?book_id=<?= $book['id']; ?>" class="read-preview-btn">
              <i class="fas fa-book-reader"></i> <?= $fullAccess ? 'Read This Book' : 'Read Preview'; ?>
            </a>
          <?php else: ?>
            <a href="../user/login.php" class="read-preview-btn" style="background:linear-gradient(135deg,#7C3AED,#A78BFA); color:#fff;">
              <i class="fas fa-sign-in-alt"></i> Login to Read
            </a>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Details Column -->
      <div class="book-detail-info">
        <div class="book-category-badge"><i class="fas fa-bookmark"></i> <?= htmlspecialchars($book['category']); ?></div>
        <h1><?= htmlspecialchars($book['title']); ?></h1>
        <p class="author-line">by <a href="books.php?author=<?= urlencode($book['author']); ?>"><?= htmlspecialchars($book['author']); ?></a></p>

        <!-- Price -->
        <div class="price-section">
          <span class="current-price">₹<?= number_format($book['price'], 0); ?></span>
          <span class="original-price">₹<?= number_format($book['price'] * 1.2, 0); ?></span>
          <span class="discount-badge">20% OFF</span>
        </div>

        <!-- Rating -->
        <div class="rating-row">
          <span class="rating-num"><?= number_format($avg_rating, 1); ?></span>
          <div class="star-rating">
            <?php $ar = round($avg_rating); for($i=1;$i<=5;$i++): ?>
              <span class="star <?= $i<=$ar?'filled':''; ?>" style="font-size:1.1rem;">&#9733;</span>
            <?php endfor; ?>
          </div>
          <span class="rating-count">(<?= $total_reviews; ?> reviews · <?= number_format($book['purchase_count']); ?> sold)</span>
        </div>

        <!-- Info Table -->
        <table class="book-info-table">
          <tr><td>Publisher</td><td><?= htmlspecialchars($book['publisher'] ?? 'N/A'); ?></td></tr>
          <tr><td>Language</td><td><?= htmlspecialchars($book['language'] ?? 'English'); ?></td></tr>
          <tr><td>Pages</td><td><?= $book['pages'] ?? 'N/A'; ?></td></tr>
          <tr><td>ISBN</td><td><?= htmlspecialchars($book['isbn'] ?? 'N/A'); ?></td></tr>
          <tr><td>Release Date</td><td><?= $book['release_date'] ? date('M d, Y', strtotime($book['release_date'])) : 'N/A'; ?></td></tr>
          <tr>
            <!-- <td>Availability</td> -->
            <!-- <td>
              <?php $avail = $book['availability'] ?? 'In Stock'; ?>
              <span class="avail-badge <?= $avail === 'In Stock' ? 'in-stock' : 'out-stock'; ?>">
                <i class="fas <?= $avail === 'In Stock' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                <?= htmlspecialchars($avail); ?>
              </span>
            </td> -->
          </tr>
          <!-- <tr><td>Purchases</td><td><?= number_format($book['purchase_count']); ?> copies sold</td></tr> -->
          <tr><td>Readers</td><td><i class="fas fa-eye" style="color:var(--primary);margin-right:4px;"></i><?= number_format($book['reader_count'] ?? 0); ?> readers</td></tr>
        </table>

        <!-- Description -->
        <div class="book-description">
          <h3>About This Book</h3>
          <p><?= nl2br(htmlspecialchars($book['full_description'] ?? $book['description'] ?? 'Description coming soon...')); ?></p>
        </div>

        <!-- Author Preview -->
        <div style="margin-top:32px;">
          <h3 style="margin-bottom:16px;">About the Author</h3>
          <div class="author-preview">
            <div class="author-av"><?= strtoupper(substr($book['author'],0,1)); ?></div>
            <div>
              <h4><?= htmlspecialchars($book['author']); ?></h4>
              <p>View all books by this author</p>
              <a href="books.php?author=<?= urlencode($book['author']); ?>" class="btn btn-ghost btn-sm" style="padding:4px 12px;margin-top:4px;font-size:0.78rem; color:#fff !important">View Books →</a>
            </div>
          </div>
        </div>

        <!-- Reviews -->
        <div class="reviews-section">
          <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h3>Reader Reviews <span style="font-size:0.85rem;font-weight:500;color:var(--text-muted);">(<?= $total_reviews; ?>)</span></h3>
          </div>

          <!-- Review Summary -->
          <div style="display:flex;align-items:center;gap:20px;padding:20px;background:var(--gray-50);border-radius:var(--radius-md);margin-bottom:24px;border:1px solid var(--border-color);">
            <div style="text-align:center;">
              <div style="font-size:2.4rem;font-weight:800;color:var(--accent);"><?= number_format($avg_rating,1); ?></div>
              <div class="star-rating" style="justify-content:center;">
                <?php $ar2=round($avg_rating); for($i=1;$i<=5;$i++): ?><span class="star <?= $i<=$ar2?'filled':''; ?>">&#9733;</span><?php endfor; ?>
              </div>
              <div style="font-size:0.78rem;color:var(--text-muted);margin-top:4px;"><?= $total_reviews; ?> reviews</div>
            </div>
          </div>

          <!-- Submit Review Form -->
          <?php if(isset($_SESSION['user_id']) && !$user_reviewed): ?>
          <div style="padding:20px;border:1px solid var(--border-color);border-radius:var(--radius-md);margin-bottom:24px;background:var(--bg-card);">
            <h4 style="margin-bottom:12px;font-size:0.95rem;">Write a Review</h4>
            <form id="reviewForm">
              <input type="hidden" name="book_id" value="<?= $book_id; ?>">
              <div style="margin-bottom:12px;">
                <label style="font-size:0.82rem;color:var(--text-secondary);display:block;margin-bottom:6px;">Your Rating</label>
                <div class="star-selector" id="starSelector">
                  <?php for($i=1;$i<=5;$i++): ?>
                  <span class="star-sel" data-val="<?= $i; ?>" style="font-size:1.5rem;cursor:pointer;color:var(--gray-300);transition:color 0.2s;">&#9733;</span>
                  <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="5">
              </div>
              <div style="margin-bottom:12px;">
                <textarea name="review_text" placeholder="Share your thoughts about this book..." rows="3" style="width:100%;border:1.5px solid var(--border-color);border-radius:var(--radius-md);padding:12px;font-family:var(--font-sans);font-size:0.88rem;resize:vertical;background:var(--bg-secondary);color:var(--text-primary);outline:none;"></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i> Submit Review</button>
            </form>
          </div>
          <script>
          // Star selector
          document.querySelectorAll('.star-sel').forEach(s => {
            s.addEventListener('click', () => {
              const val = s.dataset.val;
              document.getElementById('ratingInput').value = val;
              document.querySelectorAll('.star-sel').forEach((ss,i) => { ss.style.color = (i < val) ? 'var(--accent)' : 'var(--gray-300)'; });
            });
            s.addEventListener('mouseenter', () => {
              const val = s.dataset.val;
              document.querySelectorAll('.star-sel').forEach((ss,i) => { ss.style.color = (i < val) ? 'var(--accent)' : 'var(--gray-300)'; });
            });
          });
          // Auto select 5 stars
          document.querySelectorAll('.star-sel').forEach(s => s.style.color = 'var(--accent)');

          // Submit review
          document.getElementById('reviewForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            fetch('../includes/submit_review.php', { method:'POST', body:fd })
              .then(r => r.json()).then(d => {
                if(d.status === 'success') { showToast('Review submitted!','success'); setTimeout(() => location.reload(), 1000); }
                else showToast(d.message || 'Error','error');
              }).catch(() => showToast('Failed to submit','error'));
          });
          </script>
          <?php elseif(isset($_SESSION['user_id']) && $user_reviewed): ?>
          <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:16px;"><i class="fas fa-check-circle" style="color:var(--success);"></i> You have already reviewed this book.</p>
          <?php elseif(!isset($_SESSION['user_id'])): ?>
          <p style="margin-bottom:16px;"><a href="../user/login.php" style="color:var(--primary);font-weight:600;">Login</a> to write a review.</p>
          <?php endif; ?>

          <div class="reviews-list">
            <?php if(!empty($reviews)): foreach($reviews as $rv): ?>
            <div class="review-card" style="animation:fadeInUp 0.3s ease;">
              <div class="review-header">
                <div class="reviewer-avatar"><?= strtoupper(substr($rv['full_name'],0,1)); ?></div>
                <div>
                  <div class="reviewer-name"><?= htmlspecialchars($rv['full_name']); ?></div>
                  <div class="review-date"><?= date('M d, Y', strtotime($rv['created_at'])); ?></div>
                </div>
              </div>
              <div class="star-rating" style="margin-bottom:8px;">
                <?php for($i=1;$i<=5;$i++): ?>
                  <span class="star <?= $i<=($rv['rating']??5)?'filled':''; ?>">&#9733;</span>
                <?php endfor; ?>
              </div>
              <p class="review-text"><?= htmlspecialchars($rv['review_text'] ?? ''); ?></p>
            </div>
            <?php endforeach; else: ?>
              <p style="color:var(--text-muted);font-size:0.9rem;">No reviews yet. Be the first to review this book!</p>
            <?php endif; ?>
          </div>
        </div>
    <!-- Comment Section (YouTube-style) -->
    <div class="comments-section" style="margin-top:48px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <h3 style="font-family:var(--font-sans);font-size:1.1rem;font-weight:700;">
          <i class="fas fa-comments" style="color:var(--primary);margin-right:6px;"></i>
          Comments <span id="commentCountBadge" style="font-size:0.85rem;font-weight:500;color:var(--text-muted);"></span>
        </h3>
      </div>

      <!-- Add Comment Form -->
      <?php if(isset($_SESSION['user_id'])): ?>
      <div class="comment-add-form" style="display:flex;gap:12px;margin-bottom:24px;">
        <div style="width:40px;height:40px;border-radius:50%;background:var(--primary-100);display:flex;align-items:center;justify-content:center;color:var(--primary);font-weight:700;font-size:0.9rem;flex-shrink:0;">
          <?= strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
        </div>
        <div style="flex:1;">
          <textarea id="mainCommentInput" placeholder="Add a comment..." rows="1"
            style="width:100%;border:none;border-bottom:1.5px solid var(--border-color);padding:8px 0;font-family:var(--font-sans);font-size:0.9rem;resize:none;background:transparent;color:var(--text-primary);outline:none;transition:border-color 0.2s;"
            onfocus="this.style.borderBottomColor='var(--primary)';document.getElementById('commentBtnRow').style.display='flex';"
          ></textarea>
          <div id="commentBtnRow" style="display:none;justify-content:flex-end;gap:8px;margin-top:8px;">
            <button onclick="document.getElementById('mainCommentInput').value='';document.getElementById('commentBtnRow').style.display='none';" style="padding:8px 18px;border:none;border-radius:var(--radius-full);background:transparent;color:var(--text-secondary);font-size:0.85rem;font-weight:600;cursor:pointer;font-family:var(--font-sans);">Cancel</button>
            <button onclick="addComment()" style="padding:8px 18px;border:none;border-radius:var(--radius-full);background:var(--primary);color:#fff;font-size:0.85rem;font-weight:600;cursor:pointer;font-family:var(--font-sans);transition:all 0.2s;" onmouseover="this.style.background='var(--primary-dark)'" onmouseout="this.style.background='var(--primary)'">Comment</button>
          </div>
        </div>
      </div>
      <?php else: ?>
      <p style="margin-bottom:24px;"><a href="../user/login.php" style="color:var(--primary);font-weight:600;">Login</a> to add a comment.</p>
      <?php endif; ?>

      <!-- Comments Container -->
      <div id="commentsContainer" style="max-height:600px;overflow-y:auto;padding-right:4px;">
        <div id="commentsList"></div>
        <div id="commentsLoading" style="text-align:center;padding:20px;display:none;">
          <i class="fas fa-spinner fa-spin" style="color:var(--primary);"></i>
        </div>
      </div>
    </div>
      </div>
    </div>

<style>
/* Comment System Styles */
.comment-item { display:flex; gap:12px; padding:16px 0; border-bottom:1px solid var(--border-color); animation:fadeInUp 0.3s ease; }
.comment-item:last-child { border-bottom:none; }
.comment-avatar { width:40px; height:40px; border-radius:50%; background:var(--primary-100); display:flex; align-items:center; justify-content:center; color:var(--primary); font-weight:700; font-size:0.85rem; flex-shrink:0; }
.comment-body { flex:1; min-width:0; }
.comment-header { display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap; }
.comment-author { font-weight:600; font-size:0.88rem; color:var(--text-primary); }
.comment-time { font-size:0.75rem; color:var(--text-muted); }
.comment-text { font-size:0.9rem; color:var(--text-secondary); line-height:1.6; margin-bottom:8px; word-wrap:break-word; }
.comment-actions { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
.comment-action-btn { display:inline-flex; align-items:center; gap:4px; background:none; border:none; cursor:pointer; font-size:0.78rem; font-weight:600; color:var(--text-muted); font-family:var(--font-sans); padding:4px 8px; border-radius:var(--radius-full); transition:all 0.2s; }
.comment-action-btn:hover { background:var(--gray-100); color:var(--text-primary); }
.comment-action-btn.active-like { color:var(--primary); }
.comment-action-btn.active-dislike { color:var(--danger); }
.comment-action-btn i { font-size:0.85rem; }
.reply-container { margin-left:52px; }
.reply-item { display:flex; gap:10px; padding:12px 0; animation:fadeInUp 0.2s ease; }
.reply-avatar { width:32px; height:32px; border-radius:50%; background:var(--gray-200); display:flex; align-items:center; justify-content:center; color:var(--text-secondary); font-weight:600; font-size:0.72rem; flex-shrink:0; }
.show-replies-btn { background:none; border:none; color:var(--primary); font-weight:600; font-size:0.82rem; cursor:pointer; font-family:var(--font-sans); display:flex; align-items:center; gap:6px; padding:4px 0; margin-top:4px; }
.show-replies-btn:hover { text-decoration:underline; }
.reply-input-wrap { display:flex; gap:10px; margin-left:52px; margin-top:8px; margin-bottom:8px; animation:fadeIn 0.2s ease; }
.reply-input-wrap input { flex:1; border:none; border-bottom:1.5px solid var(--border-color); padding:8px 0; font-family:var(--font-sans); font-size:0.85rem; background:transparent; color:var(--text-primary); outline:none; }
.reply-input-wrap input:focus { border-bottom-color:var(--primary); }
.comment-menu-wrap { position:relative; margin-left:auto; }
.comment-menu-btn { background:none; border:none; cursor:pointer; color:var(--text-muted); font-size:0.9rem; padding:4px 6px; border-radius:var(--radius-sm); transition:all 0.2s; }
.comment-menu-btn:hover { background:var(--gray-100); color:var(--text-primary); }
.comment-menu-dropdown { position:absolute; right:0; top:100%; background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-md); box-shadow:var(--shadow-lg); min-width:140px; padding:4px 0; z-index:10; display:none; }
.comment-menu-dropdown.show { display:block; }
.comment-menu-dropdown button { display:flex; align-items:center; gap:8px; width:100%; padding:8px 16px; border:none; background:none; cursor:pointer; font-size:0.82rem; color:var(--text-primary); font-family:var(--font-sans); transition:background 0.15s; }
.comment-menu-dropdown button:hover { background:var(--gray-50); }
.comment-menu-dropdown button.danger { color:var(--danger); }
.comment-menu-dropdown button.danger:hover { background:#FEE2E2; }
.comment-edit-wrap { display:flex; gap:8px; align-items:center; margin-bottom:8px; }
.comment-edit-wrap input { flex:1; padding:8px 12px; border:1.5px solid var(--primary); border-radius:var(--radius-md); font-family:var(--font-sans); font-size:0.88rem; outline:none; background:var(--bg-secondary); color:var(--text-primary); }

/* Scrollbar for comments container */
#commentsContainer::-webkit-scrollbar { width:5px; }
#commentsContainer::-webkit-scrollbar-track { background:transparent; }
#commentsContainer::-webkit-scrollbar-thumb { background:var(--gray-300); border-radius:4px; }
#commentsContainer::-webkit-scrollbar-thumb:hover { background:var(--gray-400); }
</style>

<script>
// ===== COMMENT SYSTEM =====
const BOOK_ID = <?= $book_id ?>;
const IS_LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
let commentOffset = 0;
const COMMENT_LIMIT = 3;
let loadingComments = false;
let allCommentsLoaded = false;

// Load initial comments
loadComments();

function loadComments() {
  if (loadingComments || allCommentsLoaded) return;
  loadingComments = true;
  document.getElementById('commentsLoading').style.display = 'block';

  fetch(`../includes/ajax_comments.php?action=fetch_comments&book_id=${BOOK_ID}&offset=${commentOffset}&limit=${COMMENT_LIMIT}`)
    .then(r => r.json()).then(data => {
      if (data.status === 'success') {
        document.getElementById('commentCountBadge').textContent = '(' + data.total + ')';
        data.comments.forEach(c => appendCommentHTML(c));
        commentOffset += data.comments.length;
        allCommentsLoaded = !data.has_more;
      }
      document.getElementById('commentsLoading').style.display = 'none';
      loadingComments = false;
    }).catch(() => { loadingComments = false; document.getElementById('commentsLoading').style.display = 'none'; });
}

// Infinite scroll
document.getElementById('commentsContainer').addEventListener('scroll', function() {
  if (this.scrollTop + this.clientHeight >= this.scrollHeight - 50) {
    loadComments();
  }
});

function appendCommentHTML(c, prepend = false) {
  const html = buildCommentHTML(c);
  const list = document.getElementById('commentsList');
  if (prepend) list.insertAdjacentHTML('afterbegin', html);
  else list.insertAdjacentHTML('beforeend', html);
}

function buildCommentHTML(c) {
  const initial = (c.full_name || 'U').charAt(0).toUpperCase();
  const likeActive = c.user_reaction === 'like' ? 'active-like' : '';
  const dislikeActive = c.user_reaction === 'dislike' ? 'active-dislike' : '';
  const menuHTML = c.is_owner ? `
    <div class="comment-menu-wrap">
      <button class="comment-menu-btn" onclick="toggleCommentMenu(${c.id})"><i class="fas fa-ellipsis-v"></i></button>
      <div class="comment-menu-dropdown" id="cmenu-${c.id}">
        <button onclick="editComment(${c.id})"><i class="fas fa-edit"></i> Edit</button>
        <button class="danger" onclick="deleteComment(${c.id})"><i class="fas fa-trash"></i> Delete</button>
      </div>
    </div>` : '';
  const replyBtnHTML = c.reply_count > 0 ? `<button class="show-replies-btn" id="replybtn-${c.id}" onclick="toggleReplies(${c.id})"><i class="fas fa-caret-down"></i> <span>${c.reply_count} ${c.reply_count===1?'reply':'replies'}</span></button>` : '';

  return `<div class="comment-item" id="comment-${c.id}">
    <div class="comment-avatar">${initial}</div>
    <div class="comment-body">
      <div class="comment-header">
        <span class="comment-author">${escHtml(c.full_name)}</span>
        <span class="comment-time">${escHtml(c.time_ago)}</span>
        ${menuHTML}
      </div>
      <div class="comment-text" id="ctext-${c.id}">${escHtml(c.comment)}</div>
      <div class="comment-actions">
        <button class="comment-action-btn ${likeActive}" id="likebtn-${c.id}" onclick="reactComment(${c.id},'like')"><i class="fas fa-thumbs-up"></i> <span id="likecount-${c.id}">${c.likes||0}</span></button>
        <button class="comment-action-btn ${dislikeActive}" id="dislikebtn-${c.id}" onclick="reactComment(${c.id},'dislike')"><i class="fas fa-thumbs-down"></i> <span id="dislikecount-${c.id}">${c.dislikes||0}</span></button>
        ${IS_LOGGED_IN ? `<button class="comment-action-btn" onclick="showReplyInput(${c.id},'${escAttr(c.full_name)}')"><i class="fas fa-reply"></i> Reply</button>` : ''}
      </div>
      ${replyBtnHTML}
      <div class="reply-container" id="replies-${c.id}" style="display:none;"></div>
      <div id="replyinput-${c.id}"></div>
    </div>
  </div>`;
}

function addComment() {
  const input = document.getElementById('mainCommentInput');
  const text = input.value.trim();
  if (!text) return;

  const fd = new FormData();
  fd.append('action', 'add_comment');
  fd.append('book_id', BOOK_ID);
  fd.append('comment', text);

  fetch('../includes/ajax_comments.php', {method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
      if(data.status==='success') {
        appendCommentHTML(data.comment, true);
        input.value = '';
        document.getElementById('commentBtnRow').style.display = 'none';
        commentOffset++;
        // Update count
        const badge = document.getElementById('commentCountBadge');
        const cur = parseInt(badge.textContent.replace(/\D/g,'')) || 0;
        badge.textContent = '(' + (cur + 1) + ')';
      } else {
        alert(data.message || 'Failed to post comment');
      }
    });
}

function showReplyInput(commentId, authorName) {
  const container = document.getElementById('replyinput-' + commentId);
  if (container.innerHTML.trim()) { container.innerHTML = ''; return; }
  container.innerHTML = `<div class="reply-input-wrap">
    <div style="width:28px;height:28px;border-radius:50%;background:var(--primary-100);display:flex;align-items:center;justify-content:center;color:var(--primary);font-weight:700;font-size:0.7rem;flex-shrink:0;"><?= strtoupper(substr($_SESSION['user_name']??'U',0,1)); ?></div>
    <input type="text" placeholder="Reply to @${authorName}..." id="replytext-${commentId}" onkeydown="if(event.key==='Enter')submitReply(${commentId})">
    <button onclick="submitReply(${commentId})" style="padding:6px 16px;border:none;border-radius:var(--radius-full);background:var(--primary);color:#fff;font-size:0.8rem;font-weight:600;cursor:pointer;font-family:var(--font-sans);">Reply</button>
    <button onclick="document.getElementById('replyinput-${commentId}').innerHTML=''" style="padding:6px 12px;border:none;background:transparent;color:var(--text-muted);cursor:pointer;font-size:0.8rem;font-family:var(--font-sans);">Cancel</button>
  </div>`;
  document.getElementById('replytext-' + commentId).focus();
}

function submitReply(parentId) {
  const input = document.getElementById('replytext-' + parentId);
  const text = input.value.trim();
  if (!text) return;

  const fd = new FormData();
  fd.append('action', 'add_comment');
  fd.append('book_id', BOOK_ID);
  fd.append('comment', text);
  fd.append('parent_id', parentId);

  fetch('../includes/ajax_comments.php', {method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
      if(data.status==='success') {
        document.getElementById('replyinput-' + parentId).innerHTML = '';
        // Show the reply in replies container
        const container = document.getElementById('replies-' + parentId);
        container.style.display = 'block';
        container.insertAdjacentHTML('beforeend', buildReplyHTML(data.comment));
        // Update or add the show replies button
        let btn = document.getElementById('replybtn-' + parentId);
        if (!btn) {
          const actionsDiv = document.querySelector('#comment-' + parentId + ' .comment-actions');
          if(actionsDiv) {
            actionsDiv.insertAdjacentHTML('afterend', `<button class="show-replies-btn" id="replybtn-${parentId}" onclick="toggleReplies(${parentId})"><i class="fas fa-caret-up"></i> <span>1 reply</span></button>`);
          }
        } else {
          const cnt = container.querySelectorAll('.reply-item').length;
          btn.querySelector('span').textContent = cnt + (cnt===1?' reply':' replies');
          btn.querySelector('i').className = 'fas fa-caret-up';
        }
      }
    });
}

function toggleReplies(commentId) {
  const container = document.getElementById('replies-' + commentId);
  const btn = document.getElementById('replybtn-' + commentId);
  if (container.style.display === 'none' || !container.style.display) {
    container.style.display = 'block';
    btn.querySelector('i').className = 'fas fa-caret-up';
    if (!container.dataset.loaded) {
      container.innerHTML = '<div style="padding:8px;color:var(--text-muted);font-size:0.82rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
      fetch(`../includes/ajax_comments.php?action=fetch_replies&parent_id=${commentId}`)
        .then(r=>r.json()).then(data=>{
          container.innerHTML = '';
          if(data.status==='success') {
            data.replies.forEach(r => container.insertAdjacentHTML('beforeend', buildReplyHTML(r)));
          }
          container.dataset.loaded = 'true';
        });
    }
  } else {
    container.style.display = 'none';
    btn.querySelector('i').className = 'fas fa-caret-down';
  }
}

function buildReplyHTML(r) {
  const initial = (r.full_name||'U').charAt(0).toUpperCase();
  const likeActive = r.user_reaction === 'like' ? 'active-like' : '';
  const dislikeActive = r.user_reaction === 'dislike' ? 'active-dislike' : '';
  const menuHTML = r.is_owner ? `<div class="comment-menu-wrap"><button class="comment-menu-btn" onclick="toggleCommentMenu(${r.id})"><i class="fas fa-ellipsis-v"></i></button><div class="comment-menu-dropdown" id="cmenu-${r.id}"><button onclick="editComment(${r.id})"><i class="fas fa-edit"></i> Edit</button><button class="danger" onclick="deleteComment(${r.id},true)"><i class="fas fa-trash"></i> Delete</button></div></div>` : '';
  return `<div class="reply-item" id="comment-${r.id}">
    <div class="reply-avatar">${initial}</div>
    <div class="comment-body">
      <div class="comment-header"><span class="comment-author" style="font-size:0.82rem;">${escHtml(r.full_name)}</span><span class="comment-time">${escHtml(r.time_ago)}</span>${menuHTML}</div>
      <div class="comment-text" id="ctext-${r.id}" style="font-size:0.85rem;">${escHtml(r.comment)}</div>
      <div class="comment-actions">
        <button class="comment-action-btn ${likeActive}" id="likebtn-${r.id}" onclick="reactComment(${r.id},'like')"><i class="fas fa-thumbs-up"></i> <span id="likecount-${r.id}">${r.likes||0}</span></button>
        <button class="comment-action-btn ${dislikeActive}" id="dislikebtn-${r.id}" onclick="reactComment(${r.id},'dislike')"><i class="fas fa-thumbs-down"></i> <span id="dislikecount-${r.id}">${r.dislikes||0}</span></button>
      </div>
    </div>
  </div>`;
}

function reactComment(commentId, type) {
  if (!IS_LOGGED_IN) { window.location.href='../user/login.php'; return; }
  const fd = new FormData();
  fd.append('action','like_dislike');
  fd.append('comment_id', commentId);
  fd.append('type', type);

  fetch('../includes/ajax_comments.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
      if(data.status==='success') {
        document.getElementById('likecount-'+commentId).textContent = data.likes;
        document.getElementById('dislikecount-'+commentId).textContent = data.dislikes;
        const likeBtn = document.getElementById('likebtn-'+commentId);
        const dislikeBtn = document.getElementById('dislikebtn-'+commentId);
        likeBtn.className = 'comment-action-btn' + (data.user_reaction==='like'?' active-like':'');
        dislikeBtn.className = 'comment-action-btn' + (data.user_reaction==='dislike'?' active-dislike':'');
      }
    });
}

function toggleCommentMenu(commentId) {
  const menu = document.getElementById('cmenu-'+commentId);
  document.querySelectorAll('.comment-menu-dropdown.show').forEach(m => { if(m.id !== 'cmenu-'+commentId) m.classList.remove('show'); });
  menu.classList.toggle('show');
}
document.addEventListener('click', e => {
  if (!e.target.closest('.comment-menu-wrap')) {
    document.querySelectorAll('.comment-menu-dropdown.show').forEach(m => m.classList.remove('show'));
  }
});

function editComment(commentId) {
  const textEl = document.getElementById('ctext-'+commentId);
  const currentText = textEl.textContent;
  textEl.style.display = 'none';
  textEl.insertAdjacentHTML('afterend', `<div class="comment-edit-wrap" id="cedit-${commentId}">
    <input type="text" value="${escAttr(currentText)}" id="ceditinput-${commentId}" onkeydown="if(event.key==='Enter')saveEdit(${commentId})">
    <button onclick="saveEdit(${commentId})" style="padding:6px 14px;border:none;border-radius:var(--radius-sm);background:var(--primary);color:#fff;font-size:0.8rem;cursor:pointer;font-family:var(--font-sans);">Save</button>
    <button onclick="cancelEdit(${commentId})" style="padding:6px 14px;border:none;border-radius:var(--radius-sm);background:var(--gray-100);color:var(--text-secondary);font-size:0.8rem;cursor:pointer;font-family:var(--font-sans);">Cancel</button>
  </div>`);
  document.querySelectorAll('.comment-menu-dropdown.show').forEach(m => m.classList.remove('show'));
}

function saveEdit(commentId) {
  const input = document.getElementById('ceditinput-'+commentId);
  const newText = input.value.trim();
  if (!newText) return;

  const fd = new FormData();
  fd.append('action','edit_comment');
  fd.append('comment_id', commentId);
  fd.append('comment', newText);

  fetch('../includes/ajax_comments.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
      if(data.status==='success') {
        document.getElementById('ctext-'+commentId).textContent = data.comment;
        cancelEdit(commentId);
      }
    });
}

function cancelEdit(commentId) {
  const editWrap = document.getElementById('cedit-'+commentId);
  if (editWrap) editWrap.remove();
  document.getElementById('ctext-'+commentId).style.display = '';
}

function deleteComment(commentId, isReply=false) {
  if (!confirm('Delete this comment?')) return;
  const fd = new FormData();
  fd.append('action','delete_comment');
  fd.append('comment_id', commentId);

  fetch('../includes/ajax_comments.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
      if(data.status==='success') {
        const el = document.getElementById('comment-'+commentId);
        if(el) el.remove();
        if (!isReply) {
          commentOffset = Math.max(0, commentOffset - 1);
          const badge = document.getElementById('commentCountBadge');
          const cur = parseInt(badge.textContent.replace(/\D/g,'')) || 0;
          badge.textContent = '(' + Math.max(0, cur - 1) + ')';
        }
      }
    });
}

function escHtml(s) { if(!s) return ''; const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
function escAttr(s) { return (s||'').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
</script>

    <!-- Related Books -->
    <div class="related-section">
      <div class="section-header">
        <div>
          <h2 class="section-title">Related Books</h2>
          <p class="section-subtitle">More books in <?= htmlspecialchars($book['category']); ?></p>
        </div>
        <a href="books.php?category=<?= urlencode($book['category']); ?>" class="view-more">View All <i class="fas fa-arrow-right"></i></a>
      </div>
      <div class="book-scroll">
        <?php while($rel = mysqli_fetch_assoc($related)):
          $rr = !empty($rel['rate']) ? round($rel['rate']) : 0;
        ?>
        <div class="book-card" style="min-width:200px;max-width:200px;">
          <div class="book-image">
            <a href="book_details.php?id=<?= $rel['id']; ?>">
              <img src="<?= htmlspecialchars($rel['image']); ?>" alt="<?= htmlspecialchars($rel['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
            </a>
          </div>
          <div class="book-info">
            <div class="book-title"><?= htmlspecialchars($rel['title']); ?></div>
            <div class="book-author"><?= htmlspecialchars($rel['author']); ?></div>
            <div class="star-rating">
              <?php for($i=1;$i<=5;$i++): ?>
                <span class="star <?= $i<=$rr?'filled':''; ?>">&#9733;</span>
              <?php endfor; ?>
            </div>
            <div class="book-meta">
              <span class="book-price">₹<?= number_format($rel['price'],0); ?></span>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>
</section>

<?php include "../includes/footer.php"; ?>

<script>
const scrollBtn = document.getElementById("back-to-top");
if (scrollBtn) {
  window.addEventListener('scroll', () => { scrollBtn.classList.toggle('show', window.scrollY > 300); });
  scrollBtn.addEventListener("click", function(e) { e.preventDefault(); window.scrollTo({top:0,behavior:'smooth'}); });
}
</script>
</body>
</html>
