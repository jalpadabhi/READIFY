<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../admin/login.php"); exit; }
include_once(__DIR__ . "/db.php");

// Auto-detect active page
$currentPage = basename($_SERVER['PHP_SELF']);

// Pending writer count for badge
$pendingWriterCount = 0;
$pwr = mysqli_query($conn, "SELECT COUNT(*) as c FROM writer_applications WHERE status='pending'");
if($pwr) $pendingWriterCount = mysqli_fetch_assoc($pwr)['c'];

// Pending order count
$pendingOrderCount = 0;
$por = mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE status='pending'");
if($por) $pendingOrderCount = mysqli_fetch_assoc($por)['c'];

// Total reviews
$totalReviews = 0;
$trr = mysqli_query($conn, "SELECT COUNT(*) as c FROM book_reviews");
if($trr) $totalReviews = mysqli_fetch_assoc($trr)['c'];

// Pending books count (pending, pending_update, pending_delete)
$pendingBookCount = 0;
$pbq = mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status IN ('pending','pending_update','pending_delete')");
if($pbq) $pendingBookCount = mysqli_fetch_assoc($pbq)['c'];

// Admin notification count (notifications where user_id AND writer_id are NULL = admin notifications)
$adminNotifCount = 0;
$adminNotifications = [];
$anq = mysqli_query($conn, "SELECT COUNT(*) as c FROM notifications WHERE user_id IS NULL AND writer_id IS NULL AND is_read=0");
if($anq) $adminNotifCount = mysqli_fetch_assoc($anq)['c'];
$anfq = mysqli_query($conn, "SELECT * FROM notifications WHERE user_id IS NULL AND writer_id IS NULL ORDER BY created_at DESC LIMIT 8");
if($anfq) while($nf = mysqli_fetch_assoc($anfq)) $adminNotifications[] = $nf;

// Unread chat count for admin
$adminChatUnread = 0;
$adminId = $_SESSION['admin_id'] ?? 1;
$acq = mysqli_query($conn, "SELECT COUNT(*) as c FROM chats WHERE receiver_id=$adminId AND receiver_role='admin' AND is_seen=0");
if($acq) $adminChatUnread = mysqli_fetch_assoc($acq)['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Admin'; ?> — Readify Admin</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'Inter', var(--font-sans), sans-serif; background: #F1F5F9; color: #1E293B; }
  .admin-layout { display: flex; min-height: 100vh; }

  /* Sidebar */
  .admin-sidebar {
    width: 260px; background: linear-gradient(180deg, #0F172A 0%, #1E293B 100%); color: #94A3B8;
    position: fixed; top: 0; left: 0; bottom: 0;
    overflow-y: auto; z-index: 100;
    transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
    scrollbar-width: thin; scrollbar-color: #334155 transparent;
  }
  .admin-sidebar::-webkit-scrollbar { width: 4px; }
  .admin-sidebar::-webkit-scrollbar-track { background: transparent; }
  .admin-sidebar::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }

  .sidebar-logo {
    display: flex; align-items: center; gap: 10px;
    padding: 20px 24px; margin-bottom: 8px; text-decoration: none;
    border-bottom: 1px solid rgba(255,255,255,0.06);
  }
  .sidebar-logo .logo-icon {
    width: 36px; height: 36px; background: linear-gradient(135deg, #2563EB, #7C3AED); border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 0.9rem;
  }
  .sidebar-logo .logo-text { font-size: 1.2rem; font-weight: 700; color: #F1F5F9; }
  .sidebar-logo .logo-text span { color: #818CF8; }
  .sidebar-badge {
    font-size: 0.58rem; background: linear-gradient(135deg,#2563EB,#7C3AED); color: #fff;
    padding: 2px 8px; border-radius: 20px; font-weight: 700; margin-left: 4px; letter-spacing: 0.5px;
  }
  .sidebar-label {
    font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1.5px; color: #475569; padding: 20px 24px 8px;
  }
  .sidebar-nav { list-style: none; padding: 0 8px; }
  .sidebar-nav li a {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 16px; font-size: 0.85rem; font-weight: 500;
    color: #94A3B8; text-decoration: none; transition: all 0.2s;
    border-radius: 8px; margin-bottom: 2px; position: relative;
  }
  .sidebar-nav li a:hover { color: #E2E8F0; background: rgba(255,255,255,0.05); }
  .sidebar-nav li a.active {
    color: #fff; background: linear-gradient(135deg, rgba(37,99,235,0.2), rgba(124,58,237,0.15));
    box-shadow: 0 0 0 1px rgba(99,102,241,0.2);
  }
  .sidebar-nav li a.active::before {
    content: ''; position: absolute; left: -8px; top: 50%; transform: translateY(-50%);
    width: 3px; height: 20px; background: #818CF8; border-radius: 0 3px 3px 0;
  }
  .sidebar-nav li a i { width: 18px; text-align: center; font-size: 0.88rem; }
  .sidebar-nav li a .nav-badge {
    margin-left: auto; font-size: 0.65rem; background: #EF4444;
    color: #fff; padding: 2px 7px; border-radius: 20px; font-weight: 700; min-width: 20px; text-align: center;
  }
  .sidebar-nav li a .nav-badge.info { background: #3B82F6; }

  /* Main */
  .admin-main { flex: 1; margin-left: 260px; }
  .admin-topbar {
    height: 64px; background: #fff; border-bottom: 1px solid #E2E8F0;
    padding: 0 32px; display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50; box-shadow: 0 1px 3px rgba(0,0,0,0.04);
  }
  .topbar-left { display: flex; align-items: center; gap: 16px; }
  .topbar-left h2 { font-size: 1.1rem; font-weight: 700; color: #1E293B; }
  .topbar-search {
    display: flex; align-items: center; gap: 8px; padding: 8px 16px;
    border: 1.5px solid #E2E8F0; border-radius: 10px;
    background: #F8FAFC; width: 300px; transition: all 0.2s;
  }
  .topbar-search:focus-within { border-color: #818CF8; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
  .topbar-search input {
    border: none; background: transparent; outline: none; flex: 1;
    font-size: 0.85rem; font-family: inherit; color: #1E293B;
  }
  .topbar-search i { color: #94A3B8; font-size: 0.85rem; }
  .topbar-right { display: flex; align-items: center; gap: 12px; }
  .topbar-right .notif-btn {
    width: 38px; height: 38px; border-radius: 10px; border: 1.5px solid #E2E8F0;
    background: #fff; cursor: pointer; color: #64748B;
    font-size: 1rem; position: relative; display: flex; align-items: center; justify-content: center;
    transition: all 0.2s;
  }
  .topbar-right .notif-btn:hover { background: #F1F5F9; color: #2563EB; border-color: #CBD5E1; }
  .topbar-right .notif-btn .dot {
    position: absolute; top: 5px; right: 5px; width: 8px; height: 8px;
    background: #EF4444; border-radius: 50%; border: 2px solid #fff;
  }
  .topbar-right .admin-avatar {
    width: 38px; height: 38px; background: linear-gradient(135deg, #2563EB, #7C3AED); border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: 0.85rem; cursor: pointer;
  }
  .topbar-right .admin-name { font-size: 0.85rem; font-weight: 600; color: #1E293B; }

  .admin-content { padding: 28px 32px; }

  /* Shared styles for all admin pages */
  .badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
  .badge-success { background: #D1FAE5; color: #059669; }
  .badge-warning { background: #FEF3C7; color: #D97706; }
  .badge-danger { background: #FEE2E2; color: #DC2626; }
  .badge-info { background: #DBEAFE; color: #2563EB; }
  .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 10px; font-size: 0.85rem; font-weight: 600; border: none; cursor: pointer; text-decoration: none; transition: all 0.2s; font-family: inherit; }
  .btn-primary { background: linear-gradient(135deg, #2563EB, #4F46E5); color: #fff; box-shadow: 0 2px 8px rgba(37,99,235,0.25); }
  .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37,99,235,0.35); }
  .btn-sm { padding: 7px 14px; font-size: 0.8rem; }
  .btn-danger { background: #FEE2E2; color: #DC2626; }
  .btn-danger:hover { background: #DC2626; color: #fff; }
  .btn-ghost { background: transparent; color: #64748B; border: 1.5px solid #E2E8F0; }
  .btn-ghost:hover { background: #F1F5F9; }

  /* Animations */
  @keyframes fadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
  .admin-content > * { animation: fadeIn 0.3s ease; }

  /* Sidebar dropdown */
  .sidebar-nav li.has-dropdown > a { position:relative; }
  .sidebar-nav li.has-dropdown > a::after { content:'\f078'; font-family:'Font Awesome 6 Free'; font-weight:900; font-size:0.6rem; margin-left:auto; transition:transform 0.2s; }
  .sidebar-nav li.has-dropdown.open > a::after { transform:rotate(180deg); }
  .sidebar-subnav { list-style:none; padding:0 0 0 20px; max-height:0; overflow:hidden; transition:max-height 0.3s ease; }
  .sidebar-nav li.has-dropdown.open .sidebar-subnav { max-height:200px; }
  .sidebar-subnav li a { padding:8px 16px 8px 28px; font-size:0.82rem; }

  @media (max-width: 992px) {
    .admin-sidebar { transform: translateX(-100%); }
    .admin-sidebar.open { transform: translateX(0); }
    .admin-main { margin-left: 0; }
    .mobile-toggle { display: block; }
    .topbar-search { width: 200px; }
  }
  @media (max-width: 576px) {
    .admin-content { padding: 16px; }
    .topbar-search { display: none; }
  }
</style>
</head>
<body>
<div class="admin-layout">
  <aside class="admin-sidebar" id="adminSidebar">
    <a href="dashboard.php" class="sidebar-logo">
      <div class="logo-icon"><i class="fas fa-book-open"></i></div>
      <div class="logo-text">Read<span>ify</span> <span class="sidebar-badge">ADMIN</span></div>
    </a>

    <div class="sidebar-label">Overview</div>
    <ul class="sidebar-nav">
      <li><a href="dashboard.php" class="<?= $currentPage==='dashboard.php'?'active':''; ?>"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
    </ul>

    <div class="sidebar-label">Management</div>
    <ul class="sidebar-nav">
      <li class="has-dropdown <?= ($currentPage==='manage_books.php'||$currentPage==='insert_book.php'||$currentPage==='update_book.php')?'open':''; ?>">
        <a href="javascript:void(0)" class="<?= ($currentPage==='manage_books.php'||$currentPage==='insert_book.php'||$currentPage==='update_book.php')?'active':''; ?>" onclick="this.parentElement.classList.toggle('open');"><i class="fas fa-book"></i> Books <?php if($pendingBookCount > 0): ?><span class="nav-badge" style="margin-left:4px;margin-right:auto;"><?= $pendingBookCount; ?></span><?php endif; ?></a>
        <ul class="sidebar-subnav">
          <li><a href="manage_books.php?filter=all">All Books</a></li>
          <li><a href="manage_books.php?filter=requests">Requests <?php if($pendingBookCount > 0): ?><span class="nav-badge"><?= $pendingBookCount; ?></span><?php endif; ?></a></li>
        </ul>
      </li>
      <li><a href="manage_category.php" class="<?= $currentPage==='manage_category.php'?'active':''; ?>"><i class="fas fa-tags"></i> Categories</a></li>
      <!-- <li><a href="manage_orders.php" class="<?= $currentPage==='manage_orders.php'?'active':''; ?>"><i class="fas fa-box"></i> Orders<?php if($pendingOrderCount > 0): ?><span class="nav-badge"><?= $pendingOrderCount; ?></span><?php endif; ?></a></li> -->
      <li><a href="manage_users.php" class="<?= $currentPage==='manage_users.php'?'active':''; ?>"><i class="fas fa-users"></i> Readers</a></li>
      <li><a href="manage_writer.php" class="<?= $currentPage==='manage_writer.php'?'active':''; ?>"><i class="fas fa-pen-nib"></i> Writers<?php if($pendingWriterCount > 0): ?><span class="nav-badge"><?= $pendingWriterCount; ?></span><?php endif; ?></a></li>
    </ul>

    <div class="sidebar-label">Content</div>
    <ul class="sidebar-nav">
      <!-- <li><a href="manage_reviews.php" class="<?= $currentPage==='manage_reviews.php'?'active':''; ?>"><i class="fas fa-star"></i> Reviews<?php if($totalReviews > 0): ?><span class="nav-badge info"><?= $totalReviews; ?></span><?php endif; ?></a></li> -->
      <li><a href="manage_feedback.php" class="<?= $currentPage==='manage_feedback.php'?'active':''; ?>"><i class="fas fa-comment"></i> Feedback</a></li>
      <li><a href="manage_notifications.php" class="<?= $currentPage==='manage_notifications.php'?'active':''; ?>"><i class="fas fa-bell"></i> Notifications</a></li>
      <li><a href="manage_writer.php?tab=chat" class="<?= ($currentPage==='manage_writer.php' && ($_GET['tab']??'')==='chat')?'active':''; ?>"><i class="fas fa-comments"></i> Chat<?php if($adminChatUnread > 0): ?><span class="nav-badge"><?= $adminChatUnread; ?></span><?php endif; ?></a></li>
    </ul>

    <div class="sidebar-label">System</div>
    <ul class="sidebar-nav">
      <li><a href="manage_payments.php" class="<?= $currentPage==='manage_payments.php'?'active':''; ?>"><i class="fas fa-credit-card"></i> Payments</a></li>
      <li><a href="manage_withdrawals.php" class="<?= $currentPage==='manage_withdrawals.php'?'active':''; ?>"><i class="fas fa-wallet"></i> Withdrawals</a></li>
      <!-- <li><a href="platform_earnings.php" class="<?= $currentPage==='platform_earnings.php'?'active':''; ?>"><i class="fas fa-coins"></i> Platform Earnings</a></li> -->
      <li><a href="admin_settings.php" class="<?= $currentPage==='admin_settings.php'?'active':''; ?>"><i class="fas fa-cog"></i> Settings</a></li>
      <li><a href="logout.php" style="color:#F87171;"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </aside>

  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="mobile-toggle" onclick="document.getElementById('adminSidebar').classList.toggle('open');">
          <i class="fas fa-bars"></i>
        </button>
        <h2><?= $pageTitle ?? 'Dashboard'; ?></h2>
      </div>
      <div class="topbar-search">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search anything..." id="adminSearchInput">
      </div>
      <div class="topbar-right">
        <div style="position:relative;">
          <button class="notif-btn" id="adminNotifBtn" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if($adminNotifCount > 0): ?><span class="dot" id="adminNotifDot"></span><?php endif; ?>
            <?php if($adminNotifCount > 0): ?><span id="adminNotifBadge" style="position:absolute;top:-2px;right:-2px;min-width:18px;height:18px;background:#EF4444;color:#fff;font-size:0.6rem;font-weight:700;border-radius:50%;display:flex;align-items:center;justify-content:center;padding:0 3px;"><?= $adminNotifCount; ?></span><?php endif; ?>
          </button>
          <div id="adminNotifDropdown" style="display:none;position:absolute;right:0;top:48px;width:360px;background:#fff;border:1px solid #E2E8F0;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,0.12);z-index:999;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;">
              <span style="font-weight:700;font-size:0.92rem;color:#1E293B;">Notifications</span>
              <?php if($adminNotifCount > 0): ?><button onclick="adminMarkAllRead()" style="font-size:0.75rem;color:#2563EB;background:none;border:none;cursor:pointer;font-weight:600;">Mark all read</button><?php endif; ?>
            </div>
            <div style="max-height:320px;overflow-y:auto;" id="adminNotifList">
              <?php if(!empty($adminNotifications)): foreach($adminNotifications as $nf): ?>
              <div class="admin-notif-item" style="padding:12px 16px;border-bottom:1px solid #F1F5F9;display:flex;gap:10px;align-items:flex-start;<?= $nf['is_read'] ? '' : 'background:#F8FAFC;'; ?>">
                <div style="width:32px;height:32px;border-radius:50%;background:<?= ($nf['type']??'info')==='success'?'#D1FAE5':(($nf['type']??'info')==='warning'?'#FEF3C7':'#DBEAFE'); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <i class="fas <?= ($nf['type']??'info')==='success'?'fa-check':(($nf['type']??'info')==='warning'?'fa-exclamation':'fa-info'); ?>" style="font-size:0.7rem;color:<?= ($nf['type']??'info')==='success'?'#059669':(($nf['type']??'info')==='warning'?'#D97706':'#2563EB'); ?>;"></i>
                </div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:0.82rem;font-weight:600;color:#1E293B;"><?= htmlspecialchars($nf['title'] ?? 'Notification'); ?></div>
                  <div style="font-size:0.75rem;color:#64748B;margin-top:2px;"><?= htmlspecialchars(substr($nf['message'],0,80)); ?></div>
                  <div style="font-size:0.68rem;color:#94A3B8;margin-top:4px;"><?= date('M d, g:i A', strtotime($nf['created_at'])); ?></div>
                </div>
              </div>
              <?php endforeach; else: ?>
              <div style="padding:32px;text-align:center;color:#94A3B8;font-size:0.85rem;"><i class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No notifications</div>
              <?php endif; ?>
            </div>
            <a href="manage_notifications.php" style="display:block;padding:12px 16px;text-align:center;font-size:0.82rem;font-weight:600;color:#2563EB;border-top:1px solid #E2E8F0;text-decoration:none;">View All Notifications</a>
          </div>
        </div>
        <span class="admin-name"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
        <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?></div>
      </div>
    </div>
    <div class="admin-content">

<script>
// Admin Notification Toggle
const adminNotifBtn = document.getElementById('adminNotifBtn');
const adminNotifDrop = document.getElementById('adminNotifDropdown');
if (adminNotifBtn && adminNotifDrop) {
  adminNotifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    adminNotifDrop.style.display = adminNotifDrop.style.display === 'none' ? 'block' : 'none';
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#adminNotifDropdown') && !e.target.closest('#adminNotifBtn'))
      adminNotifDrop.style.display = 'none';
  });
}

function adminMarkAllRead() {
  fetch('../includes/mark_notifications.php', { method: 'POST' })
    .then(r => r.json()).then(d => {
      if (d.status === 'ok') {
        const badge = document.getElementById('adminNotifBadge');
        const dot = document.getElementById('adminNotifDot');
        if (badge) badge.remove();
        if (dot) dot.remove();
        document.querySelectorAll('.admin-notif-item').forEach(i => i.style.background = '');
        adminRefreshNotifications();
      }
    }).catch(() => {});
}

let adminLastNotifCount = <?= $adminNotifCount; ?>;
function adminRefreshNotifications() {
  fetch('../includes/ajax_notifications.php')
    .then(r => r.json())
    .then(data => {
      // Update badge
      let badge = document.getElementById('adminNotifBadge');
      if (data.count > 0) {
        if (!badge && adminNotifBtn) {
          badge = document.createElement('span');
          badge.id = 'adminNotifBadge';
          badge.style.cssText = 'position:absolute;top:-2px;right:-2px;min-width:18px;height:18px;background:#EF4444;color:#fff;font-size:0.6rem;font-weight:700;border-radius:50%;display:flex;align-items:center;justify-content:center;padding:0 3px;';
          adminNotifBtn.appendChild(badge);
        }
        if (badge) badge.textContent = data.count;
      } else {
        if (badge) badge.remove();
      }

      // Play sound on new notifications
      if (data.count > adminLastNotifCount && adminLastNotifCount >= 0 && data.count - adminLastNotifCount > 0) {
        try {
          const snd = new Audio('../assets/sound/notication.wav');
          snd.volume = 0.5;
          snd.play().catch(() => {});
        } catch(e) {}
      }
      adminLastNotifCount = data.count;

      // Refresh dropdown content
      const list = document.getElementById('adminNotifList');
      if (list && data.notifications) {
        const iconMap = { success: 'fa-check', info: 'fa-info', warning: 'fa-exclamation' };
        const colorMap = { success: '#059669', info: '#2563EB', warning: '#D97706' };
        const bgMap = { success: '#D1FAE5', info: '#DBEAFE', warning: '#FEF3C7' };
        let html = '';
        if (data.notifications.length > 0) {
          data.notifications.forEach(n => {
            const t = n.type || 'info';
            const ub = !n.is_read ? 'background:#F8FAFC;' : '';
            html += '<div class="admin-notif-item" style="padding:12px 16px;border-bottom:1px solid #F1F5F9;display:flex;gap:10px;align-items:flex-start;' + ub + '">';
            html += '<div style="width:32px;height:32px;border-radius:50%;background:' + (bgMap[t]||bgMap.info) + ';display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas ' + (iconMap[t]||iconMap.info) + '" style="font-size:0.7rem;color:' + (colorMap[t]||colorMap.info) + ';"></i></div>';
            html += '<div style="flex:1;min-width:0;"><div style="font-size:0.82rem;font-weight:600;color:#1E293B;">' + _esc(n.title) + '</div>';
            html += '<div style="font-size:0.75rem;color:#64748B;margin-top:2px;">' + _esc((n.message||'').substring(0,80)) + '</div>';
            html += '<div style="font-size:0.68rem;color:#94A3B8;margin-top:4px;">' + _esc(n.time_ago) + '</div></div></div>';
          });
        } else {
          html = '<div style="padding:32px;text-align:center;color:#94A3B8;font-size:0.85rem;"><i class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No notifications</div>';
        }
        list.innerHTML = html;
      }
    }).catch(() => {});
}
function _esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
setInterval(adminRefreshNotifications, 5000);
</script>