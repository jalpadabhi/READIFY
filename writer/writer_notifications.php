<?php
session_start();
include("../includes/db.php");

if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];
$writer_name = $_SESSION['writer_name'];

// Handle mark single notification as read
if(isset($_POST['mark_read']) && intval($_POST['mark_read']) > 0) {
    $nid = intval($_POST['mark_read']);
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND writer_id=$writer_id");
    header("Location: writer_notifications.php");
    exit;
}

// Handle mark all as read
if(isset($_POST['mark_all_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE writer_id=$writer_id AND is_read=0");
    header("Location: writer_notifications.php");
    exit;
}

// Fetch all notifications for writer
$notifications = [];
$nq = $conn->prepare("SELECT * FROM notifications WHERE writer_id=? ORDER BY created_at DESC LIMIT 50");
$nq->bind_param("i", $writer_id); $nq->execute(); $nr = $nq->get_result();
while($n = $nr->fetch_assoc()) $notifications[] = $n;
$nq->close();

$unreadCount = 0;
foreach($notifications as $n) { if(!$n['is_read']) $unreadCount++; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — WriterHub</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:var(--font-sans); background:var(--bg-primary); color:var(--text-primary); min-height:100vh; }

  .notif-layout { display:flex; min-height:100vh; }

  .notif-sidebar {
    width:260px; background:#1E1B4B; color:#E0E7FF;
    padding:0; position:fixed; top:0; left:0; bottom:0;
    overflow-y:auto; z-index:100; display:flex; flex-direction:column;
  }
  .sidebar-logo { display:flex; align-items:center; gap:10px; padding:20px 24px; text-decoration:none; border-bottom:1px solid rgba(255,255,255,0.06); }
  .sidebar-logo .logo-icon { width:36px; height:36px; background:#7C3AED; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.9rem; }
  .sidebar-logo .logo-text { font-family:var(--font-serif); font-size:1.2rem; font-weight:700; color:#E0E7FF; }
  .sidebar-logo .logo-text span { color:#A78BFA; }
  .sidebar-label { font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#64748B; padding:16px 24px 8px; }
  .sidebar-nav { list-style:none; padding:0; }
  .sidebar-nav li a { display:flex; align-items:center; gap:12px; padding:11px 24px; font-size:0.88rem; font-weight:500; color:#94A3B8; text-decoration:none; transition:all 0.2s; border-left:3px solid transparent; }
  .sidebar-nav li a:hover, .sidebar-nav li a.active { color:#E0E7FF; background:rgba(124,58,237,0.15); border-left-color:#7C3AED; }
  .sidebar-nav li a i { width:18px; text-align:center; }

  .notif-main { flex:1; margin-left:260px; }
  .notif-topbar { height:64px; background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:0 32px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:50; }
  .notif-topbar h2 { font-size:1.2rem; font-weight:700; }
  .notif-content { padding:32px; max-width:900px; }

  .notif-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
  .notif-header h3 { font-size:1rem; color:var(--text-muted); }

  .mark-all-btn {
    padding:10px 20px; background:linear-gradient(135deg,#7C3AED,#6D28D9); color:#fff;
    border:none; border-radius:var(--radius-md); font-size:0.85rem; font-weight:600;
    cursor:pointer; font-family:var(--font-sans); transition:all 0.2s;
    display:inline-flex; align-items:center; gap:6px;
  }
  .mark-all-btn:hover { transform:translateY(-2px); box-shadow:0 4px 16px rgba(124,58,237,0.3); }

  .notif-list { display:flex; flex-direction:column; gap:12px; }

  .notif-card {
    background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg);
    padding:20px 24px; display:flex; gap:16px; align-items:flex-start;
    transition:all 0.2s; position:relative; overflow:hidden;
  }
  .notif-card:hover { box-shadow:var(--shadow-md); transform:translateY(-2px); }
  .notif-card.unread { border-left:4px solid #7C3AED; background:rgba(124,58,237,0.02); }
  .notif-card.unread::before { content:''; position:absolute; top:0; right:0; width:8px; height:8px; background:#7C3AED; border-radius:50%; margin:12px; }

  .notif-icon {
    width:44px; height:44px; border-radius:12px; display:flex; align-items:center;
    justify-content:center; flex-shrink:0; font-size:1rem;
  }
  .notif-icon.success { background:#D1FAE5; color:#059669; }
  .notif-icon.warning { background:#FEF3C7; color:#D97706; }
  .notif-icon.info { background:#EDE9FE; color:#7C3AED; }

  .notif-body { flex:1; min-width:0; }
  .notif-title { font-size:0.92rem; font-weight:700; margin-bottom:4px; }
  .notif-message { font-size:0.85rem; color:var(--text-secondary); line-height:1.6; margin-bottom:8px; }
  .notif-time { font-size:0.75rem; color:var(--text-muted); display:flex; align-items:center; gap:4px; }

  .notif-actions { flex-shrink:0; }
  .mark-read-btn {
    padding:8px 14px; background:#EDE9FE; color:#7C3AED; border:none;
    border-radius:var(--radius-sm); font-size:0.78rem; font-weight:600;
    cursor:pointer; font-family:var(--font-sans); transition:all 0.2s;
  }
  .mark-read-btn:hover { background:#7C3AED; color:#fff; }

  .empty-state {
    text-align:center; padding:80px 32px; color:var(--text-muted);
  }
  .empty-state i { font-size:3rem; margin-bottom:16px; display:block; color:var(--border-color); }
  .empty-state h3 { font-size:1.1rem; margin-bottom:8px; color:var(--text-secondary); }
  .empty-state p { font-size:0.88rem; }

  @media (max-width:992px) {
    .notif-sidebar { display:none; }
    .notif-main { margin-left:0; }
  }
</style>
</head>
<body>
<div class="notif-layout">
  <aside class="notif-sidebar">
    <a href="dashboard.php" class="sidebar-logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><div class="logo-text">Writer<span>Hub</span></div></a>
    <div class="sidebar-label">Main</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=dashboard"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
      <li><a href="dashboard.php?tab=books"><i class="fas fa-book"></i> My Books</a></li>
      <li><a href="dashboard.php?tab=earnings"><i class="fas fa-wallet"></i> Wallet & Earnings</a></li>
      <li><a href="dashboard.php?tab=sub_earnings"><i class="fas fa-coins"></i> Sub Earnings</a></li>
      <li><a href="writer_notifications.php" class="active"><i class="fas fa-bell"></i> Notifications <?php if($unreadCount > 0): ?><span style="background:#EF4444;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $unreadCount; ?></span><?php endif; ?></a></li>
    </ul>
    <div class="sidebar-label">Account</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php?tab=profile"><i class="fas fa-user"></i> Profile</a></li>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </aside>

  <main class="notif-main">
    <div class="notif-topbar">
      <h2><i class="fas fa-bell" style="color:#7C3AED;margin-right:8px;"></i> Notifications</h2>
      <a href="dashboard.php" style="font-size:0.85rem;color:#7C3AED;text-decoration:none;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <div class="notif-content">
      <div class="notif-header">
        <h3><?= count($notifications); ?> notification<?= count($notifications) !== 1 ? 's' : ''; ?> <?php if($unreadCount > 0): ?>· <span style="color:#7C3AED;font-weight:700;"><?= $unreadCount; ?> unread</span><?php endif; ?></h3>
        <?php if($unreadCount > 0): ?>
        <form method="POST" style="display:inline;">
          <input type="hidden" name="mark_all_read" value="1">
          <button type="submit" class="mark-all-btn"><i class="fas fa-check-double"></i> Mark All as Read</button>
        </form>
        <?php endif; ?>
      </div>

      <?php if(!empty($notifications)): ?>
      <div class="notif-list">
        <?php foreach($notifications as $n):
          $type = $n['type'] ?? 'info';
          $iconClass = $type === 'success' ? 'fa-check-circle' : ($type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle');
          $isUnread = !$n['is_read'];
          
          // Time ago
          $diff = time() - strtotime($n['created_at']);
          if($diff < 60) $timeAgo = 'Just now';
          elseif($diff < 3600) $timeAgo = floor($diff/60) . 'm ago';
          elseif($diff < 86400) $timeAgo = floor($diff/3600) . 'h ago';
          elseif($diff < 604800) $timeAgo = floor($diff/86400) . 'd ago';
          else $timeAgo = date('M d, Y', strtotime($n['created_at']));
        ?>
        <div class="notif-card <?= $isUnread ? 'unread' : ''; ?>">
          <div class="notif-icon <?= $type; ?>">
            <i class="fas <?= $iconClass; ?>"></i>
          </div>
          <div class="notif-body">
            <div class="notif-title"><?= htmlspecialchars($n['title'] ?? 'Notification'); ?></div>
            <div class="notif-message"><?= htmlspecialchars($n['message']); ?></div>
            <div class="notif-time"><i class="fas fa-clock"></i> <?= $timeAgo; ?> · <?= date('M d, Y g:i A', strtotime($n['created_at'])); ?></div>
          </div>
          <?php if($isUnread): ?>
          <div class="notif-actions">
            <form method="POST" style="display:inline;">
              <input type="hidden" name="mark_read" value="<?= $n['id']; ?>">
              <button type="submit" class="mark-read-btn"><i class="fas fa-check"></i> Mark Read</button>
            </form>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <h3>No Notifications Yet</h3>
        <p>You'll receive notifications here when readers interact with your books through subscriptions.</p>
      </div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
