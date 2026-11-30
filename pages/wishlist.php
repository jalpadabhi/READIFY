<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }
$user_id = $_SESSION['user_id'];
include "../includes/header.php";

// Get wishlist items
$wishlist = [];
$wq = $conn->prepare("SELECT b.* FROM wishlist w JOIN books b ON w.book_id = b.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$wq->bind_param("i", $user_id);
$wq->execute();
$wr = $wq->get_result();
while($w = $wr->fetch_assoc()) $wishlist[] = $w;
$wq->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wishlist — Readify</title>
<style>
  .wishlist-page { padding: 48px 0 64px; }
  .wishlist-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; }
  .empty-state { text-align: center; padding: 80px 20px; }
  .empty-state i { font-size: 3.5rem; color: var(--text-muted); margin-bottom: 16px; display: block; }
  .empty-state h2 { margin-bottom: 8px; }
  .empty-state p { color: var(--text-muted); margin-bottom: 24px; }
  .wish-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); overflow: hidden; transition: all var(--transition-normal); position: relative; }
  .wish-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-card-hover); }
  .wish-card .wish-img { aspect-ratio: 3/4; overflow: hidden; background: var(--gray-100); }
  .wish-card .wish-img img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s; }
  .wish-card:hover .wish-img img { transform: scale(1.06); }
  .wish-card .wish-info { padding: 16px; }
  .wish-card .wish-cat { font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 4px; }
  .wish-card .wish-title { font-family: var(--font-serif); font-size: 0.95rem; font-weight: 600; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .wish-card .wish-author { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 8px; }
  .wish-card .wish-price { font-size: 1.05rem; font-weight: 700; margin-bottom: 12px; }
  .wish-actions { display: flex; gap: 8px; }
  .wish-actions .btn { flex: 1; padding: 8px; font-size: 0.82rem; }
  .remove-wish { position: absolute; top: 12px; right: 12px; width: 32px; height: 32px; border-radius: 50%; background: rgba(255,255,255,0.9); backdrop-filter: blur(4px); border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--danger); font-size: 0.9rem; transition: all 0.2s; z-index: 2; }
  .remove-wish:hover { transform: scale(1.1); background: var(--danger); color: #fff; }
  @media (max-width: 992px) { .wishlist-grid { grid-template-columns: repeat(3, 1fr); } }
  @media (max-width: 768px) { .wishlist-grid { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 480px) { .wishlist-grid { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<section class="wishlist-page">
  <div class="container">
    <div style="margin-bottom:32px;">
      <h1>My Wishlist</h1>
      <p style="color:var(--text-muted);margin-top:4px;"><?= count($wishlist); ?> book(s) saved</p>
    </div>

    <?php if(empty($wishlist)): ?>
    <div class="empty-state">
      <i class="far fa-heart"></i>
      <h2>Your wishlist is empty</h2>
      <p>Save books you love and come back to them anytime!</p>
      <a href="books.php" class="btn btn-primary btn-lg">Browse Books</a>
    </div>
    <?php else: ?>
    <div class="wishlist-grid">
      <?php foreach($wishlist as $book):
        $rating = round($book['rate'] ?? 0);
      ?>
      <div class="wish-card" id="wish-<?= $book['id']; ?>">
        <button class="remove-wish" onclick="removeWish(<?= $book['id']; ?>)" title="Remove"><i class="fas fa-times"></i></button>
        <div class="wish-img">
          <a href="book_details.php?id=<?= $book['id']; ?>">
            <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
          </a>
        </div>
        <div class="wish-info">
          <div class="wish-cat"><?= htmlspecialchars($book['category']); ?></div>
          <div class="wish-title"><?= htmlspecialchars($book['title']); ?></div>
          <div class="wish-author">by <?= htmlspecialchars($book['author']); ?></div>
          <div class="star-rating" style="margin-bottom:8px;">
            <?php for($i=1;$i<=5;$i++): ?>
              <span class="star <?= $i<=$rating?'filled':''; ?>">&#9733;</span>
            <?php endfor; ?>
          </div>
          <div class="wish-price">₹<?= number_format($book['price'],0); ?></div>
          <div class="wish-actions">
            <button class="btn btn-primary btn-sm" onclick="addToCartAjax(<?= $book['id']; ?>)"><i class="fas fa-shopping-bag"></i> Add to Cart</button>
            <a href="book_details.php?id=<?= $book['id']; ?>" class="btn btn-secondary btn-sm"><i class="fas fa-eye"></i> View</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<a href="#" id="back-to-top"><i class="fas fa-arrow-up"></i></a>
<?php include "../includes/footer.php"; ?>
<script>
function removeWish(bookId) {
  toggleWishlist(bookId, null);
  const card = document.getElementById('wish-' + bookId);
  if(card) { card.style.transition='all 0.3s'; card.style.opacity='0'; card.style.transform='scale(0.9)'; setTimeout(()=>card.remove(), 300); }
}
const scrollBtn = document.getElementById("back-to-top");
window.addEventListener('scroll',()=>{scrollBtn.classList.toggle('show',window.scrollY>300);});
scrollBtn.addEventListener("click",function(e){e.preventDefault();window.scrollTo({top:0,behavior:'smooth'});});
</script>
</body>
</html>
