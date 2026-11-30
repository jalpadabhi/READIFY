<?php
session_start();
include("../includes/db.php");
if (!isset($_SESSION['user_id'])) {
  header("Location: ../user/login.php");
  exit;
}
$user_id = $_SESSION['user_id'];

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
$tab = $_GET['tab'] ?? 'overview';

// Get order counts
$orderCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM orders WHERE user_id=$user_id"))['c'];
$wishCount = 0;
$wcr = mysqli_query($conn, "SELECT COUNT(*) as c FROM wishlist WHERE user_id=$user_id");
if ($wcr)
  $wishCount = mysqli_fetch_assoc($wcr)['c'];

// Get library count
$libCount = 0;
$lcr = mysqli_query($conn, "SELECT COUNT(*) as c FROM user_library WHERE user_id=$user_id");
if ($lcr)
  $libCount = mysqli_fetch_assoc($lcr)['c'];

include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — Readify</title>
  <style>
    .profile-page {
      padding: 40px 0 64px;
    }

    .profile-grid {
      display: grid;
      grid-template-columns: 280px 1fr;
      gap: 32px;
    }

    .profile-sidebar {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-lg);
      overflow: hidden;
    }

    .profile-header {
      padding: 32px 24px;
      text-align: center;
      border-bottom: 1px solid var(--border-color);
    }

    .profile-avatar {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      margin: 0 auto 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      font-weight: 700;
      background: linear-gradient(135deg, #2563EB, #7C3AED);
      color: #fff;
      overflow: hidden;
    }

    .profile-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .profile-header h3 {
      margin-bottom: 4px;
      font-size: 1.1rem;
    }

    .profile-header p {
      font-size: 0.82rem;
      color: var(--text-muted);
    }

    .stats-row {
      display: flex;
      justify-content: center;
      gap: 24px;
      margin-top: 12px;
    }

    .stats-row .stat {
      text-align: center;
    }

    .stats-row .stat .num {
      font-size: 1.1rem;
      font-weight: 700;
    }

    .stats-row .stat .label {
      font-size: 0.7rem;
      color: var(--text-muted);
    }

    .profile-nav {
      list-style: none;
      padding: 12px 0;
    }

    .profile-nav li a {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 24px;
      font-size: 0.88rem;
      color: var(--text-secondary);
      text-decoration: none;
      transition: all 0.2s;
      border-left: 3px solid transparent;
    }

    .profile-nav li a:hover,
    .profile-nav li a.active {
      color: var(--primary);
      background: rgba(37, 99, 235, 0.04);
      border-left-color: var(--primary);
    }

    .profile-nav li a i {
      width: 18px;
      text-align: center;
    }

    .profile-content {
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-lg);
      padding: 32px;
    }

    .content-header {
      margin-bottom: 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .content-header h2 {
      font-size: 1.3rem;
    }

    .order-card {
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 20px;
      margin-bottom: 12px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: all 0.2s;
    }

    .order-card:hover {
      background: var(--gray-50);
    }

    .order-card .order-id {
      font-weight: 700;
      font-size: 0.95rem;
    }

    .order-card .order-date {
      font-size: 0.82rem;
      color: var(--text-muted);
    }

    .order-card .order-amount {
      font-weight: 700;
      font-size: 1rem;
    }

    .order-actions {
      display: flex;
      gap: 8px;
    }

    .order-actions a {
      padding: 6px 14px;
      border-radius: var(--radius-sm);
      font-size: 0.78rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.2s;
    }

    .order-actions .track-btn {
      background: var(--primary-50);
      color: var(--primary);
    }

    .order-actions .track-btn:hover {
      background: var(--primary);
      color: #fff;
    }

    .empty-state {
      text-align: center;
      padding: 48px;
      color: var(--text-muted);
    }

    .empty-state i {
      font-size: 2.5rem;
      margin-bottom: 12px;
      display: block;
    }

    /* Library styles */
    .last-opened-card {
      background: linear-gradient(135deg, rgba(37, 99, 235, 0.06), rgba(124, 58, 237, 0.06));
      border: 1px solid rgba(37, 99, 235, 0.15);
      border-radius: var(--radius-lg);
      padding: 20px;
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .last-opened-card img {
      width: 50px;
      height: 68px;
      border-radius: 8px;
      object-fit: cover;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .last-opened-card .lo-info h4 {
      font-size: 0.95rem;
      margin-bottom: 2px;
    }

    .last-opened-card .lo-info p {
      font-size: 0.78rem;
      color: var(--text-muted);
    }

    .last-opened-card .lo-badge {
      margin-left: auto;
      padding: 6px 14px;
      background: var(--primary);
      color: #fff;
      border-radius: var(--radius-full);
      font-size: 0.78rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.2s;
    }

    .last-opened-card .lo-badge:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    }

    .library-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
      gap: 16px;
    }

    .lib-card {
      background: var(--bg-secondary);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      overflow: hidden;
      transition: all 0.3s;
    }

    .lib-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
    }

    .lib-card img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      cursor: pointer;
    }

    .lib-card .lib-info {
      padding: 12px;
    }

    .lib-card .lib-info h4 {
      font-size: 0.85rem;
      margin-bottom: 8px;
      line-height: 1.3;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .lib-card .read-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      width: 100%;
      padding: 8px;
      background: linear-gradient(135deg, #059669, #10B981);
      color: #fff;
      border: none;
      border-radius: 6px;
      font-size: 0.78rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none;
      font-family: var(--font-sans);
    }

    .lib-card .read-btn:hover {
      box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
    }

    @media(max-width:992px) {
      .profile-grid {
        grid-template-columns: 1fr;
      }

      .profile-sidebar {
        order: -1;
      }
    }
  </style>
</head>

<body>
  <section class="profile-page">
    <div class="container">
      <div class="profile-grid">
        <div class="profile-sidebar">
          <div class="profile-header">
            <div class="profile-avatar">
              <?php if (!empty($user['profile_image'])): ?><img
                  src="../uploads/profiles/<?= htmlspecialchars($user['profile_image']); ?>"
                  alt=""><?php else: ?><?= strtoupper(substr($user['full_name'], 0, 1)); ?><?php endif; ?>
            </div>
            <h3><?= htmlspecialchars($user['full_name']); ?></h3>
            <p><?= htmlspecialchars($user['email']); ?></p>
            <div class="stats-row">
              <div class="stat">
                <div class="num"><?= $orderCount; ?></div>
                <div class="label">Orders</div>
              </div>
              <div class="stat">
                <div class="num"><?= $wishCount; ?></div>
                <div class="label">Wishlist</div>
              </div>
              <div class="stat">
                <div class="num"><?= $libCount; ?></div>
                <div class="label">Library</div>
              </div>
            </div>
          </div>
          <ul class="profile-nav">
            <li><a href="?tab=overview" class="<?= $tab === 'overview' ? 'active' : ''; ?>"><i class="fas fa-user"></i>
                Overview</a></li>
            <!-- <li><a href="?tab=orders" class="<?= $tab === 'orders' ? 'active' : ''; ?>"><i class="fas fa-box"></i> My
                Orders</a></li> -->
            <li><a href="library.php" class="<?= $tab === 'library' ? 'active' : ''; ?>"><i class="fas fa-book-reader"></i> My
                Library</a></li>
            <li><a href="edit_profile.php"><i class="fas fa-pen"></i> Edit Profile</a></li>
            <li><a href="wishlist.php"><i class="far fa-heart"></i> Wishlist</a></li>
            <li><a href="subscription.php"><i class="fas fa-crown"></i> Subscription</a></li>
            <li><a href="../user/logout.php" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </li>
          </ul>
        </div>

        <div class="profile-content">
          <?php if ($tab === 'overview'): ?>
            <div class="content-header">
              <h2>My Profile</h2><a href="edit_profile.php" class="btn btn-primary btn-sm"><i class="fas fa-pen"></i>
                Edit</a>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Full
                  Name</span><strong><?= htmlspecialchars($user['full_name']); ?></strong></div>
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Email</span><strong><?= htmlspecialchars($user['email']); ?></strong>
              </div>
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Mobile</span><strong><?= htmlspecialchars($user['mobile'] ?? '—'); ?></strong>
              </div>
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Total
                  Orders</span><strong><?= $orderCount; ?></strong></div>
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Subscription</span><strong><?php
                  $sp = $user['subscription_plan'] ?? null;
                  $se = $user['subscription_expiry'] ?? null;
                  if ($sp && $se && strtotime($se) > time()) {
                    echo ucfirst($sp) . ' — Expires ' . date('M d, Y', strtotime($se));
                  } else {
                    echo '<span style="color:var(--text-muted);">No active subscription</span>';
                  }
                  ?></strong></div>
              <div style="padding:16px;border:1px solid var(--border-color);border-radius:var(--radius-md);"><span
                  style="font-size:0.78rem;color:var(--text-muted);display:block;margin-bottom:4px;">Library
                  Books</span><strong><?= $libCount; ?></strong></div>
            </div>

          <?php elseif ($tab === 'orders'): ?>
            <div class="content-header">
              <h2>My Orders</h2>
            </div>
            <style>
              .pay-badge {
                padding: 3px 8px;
                border-radius: 12px;
                font-size: 0.68rem;
                font-weight: 700;
                display: inline-block;
                margin-left: 6px;
              }

              .pay-upi {
                background: #EDE9FE;
                color: #7C3AED;
              }

              .pay-cod {
                background: #DBEAFE;
                color: #2563EB;
              }

              .pay-completed {
                color: #059669;
              }

              .pay-pending {
                color: #D97706;
              }
            </style>
            <!-- <?php
            $orders = [];
            $oq = mysqli_query($conn, "SELECT * FROM orders WHERE user_id=$user_id ORDER BY created_at DESC");
            if ($oq)
              while ($o = mysqli_fetch_assoc($oq))
                $orders[] = $o;
            if (empty($orders)): ?>
              <div class="empty-state"><i class="fas fa-box-open"></i>
                <h3>No orders yet</h3>
                <p>Start browsing our collection!</p><a href="books.php" class="btn btn-primary btn-sm"
                  style="margin-top:12px;">Browse Books</a>
              </div>
            <?php else:
              foreach ($orders as $o):
                $oStatus = strtolower($o['status']);
                $orderSt = $o['order_status'] ?? 'PENDING';
                $pMethod = strtolower($o['payment_method'] ?? 'cod');
                $pStatus = strtolower($o['payment_status'] ?? 'pending');
                ?>
                <div class="order-card">
                  <div>
                    <div class="order-id">Order #<?= $o['id']; ?> <span
                        class="pay-badge pay-<?= $pMethod; ?>"><?= strtoupper($pMethod); ?></span></div>
                    <div class="order-date"><?= date('M d, Y h:i A', strtotime($o['created_at'])); ?> · Payment: <span
                        class="pay-<?= $pStatus; ?>"><?= ucfirst($pStatus); ?></span></div>
                  </div>
                  <div class="order-amount">₹<?= number_format($o['total_amount'], 0); ?></div>
                  <span
                    class="badge <?= $oStatus === 'completed' || $oStatus === 'delivered' ? 'badge-success' : ($oStatus === 'shipped' ? 'badge-info' : ($oStatus === 'cancelled' ? 'badge-danger' : 'badge-warning')); ?>"><?= ucfirst($oStatus); ?></span>
                  <div class="order-actions">
                    <?php if ($oStatus === 'delivered' || $oStatus === 'completed'): ?>
                      <span style="font-size:0.82rem;color:#059669;font-weight:600;"><i class="fas fa-check-circle"></i>
                        Delivered<?php if (!empty($o['delivered_date'])): ?> ·
                          <?= date('M d', strtotime($o['delivered_date'])); ?>        <?php endif; ?></span>
                    <?php elseif ($oStatus === 'cancelled'): ?>
                      <span style="font-size:0.82rem;color:#DC2626;font-weight:600;"><i class="fas fa-ban"></i> Cancelled</span>
                    <?php elseif ($oStatus === 'shipped'): ?>
                      <span style="font-size:0.82rem;color:#2563EB;font-weight:600;"><i class="fas fa-shipping-fast"></i> In
                        Transit</span>
                    <?php else: ?>
                      <span style="font-size:0.82rem;color:#D97706;font-weight:600;"><i class="fas fa-clock"></i> Awaiting
                        Shipment</span>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; endif; ?> -->

          <?php elseif ($tab === 'library'): ?>
            <div class="content-header">
              <h2>My Library</h2>
            </div>

            <?php
            // Last opened book
            $lastOpened = null;
            $loq = mysqli_query($conn, "SELECT ul.*, b.title, b.image, b.author, b.id as book_id FROM user_library ul JOIN books b ON ul.book_id = b.id WHERE ul.user_id=$user_id ORDER BY ul.last_opened DESC LIMIT 1");
            if ($loq && mysqli_num_rows($loq) > 0)
              $lastOpened = mysqli_fetch_assoc($loq);

            if ($lastOpened): ?>
              <div class="last-opened-card">
                <img src="<?= htmlspecialchars($lastOpened['image']); ?>" alt=""
                  onerror="this.src='../images/'+this.src.split('/').pop()">
                <div class="lo-info">
                  <h4><?= htmlspecialchars($lastOpened['title']); ?></h4>
                  <p>by <?= htmlspecialchars($lastOpened['author']); ?></p>
                  <p><i class="fas fa-clock"></i> Last opened:
                    <?= date('M d, Y — h:i A', strtotime($lastOpened['last_opened'])); ?></p>
                </div>
                <a href="read_book.php?id=<?= $lastOpened['book_id']; ?>" class="lo-badge"><i
                    class="fas fa-book-reader"></i> Continue Reading</a>
              </div>
            <?php endif; ?>

            <?php
            // All library books
            $libBooks = [];
            $lbq = mysqli_query($conn, "SELECT ul.last_opened, b.* FROM user_library ul JOIN books b ON ul.book_id = b.id WHERE ul.user_id=$user_id ORDER BY ul.last_opened DESC");
            if ($lbq)
              while ($lb = mysqli_fetch_assoc($lbq))
                $libBooks[] = $lb;

            if (empty($libBooks)): ?>
              <div class="empty-state">
                <i class="fas fa-book-reader"></i>
                <h3>Your library is empty</h3>
                <p>Start reading books to add them to your library!</p>
                <a href="books.php?readable=1" class="btn btn-primary btn-sm" style="margin-top:12px;">Browse Readable
                  Books</a>
              </div>
            <?php else: ?>
              <div class="library-grid">
                <?php foreach ($libBooks as $lb):
                  // Check if user PURCHASED this book (for download)
                  $isPurchased = false;
                  $pchk = $conn->prepare("SELECT oi.id FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id=? AND oi.book_id=? AND (o.payment_status='completed' OR o.payment_method='cod') LIMIT 1");
                  $pchk->bind_param("ii", $user_id, $lb['id']);
                  $pchk->execute();
                  $pchk->store_result();
                  $isPurchased = $pchk->num_rows > 0;
                  $pchk->close();
                  $hasPdf = !empty($lb['pdf_file']);
                  ?>
                  <div class="lib-card">
                    <a href="book_details.php?id=<?= $lb['id']; ?>">
                      <img src="<?= htmlspecialchars($lb['image']); ?>" alt="<?= htmlspecialchars($lb['title']); ?>"
                        onerror="this.src='../images/'+this.src.split('/').pop()">
                    </a>
                    <div class="lib-info">
                      <h4><?= htmlspecialchars($lb['title']); ?></h4>
                      <?php if ($hasPdf): ?>
                        <a href="read_book.php?book_id=<?= $lb['id']; ?>" class="read-btn"><i class="fas fa-book-reader"></i>
                          Read</a>
                      <?php endif; ?>
                      <?php if ($isPurchased && $hasPdf): ?>
                        <a href="<?= htmlspecialchars($lb['pdf_file']); ?>" download class="read-btn"
                          style="background:linear-gradient(135deg,#2563EB,#4F46E5);margin-top:6px;"><i
                            class="fas fa-download"></i> Download</a>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
  <?php include "../includes/footer.php"; ?>
</body>

</html>