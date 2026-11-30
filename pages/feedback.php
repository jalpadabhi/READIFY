<?php
session_start();
include("../includes/db.php");

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
  header("Location: ../user/login.php?redirect=../pages/feedback.php");
  exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'Reader';

// Handle AJAX form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajax'])) {
  header('Content-Type: application/json');
  $rating = max(1, min(5, intval($_POST['rating'] ?? 5)));
  $message = trim($_POST['message'] ?? '');
  $book_id = intval($_POST['book_id'] ?? 0);

  if (empty($message)) {
    echo json_encode(['status' => 'error', 'message' => 'Please write your feedback message.']);
    exit;
  }

  $stmt = $conn->prepare("INSERT INTO feedback (user_id, rating, message) VALUES (?, ?, ?)");
  $stmt->bind_param("iis", $user_id, $rating, $message);

  if ($stmt->execute()) {
    // Also create notification
    $ntitle = "Feedback Submitted ⭐";
    $nmsg = "Thanks for your $rating-star feedback! We appreciate your review.";
    $ntype = 'success';
    $ns = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $ns->bind_param("isss", $user_id, $ntitle, $nmsg, $ntype);
    $ns->execute();
    $ns->close();

    echo json_encode(['status' => 'success', 'message' => 'Thank you for your feedback!']);
  }
  else {
    echo json_encode(['status' => 'error', 'message' => 'Something went wrong. Please try again.']);
  }
  $stmt->close();
  exit;
}

// Fetch existing reviews
$reviews = [];
$rv = mysqli_query($conn, "SELECT f.*, u.full_name FROM feedback f JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC LIMIT 20");
if ($rv) {
  while ($r = mysqli_fetch_assoc($rv))
    $reviews[] = $r;
}

// Compute average
$avg_rating = 0;
$total_reviews = count($reviews);
if ($total_reviews > 0) {
  $sum = 0;
  foreach ($reviews as $r)
    $sum += $r['rating'];
  $avg_rating = round($sum / $total_reviews, 1);
}
$avg_rounded = round($avg_rating);

// Rating distribution
$dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($reviews as $r) {
  $rr = intval($r['rating']);
  if (isset($dist[$rr]))
    $dist[$rr]++;
}

// Check if user already submitted feedback
$user_reviewed = false;
$chr = $conn->prepare("SELECT COUNT(*) as cnt FROM feedback WHERE user_id=?");
$chr->bind_param("i", $user_id);
$chr->execute();
$chr_res = $chr->get_result();
$chr_row = $chr_res->fetch_assoc();
$user_reviewed = $chr_row['cnt'] > 0;
$chr->close();

// Fetch books for optional book selector
$books_list = [];
$bq = mysqli_query($conn, "SELECT id, title FROM books ORDER BY title ASC LIMIT 50");
if ($bq) {
  while ($b = mysqli_fetch_assoc($bq))
    $books_list[] = $b;
}

include("../includes/header.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Feedback & Reviews — Readify</title>
<meta name="description" content="Share your reading experience and leave feedback for Readify. Your reviews help other readers discover great books.">
<style>
  /* ===== HERO ===== */
  .feedback-hero {
    background: linear-gradient(135deg, #0F172A 0%, #1E3A5F 50%, #312E81 100%);
    padding: 64px 0;
    text-align: center;
    color: #F1F5F9;
    position: relative;
    overflow: hidden;
  }
  .feedback-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20%;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    background: rgba(124, 58, 237, 0.15);
    filter: blur(80px);
  }
  .feedback-hero h1 { color: #F1F5F9; font-size: 2.4rem; margin-bottom: 8px; position: relative; }
  .feedback-hero h1 span { background: linear-gradient(135deg, #60A5FA, #A78BFA); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
  .feedback-hero p { color: #94A3B8; font-size: 1.05rem; position: relative; }

  /* ===== PAGE LAYOUT ===== */
  .feedback-page { padding: 48px 0 80px; }
  .feedback-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 36px;
    align-items: start;
  }

  /* ===== RATING SUMMARY CARD ===== */
  .rating-summary {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-xl);
    padding: 32px;
    text-align: center;
    margin-bottom: 32px;
  }
  .rating-big { font-size: 3.5rem; font-weight: 800; color: var(--text-primary); line-height: 1; }
  .rating-summary .star-rating { justify-content: center; margin: 8px 0 4px; }
  .rating-summary .total { color: var(--text-muted); font-size: 0.88rem; }
  .rating-bars { margin-top: 20px; }
  .rating-bar-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
  .rating-bar-row .bar-label { font-size: 0.82rem; font-weight: 600; color: var(--text-secondary); min-width: 50px; text-align: right; }
  .rating-bar-row .bar-track { flex: 1; height: 8px; background: var(--gray-100); border-radius: 4px; overflow: hidden; }
  .rating-bar-row .bar-fill { height: 100%; background: linear-gradient(135deg, #F59E0B, #EF4444); border-radius: 4px; transition: width 0.6s ease; }
  .rating-bar-row .bar-count { font-size: 0.78rem; color: var(--text-muted); min-width: 30px; }

  /* ===== FORM CARD ===== */
  .feedback-form-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-xl);
    padding: 32px;
  }
  .feedback-form-card h2 {
    font-size: 1.3rem;
    margin-bottom: 4px;
  }
  .feedback-form-card .subtitle {
    color: var(--text-muted);
    font-size: 0.88rem;
    margin-bottom: 24px;
  }

  /* Star Rating Interactive */
  .star-input-group { margin-bottom: 20px; }
  .star-input-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-primary); margin-bottom: 8px; }
  .star-input {
    display: flex;
    gap: 6px;
    align-items: center;
  }
  .star-input .star-pick {
    font-size: 2rem;
    cursor: pointer;
    color: var(--gray-300);
    transition: color 0.15s, transform 0.15s;
    user-select: none;
  }
  .star-input .star-pick:hover { transform: scale(1.15); }
  .star-input .star-pick.active { color: #F59E0B; }
  .star-input .star-text {
    margin-left: 12px;
    font-size: 0.88rem;
    color: var(--text-muted);
    font-weight: 500;
  }

  /* Form Fields */
  .fb-field { margin-bottom: 20px; }
  .fb-field label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-primary); margin-bottom: 6px; }
  .fb-field select,
  .fb-field textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid var(--border-color);
    border-radius: var(--radius-md);
    font-family: var(--font-sans);
    font-size: 0.9rem;
    color: var(--text-primary);
    background: var(--bg-secondary);
    outline: none;
    transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    resize: vertical;
  }
  .fb-field select:focus,
  .fb-field textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.08);
  }
  .fb-submit {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: var(--radius-md);
    background: linear-gradient(135deg, var(--primary), #7C3AED);
    color: #fff;
    font-size: 0.95rem;
    font-weight: 600;
    font-family: var(--font-sans);
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }
  .fb-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37,99,235,0.3); }
  .fb-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

  .already-reviewed {
    padding: 20px;
    background: rgba(16,185,129,0.06);
    border: 1px solid rgba(16,185,129,0.2);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.88rem;
    color: #059669;
    font-weight: 500;
  }

  /* ===== REVIEWS LIST ===== */
  .reviews-section-title {
    font-size: 1.3rem;
    margin-bottom: 20px;
    margin-top: 48px;
  }
  .reviews-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 20px;
  }
  .fb-review-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-lg);
    padding: 24px;
    transition: all 0.2s;
  }
  .fb-review-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
  .fb-review-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }
  .fb-review-avatar {
    width: 44px;
    height: 44px;
    border-radius: var(--radius-full);
    background: linear-gradient(135deg, var(--primary), #7C3AED);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1rem;
    flex-shrink: 0;
  }
  .fb-review-meta .name { font-weight: 600; font-size: 0.9rem; color: var(--text-primary); }
  .fb-review-meta .date { font-size: 0.75rem; color: var(--text-muted); }
  .fb-review-text {
    font-size: 0.88rem;
    color: var(--text-secondary);
    line-height: 1.6;
    margin-top: 4px;
  }

  .empty-reviews {
    text-align: center;
    padding: 64px 20px;
    color: var(--text-muted);
  }
  .empty-reviews i { font-size: 3rem; margin-bottom: 12px; display: block; }

  @media (max-width: 992px) {
    .feedback-grid { grid-template-columns: 1fr; }
    .reviews-grid { grid-template-columns: 1fr; }
    .feedback-hero h1 { font-size: 1.8rem; }
  }
</style>
</head>
<body>

<!-- Hero -->
<section class="feedback-hero">
  <div class="container">
    <h1><i class="fas fa-star" style="color:#F59E0B;-webkit-text-fill-color:#F59E0B;margin-right:8px;"></i> Share Your <span>Reading Experience</span></h1>
    <p>Your feedback helps us improve and helps other readers discover great books.</p>
  </div>
</section>

<section class="feedback-page">
  <div class="container">

    <div class="feedback-grid">
      <!-- Left: Rating Summary -->
      <div>
        <div class="rating-summary">
          <div class="rating-big"><?= number_format($avg_rating, 1); ?></div>
          <div class="star-rating" style="font-size:1.3rem;justify-content:center;">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span class="star <?= $i <= $avg_rounded ? 'filled' : ''; ?>">&#9733;</span>
            <?php
endfor; ?>
          </div>
          <div class="total"><?= $total_reviews; ?> reviews from our community</div>

          <div class="rating-bars">
            <?php for ($r = 5; $r >= 1; $r--):
  $pct = $total_reviews > 0 ? round(($dist[$r] / $total_reviews) * 100) : 0;
?>
            <div class="rating-bar-row">
              <span class="bar-label"><?= $r; ?> ★</span>
              <div class="bar-track"><div class="bar-fill" style="width: <?= $pct; ?>%;"></div></div>
              <span class="bar-count"><?= $dist[$r]; ?></span>
            </div>
            <?php
endfor; ?>
          </div>
        </div>
      </div>

      <!-- Right: Feedback Form -->
      <div class="feedback-form-card">
        <h2><i class="fas fa-pen-fancy" style="color:var(--primary);margin-right:6px;"></i> Write Your Review</h2>
        <p class="subtitle">We'd love to hear what you think about Readify</p>

        <?php if ($user_reviewed): ?>
          <div class="already-reviewed">
            <i class="fas fa-check-circle" style="font-size:1.2rem;"></i>
            You've already submitted feedback. Thank you, <?= htmlspecialchars($user_name); ?>!
          </div>
        <?php
else: ?>
          <form id="feedbackForm">
            <div class="star-input-group">
              <label>Your Rating</label>
              <div class="star-input" id="starInput">
                <span class="star-pick active" data-val="1">&#9733;</span>
                <span class="star-pick active" data-val="2">&#9733;</span>
                <span class="star-pick active" data-val="3">&#9733;</span>
                <span class="star-pick active" data-val="4">&#9733;</span>
                <span class="star-pick active" data-val="5">&#9733;</span>
                <span class="star-text" id="starLabel">Excellent</span>
              </div>
              <input type="hidden" name="rating" id="ratingVal" value="5">
            </div>

            <div class="fb-field">
              <label for="fbBook">About a specific book? (optional)</label>
              <select name="book_id" id="fbBook">
                <option value="0">General feedback about Readify</option>
                <?php foreach ($books_list as $bk): ?>
                  <option value="<?= $bk['id']; ?>"><?= htmlspecialchars($bk['title']); ?></option>
                <?php
  endforeach; ?>
              </select>
            </div>

            <div class="fb-field">
              <label for="fbMessage">Your Review</label>
              <textarea name="message" id="fbMessage" rows="5" placeholder="Tell us about your experience with Readify, the books, or anything you'd like to share..." required></textarea>
            </div>

            <input type="hidden" name="ajax" value="1">
            <button type="submit" class="fb-submit" id="fbSubmitBtn">
              <i class="fas fa-paper-plane"></i> Submit Feedback
            </button>
          </form>
        <?php
endif; ?>
      </div>
    </div>

    <!-- All Reviews -->
    <h2 class="reviews-section-title"><i class="fas fa-comments" style="color:var(--primary);margin-right:8px;"></i> Community Reviews</h2>
    <?php if (!empty($reviews)): ?>
    <div class="reviews-grid">
      <?php foreach ($reviews as $rv):
    $rvRounded = round($rv['rating']);
    $diff = time() - strtotime($rv['created_at']);
    if ($diff < 3600)
      $timeAgo = floor($diff / 60) . ' min ago';
    elseif ($diff < 86400)
      $timeAgo = floor($diff / 3600) . 'h ago';
    elseif ($diff < 604800)
      $timeAgo = floor($diff / 86400) . 'd ago';
    else
      $timeAgo = date('M d, Y', strtotime($rv['created_at']));
?>
      <div class="fb-review-card">
        <div class="fb-review-header">
          <div class="fb-review-avatar"><?= strtoupper(substr($rv['full_name'], 0, 1)); ?></div>
          <div class="fb-review-meta">
            <div class="name"><?= htmlspecialchars($rv['full_name']); ?></div>
            <div class="date"><?= $timeAgo; ?></div>
          </div>
          <div class="star-rating" style="margin-left:auto;">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span class="star <?= $i <= $rvRounded ? 'filled' : ''; ?>">&#9733;</span>
            <?php
    endfor; ?>
          </div>
        </div>
        <p class="fb-review-text"><?= htmlspecialchars($rv['message']); ?></p>
      </div>
      <?php
  endforeach; ?>
    </div>
    <?php
else: ?>
    <div class="empty-reviews">
      <i class="fas fa-comment-slash"></i>
      <h3>No reviews yet</h3>
      <p>Be the first to share your experience with Readify!</p>
    </div>
    <?php
endif; ?>

  </div>
</section>

<?php include "../includes/footer.php"; ?>

<script>
// ===== Star Rating Interaction =====
const labels = {1:'Poor', 2:'Fair', 3:'Good', 4:'Very Good', 5:'Excellent'};
const stars = document.querySelectorAll('.star-pick');
const ratingInput = document.getElementById('ratingVal');
const starLabel = document.getElementById('starLabel');

if(stars.length) {
  stars.forEach(star => {
    star.addEventListener('click', () => {
      const val = parseInt(star.dataset.val);
      ratingInput.value = val;
      starLabel.textContent = labels[val];
      stars.forEach((s, i) => {
        s.classList.toggle('active', i < val);
      });
    });
    star.addEventListener('mouseenter', () => {
      const val = parseInt(star.dataset.val);
      stars.forEach((s, i) => {
        s.classList.toggle('active', i < val);
      });
      starLabel.textContent = labels[val];
    });
  });

  document.getElementById('starInput').addEventListener('mouseleave', () => {
    const val = parseInt(ratingInput.value);
    stars.forEach((s, i) => {
      s.classList.toggle('active', i < val);
    });
    starLabel.textContent = labels[val];
  });
}

// ===== AJAX Form Submission =====
const fbForm = document.getElementById('feedbackForm');
if(fbForm) {
  fbForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('fbSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

    const fd = new FormData(this);
    fetch('feedback.php', {
      method: 'POST',
      body: fd
    })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'success') {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 1500);
      } else {
        showToast(data.message || 'Error', 'error');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Feedback';
      }
    })
    .catch(() => {
      showToast('Something went wrong. Please try again.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Feedback';
    });
  });
}
</script>
</body>
</html>
