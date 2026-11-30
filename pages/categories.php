<?php
session_start();
include("../includes/db.php");
include "../includes/header.php";

// Fetch all distinct categories with book counts
$categories = [];
$catQuery = mysqli_query($conn, "SELECT category, COUNT(*) as book_count FROM books WHERE (status='approved' OR status IS NULL) GROUP BY category ORDER BY category ASC");
if($catQuery) {
  while($row = mysqli_fetch_assoc($catQuery)) {
    $categories[] = $row;
  }
}

// Category icons mapping
$catIcons = [
  'Fiction' => 'fa-book',
  'Novel' => 'fa-feather-pointed',
  'Horror' => 'fa-ghost',
  'Mystery' => 'fa-magnifying-glass',
  'Romance' => 'fa-heart',
  'Science Fiction' => 'fa-rocket',
  'Fantasy' => 'fa-hat-wizard',
  'Biography' => 'fa-user-pen',
  'History' => 'fa-landmark',
  'Self-Help' => 'fa-lightbulb',
  'Thriller' => 'fa-skull-crossbones',
  'Poetry' => 'fa-pen-fancy',
  'Comedy' => 'fa-face-laugh',
  'Adventure' => 'fa-mountain-sun',
  'Drama' => 'fa-masks-theater',
  'Children' => 'fa-child',
  'Education' => 'fa-graduation-cap',
  'Philosophy' => 'fa-brain',
  'Technology' => 'fa-microchip',
  'Cooking' => 'fa-utensils',
];

// Category gradient colors
$catColors = [
  ['#2563EB','#06B6D4'],
  ['#7C3AED','#EC4899'],
  ['#059669','#10B981'],
  ['#D97706','#F59E0B'],
  ['#DC2626','#F87171'],
  ['#4F46E5','#818CF8'],
  ['#0891B2','#22D3EE'],
  ['#9333EA','#C084FC'],
  ['#EA580C','#FB923C'],
  ['#0D9488','#2DD4BF'],
  ['#BE123C','#FB7185'],
  ['#1D4ED8','#60A5FA'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Categories — Readify</title>
<meta name="description" content="Browse all book categories on Readify. Discover Fiction, Mystery, Horror, Novel, and more genres.">
<style>
  .categories-page { padding: 48px 0 80px; }
  .categories-page-header {
    text-align: center;
    margin-bottom: 48px;
  }
  .categories-page-header h1 {
    font-size: 2.4rem;
    font-weight: 800;
    margin-bottom: 8px;
    background: linear-gradient(135deg, #2563EB, #7C3AED);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }
  .categories-page-header p {
    color: var(--text-secondary);
    font-size: 1.05rem;
    max-width: 500px;
    margin: 0 auto;
  }

  .all-categories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 24px;
  }

  .cat-card-link {
    text-decoration: none;
    color: inherit;
    display: block;
  }

  .cat-card-item {
    position: relative;
    border-radius: 20px;
    padding: 36px 28px;
    background: var(--bg-card);
    border: 1.5px solid var(--border-color);
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
  }
  .cat-card-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    border-radius: 20px 20px 0 0;
    transition: height 0.4s ease;
  }
  .cat-card-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
    border-color: transparent;
  }
  .cat-card-item:hover::before {
    height: 6px;
  }

  .cat-card-icon {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 20px;
    transition: transform 0.3s ease;
  }
  .cat-card-item:hover .cat-card-icon {
    transform: scale(1.1) rotate(-5deg);
  }

  .cat-card-item h3 {
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 6px;
    color: var(--text-primary);
  }
  .cat-card-item .cat-count {
    font-size: 0.88rem;
    color: var(--text-muted);
    margin-bottom: 16px;
  }
  .cat-card-item .cat-arrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--primary);
    opacity: 0;
    transform: translateX(-8px);
    transition: all 0.3s ease;
  }
  .cat-card-item:hover .cat-arrow {
    opacity: 1;
    transform: translateX(0);
  }

  [data-theme="dark"] .cat-card-item {
    background: rgba(255,255,255,0.03);
    border-color: rgba(255,255,255,0.08);
  }
  [data-theme="dark"] .cat-card-item:hover {
    background: rgba(255,255,255,0.06);
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
  }

  @media (max-width: 768px) {
    .all-categories-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .cat-card-item { padding: 24px 20px; }
    .categories-page-header h1 { font-size: 1.8rem; }
  }
  @media (max-width: 480px) {
    .all-categories-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<section class="categories-page">
  <div class="container">
    <!-- Breadcrumb -->
    <div style="margin-bottom:24px;font-size:0.85rem;color:var(--text-muted);">
      <a href="home.php" style="color:var(--text-muted);">Home</a>
      <i class="fas fa-chevron-right" style="font-size:0.6rem;margin:0 8px;"></i>
      <span style="color:var(--text-primary);font-weight:500;">All Categories</span>
    </div>

    <div class="categories-page-header">
      <h1><i class="fas fa-layer-group" style="margin-right:12px;"></i>All Categories</h1>
      <p>Explore our complete collection organized by genre</p>
    </div>

    <?php if(empty($categories)): ?>
      <div style="text-align:center;padding:64px;color:var(--text-muted);">
        <i class="fas fa-folder-open" style="font-size:3rem;margin-bottom:16px;display:block;"></i>
        <h3>No categories found</h3>
        <p>Check back soon for new books!</p>
      </div>
    <?php else: ?>
      <div class="all-categories-grid">
        <?php foreach($categories as $idx => $cat):
          $name = $cat['category'];
          $count = $cat['book_count'];
          $icon = $catIcons[$name] ?? 'fa-book';
          $colorPair = $catColors[$idx % count($catColors)];
        ?>
        <a href="category_books.php?cat_id=<?= urlencode($name); ?>" class="cat-card-link">
          <div class="cat-card-item" style="--cat-c1:<?= $colorPair[0]; ?>;--cat-c2:<?= $colorPair[1]; ?>;">
            <div style="position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,<?= $colorPair[0]; ?>,<?= $colorPair[1]; ?>);border-radius:20px 20px 0 0;"></div>
            <div class="cat-card-icon" style="background:linear-gradient(135deg,<?= $colorPair[0]; ?>15,<?= $colorPair[1]; ?>15);color:<?= $colorPair[0]; ?>;">
              <i class="fas <?= $icon; ?>"></i>
            </div>
            <h3><?= htmlspecialchars($name); ?></h3>
            <div class="cat-count"><?= $count; ?> Book<?= $count !== 1 ? 's' : ''; ?> Available</div>
            <div class="cat-arrow">Browse Books <i class="fas fa-arrow-right"></i></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
