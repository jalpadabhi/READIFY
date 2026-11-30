<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }
$user_id = $_SESSION['user_id'];

// Mark all as read via AJAX
if(isset($_GET['mark_all_read'])) {
  $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$user_id");
  if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['status'=>'ok']); exit;
  }
  header("Location: notifications.php"); exit;
}
// Mark single as read
if(isset($_GET['read'])) {
  $nid = intval($_GET['read']);
  $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$user_id");
  if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['status'=>'ok']); exit;
  }
  header("Location: notifications.php"); exit;
}

include "../includes/header.php";

// Fetch all notifications
$filter = $_GET['filter'] ?? 'all';
$filterWhere = "WHERE user_id=$user_id";
if ($filter === 'orders') $filterWhere .= " AND (type='order' OR type='success' AND (title LIKE '%Order%' OR title LIKE '%Payment%' OR title LIKE '%Shipped%' OR title LIKE '%Delivered%'))";
elseif ($filter === 'books') $filterWhere .= " AND (title LIKE '%Book%' OR title LIKE '%Writer%')";
elseif ($filter === 'payment') $filterWhere .= " AND (title LIKE '%Payment%' OR title LIKE '%Refund%' OR title LIKE '%Withdrawal%')";

$notifs = [];
$nq = $conn->prepare("SELECT * FROM notifications $filterWhere ORDER BY created_at DESC LIMIT 50");
$nq->execute(); $nr = $nq->get_result();
while($n = $nr->fetch_assoc()) $notifs[] = $n;
$nq->close();

$unreadCount = 0;
$totalNq = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id=? AND is_read=0");
$totalNq->bind_param("i", $user_id); $totalNq->execute();
$unreadCount = $totalNq->get_result()->fetch_assoc()['c'];
$totalNq->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — Readify</title>
<style>
  .notif-page { padding: 40px 0 80px; max-width: 780px; margin: 0 auto; }
  .notif-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; flex-wrap:wrap; gap:12px; }
  .notif-header h1 { font-size:1.5rem; display:flex; align-items:center; gap:12px; }
  .notif-header .count { background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; padding:4px 14px; border-radius:20px; font-size:0.78rem; font-weight:700; box-shadow:0 2px 8px rgba(37,99,235,0.3); }
  .mark-all { padding:8px 18px; border-radius:var(--radius-md); background:var(--bg-secondary); border:1px solid var(--border-color); color:var(--text-secondary); font-size:0.82rem; font-weight:600; cursor:pointer; text-decoration:none; transition:all 0.3s; font-family:var(--font-sans); display:inline-flex; align-items:center; gap:6px; }
  .mark-all:hover { background:linear-gradient(135deg,#2563EB,#4F46E5); color:#fff; border-color:transparent; transform:translateY(-1px); box-shadow:0 4px 12px rgba(37,99,235,0.3); }

  /* Filter tabs */
  .notif-filters { display:flex; gap:6px; margin-bottom:24px; background:var(--bg-secondary); border-radius:var(--radius-md); padding:4px; flex-wrap:wrap; }
  .notif-filters a { padding:8px 18px; border-radius:var(--radius-sm); font-size:0.82rem; font-weight:600; color:var(--text-muted); text-decoration:none; transition:all 0.2s; }
  .notif-filters a.active { background:var(--bg-card); color:var(--primary); box-shadow:0 2px 8px rgba(0,0,0,0.06); }
  .notif-filters a:hover:not(.active) { color:var(--text-primary); }

  .notif-list { display:flex; flex-direction:column; gap:10px; }
  .notif-item {
    display:flex; gap:16px; padding:18px 22px; background:var(--bg-card); border:1px solid var(--border-color);
    border-radius:var(--radius-lg); transition:all 0.3s cubic-bezier(0.4,0,0.2,1); position:relative; cursor:default;
  }
  .notif-item.unread { border-left:4px solid var(--primary); background:rgba(37,99,235,0.03); }
  .notif-item:hover { box-shadow:0 8px 25px rgba(0,0,0,0.08); transform:translateY(-2px); background:var(--bg-secondary); }
  .notif-icon { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; transition:all 0.3s; }
  .notif-item:hover .notif-icon { transform:scale(1.1); }
  .notif-icon.success { background:linear-gradient(135deg,rgba(16,185,129,0.15),rgba(16,185,129,0.05)); color:#059669; }
  .notif-icon.info { background:linear-gradient(135deg,rgba(37,99,235,0.15),rgba(37,99,235,0.05)); color:#2563EB; }
  .notif-icon.warning { background:linear-gradient(135deg,rgba(245,158,11,0.15),rgba(245,158,11,0.05)); color:#D97706; }
  .notif-icon.order { background:linear-gradient(135deg,rgba(99,102,241,0.15),rgba(99,102,241,0.05)); color:#6366F1; }
  .notif-icon.payment { background:linear-gradient(135deg,rgba(16,185,129,0.15),rgba(16,185,129,0.05)); color:#059669; }
  .notif-icon.shipping { background:linear-gradient(135deg,rgba(37,99,235,0.15),rgba(37,99,235,0.05)); color:#2563EB; }
  .notif-body { flex:1; }
  .notif-body .title { font-weight:700; font-size:0.92rem; color:var(--text-primary); margin-bottom:4px; line-height:1.4; }
  .notif-body .message { font-size:0.84rem; color:var(--text-muted); line-height:1.6; }
  .notif-body .time { font-size:0.72rem; color:var(--text-muted); margin-top:8px; display:flex; align-items:center; gap:5px; opacity:0.8; }
  .notif-actions { display:flex; align-items:flex-start; gap:4px; }
  .notif-actions a { color:var(--text-muted); font-size:0.78rem; text-decoration:none; padding:6px 10px; border-radius:var(--radius-sm); transition:all 0.2s; }
  .notif-actions a:hover { background:var(--primary-50); color:var(--primary); }
  .unread-dot { width:8px; height:8px; background:var(--primary); border-radius:50%; position:absolute; top:12px; right:12px; animation:pulse 2s infinite; }
  @keyframes pulse { 0%,100% { opacity:1; } 50% { opacity:0.5; } }

  .empty-state { text-align:center; padding:80px 20px; background:var(--bg-card); border-radius:var(--radius-lg); border:1px solid var(--border-color); }
  .empty-state i { font-size:3rem; color:var(--text-muted); margin-bottom:16px; display:block; }
  .empty-state h2 { margin-bottom:6px; font-size:1.2rem; }
  .empty-state p { color:var(--text-muted); font-size:0.9rem; }
</style>
</head>
<body>
<section class="notif-page">
  <div class="container">
    <div class="notif-header">
      <div style="display:flex;align-items:center;gap:12px;">
        <h1><i class="fas fa-bell" style="color:var(--primary);"></i> Notifications</h1>
        <?php if($unreadCount > 0): ?><span class="count"><?= $unreadCount; ?> unread</span><?php endif; ?>
      </div>
      <?php if($unreadCount > 0): ?>
        <a href="?mark_all_read=1" class="mark-all" id="markAllBtn"><i class="fas fa-check-double"></i> Mark all read</a>
      <?php endif; ?>
    </div>

    <!-- Filter tabs -->
    <div class="notif-filters">
      <a href="?filter=all" class="<?= $filter==='all'?'active':''; ?>"><i class="fas fa-bell"></i> All</a>
      <a href="?filter=orders" class="<?= $filter==='orders'?'active':''; ?>"><i class="fas fa-box"></i> Orders</a>
      <a href="?filter=books" class="<?= $filter==='books'?'active':''; ?>"><i class="fas fa-book"></i> Books</a>
      <a href="?filter=payment" class="<?= $filter==='payment'?'active':''; ?>"><i class="fas fa-credit-card"></i> Payment</a>
    </div>

    <?php if(empty($notifs)): ?>
    <div class="empty-state">
      <i class="fas fa-bell-slash"></i>
      <h2>No notifications yet</h2>
      <p>When you place orders or receive updates, they'll appear here.</p>
    </div>
    <?php else: ?>
    <div class="notif-list" id="notifList">
      <?php foreach($notifs as $n):
        $type = $n['type'] ?? 'info';
        $icons = [
          'success'=>'fa-check-circle','info'=>'fa-info-circle','warning'=>'fa-exclamation-triangle',
          'order'=>'fa-box','payment'=>'fa-credit-card','shipping'=>'fa-truck'
        ];
        $icon = $icons[$type] ?? 'fa-bell';
        $title = $n['title'] ?? '';
        // Auto-detect type from title for better icons
        if (stripos($title, 'shipped') !== false || stripos($title, 'truck') !== false) { $icon = 'fa-truck'; $type = 'shipping'; }
        elseif (stripos($title, 'delivered') !== false) { $icon = 'fa-box-check'; $type = 'success'; }
        elseif (stripos($title, 'payment') !== false || stripos($title, '💳') !== false) { $icon = 'fa-credit-card'; $type = 'payment'; }
        elseif (stripos($title, 'order') !== false || stripos($title, '🛒') !== false) { $icon = 'fa-shopping-cart'; $type = 'order'; }
        elseif (stripos($title, 'cancel') !== false || stripos($title, '🚫') !== false) { $icon = 'fa-ban'; $type = 'warning'; }
        elseif (stripos($title, 'refund') !== false || stripos($title, '💸') !== false) { $icon = 'fa-undo'; $type = 'info'; }

        $timeAgo = '';
        $diff = time() - strtotime($n['created_at']);
        if($diff < 60) $timeAgo = 'Just now';
        elseif($diff < 3600) $timeAgo = floor($diff/60) . 'm ago';
        elseif($diff < 86400) $timeAgo = floor($diff/3600) . 'h ago';
        elseif($diff < 172800) $timeAgo = 'Yesterday';
        else $timeAgo = date('M d, g:i A', strtotime($n['created_at']));
      ?>
      <div class="notif-item <?= !$n['is_read'] ? 'unread' : ''; ?>" data-id="<?= $n['id']; ?>">
        <?php if(!$n['is_read']): ?><div class="unread-dot"></div><?php endif; ?>
        <div class="notif-icon <?= $type; ?>"><i class="fas <?= $icon; ?>"></i></div>
        <div class="notif-body">
          <div class="title"><?= htmlspecialchars($n['title']); ?></div>
          <div class="message"><?= htmlspecialchars($n['message']); ?></div>
          <div class="time"><i class="far fa-clock"></i> <?= $timeAgo; ?></div>
        </div>
        <div class="notif-actions">
          <?php if(!$n['is_read']): ?>
            <a href="?read=<?= $n['id']; ?>" class="mark-read-btn" data-id="<?= $n['id']; ?>" title="Mark as read"><i class="fas fa-eye"></i></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php include "../includes/footer.php"; ?>

<script>
// AJAX mark as read
document.querySelectorAll('.mark-read-btn').forEach(btn => {
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    const id = this.dataset.id;
    const item = this.closest('.notif-item');
    fetch('?read=' + id, { headers: {'X-Requested-With': 'XMLHttpRequest'} })
      .then(r => r.json())
      .then(d => {
        if(d.status === 'ok') {
          item.classList.remove('unread');
          const dot = item.querySelector('.unread-dot');
          if(dot) dot.remove();
          this.remove();
          // Update count
          const countEl = document.querySelector('.count');
          if(countEl) {
            let c = parseInt(countEl.textContent) - 1;
            if(c <= 0) countEl.remove();
            else countEl.textContent = c + ' unread';
          }
        }
      });
  });
});

// AJAX mark all as read
const markAllBtn = document.getElementById('markAllBtn');
if(markAllBtn) {
  markAllBtn.addEventListener('click', function(e) {
    e.preventDefault();
    fetch('?mark_all_read=1', { headers: {'X-Requested-With': 'XMLHttpRequest'} })
      .then(r => r.json())
      .then(d => {
        if(d.status === 'ok') {
          document.querySelectorAll('.notif-item.unread').forEach(item => {
            item.classList.remove('unread');
            const dot = item.querySelector('.unread-dot');
            if(dot) dot.remove();
          });
          document.querySelectorAll('.mark-read-btn').forEach(b => b.remove());
          const countEl = document.querySelector('.count');
          if(countEl) countEl.remove();
          this.remove();
        }
      });
  });
}

// Auto-refresh every 30 seconds
setInterval(() => {
  fetch('?filter=<?= $filter; ?>', { headers: {'X-Requested-With': 'XMLHttpRequest'} })
    .catch(() => {});
}, 30000);
</script>
</body>
</html>
