<?php
session_start();
include("../includes/db.php");
include("../includes/header.php");

// Get filter parameters
$filterCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$filterAuthor = isset($_GET['author']) ? trim($_GET['author']) : '';
$filterSort = isset($_GET['sort']) ? trim($_GET['sort']) : '';
$filterSearch = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterMinPrice = isset($_GET['min_price']) ? intval($_GET['min_price']) : 0;
$filterMaxPrice = isset($_GET['max_price']) ? intval($_GET['max_price']) : 10000;
$filterRating = isset($_GET['rating']) ? intval($_GET['rating']) : 0;
$filterReadable = isset($_GET['readable']) ? intval($_GET['readable']) : 0;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 12;

// Login gate: non-logged-in users can only browse pages 1-2
if ($page > 2 && !isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php?msg=login_to_browse");
    exit;
}

$offset = ($page - 1) * $perPage;

// Build query
$where = ["(b.status = 'approved' OR b.status IS NULL)", "b.status != 'deleted'"];
$params = [];
$types = '';

if($filterSearch) { $searchLike = "%$filterSearch%"; $where[] = "(b.title LIKE ? OR b.author LIKE ? OR b.category LIKE ?)"; $params[] = $searchLike; $params[] = $searchLike; $params[] = $searchLike; $types .= 'sss'; }
if($filterCategory) { $where[] = "b.category = ?"; $params[] = $filterCategory; $types .= 's'; }
if($filterAuthor) { $where[] = "b.author = ?"; $params[] = $filterAuthor; $types .= 's'; }
if($filterRating) { $where[] = "b.rate >= ?"; $params[] = $filterRating; $types .= 'i'; }
if($filterMinPrice > 0) { $where[] = "b.price >= ?"; $params[] = $filterMinPrice; $types .= 'i'; }
if($filterMaxPrice < 10000) { $where[] = "b.price <= ?"; $params[] = $filterMaxPrice; $types .= 'i'; }
if($filterReadable) { $where[] = "b.pdf_file IS NOT NULL"; }

$whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort
$orderSQL = 'ORDER BY b.id DESC';
if($filterSort === 'price_low') $orderSQL = 'ORDER BY b.price ASC';
elseif($filterSort === 'price_high') $orderSQL = 'ORDER BY b.price DESC';
elseif($filterSort === 'rating') $orderSQL = 'ORDER BY b.rate DESC';
elseif($filterSort === 'bestseller') $orderSQL = 'ORDER BY b.purchase_count DESC';
elseif($filterSort === 'newest') $orderSQL = 'ORDER BY b.id DESC';
elseif($filterSort === 'title') $orderSQL = 'ORDER BY b.title ASC';

// Track search in search_history for logged-in users
if ($filterSearch && isset($_SESSION['user_id'])) {
    $shStmt = $conn->prepare("INSERT INTO search_history (user_id, search_term) VALUES (?, ?)");
    $shStmt->bind_param("is", $_SESSION['user_id'], $filterSearch);
    $shStmt->execute();
    $shStmt->close();
}

// Count total
$countSQL = "SELECT COUNT(*) as total FROM books b $whereSQL";
$countStmt = $conn->prepare($countSQL);
if(!empty($params)) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalBooks = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalBooks / $perPage);
$countStmt->close();

// Fetch books
$sql = "SELECT b.*, wa.is_blocked as writer_blocked FROM books b LEFT JOIN writer_applications wa ON b.writer_id = wa.id $whereSQL $orderSQL LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
if(!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$books = $stmt->get_result();

// Get all categories & authors for filters
$allCats = [];
$catR = mysqli_query($conn, "SELECT DISTINCT category FROM books ORDER BY category");
while($c = mysqli_fetch_assoc($catR)) $allCats[] = $c['category'];

$allAuthors = [];
$authR = mysqli_query($conn, "SELECT DISTINCT author FROM books WHERE (status = 'approved' OR status IS NULL) AND status != 'deleted' ORDER BY author");
while($a = mysqli_fetch_assoc($authR)) $allAuthors[] = $a['author'];

// Build query string helper
function buildUrl($overrides = []) {
  $params = $_GET;
  foreach($overrides as $k => $v) {
    if($v === null || $v === '') unset($params[$k]);
    else $params[$k] = $v;
  }
  unset($params['page']);
  return 'books.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Books <?= $filterCategory ? '— ' . htmlspecialchars($filterCategory) : ''; ?> — Readify</title>
<meta name="description" content="Browse our complete collection of books. Filter by category, price, rating, and author.">
<style>
/* Page layout */
.books-page { padding: 32px 0 64px; }
.books-layout {
  display: grid;
  grid-template-columns: 260px 1fr;
  gap: 32px;
  align-items: start;
}

/* Hero */
.books-hero {
  background: linear-gradient(135deg, #0F172A, #1E3A5F);
  color: #F1F5F9;
  padding: 56px 0;
  text-align: center;
}
.books-hero h1 { color: #F1F5F9; margin-bottom: 8px; font-size: 2.4rem; }
.books-hero p { color: #94A3B8; font-size: 1.05rem; max-width: 600px; margin: 0 auto; }
.hero-search-wrap { position:relative; max-width:520px; margin:20px auto 0; }
.hero-search-bar { display:flex; align-items:center; gap:10px; background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); border-radius:40px; padding:6px 8px 6px 20px; backdrop-filter:blur(8px); }
.hero-search-bar i { color:rgba(255,255,255,0.6); }
.hero-search-bar input.hero-search-input { border:none; background:none; outline:none; flex:1; font-size:0.95rem; color:#F1F5F9; font-family:var(--font-sans); padding:10px 0; }
.hero-search-bar input::placeholder { color:rgba(255,255,255,0.5); }
.hero-search-bar .search-go { width:40px; height:40px; border-radius:50%; border:none; background:var(--primary); color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:0.85rem; }
.hero-search-results { position:absolute; top:100%; left:0; right:0; background:var(--bg-card); border-radius:var(--radius-lg); box-shadow:var(--shadow-lg); margin-top:8px; max-height:320px; overflow-y:auto; display:none; z-index:100; }
.hero-search-results.show { display:block; }

/* Sidebar */
.filter-sidebar {
  position: sticky;
  top: calc(var(--nav-height) + 24px);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 24px;
  height: fit-content;
}
.filter-section {
  margin-bottom: 24px;
  padding-bottom: 24px;
  border-bottom: 1px solid var(--border-color);
}
.filter-section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
.filter-section h4 {
  font-family: var(--font-sans);
  font-size: 0.88rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 12px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}
.filter-option {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 0;
  font-size: 0.85rem;
  color: var(--text-secondary);
  cursor: pointer;
  transition: color var(--transition-fast);
}
.filter-option:hover { color: var(--primary); }
.filter-option.active {
  color: var(--primary);
  font-weight: 600;
}
.filter-option a {
  color: inherit;
  text-decoration: none;
  display: flex; align-items: center; gap: 8px; width: 100%;
}
.filter-clear {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 6px 14px;
  background: var(--gray-100);
  color: var(--text-secondary);
  border-radius: var(--radius-full);
  font-size: 0.78rem;
  font-weight: 600;
  margin-top: 8px;
  text-decoration: none;
  transition: all var(--transition-fast);
}
.filter-clear:hover { background: var(--danger); color: #fff; }

/* Top bar */
.books-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 12px;
}
.books-topbar .results-count {
  font-size: 0.9rem;
  color: var(--text-secondary);
}
.books-topbar .results-count strong { color: var(--text-primary); }
.sort-select {
  padding: 8px 16px;
  border: 1.5px solid var(--border-color);
  border-radius: var(--radius-md);
  font-family: var(--font-sans);
  font-size: 0.85rem;
  color: var(--text-primary);
  background: var(--bg-card);
  cursor: pointer;
  outline: none;
}
.sort-select:focus { border-color: var(--primary); }

/* Active filters bar */
.active-filters {
  display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px;
}
.active-filter-tag {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 4px 12px;
  background: var(--primary-50);
  color: var(--primary);
  border-radius: var(--radius-full);
  font-size: 0.78rem; font-weight: 600;
}
.active-filter-tag a {
  color: var(--primary);
  text-decoration: none;
  font-size: 0.9rem;
  line-height: 1;
}
.active-filter-tag a:hover { color: var(--danger); }

/* Mobile filter toggle */
.filter-toggle-mobile {
  display: none;
  padding: 10px 20px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  font-family: var(--font-sans);
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--text-primary);
  cursor: pointer;
  margin-bottom: 16px;
}

@media (max-width: 992px) {
  .books-layout { grid-template-columns: 1fr; }
  .filter-sidebar {
    position: static;
    display: none;
  }
  .filter-sidebar.show { display: block; }
  .filter-toggle-mobile { display: inline-flex; align-items: center; gap: 6px; }
}
/* Out of Stock & Blocked Overlay */
.stock-overlay { position:absolute; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.7); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; z-index:5; border-radius:var(--radius-lg) var(--radius-lg) 0 0; }
.stock-overlay-text { display:flex; flex-direction:column; align-items:center; gap:6px; color:#fff; font-weight:700; font-size:0.9rem; text-transform:uppercase; letter-spacing:1px; }
.stock-overlay-text i { font-size:2rem; opacity:0.9; }
.blocked-overlay { background:rgba(220,38,38,0.6); }
.book-disabled { opacity:0.75; pointer-events:auto; }
.book-disabled .book-info { opacity:0.6; }
</style>
</head>
<body>

<!-- Hero -->
<section class="books-hero">
  <div class="container">
    <h1><?= $filterSearch ? 'Results for "' . htmlspecialchars($filterSearch) . '"' : ($filterCategory ? htmlspecialchars($filterCategory) . ' Books' : 'Books Collection'); ?></h1>
    <p><?= $filterSearch ? 'Found ' . $totalBooks . ' books matching your search.' : 'Explore ' . $totalBooks . ' books across all genres. Filter, sort, and discover your next read.'; ?></p>
    <div class="hero-search-wrap">
      <div class="hero-search-bar">
        <i class="fas fa-search"></i>
        <input type="text" class="hero-search-input" placeholder="Search books, authors, categories..." autocomplete="off" value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>">
        <button class="search-go" onclick="let v=document.querySelector('.hero-search-input').value.trim();if(v)window.location.href='books.php?search='+encodeURIComponent(v);"><i class="fas fa-arrow-right"></i></button>
      </div>
      <div class="hero-search-results"></div>
    </div>
  </div>
</section>

<section class="books-page">
  <div class="container">
    <button class="filter-toggle-mobile" onclick="document.getElementById('filterSidebar').classList.toggle('show');">
      <i class="fas fa-filter"></i> Filters
    </button>

    <div class="books-layout">
      <!-- Sidebar Filters -->
      <aside class="filter-sidebar" id="filterSidebar">
        <div class="filter-section">
          <h4>Category</h4>
          <div class="filter-option <?= !$filterCategory ? 'active' : ''; ?>">
            <a href="<?= buildUrl(['category'=>null]); ?>"><i class="fas fa-th-large"></i> All Categories</a>
          </div>
          <?php foreach($allCats as $cat): ?>
          <div class="filter-option <?= $filterCategory === $cat ? 'active' : ''; ?>">
            <a href="<?= buildUrl(['category'=>$cat]); ?>"><i class="fas fa-angle-right"></i> <?= htmlspecialchars($cat); ?></a>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="filter-section">
          <h4>Rating</h4>
          <?php for($r = 5; $r >= 2; $r--): ?>
          <div class="filter-option <?= $filterRating == $r ? 'active' : ''; ?>">
            <a href="<?= buildUrl(['rating'=>$r]); ?>">
              <?php for($s=1;$s<=5;$s++): ?>
                <span style="color:<?= $s<=$r ? 'var(--accent)' : 'var(--gray-300)'; ?>;font-size:0.9rem;">&#9733;</span>
              <?php endfor; ?>
              & Up
            </a>
          </div>
          <?php endfor; ?>
        </div>

        <div class="filter-section">
          <h4>Author / Writer</h4>
          <?php $authorCount = count($allAuthors); $initialShow = 6; ?>
          <?php foreach($allAuthors as $idx => $auth): ?>
          <div class="filter-option <?= $filterAuthor === $auth ? 'active' : ''; ?>" <?= $idx >= $initialShow ? 'style="display:none;" data-author-extra' : ''; ?>>
            <a href="<?= buildUrl(['author'=>$auth]); ?>"><?= htmlspecialchars($auth); ?></a>
          </div>
          <?php endforeach; ?>
          <?php if($authorCount > $initialShow): ?>
          <a href="javascript:void(0)" id="authorToggleMore" onclick="toggleAuthorFilter(true)" style="display:block;padding:8px 0;font-size:0.82rem;font-weight:600;color:var(--primary);cursor:pointer;"><i class="fas fa-chevron-down" style="margin-right:4px;"></i> More (<?= $authorCount - $initialShow; ?>)</a>
          <a href="javascript:void(0)" id="authorToggleLess" onclick="toggleAuthorFilter(false)" style="display:none;padding:8px 0;font-size:0.82rem;font-weight:600;color:var(--primary);cursor:pointer;"><i class="fas fa-chevron-up" style="margin-right:4px;"></i> Less</a>
          <?php endif; ?>
        </div>

        <div class="filter-section">
          <h4>Availability</h4>
          <div class="filter-option <?= $filterReadable ? 'active' : ''; ?>">
            <a href="<?= buildUrl(['readable'=> $filterReadable ? null : 1]); ?>"><i class="fas <?= $filterReadable ? 'fa-check-square' : 'fa-square'; ?>"></i> 📖 Read Available</a>
          </div>
        </div>

        <?php if($filterCategory || $filterAuthor || $filterRating || $filterSort || $filterReadable): ?>
          <a href="books.php" class="filter-clear"><i class="fas fa-times"></i> Clear All Filters</a>
        <?php endif; ?>
      </aside>

      <!-- Main Content -->
      <div>
        <!-- Active Filters -->
        <?php if($filterCategory || $filterAuthor || $filterRating): ?>
        <div class="active-filters">
          <?php if($filterCategory): ?>
            <span class="active-filter-tag"><?= htmlspecialchars($filterCategory); ?> <a href="<?= buildUrl(['category'=>null]); ?>">×</a></span>
          <?php endif; ?>
          <?php if($filterAuthor): ?>
            <span class="active-filter-tag"><?= htmlspecialchars($filterAuthor); ?> <a href="<?= buildUrl(['author'=>null]); ?>">×</a></span>
          <?php endif; ?>
          <?php if($filterRating): ?>
            <span class="active-filter-tag"><?= $filterRating; ?>★+ <a href="<?= buildUrl(['rating'=>null]); ?>">×</a></span>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Top Bar -->
        <div class="books-topbar">
          <div class="results-count">Showing <strong><?= min($offset+1, $totalBooks); ?>–<?= min($offset+$perPage, $totalBooks); ?></strong> of <strong><?= $totalBooks; ?></strong> books</div>
          <select class="sort-select" onchange="window.location.href=this.value;">
            <option value="<?= buildUrl(['sort'=>'newest']); ?>" <?= $filterSort==='newest'?'selected':''; ?>>Newest First</option>
            <option value="<?= buildUrl(['sort'=>'bestseller']); ?>" <?= $filterSort==='bestseller'?'selected':''; ?>>Bestseller</option>
            <option value="<?= buildUrl(['sort'=>'rating']); ?>" <?= $filterSort==='rating'?'selected':''; ?>>Top Rated</option>
            <option value="<?= buildUrl(['sort'=>'price_low']); ?>" <?= $filterSort==='price_low'?'selected':''; ?>>Price: Low to High</option>
            <option value="<?= buildUrl(['sort'=>'price_high']); ?>" <?= $filterSort==='price_high'?'selected':''; ?>>Price: High to Low</option>
            <option value="<?= buildUrl(['sort'=>'title']); ?>" <?= $filterSort==='title'?'selected':''; ?>>Title: A-Z</option>
          </select>
        </div>

        <!-- Books Grid -->
        <div class="books-grid" style="grid-template-columns: repeat(3, 1fr);">
          <?php if($books->num_rows > 0): while($book = $books->fetch_assoc()):
            $rating = !empty($book['rate']) ? $book['rate'] : 0;
            $rounded = round($rating);
            $hasPdf = !empty($book['pdf_file']);
            $accessType = $book['access_type'] ?? null;
            $bookStock = isset($book['stock']) ? intval($book['stock']) : 50;
            $isOutOfStock = ($bookStock <= 0);
            $isWriterBlocked = !empty($book['writer_blocked']);
            $isDisabled = ($isOutOfStock || $isWriterBlocked);
          ?>
          <div class="book-card<?= $isDisabled ? ' book-disabled' : ''; ?>">
            <div class="book-image">
              <?php if(!$isDisabled): ?>
              <a href="book_details.php?id=<?= $book['id']; ?>">
              <?php endif; ?>
                <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
              <?php if(!$isDisabled): ?>
              </a>
              <?php endif; ?>
              <?php if($isOutOfStock): ?>
              <div class="stock-overlay"><div class="stock-overlay-text"><i class="fas fa-ban"></i><span>Out of Stock</span></div></div>
              <?php elseif($isWriterBlocked): ?>
              <div class="stock-overlay blocked-overlay"><div class="stock-overlay-text"><i class="fas fa-lock"></i><span>Not Available</span></div></div>
              <?php endif; ?>


              <?php if(!$isDisabled): ?>
              <button class="wishlist-btn" onclick="event.stopPropagation();toggleWishlist(<?= $book['id']; ?>, this)"><i class="far fa-heart"></i></button>
              <div class="book-overlay">
                <div class="overlay-actions">
                  <button class="btn btn-primary btn-sm" style="flex:1;" onclick="event.stopPropagation();addToCartAjax(<?= $book['id']; ?>)">Add to Cart</button>
                </div>
              </div>
              <?php endif; ?>
            </div>
            <?php if(!$isDisabled): ?>
            <a href="book_details.php?id=<?= $book['id']; ?>" style="text-decoration:none;color:inherit;">
            <?php endif; ?>
            <div class="book-info">
              <div class="book-category"><?= htmlspecialchars($book['category']); ?></div>
              <div class="book-title"><?= htmlspecialchars($book['title']); ?></div>
              <div class="book-author"><?= htmlspecialchars($book['author']); ?></div>
              <div class="star-rating">
                <?php for($i=1;$i<=5;$i++): ?>
                  <span class="star <?= $i<=$rounded?'filled':''; ?>">&#9733;</span>
                <?php endfor; ?>
                <span class="rating-text">(<?= number_format($rating,1); ?>)</span>
              </div>
              <div class="book-meta">
                <span class="book-price">₹<?= number_format($book['price'],0); ?></span>
              </div>
            </div>
            <?php if(!$isDisabled): ?>
            </a>
            <?php endif; ?>
          </div>
          <?php endwhile; else: ?>
            <div style="grid-column:1/-1;text-align:center;padding:64px 0;">
              <i class="fas fa-book-open" style="font-size:3rem;color:var(--text-muted);margin-bottom:16px;display:block;"></i>
              <h3 style="margin-bottom:8px;">No books found</h3>
              <p style="color:var(--text-muted);">Try adjusting your filters or search criteria.</p>
              <a href="books.php" class="btn btn-primary" style="margin-top:16px;">Browse All Books</a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if($totalPages > 1): $isLoggedIn = isset($_SESSION['user_id']); ?>
        <div class="pagination">
          <?php if($page > 1): ?>
            <a href="<?= buildUrl([]) . '&page=' . ($page-1); ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
          <?php endif; ?>
          <?php for($p = max(1, $page-2); $p <= min($totalPages, $page+2); $p++): ?>
            <?php if($p > 2 && !$isLoggedIn): ?>
              <a href="../user/login.php?msg=login_to_browse" class="page-btn" title="Login to view more books" style="opacity:0.6;"><i class="fas fa-lock" style="font-size:0.7rem;"></i> <?= $p; ?></a>
            <?php else: ?>
              <a href="<?= buildUrl([]) . '&page=' . $p; ?>" class="page-btn <?= $p===$page?'active':''; ?>"><?= $p; ?></a>
            <?php endif; ?>
          <?php endfor; ?>
          <?php if($page < $totalPages): ?>
            <?php if($page + 1 > 2 && !$isLoggedIn): ?>
              <a href="../user/login.php?msg=login_to_browse" class="page-btn" title="Login to view more"><i class="fas fa-chevron-right"></i></a>
            <?php else: ?>
              <a href="<?= buildUrl([]) . '&page=' . ($page+1); ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- <a href="#" id="back-to-top"><i class="fas fa-arrow-up"></i></a> -->
<!-- ========== READIFY FOOTER ========== -->
<?php include("../includes/footer.php"); ?>

<script>
const scrollBtn = document.getElementById("back-to-top");
if(scrollBtn) {
  window.addEventListener('scroll', () => { scrollBtn.classList.toggle('show', window.scrollY > 300); });
  scrollBtn.addEventListener("click", function(e) { e.preventDefault(); window.scrollTo({top:0,behavior:'smooth'}); });
}
// Author filter toggle
function toggleAuthorFilter(showAll) {
  document.querySelectorAll('[data-author-extra]').forEach(el => el.style.display = showAll ? 'block' : 'none');
  const moreBtn = document.getElementById('authorToggleMore');
  const lessBtn = document.getElementById('authorToggleLess');
  if(moreBtn) moreBtn.style.display = showAll ? 'none' : 'block';
  if(lessBtn) lessBtn.style.display = showAll ? 'block' : 'none';
}
</script>
</body>
</html>
