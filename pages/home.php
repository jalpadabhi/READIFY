<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Featured book IDs
$featuredIds = [5, 3, 10, 12, 16, 20, 28, 21, 22, 31, 39, 33];
$idList = implode(',', $featuredIds);

// Categories
$categories_data = [
  ['name'=>'Fiction','icon'=>'fa-book','count'=>0],
  ['name'=>'Novel','icon'=>'fa-feather-pointed','count'=>0],
  ['name'=>'Horror','icon'=>'fa-ghost','count'=>0],
  ['name'=>'Mystery','icon'=>'fa-magnifying-glass','count'=>0],
];
foreach($categories_data as &$cd){
  $r = mysqli_query($conn,"SELECT COUNT(*) as c FROM books WHERE category='".$cd['name']."'");
  $cd['count'] = $r ? mysqli_fetch_assoc($r)['c'] : 0;
}
unset($cd);

// Fetch writers
$writers = [];
$wr = mysqli_query($conn,"SELECT * FROM writers LIMIT 6");
if($wr){ while($w = mysqli_fetch_assoc($wr)) $writers[] = $w; }

// Fetch feedback/reviews
$reviews = [];
$rv = mysqli_query($conn,"SELECT f.*, u.full_name FROM feedback f JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC LIMIT 6");
if($rv){ while($r = mysqli_fetch_assoc($rv)) $reviews[] = $r; }

// Helper function to display book scroll section
function displayModernBookSection($conn, $title, $subtitle, $query, $badgeType = '') {
  $result = mysqli_query($conn, $query);
  if(!$result || mysqli_num_rows($result) == 0) return;
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title"><?= $title; ?></h2>
        <p class="section-subtitle"><?= $subtitle; ?></p>
      </div>
      <a href="books.php" class="view-more">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="book-scroll">
      <?php while($book = mysqli_fetch_assoc($result)):
        $rating = !empty($book['rate']) ? $book['rate'] : 0;
        $rounded = round($rating);
        $hasPdf = !empty($book['pdf_file']);
        $accessType = $book['access_type'] ?? null;
      ?>
      <div class="book-card" style="min-width:220px;max-width:220px;">
        <div class="book-image">
          <a href="book_details.php?id=<?= $book['id']; ?>">
            <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
          </a>

          <button class="wishlist-btn" title="Add to Wishlist" onclick="event.stopPropagation();toggleWishlist(<?= $book['id']; ?>, this)"><i class="far fa-heart"></i></button>
          <div class="book-overlay">
            <div class="overlay-actions">
              <button class="btn btn-primary btn-sm" style="flex:1;" onclick="event.stopPropagation();addToCartAjax(<?= $book['id']; ?>)">Add to Cart</button>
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
      <?php endwhile; ?>
    </div>
  </div>
</section>
<?php
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Readify — Your Book Marketplace</title>
  <meta name="description" content="Discover thousands of books from bestselling authors. Shop fiction, mystery, horror, novels, and more at Readify.">
  <style>
    /* ===== HERO SLIDER ===== */
    .hero-slider { position:relative; overflow:hidden; min-height:520px; }
    .hero-slide { position:absolute; top:0; left:0; right:0; bottom:0; display:flex; align-items:center; opacity:0; transition:opacity 0.8s ease, transform 0.8s ease; transform:scale(1.02); pointer-events:none; }
    .hero-slide.active { opacity:1; transform:scale(1); pointer-events:auto; z-index:2; }
    .hero-slide .slide-bg { position:absolute; top:0; left:0; right:0; bottom:0; z-index:0; }
    .hero-slide:nth-child(1) .slide-bg { background:linear-gradient(135deg,#0F172A 0%,#1E293B 50%,#1E3A5F 100%); }
    .hero-slide:nth-child(2) .slide-bg { background:linear-gradient(135deg,#1E1B4B 0%,#312E81 50%,#4C1D95 100%); }
    .hero-slide:nth-child(3) .slide-bg { background:linear-gradient(135deg,#064E3B 0%,#065F46 50%,#047857 100%); }
    .hero-slide:nth-child(4) .slide-bg { background:linear-gradient(135deg,#7C2D12 0%,#9A3412 50%,#C2410C 100%); }
    .hero-slide:nth-child(5) .slide-bg { background:linear-gradient(135deg,#1E3A5F 0%,#1E40AF 50%,#2563EB 100%); }
    .hero-slide .slide-bg::after { content:''; position:absolute; top:0; left:0; right:0; bottom:0; background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    .slide-content { position:relative; z-index:1; max-width:600px; padding:0 24px; }
    .slide-badge { display:inline-flex; align-items:center; gap:6px; padding:6px 16px; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.15); border-radius:var(--radius-full); color:rgba(255,255,255,0.9); font-size:0.78rem; font-weight:600; margin-bottom:16px; backdrop-filter:blur(4px); }
    .slide-content h1 { font-family:var(--font-serif); font-size:3rem; font-weight:800; color:#F1F5F9; line-height:1.15; margin-bottom:16px; }
    .slide-content h1 span { background:linear-gradient(135deg,#60A5FA,#A78BFA); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
    .slide-content p { font-size:1.05rem; color:#94A3B8; line-height:1.7; margin-bottom:28px; }
    .slide-actions { display:flex; gap:12px; flex-wrap:wrap; }
    .slide-actions .btn-hero { padding:12px 28px; border-radius:var(--radius-full); font-weight:600; font-size:0.92rem; text-decoration:none; display:inline-flex; align-items:center; gap:8px; transition:all 0.3s; color: black; }
    .slide-actions .btn-hero-primary { background:#fff; color:#0F172A; }
    .slide-actions .btn-hero-primary:hover { transform:translateY(-2px) scale(1.05); color: black !important;}
    .slide-actions .btn-hero-outline { border:2px solid rgba(255,255,255,0.3); color:#F1F5F9; background:transparent; }
    .slide-actions .btn-hero-outline:hover { background:rgba(255,255,255,0.1); }

    .hero-arrows { position:absolute; top:50%; width:100%; display:flex; justify-content:space-between; padding:0 16px; transform:translateY(-50%); z-index:5; pointer-events:none; }
    .hero-arrow { width:44px; height:44px; border-radius:50%; background:rgba(255,255,255,0.1); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.1); color:#fff; font-size:1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.2s; pointer-events:auto; }
    .hero-arrow:hover { background:rgba(255,255,255,0.2); transform:scale(1.05); }
    .hero-dots { position:absolute; bottom:24px; left:50%; transform:translateX(-50%); display:flex; gap:8px; z-index:5; }
    .hero-dot { width:10px; height:10px; border-radius:50%; background:rgba(255,255,255,0.3); cursor:pointer; transition:all 0.3s; border:none; }
    .hero-dot.active { background:#fff; width:28px; border-radius:5px; }

    .hero-stats-bar { position:absolute; bottom:64px; right:48px; display:flex; gap:32px; z-index:5; }
    .hero-stat-item h3 { font-size:1.6rem; font-weight:800; color:#F1F5F9; margin-bottom:2px; }
    .hero-stat-item p { font-size:0.75rem; color:rgba(255,255,255,0.5); margin:0; }

    @media (max-width:992px) { .hero-slider { min-height:440px; } .slide-content h1 { font-size:2.2rem; } .hero-stats-bar { display:none; } }
    @media (max-width:576px) { .hero-slider { min-height:380px; } .slide-content h1 { font-size:1.8rem; } .hero-arrow { width:36px; height:36px; } }
  </style>
</head>
<body>

<!-- ===== HERO SLIDER (5 slides) ===== -->
<section class="hero-slider" id="heroSlider">
  <div class="hero-slide active">
    <div class="slide-bg"></div>
    <div class="container"><div class="slide-content">
      <div class="slide-badge"><i class="fas fa-fire"></i> #1 Book Marketplace</div>
      <h1>Discover Your Next <span>Favorite Book</span></h1>
      <p>Explore thousands of titles from bestselling authors across Fiction, Mystery, Horror, Novel, and more.</p>
      <div class="slide-actions">
        <a href="books.php" class="btn-hero btn-hero-primary"><i class="fas fa-book"></i> Browse Books</a>
        <a href="../writer/register.php" class="btn-hero btn-hero-outline"><i class="fas fa-pen-nib"></i> Start Writing</a>
      </div>
    </div></div>
  </div>

  <div class="hero-slide">
    <div class="slide-bg"></div>
    <div class="container"><div class="slide-content">
      <div class="slide-badge"><i class="fas fa-star"></i> Top Rated Collection</div>
      <h1>Bestselling Books <span>of the Year</span></h1>
      <p>Handpicked by our community. The most-loved books with highest ratings and thousands of reviews.</p>
      <div class="slide-actions">
        <a href="books.php?sort=bestseller" class="btn-hero btn-hero-primary"><i class="fas fa-crown"></i> View Bestsellers</a>
        <a href="books.php?sort=rating" class="btn-hero btn-hero-outline">Top Rated</a>
      </div>
    </div></div>
  </div>

  <div class="hero-slide">
    <div class="slide-bg"></div>
    <div class="container"><div class="slide-content">
      <div class="slide-badge"><i class="fas fa-pen-nib"></i> For Writers</div>
      <h1>Publish Your Story, <span>Earn Royalties</span></h1>
      <p>Join 200+ authors on Readify. Upload your books, reach thousands of readers, and earn up to 70% on every sale.</p>
      <div class="slide-actions">
        <a href="../writer/register.php" class="btn-hero btn-hero-primary"><i class="fas fa-rocket"></i> Become a Writer</a>
        <a href="about_us.php" class="btn-hero btn-hero-outline">Learn More</a>
      </div>
    </div></div>
  </div>

  <div class="hero-slide">
    <div class="slide-bg"></div>
    <div class="container"><div class="slide-content">
      <div class="slide-badge"><i class="fas fa-sparkles"></i> New Arrivals</div>
      <h1>Fresh Off the Press — <span>New Releases</span></h1>
      <p>Be the first to read the latest additions to our library. Updated daily with brand new titles.</p>
      <div class="slide-actions">
        <a href="books.php?sort=newest" class="btn-hero btn-hero-primary"><i class="fas fa-bolt"></i> New Arrivals</a>
        <a href="books.php" class="btn-hero btn-hero-outline">All Books</a>
      </div>
    </div></div>
  </div>

  <div class="hero-slide">
    <div class="slide-bg"></div>
    <div class="container"><div class="slide-content">
      <div class="slide-badge"><i class="fas fa-book-reader"></i> Read Anywhere</div>
      <h1>Read Books Online — <span>Instant Access</span></h1>
      <p>Buy once, read forever. Our built-in PDF reader lets you enjoy your books right in the browser.</p>
      <div class="slide-actions">
        <a href="books.php" class="btn-hero btn-hero-primary"><i class="fas fa-tablet-alt"></i> Start Reading</a>
        <a href="../user/signup.php" class="btn-hero btn-hero-outline">Create Account</a>
      </div>
    </div></div>
  </div>

  <div class="hero-arrows">
    <button class="hero-arrow" onclick="slideHero(-1)"><i class="fas fa-chevron-left"></i></button>
    <button class="hero-arrow" onclick="slideHero(1)"><i class="fas fa-chevron-right"></i></button>
  </div>
  <div class="hero-dots" id="heroDots">
    <button class="hero-dot active" onclick="goToSlide(0)"></button>
    <button class="hero-dot" onclick="goToSlide(1)"></button>
    <button class="hero-dot" onclick="goToSlide(2)"></button>
    <button class="hero-dot" onclick="goToSlide(3)"></button>
    <button class="hero-dot" onclick="goToSlide(4)"></button>
  </div>
  <div class="hero-stats-bar">
    <div class="hero-stat-item"><h3>10K+</h3><p>Books</p></div>
    <div class="hero-stat-item"><h3>5K+</h3><p>Readers</p></div>
    <div class="hero-stat-item"><h3>200+</h3><p>Authors</p></div>
  </div>
</section>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.hero-slide');
const dots = document.querySelectorAll('.hero-dot');
function goToSlide(n) {
  slides[currentSlide].classList.remove('active');
  dots[currentSlide].classList.remove('active');
  currentSlide = (n + slides.length) % slides.length;
  slides[currentSlide].classList.add('active');
  dots[currentSlide].classList.add('active');
}
function slideHero(dir) { goToSlide(currentSlide + dir); }
let heroInterval = setInterval(() => slideHero(1), 4000);
document.getElementById('heroSlider').addEventListener('mouseenter', () => clearInterval(heroInterval));
document.getElementById('heroSlider').addEventListener('mouseleave', () => { heroInterval = setInterval(() => slideHero(1), 4000); });
</script>

<style>
    /* ===== SEARCH BANNER ===== */

    .search-banner {
      background: var(--bg-secondary);
      padding: 32px 0;
      border-bottom: 1px solid var(--border-color);
      margin-top: -1px;
    }
    .search-large {
      display: flex;
      max-width: 700px;
      margin: 0 auto;
      background: var(--bg-card);
      border: 2px solid var(--border-color);
      border-radius: var(--radius-full);
      overflow: hidden;
      transition: border-color var(--transition-fast);
    }
    .search-large:focus-within {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(37,99,235,0.08);
    }
    .search-large input {
      flex: 1;
      border: none;
      padding: 16px 24px;
      font-size: 1rem;
      font-family: var(--font-sans);
      color: var(--text-primary);
      background: transparent;
      outline: none;
    }
    .search-large input::placeholder { color: var(--text-muted); }
    .search-large button {
      padding: 16px 32px;
      background: var(--primary);
      color: #fff;
      border: none;
      font-size: 0.95rem;
      font-weight: 600;
      cursor: pointer;
      transition: background var(--transition-fast);
      font-family: var(--font-sans);
    }
    .search-large button:hover { background: var(--primary-dark); }
    .search-tags {
      display: flex;
      justify-content: center;
      gap: 8px;
      margin-top: 12px;
      flex-wrap: wrap;
    }
    .search-tags a {
      padding: 4px 14px;
      border-radius: var(--radius-full);
      background: var(--gray-100);
      color: var(--text-secondary);
      font-size: 0.8rem;
      font-weight: 500;
      transition: all var(--transition-fast);
      text-decoration: none;
    }
    .search-tags a:hover { background: var(--primary-50); color: var(--primary); }

    /* ===== CATEGORIES ===== */
    .categories-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
    }
    @media (max-width: 768px) { .categories-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .categories-grid { grid-template-columns: 1fr; } }

    /* ===== WRITERS / AUTHORS SPOTLIGHT ===== */
    .authors-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 24px;
    }

    /* ===== REVIEWS SCROLL ===== */
    .reviews-scroll {
      display: flex;
      gap: 24px;
      overflow-x: auto;
      scroll-behavior: smooth;
      padding-bottom: 12px;
    }
    .reviews-scroll::-webkit-scrollbar { height: 4px; }
    .reviews-scroll::-webkit-scrollbar-thumb { background: var(--gray-300); border-radius: 2px; }
    .reviews-scroll .review-card { min-width: 320px; max-width: 320px; flex-shrink: 0; }

    /* ===== AI SECTION ===== */
    .ai-section {
      background: linear-gradient(135deg, #EFF6FF 0%, #F3E8FF 100%);
      border-radius: var(--radius-xl);
      padding: 48px;
      display: flex;
      align-items: center;
      gap: 40px;
    }
    [data-theme="dark"] .ai-section {
      background: linear-gradient(135deg, rgba(37,99,235,0.1) 0%, rgba(124,58,237,0.1) 100%);
    }
    .ai-section .ai-text { flex: 1; }
    .ai-section .ai-text h2 { margin-bottom: 8px; }
    .ai-section .ai-text p { color: var(--text-secondary); margin-bottom: 20px; }
    .ai-books {
      display: flex;
      gap: 16px;
      flex-shrink: 0;
    }
    .ai-books .book-card { min-width: 180px; max-width: 180px; }
    @media (max-width: 768px) {
      .ai-section { flex-direction: column; padding: 32px 24px; }
      .ai-books { overflow-x: auto; width: 100%; }
    }

    /* ===== CTA Writer ===== */
    .writer-banner {
      background: linear-gradient(135deg, var(--gray-900) 0%, #1E3A5F 100%);
      border-radius: var(--radius-xl);
      padding: 56px 48px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 32px;
      color: #fff;
    }
    .writer-banner h2 { color: #fff; font-size: 2rem; margin-bottom: 12px; }
    .writer-banner p { color: #94A3B8; font-size: 1.05rem; max-width: 500px; }
    @media (max-width: 768px) {
      .writer-banner { flex-direction: column; text-align: center; padding: 40px 24px; }
    }

    /* FEATURED GRID */
    .featured-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 24px;
    }
    @media (max-width: 1200px) { .featured-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 768px) { .featured-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 480px) { .featured-grid { grid-template-columns: 1fr; } }
  </style>

<!-- ===== SEARCH BANNER (AJAX Live Search) ===== -->
<style>
  .home-search-results { position:absolute; top:100%; left:0; right:0; background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); box-shadow:var(--shadow-xl); margin-top:6px; max-height:380px; overflow-y:auto; display:none; z-index:200; }
  .home-search-results.show { display:block; animation: slideDown 0.2s ease; }
  .home-search-results a.search-result-item { display:flex; align-items:center; gap:12px; padding:12px 18px; text-decoration:none; color:var(--text-primary); border-bottom:1px solid var(--border-color); transition:all 0.2s ease; }
  .home-search-results a.search-result-item:last-child { border-bottom:none; }
  .home-search-results a.search-result-item:hover,
  .home-search-results a.search-result-item:focus,
  .home-search-results a.search-result-item.active { background:var(--primary-50); transform:translateX(4px); outline:none; }
  .home-search-results a.search-result-item:hover .sr-title,
  .home-search-results a.search-result-item.active .sr-title { color:var(--primary); }
  .home-search-results .sr-img { width:40px; height:54px; object-fit:cover; border-radius:6px; flex-shrink:0; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
  .home-search-results .sr-title { font-weight:700; font-size:0.9rem; line-height:1.3; }
  .home-search-results .sr-meta { font-size:0.78rem; color:var(--text-muted); margin-top:2px; }
  .home-search-results .sr-empty { padding:24px; text-align:center; color:var(--text-muted); font-size:0.9rem; }
  @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
</style>
<section class="search-banner">
  <div class="container">
    <div style="position:relative;max-width:700px;margin:0 auto;">
      <div class="search-large" id="homeSearchWrap">
        <input type="text" id="homeSearchInput" placeholder="Search by title, author, category..." autocomplete="off">
        <button type="button" id="homeSearchBtn"><i class="fas fa-search"></i> Search</button>
      </div>
      <div class="home-search-results" id="homeSearchResults"></div>
    </div>
    <div class="search-tags">
      <a href="books.php?category=Fiction">Fiction</a>
      <a href="books.php?category=Novel">Novel</a>
      <a href="books.php?category=Horror">Horror</a>
      <a href="books.php?category=Mystery">Mystery</a>
      <a href="books.php?sort=bestseller">Bestsellers</a>
      <a href="books.php?sort=newest">New Arrivals</a>
    </div>
  </div>
</section>

<script>
(function() {
  const input = document.getElementById('homeSearchInput');
  const results = document.getElementById('homeSearchResults');
  const searchBtn = document.getElementById('homeSearchBtn');
  let timeout, activeIdx = -1;

  input.addEventListener('input', function() {
    clearTimeout(timeout);
    const q = this.value.trim();
    if (q.length < 1) { results.classList.remove('show'); results.innerHTML = ''; return; }
    timeout = setTimeout(() => {
      fetch('../includes/header.php?q=' + encodeURIComponent(q))
        .then(r => r.text()).then(html => {
          // Wrap in proper result items with hover styling
          results.innerHTML = html;
          results.classList.add('show');
          activeIdx = -1;
          // Add class to all search items for hover effect
          results.querySelectorAll('a.search-item').forEach(a => {
            a.classList.add('search-result-item');
          });
        });
    }, 250);
  });

  input.addEventListener('keydown', function(e) {
    const items = results.querySelectorAll('a');
    if (!items.length) {
      if (e.key === 'Enter' && this.value.trim()) { window.location.href = 'books.php?search=' + encodeURIComponent(this.value.trim()); }
      return;
    }
    if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = (activeIdx + 1) % items.length; highlightItem(items); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = (activeIdx - 1 + items.length) % items.length; highlightItem(items); }
    else if (e.key === 'Enter') { e.preventDefault(); if (activeIdx > -1 && items[activeIdx]) window.location.href = items[activeIdx].href; else if (this.value.trim()) window.location.href = 'books.php?search=' + encodeURIComponent(this.value.trim()); }
    else if (e.key === 'Escape') { results.classList.remove('show'); }
  });

  function highlightItem(items) {
    items.forEach((item, i) => { item.classList.toggle('active', i === activeIdx); });
    if (items[activeIdx]) items[activeIdx].scrollIntoView({ block: 'nearest' });
  }

  searchBtn.addEventListener('click', function() {
    const q = input.value.trim();
    if (q) window.location.href = 'books.php?search=' + encodeURIComponent(q);
  });

  document.addEventListener('click', e => { if (!e.target.closest('#homeSearchWrap') && !e.target.closest('#homeSearchResults')) results.classList.remove('show'); });
})();
</script>

<!-- ===== CATEGORIES ===== -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Browse Categories</h2>
        <p class="section-subtitle">Find your perfect read by genre</p>
      </div>
      <a href="categories.php" class="view-more">All Categories <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="categories-grid">
      <?php foreach($categories_data as $cat): ?>
      <a href="books.php?category=<?= urlencode($cat['name']); ?>" style="text-decoration:none;">
        <div class="category-card">
          <div class="cat-icon"><i class="fas <?= $cat['icon']; ?>"></i></div>
          <h4><?= htmlspecialchars($cat['name']); ?></h4>
          <p><?= $cat['count']; ?> Books</p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===== FEATURED BOOKS ===== -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Featured Books</h2>
        <p class="section-subtitle">Hand-picked by our editorial team</p>
      </div>
      <a href="books.php" class="view-more">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="featured-grid">
      <?php
      $featured = mysqli_query($conn, "SELECT * FROM books WHERE id IN ($idList) AND (status='approved' OR status IS NULL) LIMIT 8");
      while($book = mysqli_fetch_assoc($featured)):
        $rating = !empty($book['rate']) ? $book['rate'] : 0;
        $rounded = round($rating);
        $hasPdf = !empty($book['pdf_file']);
        $accessType = $book['access_type'] ?? null;
      ?>
      <div class="book-card">
        <div class="book-image">
          <a href="book_details.php?id=<?= $book['id']; ?>">
            <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
          </a>

          <button class="wishlist-btn" onclick="event.stopPropagation();toggleWishlist(<?= $book['id']; ?>, this)"><i class="far fa-heart"></i></button>
          <div class="book-overlay">
            <div class="overlay-actions">
              <button class="btn btn-primary btn-sm" style="flex:1;" onclick="event.stopPropagation();addToCartAjax(<?= $book['id']; ?>)">Add to Cart</button>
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
      <?php endwhile; ?>
    </div>
  </div>
</section>

<!-- ===== BESTSELLERS (Scroll) ===== -->
<?php
displayModernBookSection($conn,
  "🏆 Bestsellers",
  "Most purchased books by our readers",
  "SELECT * FROM books WHERE (status='approved' OR status IS NULL) ORDER BY purchase_count DESC LIMIT 10",
  "bestseller"
);
?>

<!-- ===== NEW ARRIVALS (Scroll) ===== -->
<?php
displayModernBookSection($conn,
  "✨ New Arrivals",
  "Recently added to our collection",
  "SELECT * FROM books WHERE (status='approved' OR status IS NULL) ORDER BY id DESC LIMIT 10",
  "new"
);
?>

<!-- ===== TOP RATED (Scroll) ===== -->
<?php
displayModernBookSection($conn,
  "⭐ Top Rated",
  "Highest rated by our community",
  "SELECT * FROM books WHERE (status='approved' OR status IS NULL) ORDER BY rate DESC LIMIT 10"
);
?>

<!-- ===== RECOMMENDED FOR YOU (Search-Based, Logged-in Only) ===== -->
<?php if(isset($_SESSION['user_id'])):
  // Fetch user's recent search terms (last 10 unique)
  $recBooks = [];
  $searchTerms = [];
  $stRes = $conn->prepare("SELECT DISTINCT search_term FROM search_history WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
  $stRes->bind_param("i", $_SESSION['user_id']);
  $stRes->execute();
  $stResult = $stRes->get_result();
  while($st = $stResult->fetch_assoc()) $searchTerms[] = $st['search_term'];
  $stRes->close();

  if(!empty($searchTerms)) {
    // Build LIKE conditions from search terms
    $likeConds = [];
    $likeParams = [];
    $likeTypes = '';
    foreach($searchTerms as $term) {
      $like = "%$term%";
      $likeConds[] = "(b.title LIKE ? OR b.author LIKE ? OR b.category LIKE ?)";
      $likeParams[] = $like; $likeParams[] = $like; $likeParams[] = $like;
      $likeTypes .= 'sss';
    }
    $recSQL = "SELECT DISTINCT b.* FROM books b WHERE (b.status='approved' OR b.status IS NULL) AND (" . implode(' OR ', $likeConds) . ") ORDER BY b.rate DESC, b.purchase_count DESC LIMIT 10";
    $recStmt = $conn->prepare($recSQL);
    if(!empty($likeParams)) $recStmt->bind_param($likeTypes, ...$likeParams);
    $recStmt->execute();
    $recResult = $recStmt->get_result();
    while($rb = $recResult->fetch_assoc()) $recBooks[] = $rb;
    $recStmt->close();
  }

  if(!empty($recBooks)):
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title"><i class="fas fa-wand-magic-sparkles" style="color:var(--primary);margin-right:8px;"></i>Recommended For You</h2>
        <p class="section-subtitle">Based on your recent searches</p>
      </div>
      <a href="books.php" class="view-more">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="book-scroll">
      <?php foreach($recBooks as $book):
        $rating = !empty($book['rate']) ? $book['rate'] : 0;
        $rounded = round($rating);
      ?>
      <div class="book-card" style="min-width:220px;max-width:220px;">
        <div class="book-image">
          <a href="book_details.php?id=<?= $book['id']; ?>">
            <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
          </a>
          <button class="wishlist-btn" title="Add to Wishlist" onclick="event.stopPropagation();toggleWishlist(<?= $book['id']; ?>, this)"><i class="far fa-heart"></i></button>
          <div class="book-overlay">
            <div class="overlay-actions">
              <button class="btn btn-primary btn-sm" style="flex:1;" onclick="event.stopPropagation();addToCartAjax(<?= $book['id']; ?>)">Add to Cart</button>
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
  </div>
</section>
<?php endif; endif; ?>

<!-- ===== AUTHORS / WRITERS SPOTLIGHT ===== -->
<section class="section section-alt">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Writers Spotlight</h2>
        <p class="section-subtitle">Meet the talented authors behind your favorite books</p>
      </div>
    </div>
    <div class="authors-grid">
      <?php
      // Show approved writers from writer_applications who have at least 1 approved book
      $approvedWriters = mysqli_query($conn, "SELECT wa.*, COUNT(b.id) as book_count FROM writer_applications wa INNER JOIN books b ON b.writer_id = wa.id AND b.status = 'approved' WHERE wa.status = 'approved' GROUP BY wa.id HAVING book_count > 0 ORDER BY book_count DESC LIMIT 6");
      $hasApprovedWriters = $approvedWriters && mysqli_num_rows($approvedWriters) > 0;

      if($hasApprovedWriters):
        while($aw = mysqli_fetch_assoc($approvedWriters)):
      ?>
      <div class="author-card">
        <?php if(!empty($aw['profile_image'])): ?>
          <img src="../uploads/profiles/<?= htmlspecialchars($aw['profile_image']); ?>" class="author-avatar" alt="<?= htmlspecialchars($aw['full_name']); ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin:0 auto 16px;display:block;">
        <?php else: ?>
          <div class="author-avatar" style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#7C3AED,#4F46E5);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:#fff;font-size:1.5rem;font-weight:700;">
            <?= strtoupper(substr($aw['full_name'],0,1)); ?>
          </div>
        <?php endif; ?>
        <h4><?= htmlspecialchars($aw['full_name']); ?></h4>
        <p class="author-role">Published Writer • <?= $aw['book_count']; ?> Book<?= $aw['book_count'] > 1 ? 's' : ''; ?></p>
        <div class="star-rating" style="justify-content:center;margin-bottom:8px;">
          <?php for($i=1;$i<=5;$i++): ?>
            <span class="star filled">&#9733;</span>
          <?php endfor; ?>
        </div>
        <?php if(!empty($aw['bio'])): ?>
          <p style="font-size:0.82rem;color:var(--text-muted);font-style:italic;margin-top:8px;">"<?= htmlspecialchars(substr($aw['bio'],0,80)); ?><?= strlen($aw['bio'])>80?'...':''; ?>"</p>
        <?php endif; ?>
      </div>
      <?php endwhile; endif; ?>

      <?php
      // Also show writers from the writers table (static data)
      if(!empty($writers)): foreach($writers as $w): ?>
      <div class="author-card">
        <?php if(!empty($w['image_path'])): ?>
          <img src="../images/<?= htmlspecialchars($w['image_path']); ?>" class="author-avatar" alt="<?= htmlspecialchars($w['name']); ?>">
        <?php else: ?>
          <div class="author-avatar" style="width:80px;height:80px;border-radius:50%;background:var(--primary-100);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:var(--primary);font-size:1.5rem;font-weight:700;">
            <?= strtoupper(substr($w['name'],0,1)); ?>
          </div>
        <?php endif; ?>
        <h4><?= htmlspecialchars($w['name']); ?></h4>
        <p class="author-role"><?= htmlspecialchars($w['role'] ?? 'Author'); ?></p>
        <div class="star-rating" style="justify-content:center;margin-bottom:8px;">
          <?php for($i=1;$i<=5;$i++): ?>
            <span class="star <?= $i<= ($w['stars']??5) ?'filled':''; ?>">&#9733;</span>
          <?php endfor; ?>
        </div>
        <?php if(!empty($w['quote'])): ?>
          <p style="font-size:0.82rem;color:var(--text-muted);font-style:italic;margin-top:8px;">"<?= htmlspecialchars(substr($w['quote'],0,80)); ?>..."</p>
        <?php endif; ?>
        <div style="display:flex;gap:8px;justify-content:center;margin-top:12px;">
          <?php if(!empty($w['twitter_link'])): ?>
            <a href="<?= htmlspecialchars($w['twitter_link']); ?>" style="color:var(--text-muted);font-size:0.9rem;"><i class="fab fa-twitter"></i></a>
          <?php endif; ?>
          <?php if(!empty($w['instagram_link'])): ?>
            <a href="<?= htmlspecialchars($w['instagram_link']); ?>" style="color:var(--text-muted);font-size:0.9rem;"><i class="fab fa-instagram"></i></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; endif; ?>

      <?php if(!$hasApprovedWriters && empty($writers)):
        // Fallback: show authors from books
        $authorList = mysqli_query($conn, "SELECT DISTINCT author FROM books WHERE status='approved' LIMIT 6");
        while($a = mysqli_fetch_assoc($authorList)):
      ?>
      <div class="author-card">
        <div class="author-avatar" style="width:80px;height:80px;border-radius:50%;background:var(--primary-100);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:var(--primary);font-size:1.5rem;font-weight:700;">
          <?= strtoupper(substr($a['author'],0,1)); ?>
        </div>
        <h4><?= htmlspecialchars($a['author']); ?></h4>
        <p class="author-role">Published Author</p>
      </div>
      <?php endwhile; endif; ?>
    </div>
  </div>
</section>

<!-- ===== CUSTOMER REVIEWS ===== -->
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">What Readers Say</h2>
        <p class="section-subtitle">Real feedback from our community</p>
      </div>
      <a href="feedback.php" class="view-more">Leave a Review <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="reviews-scroll">
      <?php if(!empty($reviews)): foreach($reviews as $rv): ?>
      <div class="review-card">
        <div class="review-header">
          <div class="reviewer-avatar"><?= strtoupper(substr($rv['full_name'],0,1)); ?></div>
          <div>
            <div class="reviewer-name"><?= htmlspecialchars($rv['full_name']); ?></div>
            <div class="review-date"><?= date('M d, Y', strtotime($rv['created_at'])); ?></div>
          </div>
        </div>
        <div class="star-rating" style="margin-bottom:10px;">
          <?php for($i=1;$i<=5;$i++): ?>
            <span class="star <?= $i<=($rv['rating']??5)?'filled':''; ?>">&#9733;</span>
          <?php endfor; ?>
        </div>
        <p class="review-text"><?= htmlspecialchars(substr($rv['message'],0,180)); ?><?= strlen($rv['message'])>180?'...':''; ?></p>
      </div>
      <?php endforeach; else: ?>
        <!-- Placeholder reviews -->
        <?php
        $placeholderReviews = [
          ['name'=>'Sarah M.','text'=>'Amazing collection of books! The website is easy to navigate and I found exactly what I was looking for. Highly recommend!','rating'=>5],
          ['name'=>'James T.','text'=>'Great prices and fast delivery. The book quality was excellent. Will definitely be ordering more.','rating'=>4],
          ['name'=>'Emily K.','text'=>'Love the selection of mystery novels. The reviews from other readers helped me make great choices.','rating'=>5],
        ];
        foreach($placeholderReviews as $pr):
        ?>
        <div class="review-card">
          <div class="review-header">
            <div class="reviewer-avatar"><?= substr($pr['name'],0,1); ?></div>
            <div>
              <div class="reviewer-name"><?= $pr['name']; ?></div>
              <div class="review-date">Verified Reader</div>
            </div>
          </div>
          <div class="star-rating" style="margin-bottom:10px;">
            <?php for($i=1;$i<=5;$i++): ?>
              <span class="star <?= $i<=$pr['rating']?'filled':''; ?>">&#9733;</span>
            <?php endfor; ?>
          </div>
          <p class="review-text"><?= $pr['text']; ?></p>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ===== BECOME A WRITER CTA ===== -->
<section class="section">
  <div class="container">
    <div class="writer-banner">
      <div>
        <h2>Share Your Stories With the World</h2>
        <p>Join thousands of authors publishing on Readify. Upload your books, track sales, earn royalties, and build your audience.</p>
      </div>
      <a href="../writer/login.php" class="btn btn-primary btn-lg">Become a Writer <i class="fas fa-pen-nib"></i></a>
    </div>
  </div>
</section>

<!-- ===== SUBSCRIBE SECTION ===== -->
<?php
$isSubscribed = false;
if (isset($_SESSION['user_id'])) {
    $subChk = $conn->prepare("SELECT id FROM subscribers WHERE user_id = ?");
    $subChk->bind_param("i", $_SESSION['user_id']);
    $subChk->execute();
    $isSubscribed = $subChk->get_result()->num_rows > 0;
    $subChk->close();
}
?>
<section class="newsletter-section" id="subscribeSection">
  <div class="container">
    <h2><i class="fas fa-bell" style="margin-right:8px;"></i>Stay in the Loop</h2>
    <p>Subscribe to get notified when new books are added, new writers join, and more exciting updates!</p>
    <?php if (isset($_SESSION['user_id'])): ?>
      <?php if ($isSubscribed): ?>
        <div style="display:flex;align-items:center;gap:12px;justify-content:center;flex-wrap:wrap;">
          <span style="display:inline-flex;align-items:center;gap:8px;padding:12px 28px;background:rgba(16,185,129,0.15);color:#059669;border-radius:var(--radius-full);font-weight:700;font-size:0.95rem;"><i class="fas fa-check-circle"></i> You're Subscribed!</span>
          <button onclick="handleUnsubscribe()" class="btn" style="background:transparent;border:2px solid rgba(255,255,255,0.3);color:inherit;font-size:0.82rem;padding:10px 20px;">Unsubscribe</button>
        </div>
      <?php else: ?>
        <button onclick="handleSubscribe()" class="btn" id="subscribeBtn" style="padding:14px 40px;font-size:1rem;"><i class="fas fa-bell"></i> Subscribe Now</button>
      <?php endif; ?>
    <?php else: ?>
      <button onclick="window.location.href='../user/login.php'" class="btn" style="padding:14px 40px;font-size:1rem;"><i class="fas fa-sign-in-alt"></i> Login to Subscribe</button>
      <p style="margin-top:12px;font-size:0.82rem;opacity:0.7;">You need to be logged in to subscribe for notifications.</p>
    <?php endif; ?>
  </div>
</section>

<script>
function handleSubscribe() {
  const btn = document.getElementById('subscribeBtn');
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subscribing...';
  fetch('../includes/ajax_subscribe.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=subscribe'
  }).then(r => r.json()).then(data => {
    if (data.status === 'login_required') { window.location.href = '../user/login.php'; return; }
    if (data.status === 'ok') {
      showToast(data.message, 'success');
      btn.innerHTML = '<i class="fas fa-check-circle"></i> Subscribed!';
      btn.style.background = 'rgba(16,185,129,0.3)'; btn.style.cursor = 'default';
    } else { showToast(data.message || 'Something went wrong', 'error'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-bell"></i> Subscribe Now'; }
  }).catch(() => { showToast('Failed to subscribe', 'error'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-bell"></i> Subscribe Now'; });
}
function handleUnsubscribe() {
  if (!confirm('Are you sure you want to unsubscribe?')) return;
  fetch('../includes/ajax_subscribe.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=unsubscribe'
  }).then(r => r.json()).then(data => {
    if (data.status === 'ok') { showToast('Unsubscribed successfully', 'info'); location.reload(); }
  }).catch(() => showToast('Failed to unsubscribe', 'error'));
}
</script>

<!-- ===== RECENTLY VIEWED ===== -->
<?php if(isset($_SESSION['user_id'])):
  $rv_uid = $_SESSION['user_id'];
  $rv_books = mysqli_query($conn, "SELECT b.* FROM recently_viewed rv JOIN books b ON rv.book_id = b.id WHERE rv.user_id=$rv_uid ORDER BY rv.viewed_at DESC LIMIT 8");
  if($rv_books && mysqli_num_rows($rv_books) > 0):
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">📖 Recently Viewed</h2>
        <p class="section-subtitle">Books you've been browsing</p>
      </div>
    </div>
    <div class="book-scroll">
      <?php while($rvb = mysqli_fetch_assoc($rv_books)):
        $rvr = round(!empty($rvb['rate']) ? $rvb['rate'] : 0);
      ?>
      <div class="book-card" style="min-width:200px;max-width:200px;">
        <div class="book-image">
          <a href="book_details.php?id=<?= $rvb['id']; ?>">
            <img src="<?= htmlspecialchars($rvb['image']); ?>" alt="<?= htmlspecialchars($rvb['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
          </a>
          <button class="wishlist-btn" onclick="toggleWishlist(<?= $rvb['id']; ?>, this)"><i class="far fa-heart"></i></button>
        </div>
        <div class="book-info">
          <div class="book-title"><?= htmlspecialchars($rvb['title']); ?></div>
          <div class="book-author"><?= htmlspecialchars($rvb['author']); ?></div>
          <div class="star-rating">
            <?php for($i=1;$i<=5;$i++): ?><span class="star <?= $i<=$rvr?'filled':''; ?>">&#9733;</span><?php endfor; ?>
          </div>
          <div class="book-meta"><span class="book-price">₹<?= number_format($rvb['price'],0); ?></span></div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>
<?php endif; endif; ?>

<!-- ===== CATEGORY SCROLLS BY GENRE ===== -->
<?php
displayModernBookSection($conn, "Romance & Novel", "Classic love stories and literary gems", "SELECT * FROM books WHERE category='Novel' AND (status='approved' OR status IS NULL) LIMIT 6");
displayModernBookSection($conn, "Fiction Adventures", "Imaginative tales and epic journeys", "SELECT * FROM books WHERE category='Fiction' AND (status='approved' OR status IS NULL) LIMIT 6");
displayModernBookSection($conn, "Horror & Thriller", "Spine-chilling reads for the brave", "SELECT * FROM books WHERE category='Horror' AND (status='approved' OR status IS NULL) LIMIT 6");
displayModernBookSection($conn, "Mystery & Detective", "Puzzles, clues, and suspense", "SELECT * FROM books WHERE category='Mystery' AND (status='approved' OR status IS NULL) LIMIT 6");
?>

<!-- ===== BACK TO TOP ===== -->
<!-- <a href="#" id="back-to-top" title="Go to top"><i class="fas fa-arrow-up"></i></a> -->

<?php include "../includes/footer.php"; ?>

<script>
// Back to top
const scrollBtn = document.getElementById("back-to-top");
window.addEventListener('scroll', () => {
  scrollBtn.classList.toggle('show', window.scrollY > 300);
});
scrollBtn.addEventListener("click", function(e) {
  e.preventDefault();
  window.scrollTo({top: 0, behavior: 'smooth'});
});
</script>

</body>
</html>
