<?php
$pageTitle = 'Customers';
include("../includes/admin_header.php");

// Block/Unblock
if(isset($_GET['block'])) {
  $uid = intval($_GET['block']);
  $conn->query("UPDATE users SET status='blocked' WHERE id=$uid");
  echo "<script>window.location='manage_users.php';</script>"; exit;
}
if(isset($_GET['unblock'])) {
  $uid = intval($_GET['unblock']);
  $conn->query("UPDATE users SET status='active' WHERE id=$uid");
  echo "<script>window.location='manage_users.php';</script>"; exit;
}
// Delete
if(isset($_GET['delete'])) {
  $uid = intval($_GET['delete']);
  $conn->query("DELETE FROM users WHERE id=$uid");
  echo "<script>window.location='manage_users.php';</script>"; exit;
}

// Search
$search = $_GET['search'] ?? '';
$where = '';
if(!empty($search)) {
  $s = mysqli_real_escape_string($conn, $search);
  $where = " WHERE full_name LIKE '%$s%' OR email LIKE '%$s%'";
}

$users = [];
$uq = mysqli_query($conn, "SELECT u.*,
    COALESCE((SELECT COUNT(DISTINCT oi.book_id) FROM order_items oi JOIN orders o ON oi.order_id=o.id WHERE o.user_id=u.id AND (o.payment_status='completed' OR o.payment_method='cod')),0) as books_purchased,
    COALESCE((SELECT COUNT(DISTINCT br.book_id) FROM book_reads br WHERE br.user_id=u.id),0) as books_read
    FROM users u $where ORDER BY u.id DESC");
if($uq) while($u = mysqli_fetch_assoc($uq)) $users[] = $u;
?>
<style>
  .search-bar { display:flex; gap:10px; margin-bottom:24px; }
  .search-bar input { flex:1; padding:10px 16px; border:1.5px solid #E2E8F0; border-radius:10px; font-size:0.88rem; font-family:inherit; outline:none; background:#fff; transition:all 0.2s; }
  .search-bar input:focus { border-color:#818CF8; box-shadow:0 0 0 3px rgba(99,102,241,0.1); }
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:14px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; vertical-align:middle; }
  tbody tr:hover { background:#F8FAFC; }
  .user-cell { display:flex; align-items:center; gap:12px; }
  .user-cell .avatar { width:38px; height:38px; border-radius:10px; background:linear-gradient(135deg,#EEF2FF,#E0E7FF); display:flex; align-items:center; justify-content:center; font-weight:700; color:#6366F1; font-size:0.85rem; overflow:hidden; }
  .user-cell .avatar img { width:100%; height:100%; object-fit:cover; }
  .action-btn { padding:6px 12px; border-radius:8px; font-size:0.75rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; display:inline-flex; align-items:center; gap:4px; text-decoration:none; font-family:inherit; }
  .action-btn.block { background:#FEF3C7; color:#D97706; } .action-btn.block:hover { background:#D97706; color:#fff; }
  .action-btn.unblock { background:#D1FAE5; color:#059669; } .action-btn.unblock:hover { background:#059669; color:#fff; }
  .action-btn.delete { background:#FEE2E2; color:#DC2626; } .action-btn.delete:hover { background:#DC2626; color:#fff; }
</style>

<form class="search-bar" method="GET">
  <input type="text" name="search" placeholder="Search by name or email..." value="<?= htmlspecialchars($search); ?>">
  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
  <?php if(!empty($search)): ?><a href="manage_users.php" class="btn btn-ghost btn-sm">Clear</a><?php endif; ?>
</form>

<div style="margin-bottom:16px;color:#64748B;font-size:0.88rem;"><?= count($users); ?> customers</div>

<div class="content-card">
  <table>
    <thead><tr><th>User</th><th>Email</th><th>Books Purchased</th><th>Books Read</th><th>Status</th><th>Subscription</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($users as $u): 
        $subPlan = $u['subscription_plan'] ?? null;
        $subExpiry = $u['subscription_expiry'] ?? null;
        $subActive = ($subPlan && $subExpiry && strtotime($subExpiry) > time());
      ?>
      <tr>
        <td>
          <div class="user-cell">
            <div class="avatar">
              <?php if(!empty($u['profile_image'])): ?><img src="../uploads/profiles/<?= htmlspecialchars($u['profile_image']); ?>"><?php else: ?><?= strtoupper(substr($u['full_name'],0,1)); ?><?php endif; ?>
            </div>
            <strong><?= htmlspecialchars($u['full_name']); ?></strong>
          </div>
        </td>
        <td><?= htmlspecialchars($u['email']); ?></td>
        <td style="text-align:center;font-weight:700;color:#2563EB;"><?= intval($u['books_purchased']); ?></td>
        <td style="text-align:center;font-weight:700;color:#059669;"><?= intval($u['books_read']); ?></td>
        <td>
          <?php $status = $u['status'] ?? 'active'; ?>
          <span class="badge <?= $status==='blocked'?'badge-danger':'badge-success'; ?>"><?= ucfirst($status); ?></span>
        </td>
        <td>
          <?php if($subPlan): ?>
            <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:700;
              <?php if($subActive): ?>
                background:<?= $subPlan==='premium'?'linear-gradient(135deg,rgba(167,139,250,0.15),rgba(244,114,182,0.15))':'rgba(37,99,235,0.1)'; ?>;
                color:<?= $subPlan==='premium'?'#A78BFA':'#2563EB'; ?>;
              <?php else: ?>
                background:#FEF3C7; color:#D97706;
              <?php endif; ?>
            ">
              <?php if($subPlan==='premium'): ?><i class="fas fa-crown" style="font-size:0.65rem;"></i><?php endif; ?>
              <?= ucfirst($subPlan); ?>
              <?php if(!$subActive): ?> (Expired)<?php endif; ?>
            </span>
          <?php else: ?>
            <span style="font-size:0.78rem;color:#94A3B8;">None</span>
          <?php endif; ?>
        </td>
        <td style="font-size:0.78rem;color:#94A3B8;"><?= date('M d, Y', strtotime($u['created_at'] ?? 'now')); ?></td>
        <td style="display:flex;gap:4px;flex-wrap:wrap;">
          <?php if(($u['status']??'active') === 'blocked'): ?>
            <a href="?unblock=<?= $u['id']; ?><?= $search ? '&search='.urlencode($search) : ''; ?>" class="action-btn unblock" onclick="return confirm('Unblock this user?');"><i class="fas fa-unlock"></i> Unblock</a>
          <?php else: ?>
            <a href="?block=<?= $u['id']; ?><?= $search ? '&search='.urlencode($search) : ''; ?>" class="action-btn block" onclick="return confirm('Block this user?');"><i class="fas fa-ban"></i> Block</a>
          <?php endif; ?>
          <a href="?delete=<?= $u['id']; ?><?= $search ? '&search='.urlencode($search) : ''; ?>" class="action-btn delete" onclick="return confirm('Permanently delete this user?');"><i class="fas fa-trash"></i></a>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($users)): ?><tr><td colspan="8" style="text-align:center;padding:32px;color:#94A3B8;">No users found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

    </div></main></div>
</body></html>
