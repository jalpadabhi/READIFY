<?php
$pageTitle = 'Reviews';
include("../includes/admin_header.php");

// Delete review
if(isset($_GET['delete'])) {
  $id = intval($_GET['delete']);
  $conn->query("DELETE FROM book_reviews WHERE id=$id");
  echo "<script>window.location='manage_reviews.php';</script>"; exit;
}

$reviews = [];
$rq = mysqli_query($conn, "SELECT r.*, u.full_name, b.title as book_title, b.image as book_image FROM book_reviews r JOIN users u ON r.user_id = u.id JOIN books b ON r.book_id = b.id ORDER BY r.created_at DESC");
if($rq) while($r = mysqli_fetch_assoc($rq)) $reviews[] = $r;
?>
<style>
  .reviews-grid { display:grid; gap:16px; }
  .review-card {
    background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:20px;
    display:flex; gap:16px; transition:all 0.2s; position:relative;
  }
  .review-card:hover { box-shadow:0 4px 12px rgba(0,0,0,0.04); }
  .review-book { display:flex; align-items:center; gap:12px; min-width:200px; }
  .review-book img { width:40px; height:54px; object-fit:cover; border-radius:8px; }
  .review-book .book-title { font-size:0.85rem; font-weight:600; color:#1E293B; }
  .review-book .book-sub { font-size:0.72rem; color:#94A3B8; }
  .review-content { flex:1; }
  .review-user { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
  .review-user .avatar { width:28px; height:28px; border-radius:8px; background:#EEF2FF; display:flex; align-items:center; justify-content:center; font-size:0.7rem; font-weight:700; color:#6366F1; }
  .review-user .name { font-weight:600; font-size:0.85rem; }
  .review-user .date { font-size:0.72rem; color:#94A3B8; margin-left:8px; }
  .star-rating { display:flex; gap:2px; margin-bottom:6px; }
  .star { color:#E2E8F0; font-size:0.85rem; }
  .star.filled { color:#F59E0B; }
  .review-text { font-size:0.85rem; color:#475569; line-height:1.5; }
  .delete-btn { position:absolute; top:16px; right:16px; width:32px; height:32px; border-radius:8px; border:none; background:#FEE2E2; color:#DC2626; cursor:pointer; font-size:0.78rem; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
  .delete-btn:hover { background:#DC2626; color:#fff; }
  .empty-state { text-align:center; padding:64px; color:#94A3B8; background:#fff; border-radius:16px; border:1px solid #E2E8F0; }
  .empty-state i { font-size:2.5rem; margin-bottom:12px; display:block; }
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
  <h3 style="font-size:1rem;color:#64748B;"><?= count($reviews); ?> total reviews</h3>
</div>

<div class="reviews-grid">
  <?php if(!empty($reviews)): foreach($reviews as $rv): ?>
  <div class="review-card">
    <div class="review-book">
      <img src="<?= htmlspecialchars($rv['book_image']); ?>" alt="" onerror="this.src='../images/'+this.src.split('/').pop()">
      <div>
        <div class="book-title"><?= htmlspecialchars($rv['book_title']); ?></div>
        <div class="book-sub">Book #<?= $rv['book_id']; ?></div>
      </div>
    </div>
    <div class="review-content">
      <div class="review-user">
        <div class="avatar"><?= strtoupper(substr($rv['full_name'],0,1)); ?></div>
        <span class="name"><?= htmlspecialchars($rv['full_name']); ?></span>
        <span class="date"><?= date('M d, Y', strtotime($rv['created_at'])); ?></span>
      </div>
      <div class="star-rating">
        <?php for($i=1;$i<=5;$i++): ?><span class="star <?= $i<=$rv['rating']?'filled':''; ?>">&#9733;</span><?php endfor; ?>
      </div>
      <p class="review-text"><?= htmlspecialchars($rv['review_text'] ?? ''); ?></p>
    </div>
    <a href="?delete=<?= $rv['id']; ?>" class="delete-btn" onclick="return confirm('Delete this review?');"><i class="fas fa-trash"></i></a>
  </div>
  <?php endforeach; else: ?>
  <div class="empty-state"><i class="fas fa-star"></i><h3>No reviews yet</h3><p>Reviews will appear here when customers rate books.</p></div>
  <?php endif; ?>
</div>

    </div></main></div>
</body></html>
