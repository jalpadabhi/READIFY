<?php
include_once(__DIR__ . "/db.php");

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// Cart count from DB
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
  $uid = $_SESSION['user_id'];
  $cq = $conn->prepare("SELECT COALESCE(SUM(quantity),0) as cnt FROM cart WHERE user_id=?");
  $cq->bind_param("i", $uid);
  $cq->execute();
  $cq->bind_result($cartCount);
  $cq->fetch();
  $cq->close();
}

// Wishlist count
$wishCount = 0;
if (isset($_SESSION['user_id'])) {
  $wq = $conn->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?");
  $wq->bind_param("i", $uid);
  $wq->execute();
  $wq->bind_result($wishCount);
  $wq->fetch();
  $wq->close();
}

// Notification count
$notifCount = 0;
$notifications = [];
if (isset($_SESSION['user_id'])) {
  $nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
  $nq->bind_param("i", $uid);
  $nq->execute();
  $nq->bind_result($notifCount);
  $nq->fetch();
  $nq->close();
  $nfq = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
  $nfq->bind_param("i", $uid);
  $nfq->execute();
  $nfr = $nfq->get_result();
  while ($nf = $nfr->fetch_assoc())
    $notifications[] = $nf;
  $nfq->close();
}

// Live search AJAX handler
if (isset($_GET['q'])) {
  $q = mysqli_real_escape_string($conn, $_GET['q']);
  $sql = "SELECT id,title,author,category,image FROM books WHERE (title LIKE '%$q%' OR author LIKE '%$q%' OR category LIKE '%$q%') AND (status IS NULL OR status='approved') LIMIT 8";
  $result = mysqli_query($conn, $sql);
  if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
      echo "<a href='../pages/book_details.php?id=" . $row['id'] . "' class='search-item'>
        <div style='display:flex;align-items:center;gap:10px;'>
          <img src='" . $row['image'] . "' style='width:36px;height:48px;object-fit:cover;border-radius:4px;' onerror=\"this.src='../images/" . $row['image'] . "'\">
          <div>
            <div style='font-weight:600;font-size:0.9rem;'>" . htmlspecialchars($row['title']) . "</div>
            <div style='font-size:0.78rem;color:var(--text-muted);'>" . htmlspecialchars($row['author']) . " · " . htmlspecialchars($row['category']) . "</div>
          </div>
        </div>
      </a>";
    }
  } else {
    echo "<div style='padding:16px;color:var(--text-muted);font-size:0.9rem;text-align:center;'>No books found for \"" . htmlspecialchars($q) . "\"</div>";
  }
  exit;
}

// Fetch categories for dropdown
$cat_list = [];
$cat_sql = "SELECT DISTINCT category FROM books ORDER BY category";
$cat_res = mysqli_query($conn, $cat_sql);
if ($cat_res) {
  while ($cr = mysqli_fetch_assoc($cat_res)) {
    $cat_list[] = $cr['category'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Readify — Book Marketplace</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/theme.css">
  <style>
    /* ====== NAVBAR ====== */
    .main-nav {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: var(--nav-height);
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border-bottom: 1px solid var(--border-color);
      z-index: 1000;
      transition: all var(--transition-normal);
    }

    [data-theme="dark"] .main-nav {
      background: rgba(15, 23, 42, 0.92);
    }

    .main-nav.scrolled {
      box-shadow: var(--shadow-md);
    }

    .nav-auth a.btn-ghost {
      color: var(--text-primary) !important;
      border: 1.5px solid var(--border-color);
      font-weight: 600;
    }
    .nav-auth a.btn-ghost:hover {
      color: var(--primary) !important;
      border-color: var(--primary);
      background: var(--primary-50);
    }
    [data-theme="dark"] .nav-auth a.btn-ghost {
      color: #F1F5F9 !important;
      border-color: #3D5070;
    }
    [data-theme="dark"] .nav-auth a.btn-ghost:hover {
      color: #fff !important;
      border-color: var(--primary);
    }

    .nav-container {
      max-width: 1400px;
      height: 100%;
      margin: 0 auto;
      padding: 0 24px;
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .nav-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      flex-shrink: 0;
    }

    .nav-logo .logo-icon {
      width: 38px;
      height: 38px;
      background: var(--primary);
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 1.1rem;
    }

    .nav-logo .logo-text {
      font-family: var(--font-serif);
      font-size: 1.4rem;
      font-weight: 700;
      color: var(--text-primary);
    }

    .nav-logo .logo-text span {
      color: var(--primary);
    }

    /* Nav links */
    .nav-links {
      display: flex;
      align-items: center;
      gap: 4px;
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .nav-links a {
      padding: 8px 14px;
      font-size: 0.88rem;
      font-weight: 500;
      color: var(--text-secondary);
      text-decoration: none;
      border-radius: var(--radius-sm);
      transition: all var(--transition-fast);
      white-space: nowrap;
    }

    .nav-links a:hover,
    .nav-links a.active {
      color: var(--primary);
      background: var(--primary-50);
    }

    /* Categories dropdown — FIXED hover gap */
    .cat-dropdown {
      position: relative;
    }

    .cat-dropdown .cat-trigger {
      display: flex;
      align-items: center;
      gap: 4px;
      padding: 8px 14px;
      font-size: 0.88rem;
      font-weight: 500;
      color: var(--text-secondary);
      cursor: pointer;
      border-radius: var(--radius-sm);
      transition: all var(--transition-fast);
      background: none;
      border: none;
      font-family: var(--font-sans);
    }

    .cat-dropdown .cat-trigger:hover {
      color: var(--primary);
      background: var(--primary-50);
    }

    .cat-dropdown .cat-menu {
      position: absolute;
      top: 100%;
      left: 0;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      min-width: 200px;
      padding: 8px 0;
      opacity: 0;
      visibility: hidden;
      transform: translateY(8px);
      transition: all 0.2s ease;
      z-index: 100;
      pointer-events: none;
    }

    .cat-dropdown:hover .cat-menu,
    .cat-dropdown:focus-within .cat-menu {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
      pointer-events: auto;
    }

    .cat-menu a {
      display: block;
      padding: 10px 20px;
      font-size: 0.85rem;
      color: var(--text-primary);
      transition: all var(--transition-fast);
    }

    .cat-menu a:hover {
      background: var(--primary-50);
      color: var(--primary);
    }

    /* Search */
    .nav-search {
      flex: 1;
      max-width: 420px;
      position: relative;
    }

    .nav-search-box {
      display: flex;
      align-items: center;
      background: var(--gray-50);
      border: 1.5px solid var(--border-color);
      border-radius: var(--radius-full);
      padding: 0 16px;
      height: 42px;
      transition: all var(--transition-fast);
    }

    .nav-search-box:focus-within {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.08);
      background: var(--bg-secondary);
    }

    .nav-search-box input {
      flex: 1;
      border: none;
      outline: none;
      background: transparent;
      font-size: 0.88rem;
      font-family: var(--font-sans);
      color: var(--text-primary);
      padding: 0 8px;
    }

    .nav-search-box input::placeholder {
      color: var(--text-muted);
    }

    .nav-search-box .search-btn {
      background: none;
      border: none;
      color: var(--text-muted);
      cursor: pointer;
      font-size: 0.95rem;
      padding: 4px;
      transition: color var(--transition-fast);
    }

    .nav-search-box .search-btn:hover {
      color: var(--primary);
    }

    .search-results {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      right: 0;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      max-height: 320px;
      overflow-y: auto;
      display: none;
      z-index: 2000;
    }

    .search-results.show {
      display: block;
      animation: slideDown 0.2s ease;
    }

    .search-results a {
      display: block;
      padding: 12px 16px;
      text-decoration: none;
      color: var(--text-primary);
      border-bottom: 1px solid var(--border-color);
      transition: background var(--transition-fast);
    }

    .search-results a:last-child {
      border-bottom: none;
    }

    .search-results a:hover,
    .search-results a.active {
      background: var(--primary-50);
    }

    /* Nav actions */
    .nav-actions {
      display: flex;
      align-items: center;
      gap: 4px;
      flex-shrink: 0;
    }

    .nav-action-btn {
      width: 40px;
      height: 40px;
      border-radius: var(--radius-full);
      border: none;
      background: transparent;
      color: var(--text-secondary);
      cursor: pointer;
      font-size: 1.1rem;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all var(--transition-fast);
      text-decoration: none;
    }

    .nav-action-btn:hover {
      background: var(--primary-50);
      color: var(--primary);
    }

    .nav-action-btn .badge-count {
      position: absolute;
      top: 2px;
      right: 2px;
      min-width: 18px;
      height: 18px;
      background: var(--danger);
      color: #fff;
      font-size: 0.68rem;
      font-weight: 700;
      border-radius: var(--radius-full);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 4px;
    }

    /* User menu dropdown — FIXED hover gap with padding-top bridge */
    .user-menu {
      position: relative;
    }

    .user-menu .user-dropdown {
      position: absolute;
      top: 100%;
      right: 0;
      padding-top: 8px;
      display: none;
      z-index: 100;
    }

    .user-menu .user-dropdown-inner {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      min-width: 220px;
      padding: 8px 0;
      animation: slideDown 0.2s ease;
    }

    .user-menu:hover .user-dropdown {
      display: block;
    }

    .user-menu .user-dropdown-header {
      padding: 12px 20px;
      border-bottom: 1px solid var(--border-color);
    }

    .user-dropdown-header .user-name {
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--text-primary);
    }

    .user-dropdown-header .user-email-text {
      font-size: 0.75rem;
      color: var(--text-muted);
    }

    .user-dropdown a {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 20px;
      font-size: 0.85rem;
      color: var(--text-primary);
      transition: all var(--transition-fast);
      text-decoration: none;
    }

    .user-dropdown a:hover {
      background: var(--primary-50);
      color: var(--primary);
    }

    .user-dropdown a i {
      width: 18px;
      text-align: center;
      color: var(--text-muted);
      font-size: 0.9rem;
    }

    .user-dropdown .divider {
      height: 1px;
      background: var(--border-color);
      margin: 4px 0;
    }

    .nav-auth {
      display: flex;
      gap: 20px;
      align-items: center;
      flex-shrink: 0;
    }

    /* Dark mode toggle */
    .theme-toggle {
      width: 40px;
      height: 40px;
      border: none;
      border-radius: var(--radius-full);
      background: transparent;
      cursor: pointer;
      color: var(--text-secondary);
      font-size: 1.1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all var(--transition-fast);
      order: 99;
      margin-left: 4px;
    }

    .theme-toggle:hover {
      background: var(--primary-50);
      color: var(--primary);
    }

    /* Writer CTA — FIXED contrast for light mode */
    .writer-cta {
      padding: 8px 16px;
      border-radius: var(--radius-full);
      background: linear-gradient(135deg, #4F46E5, #7C3AED);
      color: #fff !important;
      font-size: 0.82rem;
      font-weight: 600;
      white-space: nowrap;
      transition: all var(--transition-normal);
      text-decoration: none;
      border: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      box-shadow: 0 2px 8px rgba(79, 70, 229, 0.3);
    }

    .writer-cta:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4);
      color: #fff !important;
    }

    /* Mobile hamburger */
    .hamburger {
      display: none;
      width: 40px;
      height: 40px;
      border: none;
      background: none;
      cursor: pointer;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 5px;
    }

    .hamburger span {
      display: block;
      width: 22px;
      height: 2px;
      background: var(--text-primary);
      border-radius: 2px;
      transition: all var(--transition-normal);
    }

    .hamburger.active span:nth-child(1) {
      transform: rotate(45deg) translate(5px, 5px);
    }

    .hamburger.active span:nth-child(2) {
      opacity: 0;
    }

    .hamburger.active span:nth-child(3) {
      transform: rotate(-45deg) translate(5px, -5px);
    }

    .mobile-drawer {
      display: none;
      position: fixed;
      top: var(--nav-height);
      left: 0;
      right: 0;
      bottom: 0;
      background: var(--bg-card);
      z-index: 999;
      overflow-y: auto;
      padding: 24px;
      animation: slideDown 0.3s ease;
    }

    .mobile-drawer.active {
      display: block;
    }

    .mobile-drawer .mobile-links {
      list-style: none;
      padding: 0;
      margin: 0 0 24px 0;
    }

    .mobile-drawer .mobile-links a {
      display: block;
      padding: 14px 0;
      font-size: 1rem;
      font-weight: 500;
      color: var(--text-primary);
      border-bottom: 1px solid var(--border-color);
      text-decoration: none;
    }

    .mobile-drawer .mobile-search {
      margin-bottom: 24px;
    }

    .mobile-drawer .mobile-search input {
      width: 100%;
      padding: 14px 20px;
      border-radius: var(--radius-full);
      border: 1.5px solid var(--border-color);
      font-size: 0.9rem;
      font-family: var(--font-sans);
      background: var(--gray-50);
      color: var(--text-primary);
      outline: none;
    }

    .nav-spacer {
      height: var(--nav-height);
    }

    /* ====== TOAST SYSTEM ====== */
    .toast-container {
      position: fixed;
      top: 24px;
      right: 24px;
      z-index: 11000;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .toast-msg {
      padding: 14px 20px;
      border-radius: var(--radius-md);
      background: var(--bg-card);
      box-shadow: var(--shadow-xl);
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 300px;
      max-width: 400px;
      animation: slideInRight 0.4s ease;
      border-left: 4px solid var(--primary);
      font-size: 0.88rem;
    }

    .toast-msg.success {
      border-left-color: var(--success);
    }

    .toast-msg.error {
      border-left-color: var(--danger);
    }

    .toast-msg.warning {
      border-left-color: var(--warning);
    }

    .toast-msg .toast-icon {
      font-size: 1.1rem;
      flex-shrink: 0;
    }

    .toast-msg.success .toast-icon {
      color: var(--success);
    }

    .toast-msg.error .toast-icon {
      color: var(--danger);
    }

    .toast-msg .toast-close {
      margin-left: auto;
      background: none;
      border: none;
      color: var(--text-muted);
      cursor: pointer;
      font-size: 1rem;
      padding: 2px;
    }

    @keyframes slideInRight {
      from {
        opacity: 0;
        transform: translateX(100px);
      }

      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    @keyframes slideOutRight {
      from {
        opacity: 1;
        transform: translateX(0);
      }

      to {
        opacity: 0;
        transform: translateX(100px);
      }
    }

    /* ====== CHATBOT ICON ====== */
    .chatbot-icon {
      position: fixed;
      bottom: 24px;
      right: 24px;
      width: 56px;
      height: 56px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--primary), #7C3AED);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
      cursor: pointer;
      box-shadow: 0 6px 20px rgba(37, 99, 235, 0.35);
      z-index: 998;
      border: none;
      transition: all var(--transition-normal);
    }

    .chatbot-icon:hover {
      transform: scale(1.08) translateY(-2px);
      box-shadow: 0 8px 28px rgba(37, 99, 235, 0.45);
    }

    .chatbot-tooltip {
      position: absolute;
      bottom: 64px;
      right: 0;
      background: var(--bg-card);
      color: var(--text-primary);
      padding: 10px 16px;
      border-radius: var(--radius-md);
      box-shadow: var(--shadow-lg);
      font-size: 0.82rem;
      white-space: nowrap;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.2s;
    }

    .chatbot-icon:hover .chatbot-tooltip {
      opacity: 1;
    }

    @media (max-width: 992px) {

      .nav-links,
      .cat-dropdown,
      .nav-search,
      .writer-cta {
        display: none !important;
      }

      .hamburger {
        display: flex;
      }
    }

    @media (max-width: 576px) {
      .nav-container {
        padding: 0 16px;
        gap: 12px;
      }

      .nav-logo .logo-text {
        font-size: 1.2rem;
      }

      .chatbot-icon {
        bottom: 16px;
        right: 16px;
        width: 50px;
        height: 50px;
        font-size: 1.2rem;
      }
    }

    /* ====== BOOK CARD BADGES ====== */
    .book-badge-wrap {
      position: absolute;
      top: 10px;
      left: 10px;
      display: flex;
      flex-direction: column;
      gap: 5px;
      z-index: 3;
    }

    .book-badge-tag {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 3px 9px;
      border-radius: 6px;
      font-size: 0.68rem;
      font-weight: 700;
      backdrop-filter: blur(6px);
      line-height: 1.3;
      white-space: nowrap;
    }

    .badge-read {
      background: rgba(16, 185, 129, 0.88);
      color: #fff;
    }

    .badge-premium {
      background: linear-gradient(135deg, #F59E0B, #EF4444);
      color: #fff;
    }

    .badge-purchase {
      background: rgba(100, 116, 139, 0.82);
      color: #fff;
    }
  </style>
</head>

<body>

  <!-- Toast Container -->
  <div class="toast-container" id="toastContainer"></div>

  <!-- === MAIN NAVBAR === -->
  <nav class="main-nav" id="mainNav">
    <div class="nav-container">
      <a href="../pages/home.php" class="nav-logo">
        <div class="logo-icon"><i class="fas fa-book-open"></i></div>
        <div class="logo-text">Read<span>ify</span></div>
      </a>

      <ul class="nav-links">
        <li><a href="../pages/home.php">Home</a></li>
        <li><a href="../pages/books.php">Books</a></li>
        <li><a href="../pages/library.php">My Library</a></li>
        <li>
          <div class="cat-dropdown">
            <button class="cat-trigger">Categories <i class="fas fa-chevron-down"
                style="font-size:0.65rem;"></i></button>
            <div class="cat-menu">
              <?php foreach ($cat_list as $cat): ?>
                <a href="../pages/books.php?category=<?= urlencode($cat); ?>"><?= htmlspecialchars($cat); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        </li>
        <li><a href="../pages/about_us.php">About</a></li>
        <li><a href="../pages/contact.php">Contact</a></li>
      </ul>



      <div class="nav-actions">
        <button class="theme-toggle" id="themeToggle" title="Toggle Dark Mode">
          <i class="fas fa-moon"></i>
        </button>

        <a href="../writer/register.php" class="writer-cta"><i class="fas fa-pen-nib"></i> Start Writing</a>

        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="../pages/wishlist.php" class="nav-action-btn" title="Wishlist">
            <i class="far fa-heart"></i>
            <?php if ($wishCount > 0): ?><span class="badge-count" id="wishBadge"><?= $wishCount; ?></span><?php endif; ?>
          </a>
          <a href="../pages/cart.php" class="nav-action-btn" title="Cart">
            <i class="fas fa-shopping-bag"></i>
            <?php if ($cartCount > 0): ?><span class="badge-count" id="cartBadge"><?= $cartCount; ?></span><?php endif; ?>
          </a>
          <!-- Notification Bell -->
          <div class="notif-menu" style="position:relative;">
            <button class="nav-action-btn" title="Notifications" id="notifBtn">
              <i class="fas fa-bell"></i>
              <?php if ($notifCount > 0): ?><span class="badge-count"
                  id="notifBadge"><?= $notifCount; ?></span><?php endif; ?>
            </button>
            <div class="notif-dropdown" id="notifDropdown"
              style="display:none;position:absolute;right:0;top:48px;width:340px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:var(--radius-lg);box-shadow:var(--shadow-xl);z-index:999;overflow:hidden;">
              <div
                style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                <span style="font-weight:700;font-size:0.92rem;">Notifications</span>
                <?php if ($notifCount > 0): ?><button onclick="markAllRead()"
                    style="font-size:0.75rem;color:var(--primary);background:none;border:none;cursor:pointer;font-weight:600;">Mark
                    all read</button><?php endif; ?>
              </div>
              <div style="max-height:320px;overflow-y:auto;">
                <?php if (!empty($notifications)):
                  foreach ($notifications as $nf): ?>
                    <div class="notif-item"
                      style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;gap:10px;align-items:flex-start;<?= $nf['is_read'] ? '' : 'background:rgba(37,99,235,0.04);'; ?>">
                      <div
                        style="width:32px;height:32px;border-radius:50%;background:<?= $nf['type'] === 'success' ? '#D1FAE5' : ($nf['type'] === 'warning' ? '#FEF3C7' : '#EFF6FF'); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas <?= $nf['type'] === 'success' ? 'fa-check' : ($nf['type'] === 'warning' ? 'fa-exclamation' : 'fa-info'); ?>"
                          style="font-size:0.7rem;color:<?= $nf['type'] === 'success' ? '#059669' : ($nf['type'] === 'warning' ? '#D97706' : '#2563EB'); ?>;"></i>
                      </div>
                      <div style="flex:1;min-width:0;">
                        <div style="font-size:0.82rem;font-weight:600;"><?= htmlspecialchars($nf['title']); ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">
                          <?= htmlspecialchars(substr($nf['message'], 0, 80)); ?>
                        </div>
                        <div style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;">
                          <?= date('M d, g:i A', strtotime($nf['created_at'])); ?>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; else: ?>
                  <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:0.85rem;"><i
                      class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No
                    notifications</div>
                <?php endif; ?>
              </div>
              <a href="../pages/notifications.php"
                style="display:block;padding:12px 16px;text-align:center;font-size:0.82rem;font-weight:600;color:var(--primary);border-top:1px solid var(--border-color);text-decoration:none;transition:background 0.2s;">View
                All Notifications</a>
            </div>
          </div>
          <div class="user-menu">
            <button class="nav-action-btn" title="Account">
              <?php if (!empty($_SESSION['profile_image'])): ?>
                <img src="../uploads/profiles/<?= htmlspecialchars($_SESSION['profile_image']); ?>"
                  style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
              <?php else: ?>
                <i class="fas fa-user-circle"></i>
              <?php endif; ?>
            </button>
            <div class="user-dropdown">
              <div class="user-dropdown-inner">
                <div class="user-dropdown-header">
                  <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></div>
                </div>
                <a href="../pages/profile.php"><i class="fas fa-user"></i> My Profile</a>
                <!-- <a href="../pages/profile.php?tab=orders"><i class="fas fa-box"></i> My Orders</a> -->
                <a href="../pages/library.php"><i class="fas fa-book-reader"></i> My Library</a>
                <a href="../pages/subscription.php"><i class="fas fa-crown"></i> Subscription</a>
                <a href="../pages/wishlist.php"><i class="far fa-heart"></i> Wishlist</a>
                <a href="../pages/notifications.php"><i class="fas fa-bell"></i> Notifications</a>
                <a href="../pages/feedback.php"><i class="fas fa-star"></i> Leave Feedback</a>

                <div class="divider"></div>
                <a href="../user/logout.php" style="color:var(--danger);"><i class="fas fa-sign-out-alt"
                    style="color:var(--danger);"></i> Logout</a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="nav-auth">
            <a href="../user/login.php" class="btn btn-ghost btn-sm">Log in</a>
            <a href="../user/signup.php" class="btn btn-primary btn-sm" style="color: #fff;">Sign up</a>
          </div>
        <?php endif; ?>
      </div>

      <button class="hamburger" id="hamburger"><span></span><span></span><span></span></button>
    </div>
  </nav>

  <!-- Mobile Drawer -->
  <div class="mobile-drawer" id="mobileDrawer">
    <div class="mobile-search"><input type="text" id="mobileSearch" placeholder="Search books, authors..."
        autocomplete="off"></div>
    <ul class="mobile-links">
      <li><a href="../pages/home.php"><i class="fas fa-home"></i> Home</a></li>
      <li><a href="../pages/books.php"><i class="fas fa-book"></i> Books</a></li>
      <li><a href="../pages/library.php"><i class="fas fa-book-reader"></i> My Library</a></li>
      <?php foreach ($cat_list as $cat): ?>
        <li><a href="../pages/books.php?category=<?= urlencode($cat); ?>"><i class="fas fa-angle-right"></i>
            <?= htmlspecialchars($cat); ?></a></li>
      <?php endforeach; ?>
      <li><a href="../pages/about_us.php"><i class="fas fa-info-circle"></i> About Us</a></li>
      <li><a href="../pages/contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
      <?php if (isset($_SESSION['user_id'])): ?>
        <li><a href="../pages/cart.php"><i class="fas fa-shopping-bag"></i> Cart (<?= $cartCount; ?>)</a></li>
        <li><a href="../pages/wishlist.php"><i class="fas fa-heart"></i> Wishlist</a></li>
        <li><a href="../pages/profile.php"><i class="fas fa-user"></i> My Profile</a></li>
        <li><a href="../pages/profile.php?tab=library"><i class="fas fa-book-reader"></i> My Library</a></li>
        <li><a href="../pages/subscription.php"><i class="fas fa-crown"></i> Subscription</a></li>
        <li><a href="../pages/profile.php?tab=orders"><i class="fas fa-box"></i> Orders</a></li>
        <li><a href="../user/logout.php" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
      <?php else: ?>
        <li><a href="../user/login.php"><i class="fas fa-sign-in-alt"></i> Log in</a></li>
        <li><a href="../user/signup.php"><i class="fas fa-user-plus"></i> Sign up</a></li>
      <?php endif; ?>
      <li><a href="../writer/register.php"><i class="fas fa-pen-nib"></i> Become a Writer</a></li>
    </ul>
  </div>

  <div class="nav-spacer"></div>

  <!-- Scroll to Top Button -->
  <button class="scroll-top-btn" id="scrollTopBtn" title="Scroll to Top" style="display:none;">
    <i class="fas fa-arrow-up"></i>
  </button>

  <!-- Chatbot Icon -->
  <button class="chatbot-icon" id="chatbotBtn" title="Chat with us">
    <i class="fas fa-comment-dots"></i>
    <div class="chatbot-tooltip">Need help? Chat with us!</div>
  </button>

  <style>
    .scroll-top-btn {
      position: fixed;
      bottom: 90px;
      right: 24px;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--primary), #7C3AED);
      color: #fff;
      border: none;
      cursor: pointer;
      font-size: 1rem;
      z-index: 997;
      box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
      transition: all var(--transition-normal);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .scroll-top-btn:hover {
      transform: scale(1.08) translateY(-2px);
      box-shadow: 0 6px 20px rgba(37, 99, 235, 0.45);
    }

    @media (max-width: 576px) {
      .scroll-top-btn {
        bottom: 74px;
        right: 16px;
        width: 40px;
        height: 40px;
      }
    }
  </style>

  <!-- Chatbot Window -->
  <div class="chatbot-window" id="chatbotWindow">
    <div class="cb-header">
      <div style="display:flex;align-items:center;gap:10px;">
        <div
          style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;">
          <i class="fas fa-robot"></i>
        </div>
        <div>
          <div style="font-weight:600;font-size:0.9rem;">Readify Bot</div>
          <div style="font-size:0.7rem;opacity:0.8;">Online • Book Assistant</div>
        </div>
      </div>
      <button class="cb-close" id="cbClose"><i class="fas fa-times"></i></button>
    </div>
    <div class="cb-messages" id="cbMessages">
      <div class="cb-msg bot">
        <div class="cb-bubble">Hello! 👋 I'm the Readify Book Assistant. How can I help you today?</div>
      </div>
      <div class="cb-quick-btns">
        <button onclick="sendQuick('Show me best sellers')">🏆 Best Sellers</button>
        <button onclick="sendQuick('What are the new arrivals?')">✨ New Arrivals</button>
        <button onclick="sendQuick('Show me categories')">📚 Categories</button>
        <button onclick="sendQuick('Recommend me some books')">⭐ Recommendations</button>
      </div>
    </div>
    <div class="cb-input">
      <input type="text" id="cbInput" placeholder="Ask about books, authors, prices..." autocomplete="off">
      <button id="cbSend"><i class="fas fa-paper-plane"></i></button>
    </div>
  </div>

  <style>
    .chatbot-window {
      position: fixed;
      bottom: 90px;
      right: 24px;
      width: 370px;
      max-height: 520px;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
      z-index: 9999;
      display: none;
      flex-direction: column;
      overflow: hidden;
      animation: fadeInUp 0.3s ease;
    }

    .chatbot-window.open {
      display: flex;
    }

    .cb-header {
      background: linear-gradient(135deg, #2563EB, #7C3AED);
      color: #fff;
      padding: 14px 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .cb-close {
      background: none;
      border: none;
      color: #fff;
      font-size: 1.1rem;
      cursor: pointer;
      opacity: 0.7;
      transition: opacity 0.2s;
    }

    .cb-close:hover {
      opacity: 1;
    }

    .cb-messages {
      flex: 1;
      overflow-y: auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
      max-height: 360px;
      min-height: 260px;
    }

    .cb-msg {
      display: flex;
    }

    .cb-msg.bot {
      justify-content: flex-start;
    }

    .cb-msg.user {
      justify-content: flex-end;
    }

    .cb-bubble {
      max-width: 82%;
      padding: 10px 14px;
      border-radius: 12px;
      font-size: 0.85rem;
      line-height: 1.5;
      white-space: pre-wrap;
    }

    .cb-msg.bot .cb-bubble {
      background: var(--gray-100);
      color: var(--text-primary);
      border-bottom-left-radius: 4px;
    }

    .cb-msg.user .cb-bubble {
      background: linear-gradient(135deg, #2563EB, #7C3AED);
      color: #fff;
      border-bottom-right-radius: 4px;
    }

    .cb-quick-btns {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    .cb-quick-btns button {
      padding: 6px 12px;
      border-radius: var(--radius-full);
      border: 1px solid var(--border-color);
      background: var(--bg-secondary);
      color: var(--text-primary);
      font-size: 0.75rem;
      cursor: pointer;
      transition: all 0.2s;
      font-family: var(--font-sans);
    }

    .cb-quick-btns button:hover {
      background: var(--primary-50);
      border-color: var(--primary);
      color: var(--primary);
    }

    .cb-input {
      display: flex;
      gap: 8px;
      padding: 12px 16px;
      border-top: 1px solid var(--border-color);
    }

    .cb-input input {
      flex: 1;
      border: 1.5px solid var(--border-color);
      border-radius: var(--radius-full);
      padding: 10px 16px;
      font-size: 0.85rem;
      font-family: var(--font-sans);
      outline: none;
      background: var(--bg-secondary);
      color: var(--text-primary);
    }

    .cb-input input:focus {
      border-color: var(--primary);
    }

    .cb-input button {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, #2563EB, #7C3AED);
      color: #fff;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.2s;
    }

    .cb-input button:hover {
      transform: scale(1.05);
    }

    .typing-dots {
      display: flex;
      gap: 4px;
      padding: 8px 14px;
    }

    .typing-dots span {
      width: 6px;
      height: 6px;
      background: var(--text-muted);
      border-radius: 50%;
      animation: typingBounce 1.4s infinite;
    }

    .typing-dots span:nth-child(2) {
      animation-delay: 0.2s;
    }

    .typing-dots span:nth-child(3) {
      animation-delay: 0.4s;
    }

    @keyframes typingBounce {

      0%,
      60%,
      100% {
        transform: translateY(0);
      }

      30% {
        transform: translateY(-6px);
      }
    }

    @media(max-width:576px) {
      .chatbot-window {
        bottom: 72px;
        right: 8px;
        left: 8px;
        width: auto;
      }
    }
  </style>

  <script>
    // ===== SCROLL =====
    const mainNav = document.getElementById('mainNav');
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    window.addEventListener('scroll', () => {
      mainNav.classList.toggle('scrolled', window.scrollY > 10);
      if (scrollTopBtn) scrollTopBtn.style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
    if (scrollTopBtn) {
      scrollTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }

    // ===== DARK MODE =====
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = themeToggle.querySelector('i');
    const savedTheme = localStorage.getItem('readify-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    if (savedTheme === 'dark') themeIcon.classList.replace('fa-moon', 'fa-sun');
    themeToggle.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('readify-theme', next);
      themeIcon.classList.toggle('fa-moon', next === 'light');
      themeIcon.classList.toggle('fa-sun', next === 'dark');
    });

    // ===== LIVE SEARCH (HERO SEARCH BAR) =====
    let heroSearchTimeout, heroIdx = -1;
    function initHeroSearch() {
      const input = document.querySelector('.hero-search-input');
      const results = document.querySelector('.hero-search-results');
      if (!input || !results) return;
      input.addEventListener('input', function () {
        clearTimeout(heroSearchTimeout);
        const q = this.value.trim();
        if (q.length < 1) { results.classList.remove('show'); results.innerHTML = ''; return; }
        heroSearchTimeout = setTimeout(() => {
          fetch('../includes/header.php?q=' + encodeURIComponent(q))
            .then(r => r.text()).then(html => { results.innerHTML = html; results.classList.add('show'); heroIdx = -1; });
        }, 250);
      });
      input.addEventListener('keydown', function (e) {
        const items = results.querySelectorAll('a.search-item');
        if (!items.length) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); heroIdx = (heroIdx + 1) % items.length; items.forEach(i => i.classList.remove('active')); if (items[heroIdx]) items[heroIdx].classList.add('active'); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); heroIdx = (heroIdx - 1 + items.length) % items.length; items.forEach(i => i.classList.remove('active')); if (items[heroIdx]) items[heroIdx].classList.add('active'); }
        else if (e.key === 'Enter') { e.preventDefault(); if (heroIdx > -1 && items[heroIdx]) window.location.href = items[heroIdx].href; else if (this.value.trim()) window.location.href = '../pages/books.php?search=' + encodeURIComponent(this.value.trim()); }
      });
      document.addEventListener('click', e => { if (!e.target.closest('.hero-search-wrap')) { results.classList.remove('show'); } });
    }
    document.addEventListener('DOMContentLoaded', initHeroSearch);

    // ===== MOBILE MENU =====
    const hamburger = document.getElementById('hamburger');
    const drawer = document.getElementById('mobileDrawer');
    hamburger.addEventListener('click', () => { hamburger.classList.toggle('active'); drawer.classList.toggle('active'); document.body.style.overflow = drawer.classList.contains('active') ? 'hidden' : ''; });

    // ===== TOAST SYSTEM =====
    function showToast(message, type = 'success', duration = 4000) {
      const container = document.getElementById('toastContainer');
      const toast = document.createElement('div');
      toast.className = 'toast-msg ' + type;
      const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
      toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + ' toast-icon"></i><span>' + message + '</span><button class="toast-close" onclick="this.parentElement.remove();">&times;</button>';
      container.appendChild(toast);
      setTimeout(() => { toast.style.animation = 'slideOutRight 0.3s ease forwards'; setTimeout(() => toast.remove(), 300); }, duration);
    }

    // ===== WISHLIST AJAX =====
    function toggleWishlist(bookId, btn) {
      fetch('../includes/ajax_wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'book_id=' + bookId
      }).then(r => r.json()).then(data => {
        if (data.status === 'login_required') { window.location.href = '../user/login.php'; return; }
        if (btn) {
          const icon = btn.querySelector('i');
          if (data.action === 'added') { icon.classList.replace('far', 'fas'); icon.style.color = 'var(--danger)'; showToast('Added to wishlist', 'success'); }
          else { icon.classList.replace('fas', 'far'); icon.style.color = ''; showToast('Removed from wishlist', 'info'); }
        }
        const badge = document.getElementById('wishBadge');
        if (badge) badge.textContent = data.count;
      }).catch(() => showToast('Something went wrong', 'error'));
    }

    // ===== ADD TO CART AJAX =====
    function addToCartAjax(bookId) {
      fetch('../includes/ajax_cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'book_id=' + bookId + '&action=add'
      }).then(r => r.json()).then(data => {
        if (data.status === 'login_required') { window.location.href = '../user/login.php'; return; }
        showToast('Added to cart!', 'success');
        const badge = document.getElementById('cartBadge');
        if (badge) badge.textContent = data.count;
        else location.reload();
      }).catch(() => showToast('Failed to add to cart', 'error'));
    }

    // ===== NOTIFICATIONS WITH AJAX POLLING =====
    const notifBtn = document.getElementById('notifBtn');
    const notifDrop = document.getElementById('notifDropdown');
    if (notifBtn && notifDrop) {
      notifBtn.addEventListener('click', (e) => { e.stopPropagation(); notifDrop.style.display = notifDrop.style.display === 'none' ? 'block' : 'none'; });
      document.addEventListener('click', (e) => { if (!e.target.closest('.notif-menu')) notifDrop.style.display = 'none'; });
    }
    function markAllRead() {
      fetch('../includes/mark_notifications.php', { method: 'POST' })
        .then(r => r.json()).then(d => {
          if (d.status === 'ok') {
            const badge = document.getElementById('notifBadge');
            if (badge) badge.remove();
            document.querySelectorAll('.notif-item').forEach(i => i.style.background = '');
            showToast('All notifications marked as read', 'info');
            // Refresh dropdown
            refreshNotifications();
          }
        }).catch(() => { });
    }

    // AJAX Polling — refresh notifications every 5 seconds
    let lastNotifCount = <?= isset($_SESSION['user_id']) ? $notifCount : 0 ?>;
    function refreshNotifications() {
      fetch('../includes/ajax_notifications.php')
        .then(r => r.json())
        .then(data => {
          // Update badge
          let badge = document.getElementById('notifBadge');
          if (data.count > 0) {
            if (!badge) {
              badge = document.createElement('span');
              badge.className = 'badge-count';
              badge.id = 'notifBadge';
              if (notifBtn) notifBtn.appendChild(badge);
            }
            badge.textContent = data.count;
          } else {
            if (badge) badge.remove();
          }

          // Show toast + play sound for new notifications
          if (data.count > lastNotifCount && lastNotifCount >= 0) {
            const newCount = data.count - lastNotifCount;
            if (newCount > 0 && lastNotifCount > 0) {
              showToast('You have ' + newCount + ' new notification' + (newCount > 1 ? 's' : '') + '! 🔔', 'info');
              // Play notification sound
              try {
                const notifSound = new Audio('../assets/sound/notication.wav');
                notifSound.volume = 0.5;
                notifSound.play().catch(() => { });
              } catch (e) { }
            }
          }
          lastNotifCount = data.count;

          // Update dropdown content
          if (notifDrop) {
            const iconMap = { 'success': 'fa-check-circle', 'info': 'fa-info-circle', 'warning': 'fa-exclamation-triangle', 'order': 'fa-box', 'payment': 'fa-credit-card' };
            const colorMap = { 'success': '#059669', 'info': '#2563EB', 'warning': '#D97706', 'order': '#6366F1', 'payment': '#059669' };
            const bgMap = { 'success': '#D1FAE5', 'info': '#EFF6FF', 'warning': '#FEF3C7', 'order': 'rgba(99,102,241,0.15)', 'payment': '#D1FAE5' };

            let html = '<div style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">';
            html += '<span style="font-weight:700;font-size:0.92rem;">Notifications</span>';
            if (data.count > 0) html += '<button onclick="markAllRead()" style="font-size:0.75rem;color:var(--primary);background:none;border:none;cursor:pointer;font-weight:600;">Mark all read</button>';
            html += '</div><div style="max-height:320px;overflow-y:auto;">';

            if (data.notifications.length > 0) {
              data.notifications.forEach(n => {
                const type = n.type || 'info';
                const icon = iconMap[type] || 'fa-bell';
                const color = colorMap[type] || '#2563EB';
                const bg = bgMap[type] || '#EFF6FF';
                const unreadBg = !n.is_read ? 'background:rgba(37,99,235,0.04);' : '';
                html += '<div class="notif-item" style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;gap:10px;align-items:flex-start;' + unreadBg + '">';
                html += '<div style="width:32px;height:32px;border-radius:50%;background:' + bg + ';display:flex;align-items:center;justify-content:center;flex-shrink:0;">';
                html += '<i class="fas ' + icon + '" style="font-size:0.7rem;color:' + color + ';"></i></div>';
                html += '<div style="flex:1;min-width:0;">';
                html += '<div style="font-size:0.82rem;font-weight:600;">' + escapeHtml(n.title) + '</div>';
                html += '<div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">' + escapeHtml((n.message || '').substring(0, 80)) + '</div>';
                html += '<div style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;">' + escapeHtml(n.time_ago) + '</div>';
                html += '</div></div>';
              });
            } else {
              html += '<div style="padding:32px;text-align:center;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No notifications</div>';
            }

            html += '</div>';
            html += '<a href="../pages/notifications.php" style="display:block;padding:12px 16px;text-align:center;font-size:0.82rem;font-weight:600;color:var(--primary);border-top:1px solid var(--border-color);text-decoration:none;transition:background 0.2s;">View All Notifications</a>';
            notifDrop.innerHTML = html;
          }
        }).catch(() => { });
    }
    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str;
      return div.innerHTML;
    }

    // Start polling (only if user is logged in)
    <?php if (isset($_SESSION['user_id'])): ?>
      setInterval(refreshNotifications, 5000);
    <?php endif; ?>

    // ===== USER ID INJECTION =====
    const READIFY_USER_ID = <?= isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0 ?>;

    // ===== CHATBOT =====
    const cbBtn = document.getElementById('chatbotBtn');
    const cbWindow = document.getElementById('chatbotWindow');
    const cbClose = document.getElementById('cbClose');
    const cbInput = document.getElementById('cbInput');
    const cbSend = document.getElementById('cbSend');
    const cbMessages = document.getElementById('cbMessages');

    cbBtn.addEventListener('click', () => { cbWindow.classList.toggle('open'); if (cbWindow.classList.contains('open')) cbInput.focus(); });
    cbClose.addEventListener('click', () => { cbWindow.classList.remove('open'); });

    function sendQuick(msg) { cbInput.value = msg; sendChatMessage(); }

    cbSend.addEventListener('click', sendChatMessage);
    cbInput.addEventListener('keydown', e => { if (e.key === 'Enter') sendChatMessage(); });

    function sendChatMessage() {
      const msg = cbInput.value.trim();
      if (!msg) return;
      addChatMsg(msg, 'user');
      cbInput.value = '';
      // Show typing
      const typing = document.createElement('div');
      typing.className = 'cb-msg bot'; typing.id = 'cbTyping';
      typing.innerHTML = '<div class="cb-bubble"><div class="typing-dots"><span></span><span></span><span></span></div></div>';
      cbMessages.appendChild(typing);
      cbMessages.scrollTop = cbMessages.scrollHeight;

      fetch('../includes/chatbot_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'message=' + encodeURIComponent(msg) + '&user_id=' + READIFY_USER_ID
      }).then(r => r.json()).then(data => {
        const t = document.getElementById('cbTyping');
        if (t) t.remove();
        addChatMsg(data.reply, 'bot');
      }).catch(() => {
        const t = document.getElementById('cbTyping');
        if (t) t.remove();
        addChatMsg('Sorry, something went wrong. Please try again.', 'bot');
      });
    }

    function addChatMsg(text, sender) {
      const div = document.createElement('div');
      div.className = 'cb-msg ' + sender;
      div.innerHTML = '<div class="cb-bubble">' + text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>') + '</div>';
      cbMessages.appendChild(div);
      cbMessages.scrollTop = cbMessages.scrollHeight;
    }
  </script>