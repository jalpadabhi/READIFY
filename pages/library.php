<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";

if(!isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check active subscription
$hasActiveSub = false;
$subPlan = null;
$sq = $conn->prepare("SELECT plan_name FROM subscriptions WHERE user_id=? AND status='active' AND end_date >= CURDATE() ORDER BY id DESC LIMIT 1");
$sq->bind_param("i", $user_id);
$sq->execute();
$sq->bind_result($subPlan);
$sq->fetch();
$sq->close();
$hasActiveSub = !empty($subPlan);

// Fetch all library books
$allBooks = [];
$sql = "SELECT ul.*, b.title, b.author, b.image, b.price, b.pdf_file 
        FROM user_library ul 
        JOIN books b ON ul.book_id = b.id 
        WHERE ul.user_id = ? 
        ORDER BY ul.last_opened DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()) {
    $accessible = true;
    if($row['is_subscription'] && !$row['is_purchased'] && !$hasActiveSub) {
        $accessible = false;
    }
    $row['accessible'] = $accessible;
    $allBooks[] = $row;
}
$stmt->close();

// Split into tabs
$purchasedBooks = array_filter($allBooks, fn($b) => $b['is_purchased']);
$downloadedBooks = array_filter($allBooks, fn($b) => $b['is_downloaded']);
$accessibleBooks = array_filter($allBooks, fn($b) => $b['accessible']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Library — Readify</title>
<meta name="description" content="Your personal book library on Readify. Access purchased and subscription books.">
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { min-height:100vh; background:var(--bg-primary); font-family:var(--font-sans); color:var(--text-primary); }

  /* Top Bar */
  .library-topbar {
    height:64px;
    background:var(--bg-card);
    border-bottom:1px solid var(--border-color);
    display:flex;
    align-items:center;
    padding:0 32px;
    position:sticky;
    top:0;
    z-index:100;
    backdrop-filter:blur(16px);
  }
  .library-topbar h1 {
    font-size:1.3rem;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:10px;
  }
  .library-topbar h1 i { color:var(--primary); }
  .library-topbar .close-btn {
    margin-left:auto;
    width:40px;
    height:40px;
    border-radius:50%;
    border:1px solid var(--border-color);
    background:var(--bg-secondary);
    color:var(--text-secondary);
    font-size:1rem;
    cursor:pointer;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:all 0.2s;
    text-decoration:none;
  }
  .library-topbar .close-btn:hover { background:var(--danger); color:#fff; border-color:var(--danger); }

  /* Content */
  .library-content {
    max-width:1200px;
    margin:0 auto;
    padding:32px 24px 80px;
  }

  /* Stats Bar */
  .library-stats {
    display:flex;
    gap:16px;
    margin-bottom:32px;
    flex-wrap:wrap;
  }
  .stat-card {
    flex:1;
    min-width:160px;
    padding:20px;
    background:var(--bg-card);
    border:1px solid var(--border-color);
    border-radius:16px;
    text-align:center;
    transition:all 0.3s;
  }
  .stat-card:hover { transform:translateY(-2px); box-shadow:var(--shadow-md); }
  .stat-card .stat-num { font-size:2rem; font-weight:800; color:var(--primary); }
  .stat-card .stat-label { font-size:0.82rem; color:var(--text-muted); margin-top:4px; }

  /* Tabs */
  .library-tabs {
    display:flex;
    gap:4px;
    margin-bottom:28px;
    background:var(--bg-secondary);
    border:1px solid var(--border-color);
    border-radius:12px;
    padding:4px;
    width:fit-content;
  }
  .library-tab {
    padding:10px 24px;
    border-radius:10px;
    border:none;
    background:transparent;
    font-family:var(--font-sans);
    font-size:0.88rem;
    font-weight:600;
    color:var(--text-secondary);
    cursor:pointer;
    transition:all 0.3s;
    display:flex;
    align-items:center;
    gap:6px;
  }
  .library-tab.active {
    background:var(--primary);
    color:#fff;
    box-shadow:0 4px 12px rgba(37,99,235,0.3);
  }
  .library-tab .tab-count {
    padding:1px 7px;
    border-radius:100px;
    font-size:0.72rem;
    font-weight:700;
    background:rgba(255,255,255,0.15);
  }
  .library-tab.active .tab-count { background:rgba(255,255,255,0.25); }

  /* Book Grid */
  .library-grid {
    display:grid;
    grid-template-columns:repeat(4, 1fr);
    gap:24px;
  }

  /* Book Card */
  .lib-book-card {
    background:var(--bg-card);
    border:1px solid var(--border-color);
    border-radius:16px;
    overflow:hidden;
    transition:all 0.3s;
    position:relative;
  }
  .lib-book-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .lib-book-card.locked { opacity:0.6; }
  .lib-book-card.locked::after {
    content:'';
    position:absolute;
    top:0;left:0;right:0;bottom:0;
    background:rgba(0,0,0,0.3);
    border-radius:16px;
    z-index:2;
  }
  .lib-book-card .lock-badge {
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    z-index:3;
    background:rgba(0,0,0,0.8);
    color:#fff;
    padding:10px 20px;
    border-radius:12px;
    font-size:0.82rem;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:8px;
    backdrop-filter:blur(8px);
  }
  .lib-card-img {
    width:100%;
    height:220px;
    object-fit:cover;
  }
  .lib-card-actions {
    position:absolute;
    top:10px;
    right:10px;
    display:flex;
    gap:6px;
    z-index:4;
  }
  .lib-action-btn {
    width:32px;
    height:32px;
    border-radius:50%;
    border:none;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:0.78rem;
    transition:all 0.2s;
    backdrop-filter:blur(8px);
  }
  .lib-action-btn.download-btn {
    background:rgba(16,185,129,0.85);
    color:#fff;
  }
  .lib-action-btn.download-btn:hover { background:#059669; transform:scale(1.1); }
  .lib-action-btn.download-btn.downloaded {
    background:rgba(148,163,184,0.6);
    cursor:default;
  }
  .lib-action-btn.remove-btn {
    background:rgba(239,68,68,0.85);
    color:#fff;
  }
  .lib-action-btn.remove-btn:hover { background:#DC2626; transform:scale(1.1); }
  .lib-card-info { padding:16px; }
  .lib-card-title {
    font-size:0.9rem;
    font-weight:600;
    color:var(--text-primary);
    margin-bottom:4px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
  }
  .lib-card-author {
    font-size:0.78rem;
    color:var(--text-muted);
    margin-bottom:10px;
  }
  .lib-card-price {
    font-size:0.85rem;
    font-weight:700;
    color:var(--primary);
    margin-bottom:12px;
  }
  .lib-read-btn {
    width:100%;
    padding:10px;
    border:none;
    border-radius:10px;
    background:var(--primary);
    color:#fff !important;
    font-family:var(--font-sans);
    font-size:0.85rem;
    font-weight:600;
    cursor:pointer;
    transition:all 0.2s;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    text-decoration:none;
  }
  .lib-read-btn:hover { background:var(--primary-dark); transform:translateY(-1px); color:#fff; }

  /* Downloaded badge */
  .downloaded-badge {
    position:absolute;
    top:10px;
    left:10px;
    padding:3px 10px;
    background:rgba(16,185,129,0.9);
    color:#fff;
    border-radius:100px;
    font-size:0.68rem;
    font-weight:700;
    z-index:4;
    display:flex;
    align-items:center;
    gap:4px;
  }

  /* Purchased badge */
  .purchased-badge {
    position:absolute;
    top:10px;
    left:10px;
    padding:3px 10px;
    background:rgba(37,99,235,0.9);
    color:#fff;
    border-radius:100px;
    font-size:0.68rem;
    font-weight:700;
    z-index:4;
    display:flex;
    align-items:center;
    gap:4px;
  }

  /* Empty State */
  .empty-state {
    grid-column:1/-1;
    text-align:center;
    padding:80px 0;
    color:var(--text-muted);
  }
  .empty-state i { font-size:3rem; margin-bottom:16px; display:block; opacity:0.5; }
  .empty-state h3 { margin-bottom:8px; color:var(--text-primary); }
  .empty-state a { color:var(--primary); font-weight:600; }

  /* Toast */
  .lib-toast {
    position:fixed;
    bottom:24px;
    left:50%;
    transform:translateX(-50%) translateY(100px);
    background:var(--bg-card);
    border:1px solid var(--border-color);
    box-shadow:var(--shadow-xl);
    padding:14px 24px;
    border-radius:12px;
    font-size:0.88rem;
    font-weight:600;
    z-index:9999;
    transition:transform 0.3s;
    display:flex;
    align-items:center;
    gap:8px;
  }
  .lib-toast.show { transform:translateX(-50%) translateY(0); }
  .lib-toast.success { border-left:4px solid var(--success); }
  .lib-toast.error { border-left:4px solid var(--danger); }

  @media (max-width:1200px) { .library-grid { grid-template-columns:repeat(3,1fr); } }
  @media (max-width:768px) { .library-grid { grid-template-columns:repeat(2,1fr); } .library-stats { flex-direction:column; } }
  @media (max-width:480px) { .library-grid { grid-template-columns:1fr; } }
</style>
</head>
<body>

<!-- Top Bar -->
<!-- <div class="library-topbar">
  <h1><i class="fas fa-book-reader"></i> My Library</h1>
  <a href="home.php" class="close-btn" title="Close"><i class="fas fa-times"></i></a>
</div> -->

<!-- Content -->
<div class="library-content">

  <!-- Stats -->
  <div class="library-stats">
    <div class="stat-card">
      <div class="stat-num"><?= count($allBooks); ?></div>
      <div class="stat-label">Total Books</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= count($purchasedBooks); ?></div>
      <div class="stat-label">Purchased</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= count($downloadedBooks); ?></div>
      <div class="stat-label">Downloaded</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $hasActiveSub ? ucfirst($subPlan) : 'None'; ?></div>
      <div class="stat-label">Subscription</div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="library-tabs">
    <button class="library-tab active" onclick="switchTab('all', this)">
      <i class="fas fa-book"></i> All Books <span class="tab-count"><?= count($accessibleBooks); ?></span>
    </button>
    <button class="library-tab" onclick="switchTab('downloaded', this)">
      <i class="fas fa-download"></i> Downloaded <span class="tab-count"><?= count($downloadedBooks); ?></span>
    </button>
  </div>

  <!-- Book Grid -->
  <div class="library-grid" id="libraryGrid">
    <?php 
    $displayBooks = $allBooks;
    if(empty($displayBooks)): 
    ?>
      <div class="empty-state">
        <i class="fas fa-book-open"></i>
        <h3>Your library is empty</h3>
        <p>Start exploring our collection and add books to your library.</p>
        <a href="books.php" style="margin-top:16px;display:inline-block;">Browse Books →</a>
      </div>
    <?php else: ?>
      <?php foreach($displayBooks as $book): 
        $isLocked = !$book['accessible'];
        $isPurchased = $book['is_purchased'];
        $isDownloaded = $book['is_downloaded'];
      ?>
      <div class="lib-book-card <?= $isLocked ? 'locked' : ''; ?>" id="book-card-<?= $book['book_id']; ?>" 
           data-purchased="<?= $isPurchased; ?>" data-downloaded="<?= $isDownloaded; ?>" data-subscription="<?= $book['is_subscription']; ?>">
        
        <?php if($isLocked): ?>
          <div class="lock-badge"><i class="fas fa-lock"></i> Subscription Expired</div>
        <?php endif; ?>

        <?php if($isDownloaded): ?>
          <span class="downloaded-badge"><i class="fas fa-check"></i> Downloaded</span>
        <?php elseif($isPurchased): ?>
          <span class="purchased-badge"><i class="fas fa-shopping-bag"></i> Purchased</span>
        <?php endif; ?>

        <div class="lib-card-actions">
          <?php if($isPurchased && !$isDownloaded): ?>
            <button class="lib-action-btn download-btn" title="Download to Library" onclick="event.stopPropagation();downloadBook(<?= $book['book_id']; ?>, this)">
              <i class="fas fa-download"></i>
            </button>
          <?php elseif($isDownloaded): ?>
            <button class="lib-action-btn download-btn downloaded" title="Already Downloaded" disabled>
              <i class="fas fa-check"></i>
            </button>
          <?php endif; ?>
          <button class="lib-action-btn remove-btn" title="Remove from Library" onclick="event.stopPropagation();removeBook(<?= $book['book_id']; ?>)">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <img class="lib-card-img" src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
        
        <div class="lib-card-info">
          <div class="lib-card-title"><?= htmlspecialchars($book['title']); ?></div>
          <div class="lib-card-author"><?= htmlspecialchars($book['author']); ?></div>
          <div class="lib-card-price">₹<?= number_format($book['price'],0); ?></div>
          
          <?php if(!$isLocked && $book['pdf_file']): ?>
            <a href="read_book.php?book_id=<?= $book['book_id']; ?>" class="lib-read-btn">
              <i class="fas fa-book-open"></i> Read Book
            </a>
          <?php elseif($isLocked): ?>
            <a href="subscription.php" class="lib-read-btn" style="background:var(--warning);">
              <i class="fas fa-crown"></i> Resubscribe
            </a>
          <?php else: ?>
            <span class="lib-read-btn" style="background:var(--gray-400);cursor:default;">
              <i class="fas fa-ban"></i> No PDF
            </span>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; endif; ?>
  </div>
</div>

<!-- Toast -->
<div class="lib-toast" id="libToast"></div>

<?php include "../includes/footer.php"; ?>

<script>
function switchTab(tab, btn) {
  // Update active tab
  document.querySelectorAll('.library-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  
  // Filter cards
  const cards = document.querySelectorAll('.lib-book-card');
  cards.forEach(card => {
    if(tab === 'all') {
      card.style.display = '';
    } else if(tab === 'downloaded') {
      card.style.display = card.dataset.downloaded === '1' ? '' : 'none';
    }
  });
  
  // Check empty
  const visibleCards = [...cards].filter(c => c.style.display !== 'none');
  const grid = document.getElementById('libraryGrid');
  const emptyEl = grid.querySelector('.empty-state');
  if(visibleCards.length === 0 && !emptyEl) {
    grid.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><h3>No books here</h3><p>Try another tab or browse our collection.</p><a href="books.php">Browse Books →</a></div>';
  }
}

function downloadBook(bookId, btn) {
  const fd = new FormData();
  fd.append('action', 'download');
  fd.append('book_id', bookId);
  
  fetch('../includes/library_action.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'success') {
        showLibToast('Book downloaded to your library!', 'success');
        btn.classList.add('downloaded');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-check"></i>';
        btn.title = 'Already Downloaded';
        
        // Update card
        const card = document.getElementById('book-card-' + bookId);
        if(card) {
          card.dataset.downloaded = '1';
          // Add downloaded badge
          const badge = document.createElement('span');
          badge.className = 'downloaded-badge';
          badge.innerHTML = '<i class="fas fa-check"></i> Downloaded';
          card.prepend(badge);
          // Remove purchased badge if exists
          const pBadge = card.querySelector('.purchased-badge');
          if(pBadge) pBadge.remove();
        }
      } else {
        showLibToast(data.message || 'Failed to download', 'error');
      }
    })
    .catch(() => showLibToast('Network error', 'error'));
}

function removeBook(bookId) {
  if(!confirm('Remove this book from your library?')) return;
  
  const fd = new FormData();
  fd.append('action', 'remove');
  fd.append('book_id', bookId);
  
  fetch('../includes/library_action.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'success') {
        showLibToast('Book removed from library', 'success');
        const card = document.getElementById('book-card-' + bookId);
        if(card) {
          card.style.transition = 'all 0.3s';
          card.style.opacity = '0';
          card.style.transform = 'scale(0.9)';
          setTimeout(() => card.remove(), 300);
        }
      } else {
        showLibToast(data.message || 'Failed to remove', 'error');
      }
    })
    .catch(() => showLibToast('Network error', 'error'));
}

function showLibToast(msg, type) {
  const toast = document.getElementById('libToast');
  toast.className = 'lib-toast ' + type + ' show';
  toast.innerHTML = '<i class="fas ' + (type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle') + '"></i> ' + msg;
  setTimeout(() => toast.classList.remove('show'), 3000);
}
</script>
</body>
</html>
