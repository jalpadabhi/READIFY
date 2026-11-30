<?php
$pageTitle = 'Notifications';
include("../includes/admin_header.php");

// Send notification
if(isset($_POST['send_notif'])) {
  $target = $_POST['target'];
  $title = trim($_POST['notif_title']);
  $message = trim($_POST['notif_message']);
  $type = $_POST['notif_type'];

  if($target === 'all') {
    $users = mysqli_query($conn, "SELECT id FROM users");
    while($u = mysqli_fetch_assoc($users)) {
      $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
      $stmt->bind_param("isss", $u['id'], $type, $title, $message); $stmt->execute(); $stmt->close();
    }
  } else {
    $uid = intval($target);
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $uid, $type, $title, $message); $stmt->execute(); $stmt->close();
  }
  echo "<script>window.location='manage_notifications.php';</script>"; exit;
}

// Delete notification
if(isset($_GET['delete'])) {
  $conn->query("DELETE FROM notifications WHERE id=".intval($_GET['delete']));
  echo "<script>window.location='manage_notifications.php';</script>"; exit;
}

$notifs = [];
$nq = mysqli_query($conn, "SELECT n.*, u.full_name FROM notifications n LEFT JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT 50");
if($nq) while($n = mysqli_fetch_assoc($nq)) $notifs[] = $n;

$allUsers = [];
$auq = mysqli_query($conn, "SELECT id, full_name FROM users ORDER BY full_name");
if($auq) while($au = mysqli_fetch_assoc($auq)) $allUsers[] = $au;
?>
<style>
  .notif-form { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:24px; margin-bottom:24px; }
  .notif-form h4 { font-size:0.95rem; margin-bottom:16px; color:#1E293B; }
  .form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px; }
  .form-row.full { grid-template-columns:1fr; }
  .form-group { display:flex; flex-direction:column; gap:4px; }
  .form-group label { font-size:0.78rem; font-weight:600; color:#64748B; }
  .form-group input, .form-group select, .form-group textarea { padding:10px 14px; border:1.5px solid #E2E8F0; border-radius:10px; font-size:0.85rem; font-family:inherit; outline:none; transition:all 0.2s; background:#F8FAFC; }
  .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:#818CF8; box-shadow:0 0 0 3px rgba(99,102,241,0.1); }
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:12px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; }
  tbody tr:hover { background:#F8FAFC; }
  .type-badge { padding:3px 10px; border-radius:20px; font-size:0.7rem; font-weight:600; }
  .type-badge.info { background:#DBEAFE; color:#2563EB; }
  .type-badge.success { background:#D1FAE5; color:#059669; }
  .type-badge.warning { background:#FEF3C7; color:#D97706; }
</style>

<div class="notif-form">
  <h4><i class="fas fa-paper-plane" style="color:#6366F1;margin-right:8px;"></i>Send Notification</h4>
  <form method="POST">
    <div class="form-row">
      <div class="form-group">
        <label>Target</label>
        <select name="target" required>
          <option value="all">All Users</option>
          <?php foreach($allUsers as $au): ?>
          <option value="<?= $au['id']; ?>"><?= htmlspecialchars($au['full_name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Type</label>
        <select name="notif_type">
          <option value="info">Info</option>
          <option value="success">Success</option>
          <option value="warning">Warning</option>
        </select>
      </div>
    </div>
    <div class="form-row full">
      <div class="form-group">
        <label>Title</label>
        <input type="text" name="notif_title" placeholder="Notification title..." required>
      </div>
    </div>
    <div class="form-row full">
      <div class="form-group">
        <label>Message</label>
        <textarea name="notif_message" rows="3" placeholder="Write your notification message..." required></textarea>
      </div>
    </div>
    <button type="submit" name="send_notif" class="btn btn-primary" style="margin-top:8px;"><i class="fas fa-paper-plane"></i> Send</button>
  </form>
</div>

<div class="content-card">
  <table>
    <thead><tr><th>User</th><th>Type</th><th>Title</th><th>Message</th><th>Date</th><th></th></tr></thead>
    <tbody>
      <?php foreach($notifs as $n): ?>
      <tr>
        <td style="font-weight:600;"><?= htmlspecialchars($n['full_name'] ?? 'All'); ?></td>
        <td><span class="type-badge <?= $n['type']; ?>"><?= ucfirst($n['type']); ?></span></td>
        <td style="font-weight:600;"><?= htmlspecialchars($n['title']); ?></td>
        <td style="color:#64748B;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(substr($n['message'],0,80)); ?></td>
        <td style="font-size:0.78rem;color:#94A3B8;"><?= date('M d, g:i A', strtotime($n['created_at'])); ?></td>
        <td><a href="?delete=<?= $n['id']; ?>" style="color:#DC2626;font-size:0.82rem;" onclick="return confirm('Delete?');"><i class="fas fa-trash"></i></a></td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($notifs)): ?><tr><td colspan="6" style="text-align:center;padding:32px;color:#94A3B8;">No notifications sent yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
