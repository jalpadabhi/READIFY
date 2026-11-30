<?php
session_start();
include("../includes/db.php");

// Auto-create tables if not exists
$conn->query("CREATE TABLE IF NOT EXISTS reading_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    last_page INT NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_book (user_id, book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS subscription_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT NOT NULL,
    book_id INT NOT NULL,
    accessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_sub_book (subscription_id, book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Support both ?id= and ?book_id= params
$book_id = intval($_GET['id'] ?? $_GET['book_id'] ?? 0);

// ====== AJAX ENDPOINT: Save Reading Progress ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'save_progress') {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
            exit;
        }
        $uid = $_SESSION['user_id'];
        $bid = intval($_POST['book_id'] ?? 0);
        $page = intval($_POST['current_page'] ?? 1);
        if ($bid > 0 && $page > 0) {
            $stmt = $conn->prepare("INSERT INTO reading_progress (user_id, book_id, last_page) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_page=VALUES(last_page), updated_at=NOW()");
            $stmt->bind_param("iii", $uid, $bid, $page);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['status' => 'ok', 'page' => $page]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
        }
        exit;
    }
}

if(!$book_id) { header("Location: books.php"); exit; }

// Step 1: Login check
if(!isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch book info
$stmt = $conn->prepare("SELECT title, author, pdf_file, image, access_type, price FROM books WHERE id=?");
$stmt->bind_param("i", $book_id); $stmt->execute();
$stmt->bind_result($title, $author, $pdf_file, $image, $access_type, $bookPrice); $stmt->fetch(); $stmt->close();

// Step 2: PDF check
if(!$pdf_file) { 
    echo "<script>alert('This book is only available for purchase. No PDF available.');history.back();</script>"; 
    exit; 
}

// Step 3: Check if user has PURCHASED this book
$hasPurchased = false;
$pq = $conn->prepare("SELECT oi.id FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id=? AND oi.book_id=? AND (o.payment_status='completed' OR o.payment_method='cod') LIMIT 1");
$pq->bind_param("ii", $user_id, $book_id);
$pq->execute();
$pq->store_result();
$hasPurchased = $pq->num_rows > 0;
$pq->close();

// Step 4: Check subscription access (credit + price based)
$hasActiveSub = false;
$subAccessAllowed = false;
$subBlockReason = '';
$subPlan = '';
$booksUsed = 0;
$booksLimit = 0;
$priceLimit = 0;

$sq = $conn->prepare("SELECT id, plan_name, books_used, books_limit, price_limit FROM subscriptions WHERE user_id=? AND status='active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
$sq->bind_param("i", $user_id);
$sq->execute();
$subResult = $sq->get_result()->fetch_assoc();
$sq->close();

if($subResult) {
    $hasActiveSub = true;
    $subId = $subResult['id'];
    $subPlan = $subResult['plan_name'];
    $booksUsed = intval($subResult['books_used']);
    $booksLimit = intval($subResult['books_limit']);
    $priceLimit = floatval($subResult['price_limit']);
    
    // Check if already accessed via this subscription
    $abStmt = $conn->prepare("SELECT id FROM subscription_books WHERE subscription_id=? AND book_id=?");
    $abStmt->bind_param("ii", $subId, $book_id);
    $abStmt->execute();
    $abStmt->store_result();
    $alreadyAccessed = $abStmt->num_rows > 0;
    $abStmt->close();
    
    if($alreadyAccessed) {
        $subAccessAllowed = true;
    } else {
        // Check price limit
        if($bookPrice > $priceLimit) {
            if($bookPrice > 900) {
                $subBlockReason = 'premium_only';
            } else {
                $subBlockReason = 'price_exceeded';
            }
        } elseif($booksUsed >= $booksLimit) {
            $subBlockReason = 'limit_reached';
        } else {
            // Grant access — record it
            $subAccessAllowed = true;
            $insStmt = $conn->prepare("INSERT IGNORE INTO subscription_books (user_id, subscription_id, book_id) VALUES (?, ?, ?)");
            $insStmt->bind_param("iii", $user_id, $subId, $book_id);
            $insStmt->execute();
            if($insStmt->affected_rows > 0) {
                $conn->query("UPDATE subscriptions SET books_used = books_used + 1 WHERE id = $subId");
                $booksUsed++;
            }
            $insStmt->close();
            
            // Add to library
            $libStmt = $conn->prepare("INSERT INTO user_library (user_id, book_id, is_subscription, subscription_id, last_opened) VALUES (?, ?, 1, ?, NOW()) ON DUPLICATE KEY UPDATE is_subscription=1, subscription_id=?, last_opened=NOW()");
            $libStmt->bind_param("iiii", $user_id, $book_id, $subId, $subId);
            $libStmt->execute();
            $libStmt->close();
        }
    }
}

// Full access = purchased OR subscription access granted
$fullAccess = ($hasPurchased || $subAccessAllowed);
$PAGE_LIMIT = 15;

// Add to library + update last_opened (for purchased books)
if($hasPurchased) {
    $libStmt = $conn->prepare("INSERT INTO user_library (user_id, book_id, is_purchased, last_opened) VALUES (?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE is_purchased=1, last_opened=NOW()");
    $libStmt->bind_param("ii", $user_id, $book_id);
    $libStmt->execute();
    $libStmt->close();
} elseif(!$fullAccess) {
    // Still add to library for tracking (preview)
    $libStmt = $conn->prepare("INSERT INTO user_library (user_id, book_id, last_opened) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE last_opened=NOW()");
    $libStmt->bind_param("ii", $user_id, $book_id);
    $libStmt->execute();
    $libStmt->close();
}

// Track recently viewed
$conn->query("INSERT INTO recently_viewed (user_id, book_id) VALUES ($user_id, $book_id) ON DUPLICATE KEY UPDATE viewed_at=NOW()");

// Track reader in book_reads table
$conn->query("INSERT INTO book_reads (user_id, book_id) VALUES ($user_id, $book_id) ON DUPLICATE KEY UPDATE read_at=NOW()");
$conn->query("UPDATE books SET reader_count = (SELECT COUNT(*) FROM book_reads WHERE book_id=$book_id) WHERE id=$book_id");

// Fetch last reading position
$lastPage = 1;
if(isset($_GET['page']) && intval($_GET['page']) > 0) {
    $lastPage = intval($_GET['page']);
} else {
    $rpStmt = $conn->prepare("SELECT last_page FROM reading_progress WHERE user_id=? AND book_id=?");
    $rpStmt->bind_param("ii", $user_id, $book_id);
    $rpStmt->execute();
    $rpStmt->bind_result($savedPage);
    if ($rpStmt->fetch() && $savedPage > 0) {
        $lastPage = $savedPage;
    }
    $rpStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Reading: <?= htmlspecialchars($title); ?> — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body {
    background:#0F1117;
    color:#F1F5F9;
    font-family:var(--font-sans);
    overflow:hidden;
    height:100vh;
    display:flex;
    flex-direction:column;
    user-select:none;
    -webkit-user-select:none;
  }

  /* ====== TOPBAR ====== */
  .reader-topbar {
    height:56px;
    background:rgba(15,17,23,0.92);
    backdrop-filter:blur(20px);
    border-bottom:1px solid rgba(255,255,255,0.06);
    padding:0 24px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    z-index:100;
    flex-shrink:0;
    position:relative;
  }
  .back-btn {
    display:inline-flex;
    align-items:center;
    gap:8px;
    color:#CBD5E1;
    text-decoration:none;
    font-size:0.88rem;
    font-weight:600;
    padding:8px 16px;
    border-radius:8px;
    border:1px solid rgba(255,255,255,0.08);
    background:rgba(255,255,255,0.04);
    transition:all 0.25s ease;
    cursor:pointer;
    z-index:2;
  }
  .back-btn:hover {
    color:#fff;
    background:rgba(255,255,255,0.1);
    border-color:rgba(255,255,255,0.15);
    transform:scale(1.05);
  }
  .topbar-center {
    position:absolute;
    left:50%;
    transform:translateX(-50%);
    display:flex;
    align-items:center;
    gap:12px;
  }
  .topbar-title {
    font-size:0.92rem;
    font-weight:600;
    color:#F1F5F9;
    max-width:300px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
  }
  .topbar-right {
    display:flex;
    align-items:center;
    gap:8px;
    z-index:2;
  }

  /* Sound controls */
  .sound-btn {
    width:40px;
    height:40px;
    border-radius:10px;
    border:1px solid rgba(255,255,255,0.08);
    background:rgba(255,255,255,0.04);
    color:#94A3B8;
    font-size:1rem;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:all 0.25s ease;
  }
  .sound-btn:hover { background:rgba(255,255,255,0.1); color:#fff; }
  .sound-btn.active { background:rgba(99,102,241,0.15); color:#818CF8; border-color:rgba(99,102,241,0.3); }

  .volume-wrap {
    display:flex;
    align-items:center;
    gap:8px;
    padding:4px 12px;
    background:rgba(255,255,255,0.04);
    border:1px solid rgba(255,255,255,0.08);
    border-radius:10px;
  }
  .volume-wrap i { color:#94A3B8; font-size:0.8rem; }
  .volume-slider {
    -webkit-appearance:none;
    appearance:none;
    width:80px;
    height:4px;
    border-radius:2px;
    background:rgba(255,255,255,0.15);
    outline:none;
    cursor:pointer;
  }
  .volume-slider::-webkit-slider-thumb {
    -webkit-appearance:none;
    appearance:none;
    width:14px;
    height:14px;
    border-radius:50%;
    background:#818CF8;
    cursor:pointer;
    transition:transform 0.2s;
  }
  .volume-slider::-webkit-slider-thumb:hover { transform:scale(1.2); }
  .volume-slider::-moz-range-thumb {
    width:14px;
    height:14px;
    border-radius:50%;
    background:#818CF8;
    cursor:pointer;
    border:none;
  }

  .topbar-book-info {
    display:flex;
    align-items:center;
    gap:10px;
    z-index:2;
  }
  .topbar-book-info img {
    width:28px;
    height:36px;
    border-radius:4px;
    object-fit:cover;
    opacity:0.8;
  }

  /* ====== READER CONTAINER — FIXED CENTER, VERTICAL SCROLL ====== */
  .reader-container {
    flex:1;
    display:flex;
    align-items:flex-start;
    justify-content:center;
    position:relative;
    overflow-y:auto;
    overflow-x:hidden;
    background:#0F1117;
    scroll-behavior:smooth;
  }
  .reader-canvas-wrap {
    display:flex;
    align-items:flex-start;
    justify-content:center;
    width:100%;
    min-height:100%;
    padding:20px 60px;
    position:relative;
  }
  #pdfCanvas {
    max-width:min(800px, calc(100vw - 120px));
    width:auto;
    height:auto;
    object-fit:contain;
    box-shadow:0 8px 40px rgba(0,0,0,0.6), 0 0 80px rgba(0,0,0,0.3);
    border-radius:4px;
    transition:opacity 0.25s ease;
    display:block;
    margin:0 auto;
  }

  /* ====== NAV ARROWS ====== */
  .nav-arrow {
    position:fixed;
    top:50%;
    transform:translateY(-50%);
    width:48px;
    height:48px;
    border-radius:50%;
    background:rgba(255,255,255,0.06);
    backdrop-filter:blur(8px);
    border:1px solid rgba(255,255,255,0.08);
    color:#94A3B8;
    font-size:1rem;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:all 0.25s ease;
    z-index:10;
  }
  .nav-arrow:hover {
    background:rgba(255,255,255,0.12);
    color:#fff;
    transform:translateY(-50%) scale(1.08);
    border-color:rgba(255,255,255,0.15);
  }
  .nav-arrow.prev { left:16px; }
  .nav-arrow.next { right:16px; }

  /* ====== BOTTOM CONTROLS ====== */
  .reader-controls {
    height:60px;
    background:rgba(15,17,23,0.92);
    backdrop-filter:blur(20px);
    border-top:1px solid rgba(255,255,255,0.06);
    display:flex;
    align-items:center;
    justify-content:center;
    gap:12px;
    flex-shrink:0;
    padding:0 24px;
    z-index:100;
  }
  .ctrl-btn {
    background:rgba(255,255,255,0.06);
    border:1px solid rgba(255,255,255,0.08);
    color:#CBD5E1;
    padding:8px 16px;
    border-radius:10px;
    cursor:pointer;
    font-size:0.85rem;
    font-weight:600;
    font-family:var(--font-sans);
    transition:all 0.25s ease;
    display:flex;
    align-items:center;
    gap:6px;
  }
  .ctrl-btn:hover { background:rgba(255,255,255,0.12); color:#fff; transform:scale(1.05); border-color:rgba(255,255,255,0.15); }
  .ctrl-btn:active { transform:scale(0.97); }
  .ctrl-btn.nav-btn { padding:8px 20px; background:rgba(99,102,241,0.12); border-color:rgba(99,102,241,0.2); color:#A5B4FC; }
  .ctrl-btn.nav-btn:hover { background:rgba(99,102,241,0.22); color:#C7D2FE; border-color:rgba(99,102,241,0.35); }
  .page-indicator {
    font-size:0.88rem;
    color:#94A3B8;
    min-width:110px;
    text-align:center;
    padding:8px 16px;
    background:rgba(255,255,255,0.03);
    border-radius:10px;
    border:1px solid rgba(255,255,255,0.04);
  }
  .page-indicator strong { color:#F1F5F9; font-weight:700; }
  .ctrl-divider { width:1px; height:24px; background:rgba(255,255,255,0.08); margin:0 4px; }

  /* ====== LOADING OVERLAY ====== */
  .loading-overlay {
    position:absolute;
    top:0; left:0; right:0; bottom:0;
    background:rgba(15,17,23,0.95);
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    z-index:50;
    gap:16px;
  }
  .spinner {
    width:44px; height:44px;
    border:3px solid rgba(255,255,255,0.08);
    border-top-color:#818CF8;
    border-radius:50%;
    animation:spin 0.8s linear infinite;
  }
  .loading-text { color:#94A3B8; font-size:0.88rem; font-weight:500; }
  .resume-badge {
    display:inline-flex;
    align-items:center;
    gap:6px;
    padding:6px 14px;
    background:rgba(99,102,241,0.12);
    border:1px solid rgba(99,102,241,0.2);
    border-radius:20px;
    color:#A5B4FC;
    font-size:0.78rem;
    font-weight:600;
    margin-top:4px;
  }
  @keyframes spin { to { transform:rotate(360deg); } }

  /* ====== LOCK POPUP ====== */
  .lock-overlay {
    display:none;
    position:fixed;
    top:0; left:0; right:0; bottom:0;
    background:rgba(0,0,0,0.75);
    backdrop-filter:blur(12px);
    z-index:9999;
    align-items:center;
    justify-content:center;
  }
  .lock-overlay.show { display:flex; }
  .lock-modal {
    background:linear-gradient(135deg,#1E293B 0%,#0F172A 100%);
    border:1.5px solid rgba(255,255,255,0.1);
    border-radius:28px;
    padding:48px 40px;
    text-align:center;
    max-width:460px;
    width:92%;
    animation:lockPopIn 0.5s cubic-bezier(0.34,1.56,0.64,1);
    box-shadow:0 30px 80px rgba(0,0,0,0.6);
    position:relative;
    overflow:hidden;
  }
  .lock-modal::before {
    content:'';
    position:absolute;
    top:0; left:0; right:0;
    height:4px;
    background:linear-gradient(90deg,#2563EB,#7C3AED,#EC4899);
  }
  @keyframes lockPopIn { from { opacity:0; transform:scale(0.85) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
  .lock-icon {
    width:80px;
    height:80px;
    border-radius:50%;
    background:linear-gradient(135deg,rgba(99,102,241,0.15),rgba(236,72,153,0.15));
    display:flex;
    align-items:center;
    justify-content:center;
    margin:0 auto 24px;
    font-size:2rem;
  }
  .lock-modal h2 {
    font-size:1.4rem;
    font-weight:800;
    margin-bottom:10px;
    color:#F1F5F9;
  }
  .lock-modal p {
    color:#94A3B8;
    font-size:0.95rem;
    line-height:1.7;
    margin-bottom:32px;
    max-width:340px;
    margin-left:auto;
    margin-right:auto;
  }
  .lock-buttons {
    display:flex;
    flex-direction:column;
    gap:12px;
  }
  .lock-btn {
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    padding:16px 24px;
    border-radius:14px;
    font-size:0.95rem;
    font-weight:700;
    cursor:pointer;
    border:none;
    text-decoration:none;
    font-family:var(--font-sans);
    transition:all 0.3s cubic-bezier(0.4,0,0.2,1);
  }
  .lock-btn:hover { transform:translateY(-3px); }
  .lock-btn-buy {
    background:linear-gradient(135deg,#2563EB,#4F46E5);
    color:#fff;
    box-shadow:0 6px 20px rgba(37,99,235,0.35);
  }
  .lock-btn-buy:hover { box-shadow:0 10px 30px rgba(37,99,235,0.5); color:#fff; }
  .lock-btn-sub {
    background:linear-gradient(135deg,#7C3AED,#EC4899);
    color:#fff;
    box-shadow:0 6px 20px rgba(124,58,237,0.35);
  }
  .lock-btn-sub:hover { box-shadow:0 10px 30px rgba(124,58,237,0.5); color:#fff; }
  .lock-btn-back {
    background:rgba(255,255,255,0.06);
    color:#94A3B8;
    border:1px solid rgba(255,255,255,0.1);
  }
  .lock-btn-back:hover { background:rgba(255,255,255,0.1); color:#fff; }

  /* ====== RESPONSIVE ====== */
  @media (max-width:992px) {
    .topbar-book-info { display:none; }
    .topbar-title { max-width:200px; }
    .reader-canvas-wrap { padding:16px 40px; }
  }
  @media (max-width:768px) {
    .reader-canvas-wrap { padding:12px 16px; }
    .nav-arrow { width:36px; height:36px; font-size:0.85rem; }
    .nav-arrow.prev { left:8px; }
    .nav-arrow.next { right:8px; }
    .reader-controls { gap:6px; padding:0 12px; }
    .ctrl-btn { padding:7px 12px; font-size:0.78rem; gap:4px; }
    .page-indicator { min-width:80px; padding:6px 10px; font-size:0.78rem; }
    .ctrl-divider { display:none; }
    .volume-wrap { display:none; }
    .topbar-center { display:none; }
    #pdfCanvas { max-width:calc(100vw - 32px); }
  }
  @media (max-width:480px) {
    .back-btn span { display:none; }
    .back-btn { padding:8px 12px; }
  }
</style>
</head>
<body>

<!-- ====== TOPBAR ====== -->
<div class="reader-topbar">
  <a href="library.php?id=<?= $book_id; ?>" class="back-btn" title="Back to Book">
    <i class="fas fa-arrow-left"></i>
    <span>Back</span>
  </a>

  <div class="topbar-center">
    <span class="topbar-title"><?= htmlspecialchars($title); ?></span>
  </div>

  <div class="topbar-right">
    <button class="sound-btn" id="soundToggle" title="Toggle Background Music">
      <i class="fas fa-volume-mute" id="soundIcon"></i>
    </button>
    <div class="volume-wrap">
      <i class="fas fa-volume-down"></i>
      <input type="range" class="volume-slider" id="volumeSlider" min="0" max="100" value="50" title="Volume">
      <i class="fas fa-volume-up"></i>
    </div>
    <div class="topbar-book-info">
      <img src="<?= htmlspecialchars($image); ?>" alt="" onerror="this.src='../images/'+this.src.split('/').pop()">
    </div>
  </div>
</div>

<!-- ====== READER AREA ====== -->
<div class="reader-container" id="readerContainer">
  <div class="loading-overlay" id="loadingOverlay">
    <div class="spinner"></div>
    <span class="loading-text">Loading book...</span>
    <?php if($lastPage > 1): ?>
      <span class="resume-badge"><i class="fas fa-bookmark"></i> Resuming from page <?= $lastPage; ?></span>
    <?php endif; ?>
  </div>
  <button class="nav-arrow prev" id="navPrev" title="Previous Page"><i class="fas fa-chevron-left"></i></button>
  <div class="reader-canvas-wrap" id="canvasWrap">
    <canvas id="pdfCanvas"></canvas>
  </div>
  <button class="nav-arrow next" id="navNext" title="Next Page"><i class="fas fa-chevron-right"></i></button>
</div>

<!-- ====== BOTTOM CONTROLS ====== -->
<div class="reader-controls">
  <button class="ctrl-btn nav-btn" id="btnPrev" title="Previous Page">
    <i class="fas fa-arrow-left"></i> <span>Prev</span>
  </button>
  <div class="ctrl-divider"></div>
  <span class="page-indicator">Page <strong id="pageNum">1</strong> / <strong id="pageCount">-</strong></span>
  <div class="ctrl-divider"></div>
  <button class="ctrl-btn nav-btn" id="btnNext" title="Next Page">
    <span>Next</span> <i class="fas fa-arrow-right"></i>
  </button>
</div>

<!-- ====== LOCK POPUP — Preview Limit ====== -->
<div class="lock-overlay" id="lockOverlay">
  <div class="lock-modal">
    <div class="lock-icon"><i class="fas fa-lock" style="color:#A78BFA;"></i></div>
    <h2 id="lockTitle">Preview Limit Reached</h2>
    <p id="lockMessage">Continue reading the full story by unlocking this book.</p>
    <div class="lock-buttons">
      <a href="checkout.php?book_id=<?= $book_id; ?>" class="lock-btn lock-btn-buy">
        <i class="fas fa-shopping-bag"></i> Buy Now — ₹<?= number_format($bookPrice, 0); ?>
      </a>
      <a href="subscription.php?book_id=<?= $book_id; ?>" class="lock-btn lock-btn-sub">
        <i class="fas fa-crown"></i> Subscribe to Read
      </a>
      <button class="lock-btn lock-btn-back" onclick="document.getElementById('lockOverlay').classList.remove('show');">
        <i class="fas fa-arrow-left"></i> Go Back to Preview
      </button>
    </div>
  </div>
</div>

<!-- ====== SUBSCRIPTION BLOCK POPUP ====== -->
<div class="lock-overlay" id="subBlockOverlay">
  <div class="lock-modal">
    <div class="lock-icon"><i class="fas fa-crown" style="color:#F59E0B;"></i></div>
    <h2 id="subBlockTitle">Upgrade Required</h2>
    <p id="subBlockMessage"></p>
    <div class="lock-buttons">
      <a href="subscription.php?book_id=<?= $book_id; ?>" class="lock-btn lock-btn-sub">
        <i class="fas fa-arrow-up"></i> Upgrade Plan
      </a>
      <a href="checkout.php?book_id=<?= $book_id; ?>" class="lock-btn lock-btn-buy">
        <i class="fas fa-shopping-bag"></i> Buy This Book — ₹<?= number_format($bookPrice, 0); ?>
      </a>
      <button class="lock-btn lock-btn-back" onclick="document.getElementById('subBlockOverlay').classList.remove('show');">
        <i class="fas fa-arrow-left"></i> Go Back
      </button>
    </div>
  </div>
</div>

<!-- ====== BACKGROUND AUDIO ====== -->
<audio id="bgAudio" loop preload="none">
  <source src="../assets/sound/read_background.mp3" type="audio/mpeg">
</audio>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

// ====== CONFIG ======
const FULL_ACCESS = <?= $fullAccess ? 'true' : 'false'; ?>;
const PAGE_LIMIT = <?= $PAGE_LIMIT; ?>;
const BOOK_ID = <?= $book_id; ?>;
const SUB_BLOCK_REASON = '<?= $subBlockReason; ?>';

// Show subscription block popup if needed (when user has sub but book is blocked)
<?php if(!$fullAccess && !$hasPurchased && $hasActiveSub && $subBlockReason): ?>
(function() {
  const overlay = document.getElementById('subBlockOverlay');
  const title = document.getElementById('subBlockTitle');
  const msg = document.getElementById('subBlockMessage');
  
  <?php if($subBlockReason === 'limit_reached'): ?>
    title.textContent = 'Plan Limit Reached';
    msg.textContent = 'Your plan limit reached. Upgrade to continue reading premium books.';
  <?php elseif($subBlockReason === 'premium_only'): ?>
    title.textContent = 'Premium Book';
    msg.textContent = 'This is a premium book. Upgrade to Premium Plan to unlock.';
  <?php elseif($subBlockReason === 'price_exceeded'): ?>
    title.textContent = 'Upgrade Required';
    msg.textContent = 'This book is part of Premium collection. Upgrade your plan to access.';
  <?php endif; ?>
})();
<?php endif; ?>

// ====== STATE ======
let pdfDoc = null;
let currentPage = <?= intval($lastPage); ?>;
let totalPages = 0;
let isRendering = false;
const BASE_SCALE = 1.5;

const canvas = document.getElementById('pdfCanvas');
const ctx = canvas.getContext('2d');
const container = document.getElementById('readerContainer');

// ====== SOUND SYSTEM ======
const bgAudio = document.getElementById('bgAudio');
const soundToggle = document.getElementById('soundToggle');
const soundIcon = document.getElementById('soundIcon');
const volumeSlider = document.getElementById('volumeSlider');
let isPlaying = false;

bgAudio.volume = 0.5;

soundToggle.addEventListener('click', () => {
  if (isPlaying) {
    bgAudio.pause();
    isPlaying = false;
    soundToggle.classList.remove('active');
    soundIcon.className = 'fas fa-volume-mute';
  } else {
    bgAudio.play().then(() => {
      isPlaying = true;
      soundToggle.classList.add('active');
      soundIcon.className = 'fas fa-volume-up';
    }).catch(() => {});
  }
});

volumeSlider.addEventListener('input', function() {
  const vol = this.value / 100;
  bgAudio.volume = vol;
  if (vol === 0) {
    soundIcon.className = 'fas fa-volume-mute';
  } else if (vol < 0.5) {
    soundIcon.className = 'fas fa-volume-down';
  } else {
    soundIcon.className = 'fas fa-volume-up';
  }
});

// ====== INIT PDF ======
pdfjsLib.getDocument('<?= htmlspecialchars($pdf_file); ?>').promise.then(pdf => {
  pdfDoc = pdf;
  totalPages = pdf.numPages;
  document.getElementById('pageCount').textContent = FULL_ACCESS ? totalPages : Math.min(totalPages, PAGE_LIMIT);

  // Clamp saved page to valid range
  if (!FULL_ACCESS && currentPage > PAGE_LIMIT) currentPage = PAGE_LIMIT;
  if (currentPage > totalPages) currentPage = totalPages;
  if (currentPage < 1) currentPage = 1;

  document.getElementById('loadingOverlay').style.display = 'none';
  renderPage(currentPage, false);
}).catch(err => {
  console.error('PDF load error:', err);
  document.getElementById('loadingOverlay').innerHTML =
    '<div style="text-align:center;">' +
    '<i class="fas fa-exclamation-triangle" style="font-size:2.5rem;color:#EF4444;margin-bottom:16px;display:block;"></i>' +
    '<p style="color:#EF4444;font-weight:600;margin-bottom:12px;">Failed to load PDF</p>' +
    '<p style="color:#94A3B8;font-size:0.85rem;margin-bottom:20px;">The file may be missing or corrupted.</p>' +
    '<a href="book_details.php?id=<?= $book_id; ?>" style="color:#818CF8;font-weight:600;text-decoration:none;">← Go Back</a></div>';
});

// ====== RENDER PAGE ======
function renderPage(num, animate = true) {
  if (!pdfDoc || isRendering) return;
  isRendering = true;

  if (animate) {
    canvas.style.opacity = '0';
  }

  setTimeout(() => {
    pdfDoc.getPage(num).then(page => {
      const viewport = page.getViewport({ scale: BASE_SCALE });
      canvas.height = viewport.height;
      canvas.width = viewport.width;

      const renderCtx = { canvasContext: ctx, viewport: viewport };
      page.render(renderCtx).promise.then(() => {
        canvas.style.opacity = '1';
        isRendering = false;
        // Scroll back to top of reader container
        container.scrollTop = 0;
      }).catch(() => { isRendering = false; });
    }).catch(() => { isRendering = false; });
  }, animate ? 200 : 0);

  document.getElementById('pageNum').textContent = num;
}

// ====== NAVIGATION ======
function prevPage() {
  if (currentPage <= 1 || isRendering) return;
  currentPage--;
  renderPage(currentPage);
  saveProgress();
}

function nextPage() {
  if (!pdfDoc || isRendering) return;

  // Check page limit for non-full-access users
  if (!FULL_ACCESS && currentPage >= PAGE_LIMIT) {
    <?php if($hasActiveSub && $subBlockReason): ?>
      document.getElementById('subBlockOverlay').classList.add('show');
    <?php else: ?>
      document.getElementById('lockOverlay').classList.add('show');
    <?php endif; ?>
    return;
  }

  if (currentPage >= totalPages) return;
  currentPage++;
  renderPage(currentPage);
  saveProgress();
}

// ====== MOUSE WHEEL = PAGE UP/DOWN SCROLL (no zoom) ======
container.addEventListener('wheel', (e) => {
  // Allow natural vertical scrolling inside the reader container
  // Don't prevent default — let the container scroll naturally
}, { passive: true });

// ====== KEYBOARD SHORTCUTS ======
document.addEventListener('keydown', (e) => {
  switch(e.key) {
    case 'ArrowLeft': e.preventDefault(); prevPage(); break;
    case 'ArrowRight': e.preventDefault(); nextPage(); break;
    case 'Escape': window.location.href = 'book_details.php?id=<?= $book_id; ?>'; break;
  }
});

// ====== BUTTON CLICK HANDLERS ======
document.getElementById('btnPrev').addEventListener('click', prevPage);
document.getElementById('btnNext').addEventListener('click', nextPage);
document.getElementById('navPrev').addEventListener('click', prevPage);
document.getElementById('navNext').addEventListener('click', nextPage);

// ====== SAVE PROGRESS (AJAX) ======
function saveProgress() {
  fetch('read_book.php?id=<?= $book_id; ?>', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=save_progress&book_id=<?= $book_id; ?>&current_page=' + currentPage
  }).catch(() => {});
}

// Save progress on page unload
window.addEventListener('beforeunload', () => {
  navigator.sendBeacon && navigator.sendBeacon(
    'read_book.php?id=<?= $book_id; ?>',
    new URLSearchParams({ action: 'save_progress', book_id: '<?= $book_id; ?>', current_page: currentPage })
  );
});
</script>
</body>
</html>
