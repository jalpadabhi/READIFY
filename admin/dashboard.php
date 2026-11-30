<?php
$pageTitle = 'Dashboard';
include("../includes/admin_header.php");

// Stats
$totalUsers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$totalBooks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status != 'deleted'"))['c'];
$totalOrders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM orders"))['c'];
$totalRevenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) as c FROM orders WHERE payment_status='completed'"))['c'];
$pendingWriters = 0;
$pwRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM writer_applications WHERE status='pending'");
if($pwRes) $pendingWriters = mysqli_fetch_assoc($pwRes)['c'];
$totalReviews = 0;
$trr = mysqli_query($conn, "SELECT COUNT(*) as c FROM book_reviews");
if($trr) $totalReviews = mysqli_fetch_assoc($trr)['c'];

// Total writers (approved)
$totalWriters = 0;
$twRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM writer_applications WHERE status='approved'");
if($twRes) $totalWriters = mysqli_fetch_assoc($twRes)['c'];

// Total active subscriptions
$totalSubscriptions = 0;
$tsRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM subscriptions WHERE status='active' AND end_date >= CURDATE()");
if($tsRes) $totalSubscriptions = mysqli_fetch_assoc($tsRes)['c'];

// Total subscription revenue
$totalSubRevenue = 0;
$tsrRes = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) as c FROM subscription_payments WHERE status='completed'");
if($tsrRes) $totalSubRevenue = mysqli_fetch_assoc($tsrRes)['c'];

// Actual readers (users who pressed Read button — tracked in book_reads)
$totalActualReaders = 0;
$tarRes = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as c FROM book_reads");
if($tarRes) $totalActualReaders = mysqli_fetch_assoc($tarRes)['c'];

// New readers this month (from book_reads)
$newReadersMonth = 0;
$nrmRes = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as c FROM book_reads WHERE MONTH(read_at)=MONTH(NOW()) AND YEAR(read_at)=YEAR(NOW())");
if($nrmRes) $newReadersMonth = mysqli_fetch_assoc($nrmRes)['c'];

// Pending counts for admin attention
$pendingBooks = 0;
$pbRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending'");
if($pbRes) $pendingBooks = mysqli_fetch_assoc($pbRes)['c'];
$pendingUpdates = 0;
$puRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending_update'");
if($puRes) $pendingUpdates = mysqli_fetch_assoc($puRes)['c'];
$pendingDeletes = 0;
$pdRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending_delete'");
if($pdRes) $pendingDeletes = mysqli_fetch_assoc($pdRes)['c'];

// #23 — Admin commission earnings: per-book per-writer using current rates
// commission_rate = writer's % (default 20), admin gets (100 - commission_rate)%
$adminCommission = 0;
$commQ = mysqli_query($conn, "SELECT oi.book_id, oi.quantity, oi.price as item_price, b.writer_id, 
    COALESCE(wa.commission_rate, 20) as writer_comm_rate
    FROM order_items oi 
    JOIN books b ON oi.book_id = b.id 
    JOIN orders o ON oi.order_id = o.id 
    LEFT JOIN writer_applications wa ON b.writer_id = wa.id
    WHERE o.payment_status = 'completed'");
if($commQ) {
    while($cr = mysqli_fetch_assoc($commQ)) {
        $bookTotal = $cr['item_price'] * $cr['quantity'];
        $adminCommission += $bookTotal * ((100 - $cr['writer_comm_rate']) / 100);
    }
}
$adminCommission = round($adminCommission, 2);
if($adminCommission < 0) $adminCommission = 0;

// Total writer earnings from book buys (for charts)
$totalWriterBuyEarnings = 0;
$twbeQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) as c FROM writer_wallet");
if($twbeQ) $totalWriterBuyEarnings = round(mysqli_fetch_assoc($twbeQ)['c'], 2);

// Recent orders
$recentOrders = [];
$rq = mysqli_query($conn, "SELECT o.*, u.full_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 8");
if($rq) while($r = mysqli_fetch_assoc($rq)) $recentOrders[] = $r;

// Recent users
$recentUsers = [];
$ru = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC LIMIT 6");
if($ru) while($r = mysqli_fetch_assoc($ru)) $recentUsers[] = $r;

// Monthly revenue for Chart.js (last 6 months) — #11
$chartLabels = []; $chartAdminBuyEarn = []; $chartAdminSubEarn = []; $chartAdminTotal = [];
for($i=5; $i>=0; $i--) {
  $m = date('Y-m', strtotime("-$i month"));
  $chartLabels[] = date('M', strtotime("-$i month"));
  
  // Admin buy earnings this month = total order amount - writer wallet amounts
  $adminMonthBuy = 0;
  $amcQ = mysqli_query($conn, "SELECT oi.quantity, oi.price as item_price, COALESCE(wa.commission_rate, 20) as writer_comm_rate
      FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id
      LEFT JOIN writer_applications wa ON b.writer_id = wa.id
      WHERE DATE_FORMAT(o.created_at,'%Y-%m')='$m' AND o.payment_status='completed'");
  if($amcQ) while($amc = mysqli_fetch_assoc($amcQ)) $adminMonthBuy += ($amc['item_price'] * $amc['quantity']) * ((100 - $amc['writer_comm_rate']) / 100);
  
  // Admin subscription earnings this month = sub payments - writer sub earnings
  $subPayMonth = 0;
  $subQ = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) as r FROM subscription_payments WHERE DATE_FORMAT(created_at,'%Y-%m')='$m' AND status='completed'");
  if($subQ) { $subR = mysqli_fetch_assoc($subQ); $subPayMonth = $subR ? round($subR['r'], 0) : 0; }
  
  $writerSubMonth = 0;
  $wsmQ = mysqli_query($conn, "SELECT COALESCE(SUM(earning_amount),0) as r FROM writer_earnings WHERE DATE_FORMAT(created_at,'%Y-%m')='$m'");
  if($wsmQ) { $wsmR = mysqli_fetch_assoc($wsmQ); $writerSubMonth = $wsmR ? round($wsmR['r'], 0) : 0; }
  
  $adminSubEarn = $subPayMonth - $writerSubMonth;
  if($adminSubEarn < 0) $adminSubEarn = 0;
  
  $chartAdminBuyEarn[] = round($adminMonthBuy, 0);
  $chartAdminSubEarn[] = round($adminSubEarn, 0);
  $chartAdminTotal[] = round($adminMonthBuy + $adminSubEarn, 0);
}

// Category revenue for bar chart
$catLabels = []; $catRevenue = [];
$cq = mysqli_query($conn, "SELECT b.category, COALESCE(SUM(oi.price * oi.quantity),0) as rev FROM order_items oi JOIN books b ON oi.book_id=b.id JOIN orders o ON oi.order_id=o.id GROUP BY b.category ORDER BY rev DESC LIMIT 8");
if($cq) while($cr = mysqli_fetch_assoc($cq)) { $catLabels[] = $cr['category']; $catRevenue[] = round($cr['rev']); }

// Revenue by writer (top 6 writers)
$writerLabels = []; $writerRevenue = [];
$wrq = mysqli_query($conn, "SELECT wa.full_name, COALESCE(SUM(oi.price * oi.quantity),0) as rev FROM order_items oi JOIN books b ON oi.book_id=b.id JOIN orders o ON oi.order_id=o.id JOIN writer_applications wa ON b.writer_id=wa.id GROUP BY wa.id ORDER BY rev DESC LIMIT 6");
if($wrq) while($wr = mysqli_fetch_assoc($wrq)) { $writerLabels[] = $wr['full_name']; $writerRevenue[] = round($wr['rev']); }

// Top selling books
$topBooks = [];
$tbq = mysqli_query($conn, "SELECT * FROM books WHERE status='approved' ORDER BY purchase_count DESC LIMIT 5");
if($tbq) while($tb = mysqli_fetch_assoc($tbq)) $topBooks[] = $tb;

// Top books chart data (for bar chart)
$topBookChartLabels = []; $topBookChartSales = [];
foreach($topBooks as $tb) {
  $topBookChartLabels[] = mb_substr($tb['title'], 0, 20);
  $topBookChartSales[] = intval($tb['purchase_count']);
}

// Writer-wise sales chart data
$writerSalesLabels = []; $writerSalesData = [];
$wsq = mysqli_query($conn, "SELECT wa.full_name, COALESCE(SUM(b.purchase_count),0) as total_sales FROM books b JOIN writer_applications wa ON b.writer_id=wa.id WHERE b.status='approved' GROUP BY wa.id ORDER BY total_sales DESC LIMIT 8");
if($wsq) while($ws = mysqli_fetch_assoc($wsq)) { $writerSalesLabels[] = $ws['full_name']; $writerSalesData[] = intval($ws['total_sales']); }

// New users this month
$newUsersMonth = 0;
$numq = mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
if($numq) $newUsersMonth = mysqli_fetch_assoc($numq)['c'];

// ====== SUBSCRIPTION PLATFORM EARNINGS ANALYTICS ======
$totalPlatformShare = 0; $totalWriterEarning = 0; $totalSubReads = 0; $totalSubTransactions = 0;
$peq = mysqli_query($conn, "SELECT COALESCE(SUM(platform_share),0) as ps, COALESCE(SUM(earning_amount),0) as we, COUNT(*) as cnt FROM writer_earnings");
if($peq) { $per = mysqli_fetch_assoc($peq); $totalPlatformShare = round($per['ps'],2); $totalWriterEarning = round($per['we'],2); $totalSubTransactions = intval($per['cnt']); }

// Total subscription reads
$srq = mysqli_query($conn, "SELECT COUNT(*) as c FROM reading_history WHERE counted=1");
if($srq) $totalSubReads = mysqli_fetch_assoc($srq)['c'];

// This month platform earnings
$monthPlatformShare = 0; $monthWriterEarning = 0;
$mpeq = mysqli_query($conn, "SELECT COALESCE(SUM(platform_share),0) as ps, COALESCE(SUM(earning_amount),0) as we FROM writer_earnings WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
if($mpeq) { $mper = mysqli_fetch_assoc($mpeq); $monthPlatformShare = round($mper['ps'],2); $monthWriterEarning = round($mper['we'],2); }

// Top writers by TOTAL earnings (buy commission + subscription share)
$topWriterLabels = []; $topWriterData = [];
$twsq = mysqli_query($conn, "SELECT wa.full_name, wa.id as wid,
    COALESCE((SELECT SUM(amount) FROM writer_wallet WHERE writer_id=wa.id),0) as buy_earn,
    COALESCE((SELECT SUM(earning_amount) FROM writer_earnings WHERE writer_id=wa.id),0) as sub_earn
    FROM writer_applications wa WHERE wa.status='approved'
    HAVING (buy_earn + sub_earn) > 0
    ORDER BY (buy_earn + sub_earn) DESC LIMIT 10");
if($twsq) while($tw = mysqli_fetch_assoc($twsq)) { $topWriterLabels[] = $tw['full_name']; $topWriterData[] = round(floatval($tw['buy_earn']) + floatval($tw['sub_earn']),2); }

// Daily platform earnings (last 30 days) — admin's buy commission + sub platform share
$platDailyLabels = []; $platDailyEarnings = [];
for($i=29; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $platDailyLabels[] = date('M d', strtotime("-$i days"));
    
    // Admin buy commission for this day
    $dayBuy = 0;
    $dbQ = mysqli_query($conn, "SELECT oi.quantity, oi.price as item_price, COALESCE(wa.commission_rate,20) as wr
        FROM order_items oi JOIN books b ON oi.book_id=b.id JOIN orders o ON oi.order_id=o.id
        LEFT JOIN writer_applications wa ON b.writer_id=wa.id
        WHERE DATE(o.created_at)='$d' AND o.payment_status='completed'");
    if($dbQ) while($db = mysqli_fetch_assoc($dbQ)) $dayBuy += ($db['item_price'] * $db['quantity']) * ((100 - $db['wr']) / 100);
    
    // Sub platform share for this day
    $daySub = 0;
    $dsQ = mysqli_query($conn, "SELECT COALESCE(SUM(platform_share),0) as ps FROM writer_earnings WHERE DATE(created_at)='$d'");
    if($dsQ) $daySub = round(floatval(mysqli_fetch_assoc($dsQ)['ps']), 2);
    
    $platDailyEarnings[] = round($dayBuy + $daySub, 2);
}
// ====== END PLATFORM EARNINGS ANALYTICS ======

// Platform Earnings Split — admin total vs each writer
$adminTotalEarnings = $adminCommission + ($totalSubRevenue - $totalWriterEarning);
if($adminTotalEarnings < 0) $adminTotalEarnings = 0;

// All writers with their earnings for pie chart
$pieWriterLabels = ['Platform (Admin)']; $pieWriterData = [$adminTotalEarnings];
$pwQ = mysqli_query($conn, "SELECT wa.full_name,
    COALESCE((SELECT SUM(amount) FROM writer_wallet WHERE writer_id=wa.id),0) as buy_earn,
    COALESCE((SELECT SUM(earning_amount) FROM writer_earnings WHERE writer_id=wa.id),0) as sub_earn
    FROM writer_applications wa WHERE wa.status='approved'
    HAVING (buy_earn + sub_earn) > 0
    ORDER BY (buy_earn + sub_earn) DESC LIMIT 10");
if($pwQ) while($pw = mysqli_fetch_assoc($pwQ)) {
    $pieWriterLabels[] = $pw['full_name'];
    $pieWriterData[] = round(floatval($pw['buy_earn']) + floatval($pw['sub_earn']), 2);
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
  .stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:16px; margin-bottom:28px; }
  .stat-card {
    background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:22px;
    transition:all 0.3s; position:relative; overflow:hidden;
  }
  .stat-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; border-radius:16px 16px 0 0; }
  .stat-card:nth-child(1)::before { background:linear-gradient(90deg,#2563EB,#3B82F6); }
  .stat-card:nth-child(2)::before { background:linear-gradient(90deg,#16A34A,#22C55E); }
  .stat-card:nth-child(3)::before { background:linear-gradient(90deg,#D97706,#F59E0B); }
  .stat-card:nth-child(4)::before { background:linear-gradient(90deg,#7C3AED,#A78BFA); }
  .stat-card:nth-child(5)::before { background:linear-gradient(90deg,#059669,#34D399); }
  .stat-card:nth-child(6)::before { background:linear-gradient(90deg,#DC2626,#EF4444); }
  .stat-card:nth-child(7)::before { background:linear-gradient(90deg,#0891B2,#06B6D4); }
  .stat-card:hover { transform:translateY(-4px); box-shadow:0 12px 24px rgba(0,0,0,0.06); }
  .stat-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; margin-bottom:14px; }
  .stat-value { font-size:1.7rem; font-weight:800; color:#1E293B; margin-bottom:2px; }
  .stat-label { font-size:0.78rem; color:#64748B; font-weight:500; }
  .stat-sub { font-size:0.7rem; color:#94A3B8; margin-top:4px; }

  .dashboard-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:28px; }
  .dashboard-grid-3 { display:grid; grid-template-columns:1.5fr 1fr; gap:20px; margin-bottom:28px; }
  .content-card { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; }
  .card-header { padding:18px 22px; border-bottom:1px solid #F1F5F9; display:flex; justify-content:space-between; align-items:center; }
  .card-header h3 { font-size:0.95rem; font-weight:700; color:#1E293B; display:flex; align-items:center; gap:8px; }
  .card-header a { font-size:0.78rem; color:#6366F1; text-decoration:none; font-weight:600; }
  .chart-wrap { padding:18px; position:relative; }
  .chart-wrap canvas { max-height:210px; }

  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:10px 18px; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#94A3B8; background:#F8FAFC; }
  tbody td { padding:12px 18px; font-size:0.85rem; border-bottom:1px solid #F1F5F9; color:#334155; }
  tbody tr:hover { background:#F8FAFC; }
  .status-dot { display:inline-flex; align-items:center; gap:6px; font-size:0.75rem; font-weight:600; padding:4px 10px; border-radius:20px; }
  .status-dot.completed { background:#D1FAE5; color:#059669; }
  .status-dot.pending { background:#FEF3C7; color:#D97706; }
  .status-dot.shipped { background:#DBEAFE; color:#2563EB; }
  .status-dot.processing { background:#EDE9FE; color:#7C3AED; }
  .status-dot.cancelled { background:#FEE2E2; color:#DC2626; }

  .user-row { display:flex; align-items:center; gap:12px; padding:14px 22px; border-bottom:1px solid #F1F5F9; transition:background 0.2s; }
  .user-row:hover { background:#F8FAFC; }
  .user-row:last-child { border-bottom:none; }
  .user-avatar { width:38px; height:38px; border-radius:10px; background:linear-gradient(135deg,#EEF2FF,#E0E7FF); display:flex; align-items:center; justify-content:center; color:#6366F1; font-weight:700; font-size:0.85rem; }
  .user-info { flex:1; }
  .user-info .name { font-weight:600; font-size:0.88rem; color:#1E293B; }
  .user-info .sub { font-size:0.75rem; color:#94A3B8; margin-top:1px; }

  .top-books { padding:16px 22px; }
  .top-book-row { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid #F1F5F9; }
  .top-book-row:last-child { border-bottom:none; }
  .top-book-row .rank { width:24px; height:24px; border-radius:6px; background:#EEF2FF; display:flex; align-items:center; justify-content:center; font-size:0.72rem; font-weight:800; color:#6366F1; }
  .top-book-row img { width:36px; height:48px; object-fit:cover; border-radius:6px; }
  .top-book-row .info { flex:1; }
  .top-book-row .info .title { font-size:0.85rem; font-weight:600; color:#1E293B; }
  .top-book-row .info .author { font-size:0.72rem; color:#94A3B8; }
  .top-book-row .sales { font-size:0.82rem; font-weight:700; color:#16A34A; }

  @media(max-width:992px) { .dashboard-grid, .dashboard-grid-3 { grid-template-columns:1fr; } }
</style>

<!-- Stats Cards (6 Cards: Readers, Books, Writers, Revenue, Subscriptions, Platform Earnings) -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:#EFF6FF;color:#2563EB;"><i class="fas fa-book-reader"></i></div>
    <div class="stat-value"><?= number_format($totalActualReaders); ?></div>
    <div class="stat-label">Total Readers</div>
    <div class="stat-sub">+<?= $newReadersMonth; ?> this month</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#F0FDF4;color:#16A34A;"><i class="fas fa-book"></i></div>
    <div class="stat-value"><?= number_format($totalBooks); ?></div>
    <div class="stat-label">Total Books</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#FEF3C7;color:#D97706;"><i class="fas fa-pen-nib"></i></div>
    <div class="stat-value"><?= number_format($totalWriters); ?></div>
    <div class="stat-label">Total Writers</div>
    <?php if($pendingWriters > 0): ?><div class="stat-sub" style="color:#D97706;"><?= $pendingWriters; ?> pending</div><?php endif; ?>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#F3E8FF;color:#7C3AED;"><i class="fas fa-indian-rupee-sign"></i></div>
    <div class="stat-value">₹<?= number_format($adminTotalEarnings, 0); ?></div>
    <div class="stat-label">Admin Earnings</div>
    <div class="stat-sub">Buy commission + Sub share</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#E0F2FE;color:#0891B2;"><i class="fas fa-credit-card"></i></div>
    <div class="stat-value"><?= number_format($totalSubscriptions); ?></div>
    <div class="stat-label">Active Subscriptions</div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#D1FAE5;color:#059669;"><i class="fas fa-hand-holding-dollar"></i></div>
    <div class="stat-value">₹<?= number_format($adminCommission + ($totalSubRevenue - $totalWriterEarning), 0); ?></div>
    <div class="stat-label">Platform Earnings</div>
    <div class="stat-sub">Commission + Sub share</div>
  </div>
</div>

<?php if($pendingBooks > 0 || $pendingUpdates > 0 || $pendingDeletes > 0 || $pendingWriters > 0): ?>
<div style="background:#FEF3C7;border:1px solid #FDE68A;border-radius:16px;padding:20px 24px;margin-bottom:28px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
  <div style="display:flex;align-items:center;gap:8px;color:#92400E;font-weight:700;font-size:0.95rem;"><i class="fas fa-exclamation-triangle"></i> Action Required</div>
  <?php if($pendingBooks > 0): ?><a href="manage_books.php?filter=pending" style="padding:6px 14px;background:#fff;border:1px solid #FDE68A;border-radius:8px;font-size:0.82rem;font-weight:600;color:#92400E;text-decoration:none;"><?= $pendingBooks; ?> Pending Book<?= $pendingBooks > 1 ? 's' : ''; ?></a><?php endif; ?>
  <?php if($pendingUpdates > 0): ?><a href="manage_books.php?filter=pending_update" style="padding:6px 14px;background:#fff;border:1px solid #FDE68A;border-radius:8px;font-size:0.82rem;font-weight:600;color:#92400E;text-decoration:none;"><?= $pendingUpdates; ?> Update Request<?= $pendingUpdates > 1 ? 's' : ''; ?></a><?php endif; ?>
  <?php if($pendingDeletes > 0): ?><a href="manage_books.php?filter=pending_delete" style="padding:6px 14px;background:#fff;border:1px solid #FDE68A;border-radius:8px;font-size:0.82rem;font-weight:600;color:#92400E;text-decoration:none;"><?= $pendingDeletes; ?> Delete Request<?= $pendingDeletes > 1 ? 's' : ''; ?></a><?php endif; ?>
  <?php if($pendingWriters > 0): ?><a href="manage_writer.php?tab=pending" style="padding:6px 14px;background:#fff;border:1px solid #FDE68A;border-radius:8px;font-size:0.82rem;font-weight:600;color:#92400E;text-decoration:none;"><?= $pendingWriters; ?> Pending Writer<?= $pendingWriters > 1 ? 's' : ''; ?></a><?php endif; ?>
</div>
<?php endif; ?>

<!-- Chart.js Dynamic Charts Row 1 — #11 -->
<div class="dashboard-grid">
  <div class="content-card">
    <div class="card-header"><h3><i class="fas fa-chart-line" style="color:#6366F1;"></i> Monthly Subscription Revenue</h3></div>
    <div class="chart-wrap"><canvas id="subRevenueChart"></canvas></div>
  </div>
  <div class="content-card">
    <div class="card-header"><h3><i class="fas fa-chart-line" style="color:#F59E0B;"></i> Monthly Revenue</h3></div>
    <div class="chart-wrap"><canvas id="revenueChart"></canvas></div>
  </div>
</div>

<!-- Platform Earnings Charts: Pie + Top Writers -->
<div class="dashboard-grid">
  <div class="content-card">
    <div class="card-header"><h3><i class="fas fa-chart-pie" style="color:#10B981;"></i> Platform Earnings Split</h3><span style="font-size:0.75rem;color:#94A3B8;">Admin vs Writers Earnings</span></div>
    <div class="chart-wrap" style="display:flex;align-items:center;justify-content:center;min-height:280px;"><canvas id="platformPieChart"></canvas></div>
  </div>
  <div class="content-card">
    <div class="card-header"><h3><i class="fas fa-chart-bar" style="color:#6366F1;"></i> Top Writers</h3><span style="font-size:0.75rem;color:#94A3B8;">Highest earning writers</span></div>
    <div class="chart-wrap"><canvas id="topWriterBarChart"></canvas></div>
  </div>
</div>

<!-- Daily Platform Earnings Trend -->
<div class="dashboard-grid" style="margin-bottom:28px;">
  <div class="content-card" style="grid-column:1/-1;">
    <div class="card-header"><h3><i class="fas fa-chart-area" style="color:#EC4899;"></i> Daily Platform Earnings (30 Days)</h3></div>
    <div class="chart-wrap"><canvas id="platDailyChart"></canvas></div>
  </div>
</div>

<!-- Top Books + Recent Orders -->
<div class="dashboard-grid-3">
  <div class="content-card">
    <div class="card-header"><h3>Recent Orders</h3><a href="manage_orders.php">View All →</a></div>
    <table>
      <thead><tr><th>Order</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach($recentOrders as $o): ?>
        <tr>
          <td style="font-weight:700;">#<?= $o['id']; ?></td>
          <td><?= htmlspecialchars($o['full_name'] ?? 'Guest'); ?></td>
          <td style="font-weight:600;">₹<?= number_format($o['total_amount'],0); ?></td>
          <td><span class="status-dot <?= strtolower($o['status']); ?>"><?= ucfirst($o['status']); ?></span></td>
          <td style="color:#94A3B8;font-size:0.82rem;"><?= date('M d, g:i A', strtotime($o['created_at'])); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($recentOrders)): ?><tr><td colspan="5" style="text-align:center;padding:32px;color:#94A3B8;">No orders yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="content-card">
    <div class="card-header"><h3><i class="fas fa-fire" style="color:#F59E0B;margin-right:4px;"></i>Top Selling</h3></div>
    <div class="top-books">
      <?php foreach($topBooks as $i => $tb): ?>
      <div class="top-book-row">
        <div class="rank"><?= $i+1; ?></div>
        <img src="<?= htmlspecialchars($tb['image']); ?>" alt="" onerror="this.src='../images/'+this.src.split('/').pop()">
        <div class="info">
          <div class="title"><?= htmlspecialchars($tb['title']); ?></div>
          <div class="author"><?= htmlspecialchars($tb['author']); ?></div>
        </div>
        <div class="sales"><?= number_format($tb['purchase_count']); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Recent Users -->
<div class="dashboard-grid-3">
  <div class="content-card">
    <div class="card-header"><h3>New Users</h3><a href="manage_users.php">View All →</a></div>
    <?php foreach($recentUsers as $u): ?>
    <div class="user-row">
      <div class="user-avatar"><?= strtoupper(substr($u['full_name'],0,1)); ?></div>
      <div class="user-info">
        <div class="name"><?= htmlspecialchars($u['full_name']); ?></div>
        <div class="sub"><?= htmlspecialchars($u['email']); ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($recentUsers)): ?><div style="padding:32px;text-align:center;color:#94A3B8;">No users yet</div><?php endif; ?>
  </div>
  <div></div>
</div>

<!-- Chart.js Initialization — #11 -->
<script>
// Monthly Subscription Revenue (admin's share only = sub payments - writer share)
new Chart(document.getElementById('subRevenueChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabels); ?>,
    datasets: [{
      label: 'Admin Sub Revenue (₹)',
      data: <?= json_encode($chartAdminSubEarn); ?>,
      borderColor: '#6366F1',
      backgroundColor: 'rgba(99,102,241,0.1)',
      fill: true,
      tension: 0.4,
      pointBackgroundColor: '#6366F1',
      pointRadius: 5,
      pointHoverRadius: 7,
      borderWidth: 2.5
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14, font: { size: 11 } } } },
    scales: {
      y: { beginAtZero: true, title: { display: true, text: 'Revenue (₹)', font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.04)' } },
      x: { grid: { display: false } }
    }
  }
});

// Monthly Revenue (admin's total = buy commission + sub share)
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabels); ?>,
    datasets: [{
      label: 'Admin Revenue (₹)',
      data: <?= json_encode($chartAdminTotal); ?>,
      borderColor: '#6366F1',
      backgroundColor: 'rgba(99,102,241,0.08)',
      fill: true,
      tension: 0.4,
      pointBackgroundColor: '#6366F1',
      pointRadius: 5,
      pointHoverRadius: 7,
      borderWidth: 2.5
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14, font: { size: 11 } } } },
    scales: {
      y: { beginAtZero: true, title: { display: true, text: 'Amount (₹)', font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.04)' } },
      x: { grid: { display: false } }
    }
  }
});

// ====== PLATFORM EARNINGS SPLIT PIE CHART (Admin + Each Writer) ======
const platformPieEl = document.getElementById('platformPieChart');
if(platformPieEl) {
  const pieColors = [
    'rgba(16, 185, 129, 0.85)', 'rgba(99, 102, 241, 0.85)', 'rgba(236, 72, 153, 0.85)',
    'rgba(245, 158, 11, 0.85)', 'rgba(124, 58, 237, 0.85)', 'rgba(59, 130, 246, 0.85)',
    'rgba(239, 68, 68, 0.85)', 'rgba(20, 184, 166, 0.85)', 'rgba(168, 85, 247, 0.85)',
    'rgba(251, 146, 60, 0.85)', 'rgba(34, 197, 94, 0.85)'
  ];
  const pieBorders = [
    '#10B981', '#6366F1', '#EC4899', '#F59E0B', '#7C3AED',
    '#3B82F6', '#EF4444', '#14B8A6', '#A855F7', '#FB923C', '#22C55E'
  ];
  new Chart(platformPieEl, {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($pieWriterLabels); ?>,
      datasets: [{
        data: <?= json_encode($pieWriterData); ?>,
        backgroundColor: pieColors.slice(0, <?= count($pieWriterData); ?>),
        borderColor: pieBorders.slice(0, <?= count($pieWriterData); ?>),
        borderWidth: 2,
        hoverOffset: 12,
        spacing: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '55%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { usePointStyle: true, padding: 16, font: { size: 11, weight: '600' }, color: '#334155' }
        },
        tooltip: {
          backgroundColor: '#1E293B',
          titleFont: { size: 13, weight: '700' },
          bodyFont: { size: 12 },
          padding: 14,
          cornerRadius: 10,
          callbacks: {
            label: function(ctx) {
              const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
              const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
              return ctx.label + ': ₹' + ctx.parsed.toLocaleString('en-IN') + ' (' + pct + '%)';
            }
          }
        }
      }
    }
  });
}

// ====== TOP WRITERS BAR CHART (buy commission + subscription share) ======
<?php if(!empty($topWriterLabels)): ?>
const topWriterBarEl = document.getElementById('topWriterBarChart');
if(topWriterBarEl) {
  new Chart(topWriterBarEl, {
    type: 'bar',
    data: {
      labels: <?= json_encode($topWriterLabels); ?>,
      datasets: [{
        label: 'Total Earnings (₹)',
        data: <?= json_encode($topWriterData); ?>,
        backgroundColor: [
          'rgba(99,102,241,0.75)', 'rgba(236,72,153,0.75)', 'rgba(16,185,129,0.75)',
          'rgba(245,158,11,0.75)', 'rgba(124,58,237,0.75)', 'rgba(59,130,246,0.75)',
          'rgba(239,68,68,0.75)', 'rgba(20,184,166,0.75)', 'rgba(168,85,247,0.75)',
          'rgba(251,146,60,0.75)'
        ],
        borderColor: [
          '#6366F1', '#EC4899', '#10B981', '#F59E0B', '#7C3AED',
          '#3B82F6', '#EF4444', '#14B8A6', '#A855F7', '#FB923C'
        ],
        borderWidth: 2,
        borderRadius: 8,
        barThickness: 32
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: 'y',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1E293B',
          titleFont: { size: 13, weight: '700' },
          bodyFont: { size: 12 },
          padding: 14,
          cornerRadius: 10,
          callbacks: {
            label: function(ctx) { return 'Earnings: ₹' + ctx.parsed.x.toLocaleString('en-IN'); }
          }
        }
      },
      scales: {
        x: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, title: { display: true, text: 'Earnings (₹)', font: { size: 10 } } },
        y: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' } } }
      }
    }
  });
}
<?php endif; ?>

// ====== DAILY PLATFORM EARNINGS TREND (single line — platform only) ======
const platDailyEl = document.getElementById('platDailyChart');
if(platDailyEl) {
  new Chart(platDailyEl, {
    type: 'line',
    data: {
      labels: <?= json_encode($platDailyLabels); ?>,
      datasets: [{
        label: 'Platform Earnings (₹)',
        data: <?= json_encode($platDailyEarnings); ?>,
        borderColor: '#10B981',
        backgroundColor: 'rgba(16,185,129,0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#10B981',
        pointRadius: 3,
        pointHoverRadius: 6,
        borderWidth: 2.5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, font: { size: 11 } } },
        tooltip: {
          backgroundColor: '#1E293B',
          titleFont: { size: 13, weight: '700' },
          bodyFont: { size: 12 },
          padding: 14,
          cornerRadius: 10
        }
      },
      scales: {
        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' }, title: { display: true, text: 'Amount (₹)', font: { size: 10 } } },
        x: { grid: { display: false }, ticks: { maxTicksLimit: 10, font: { size: 10 } } }
      }
    }
  });
}
</script>

    </div></main></div>
</body></html>