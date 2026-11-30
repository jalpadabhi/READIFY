<?php
$pageTitle = 'Feedback';
include("../includes/admin_header.php");

// Delete feedback
if(isset($_GET['delete'])) {
  $conn->query("DELETE FROM feedback WHERE feedback_id=".intval($_GET['delete']));
  echo "<script>window.location='manage_feedback.php';</script>"; exit;
}

$feedbacks = [];
$fq = mysqli_query($conn, "SELECT f.*, u.full_name FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC");
if($fq) while($f = mysqli_fetch_assoc($fq)) $feedbacks[] = $f;
?>
<style>
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:14px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; }
  tbody tr:hover { background:#F8FAFC; }
  .star { color:#E2E8F0; } .star.filled { color:#F59E0B; }
</style>

<h3 style="margin-bottom:24px;"><?= count($feedbacks); ?> Feedback Entries</h3>
<div class="content-card">
  <table>
    <thead><tr><th>User</th><th>Rating</th><th>Message</th><th>Date</th><th></th></tr></thead>
    <tbody>
      <?php foreach($feedbacks as $f): ?>
      <tr>
        <td style="font-weight:600;"><?= htmlspecialchars($f['full_name'] ?? 'Anonymous'); ?></td>
        <td>
          <?php for($i=1;$i<=5;$i++): ?><span class="star <?= $i<=($f['rating']??5)?'filled':''; ?>">&#9733;</span><?php endfor; ?>
        </td>
        <td style="max-width:400px;color:#475569;"><?= htmlspecialchars($f['message'] ?? ''); ?></td>
        <td style="font-size:0.78rem;color:#94A3B8;"><?= date('M d, Y', strtotime($f['created_at'])); ?></td>
        <td><a href="?delete=<?= $f['feedback_id']; ?>" style="color:#DC2626;font-size:0.82rem;" onclick="return confirm('Delete?');"><i class="fas fa-trash"></i></a></td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($feedbacks)): ?><tr><td colspan="5" style="text-align:center;padding:32px;color:#94A3B8;">No feedback yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
