<?php
session_start();
include("../includes/db.php");
include_once("../includes/check_wallet_availability.php");

if(!isset($_SESSION['writer_id'])){ header("Location: login.php"); exit; }
$writer_id = $_SESSION['writer_id'];
$writer_name = $_SESSION['writer_name'];

// Auto-check wallet availability (Holding → Available)
checkAndUpdateWalletAvailability($conn, $writer_id);

// Fetch writer info
$writer = [];
$ws = $conn->prepare("SELECT * FROM writer_applications WHERE id = ?");
$ws->bind_param("i", $writer_id); $ws->execute(); $wr = $ws->get_result();
if($wr->num_rows > 0) $writer = $wr->fetch_assoc();
$ws->close();

// Stats
$totalBooks = 0; $totalSales = 0; $totalEarnings = 0; $avgRating = 0;
$bks = $conn->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(purchase_count),0) as sales, COALESCE(SUM(price * purchase_count),0) as earnings, COALESCE(AVG(rate),0) as avg_rate FROM books WHERE writer_id = ?");
$bks->bind_param("i", $writer_id); $bks->execute();
$bks->bind_result($totalBooks, $totalSales, $totalEarnings, $avgRating); $bks->fetch(); $bks->close();

// Total readers across all writer's books
$totalReaders = 0;
$rq = $conn->prepare("SELECT COUNT(DISTINCT br.user_id) FROM book_reads br JOIN books b ON br.book_id = b.id WHERE b.writer_id = ?");
if($rq) { $rq->bind_param("i", $writer_id); $rq->execute(); $rq->bind_result($totalReaders); $rq->fetch(); $rq->close(); }

// Monthly earnings data (last 6 months) — writer wallet (buy commission) + subscription combined
$monthlySalesLabels = []; $monthlyEarningsData = [];
for($i=5;$i>=0;$i--) {
  $month = date('Y-m', strtotime("-$i months"));
  $monthlySalesLabels[] = date('M Y', strtotime("-$i months"));
  $monthlyEarningsData[] = 0;
}
// Order earnings per month (from writer_wallet — writer's actual commission)
$msq = $conn->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') as m, SUM(amount) as rev FROM writer_wallet WHERE writer_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m");
if($msq) {
  $msq->bind_param("i", $writer_id); $msq->execute(); $msr = $msq->get_result();
  while($mr = $msr->fetch_assoc()) {
    $idx = array_search(date('M Y', strtotime($mr['m'].'-01')), $monthlySalesLabels);
    if($idx !== false) { $monthlyEarningsData[$idx] = floatval($mr['rev']); }
  }
  $msq->close();
}
// Add subscription earnings per month
$mseq = $conn->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') as m, SUM(earning_amount) as earn FROM writer_earnings WHERE writer_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m");
if($mseq) {
  $mseq->bind_param("i", $writer_id); $mseq->execute(); $mser = $mseq->get_result();
  while($me = $mser->fetch_assoc()) {
    $idx = array_search(date('M Y', strtotime($me['m'].'-01')), $monthlySalesLabels);
    if($idx !== false) { $monthlyEarningsData[$idx] += floatval($me['earn']); }
  }
  $mseq->close();
}

// Book-wise sales + readers for charts
$bookChartLabels = []; $bookChartSales = []; $bookChartReaders = [];
foreach(array_slice($myBooks ?? [], 0, 10) as $bk) {
  $bookChartLabels[] = mb_substr($bk['title'], 0, 20);
  $bookChartSales[] = intval($bk['purchase_count']);
  $bookChartReaders[] = intval($bk['reader_count'] ?? 0);
}

// Books list with review counts
$myBooks = [];
$mb = $conn->prepare("SELECT b.*, COALESCE((SELECT COUNT(*) FROM book_reviews WHERE book_id=b.id),0) as review_count, COALESCE((SELECT AVG(rating) FROM book_reviews WHERE book_id=b.id),0) as book_avg_rating FROM books b WHERE b.writer_id = ? ORDER BY b.id DESC");
$mb->bind_param("i", $writer_id); $mb->execute(); $mbr = $mb->get_result();
while($b = $mbr->fetch_assoc()) $myBooks[] = $b;
$mb->close();

// Rebuild chart data — Book-wise Earnings (writer wallet commission + subscription earnings)
$bookChartLabels = []; $bookChartEarnings = [];
foreach(array_slice($myBooks, 0, 10) as $bk) {
  $bookChartLabels[] = mb_substr($bk['title'], 0, 20);
  // Order earnings for this book (from writer_wallet — writer's actual commission)
  $bookOrderEarn = 0;
  $boeq = $conn->prepare("SELECT COALESCE(SUM(amount),0) as rev FROM writer_wallet WHERE book_id=? AND writer_id=?");
  if($boeq) { $boeq->bind_param("ii", $bk['id'], $writer_id); $boeq->execute(); $boeq->bind_result($bookOrderEarn); $boeq->fetch(); $boeq->close(); }
  // Subscription earnings for this book
  $bookSubEarn = 0;
  $bseq = $conn->prepare("SELECT COALESCE(SUM(earning_amount),0) FROM writer_earnings WHERE book_id=? AND writer_id=?");
  if($bseq) { $bseq->bind_param("ii", $bk['id'], $writer_id); $bseq->execute(); $bseq->bind_result($bookSubEarn); $bseq->fetch(); $bseq->close(); }
  $bookChartEarnings[] = round($bookOrderEarn + $bookSubEarn, 0);
}

// #16 — Additional chart data: Order Status for writer's books
$writerOrderStatus = ['completed'=>0, 'pending'=>0, 'processing'=>0, 'shipped'=>0, 'cancelled'=>0];
$osq = $conn->prepare("SELECT o.status, COUNT(DISTINCT o.id) as c FROM orders o JOIN order_items oi ON o.id=oi.order_id JOIN books b ON oi.book_id=b.id WHERE b.writer_id=? GROUP BY o.status");
if($osq) { $osq->bind_param("i", $writer_id); $osq->execute(); $osr = $osq->get_result(); while($os = $osr->fetch_assoc()) $writerOrderStatus[$os['status']] = intval($os['c']); $osq->close(); }

// #16 — Category revenue for writer's books
$writerCatLabels = []; $writerCatRevenue = [];
$crq = $conn->prepare("SELECT b.category, COALESCE(SUM(oi.price * oi.quantity),0) as rev FROM order_items oi JOIN books b ON oi.book_id=b.id JOIN orders o ON oi.order_id=o.id WHERE b.writer_id=? GROUP BY b.category ORDER BY rev DESC LIMIT 8");
if($crq) { $crq->bind_param("i", $writer_id); $crq->execute(); $crr = $crq->get_result(); while($cr = $crr->fetch_assoc()) { $writerCatLabels[] = $cr['category']; $writerCatRevenue[] = round($cr['rev']); } $crq->close(); }

// Writer commission rate
$writerCommRate = $writer['commission_rate'] ?? 80;

// Reviews for writer's books
$writerReviews = [];
$rvq = $conn->prepare("SELECT r.*, u.full_name, b.title as book_title, b.image as book_image FROM book_reviews r JOIN users u ON r.user_id=u.id JOIN books b ON r.book_id=b.id WHERE b.writer_id=? ORDER BY r.created_at DESC LIMIT 50");
if($rvq) { $rvq->bind_param("i", $writer_id); $rvq->execute(); $rvr = $rvq->get_result(); while($rv = $rvr->fetch_assoc()) $writerReviews[] = $rv; $rvq->close(); }
$totalReviewCount = count($writerReviews);

// Wallet balances
$holdingBalance = 0; $availableBalance = 0; $withdrawnBalance = 0; $totalWalletEarnings = 0;
$wq = $conn->prepare("SELECT
    COALESCE(SUM(CASE WHEN status='Holding' THEN amount ELSE 0 END), 0) as holding,
    COALESCE(SUM(CASE WHEN status='Available' THEN amount ELSE 0 END), 0) as available,
    COALESCE(SUM(CASE WHEN status='Withdrawn' THEN amount ELSE 0 END), 0) as withdrawn,
    COALESCE(SUM(amount), 0) as total
    FROM writer_wallet WHERE writer_id=?");
$wq->bind_param("i", $writer_id); $wq->execute();
$wq->bind_result($holdingBalance, $availableBalance, $withdrawnBalance, $totalWalletEarnings);
$wq->fetch(); $wq->close();

// Wallet transactions
$walletTransactions = [];
$wt = $conn->prepare("SELECT ww.*, b.title as book_title FROM writer_wallet ww LEFT JOIN books b ON ww.book_id = b.id WHERE ww.writer_id=? ORDER BY ww.created_at DESC LIMIT 20");
$wt->bind_param("i", $writer_id); $wt->execute(); $wtr = $wt->get_result();
while($w = $wtr->fetch_assoc()) $walletTransactions[] = $w;
$wt->close();

// Withdrawal history
$withdrawals = [];
$wd = $conn->prepare("SELECT * FROM withdraw_requests WHERE writer_id=? ORDER BY created_at DESC LIMIT 15");
$wd->bind_param("i", $writer_id); $wd->execute(); $wdr = $wd->get_result();
while($w = $wdr->fetch_assoc()) $withdrawals[] = $w;
$wd->close();

// Orders containing writer's books (#14)
$writerOrders = [];
$oq = $conn->prepare("SELECT o.id, o.status as order_status, o.payment_method, o.payment_status, o.created_at,
    u.full_name as buyer_name, u.email as buyer_email,
    COUNT(DISTINCT oi.book_id) as total_books,
    SUM(oi.quantity) as total_qty,
    SUM(oi.price * oi.quantity) as total_price
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN books b ON oi.book_id = b.id
    JOIN users u ON o.user_id = u.id
    WHERE b.writer_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 50");
if($oq) { $oq->bind_param("i", $writer_id); $oq->execute(); $oqr = $oq->get_result(); while($or = $oqr->fetch_assoc()) $writerOrders[] = $or; $oq->close(); }
$writerOrderCount = count($writerOrders);

// Pending withdrawals
$pendingWith = 0;
$pw = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM withdraw_requests WHERE writer_id=? AND status='pending'");
$pw->bind_param("i", $writer_id); $pw->execute(); $pw->bind_result($pendingWith); $pw->fetch(); $pw->close();

// Notification count for writer
$writerNotifCount = 0;
$writerNotifications = [];
$nq = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE writer_id=? AND is_read=0");
$nq->bind_param("i", $writer_id); $nq->execute(); $nq->bind_result($writerNotifCount); $nq->fetch(); $nq->close();
$nfq = $conn->prepare("SELECT * FROM notifications WHERE writer_id=? ORDER BY created_at DESC LIMIT 8");
$nfq->bind_param("i", $writer_id); $nfq->execute(); $nfr = $nfq->get_result();
while($nf = $nfr->fetch_assoc()) $writerNotifications[] = $nf;
$nfq->close();

// ====== SUBSCRIPTION EARNING DATA ======
$subTotalEarnings = 0; $subMonthlyEarnings = 0; $subTotalReads = 0;
$subTopBookTitle = 'N/A'; $subTopBookEarning = 0;

// Total subscription earnings
$seqTotal = $conn->prepare("SELECT COALESCE(SUM(earning_amount),0) FROM writer_earnings WHERE writer_id=?");
$seqTotal->bind_param("i", $writer_id); $seqTotal->execute(); $seqTotal->bind_result($subTotalEarnings); $seqTotal->fetch(); $seqTotal->close();

// Monthly subscription earnings (current month)
$seqMonth = $conn->prepare("SELECT COALESCE(SUM(earning_amount),0) FROM writer_earnings WHERE writer_id=? AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
$seqMonth->bind_param("i", $writer_id); $seqMonth->execute(); $seqMonth->bind_result($subMonthlyEarnings); $seqMonth->fetch(); $seqMonth->close();

// Total reads from reading_history for this writer's books
$seqReads = $conn->prepare("SELECT COUNT(*) FROM reading_history rh JOIN books b ON rh.book_id=b.id WHERE b.writer_id=? AND rh.counted=1");
$seqReads->bind_param("i", $writer_id); $seqReads->execute(); $seqReads->bind_result($subTotalReads); $seqReads->fetch(); $seqReads->close();

// Top performing book by subscription earnings
$seqTop = $conn->prepare("SELECT b.title, SUM(we.earning_amount) as total_earn FROM writer_earnings we JOIN books b ON we.book_id=b.id WHERE we.writer_id=? GROUP BY we.book_id ORDER BY total_earn DESC LIMIT 1");
if($seqTop) { $seqTop->bind_param("i", $writer_id); $seqTop->execute(); $seqTop->bind_result($subTopBookTitle, $subTopBookEarning); $seqTop->fetch(); $seqTop->close(); }
if(!$subTopBookTitle) $subTopBookTitle = 'N/A';

// Daily subscription earnings (last 30 days) for line chart
$subDailyLabels = []; $subDailyData = [];
for($i=29; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $subDailyLabels[] = date('M d', strtotime("-$i days"));
    $subDailyData[] = 0;
}
$seDailyQ = $conn->prepare("SELECT DATE(created_at) as d, SUM(earning_amount) as earn FROM writer_earnings WHERE writer_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(created_at)");
if($seDailyQ) {
    $seDailyQ->bind_param("i", $writer_id); $seDailyQ->execute(); $seDailyR = $seDailyQ->get_result();
    while($dr = $seDailyR->fetch_assoc()) {
        $idx = array_search(date('M d', strtotime($dr['d'])), $subDailyLabels);
        if($idx !== false) $subDailyData[$idx] = round(floatval($dr['earn']), 2);
    }
    $seDailyQ->close();
}

// Book performance — per-book subscription earnings for bar chart
$subBookLabels = []; $subBookData = [];
$seBookQ = $conn->prepare("SELECT b.title, SUM(we.earning_amount) as total_earn FROM writer_earnings we JOIN books b ON we.book_id=b.id WHERE we.writer_id=? GROUP BY we.book_id ORDER BY total_earn DESC LIMIT 10");
if($seBookQ) {
    $seBookQ->bind_param("i", $writer_id); $seBookQ->execute(); $seBookR = $seBookQ->get_result();
    while($br = $seBookR->fetch_assoc()) {
        $subBookLabels[] = mb_substr($br['title'], 0, 20);
        $subBookData[] = round(floatval($br['total_earn']), 2);
    }
    $seBookQ->close();
}
// ====== END SUBSCRIPTION EARNING DATA ======

// ====== READER DATA FOR WRITER ======
$writerReaders = [];
$rrq = $conn->prepare("
    SELECT u.id as user_id, u.full_name, u.email, u.profile_image, u.subscription_plan,
        COALESCE((SELECT COUNT(DISTINCT oi.book_id) FROM order_items oi JOIN orders o ON oi.order_id=o.id JOIN books b2 ON oi.book_id=b2.id WHERE o.user_id=u.id AND b2.writer_id=? AND (o.payment_status='completed' OR o.payment_method='cod')),0) as books_purchased,
        COALESCE((SELECT COUNT(DISTINCT br.book_id) FROM book_reads br JOIN books b3 ON br.book_id=b3.id WHERE br.user_id=u.id AND b3.writer_id=?),0) as books_read,
        COALESCE((SELECT MAX(br.read_at) FROM book_reads br JOIN books b4 ON br.book_id=b4.id WHERE br.user_id=u.id AND b4.writer_id=?), u.created_at) as last_activity,
        COALESCE((SELECT SUM(oi.price * oi.quantity) FROM order_items oi JOIN orders o ON oi.order_id=o.id JOIN books b5 ON oi.book_id=b5.id WHERE o.user_id=u.id AND b5.writer_id=? AND (o.payment_status='completed' OR o.payment_method='cod')),0) as total_spent
    FROM users u
    WHERE u.id IN (
        SELECT DISTINCT o.user_id FROM order_items oi JOIN orders o ON oi.order_id=o.id JOIN books b ON oi.book_id=b.id WHERE b.writer_id=? AND (o.payment_status='completed' OR o.payment_method='cod')
        UNION
        SELECT DISTINCT br.user_id FROM book_reads br JOIN books b ON br.book_id=b.id WHERE b.writer_id=?
    )
    ORDER BY last_activity DESC
    LIMIT 100
");
if($rrq) {
    $rrq->bind_param("iiiiii", $writer_id, $writer_id, $writer_id, $writer_id, $writer_id, $writer_id);
    $rrq->execute();
    $rrr = $rrq->get_result();
    while($rr = $rrr->fetch_assoc()) $writerReaders[] = $rr;
    $rrq->close();
}
$totalReaderCount = count($writerReaders);
// ====== END READER DATA ======

// Unread chat count for writer
$writerChatUnread = 0;
$wcq = mysqli_query($conn, "SELECT COUNT(*) as c FROM chats WHERE receiver_id=$writer_id AND receiver_role='writer' AND is_seen=0");
if($wcq) $writerChatUnread = mysqli_fetch_assoc($wcq)['c'];

$tab = $_GET['tab'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Writer Dashboard — Readify</title>
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:var(--font-sans); background:var(--bg-primary); color:var(--text-primary); }
  .writer-layout { display:flex; min-height:100vh; }

  .writer-sidebar {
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
  .sidebar-bottom { margin-top:auto; padding:16px 24px; border-top:1px solid rgba(255,255,255,0.06); }
  .sidebar-user { display:flex; align-items:center; gap:10px; }
  .sidebar-user .avatar { width:36px; height:36px; background:#7C3AED; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.85rem; }
  .sidebar-user .user-info { flex:1; }
  .sidebar-user .user-info .name { font-size:0.85rem; font-weight:600; color:#E0E7FF; }
  .sidebar-user .user-info .role { font-size:0.7rem; color:#64748B; }

  .writer-main { flex:1; margin-left:260px; }
  .writer-topbar { height:64px; background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:0 32px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:50; }
  .writer-topbar h2 { font-family:var(--font-sans); font-size:1.2rem; }
  .writer-content { padding:32px; }

  .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:32px; }
  .stat-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); padding:24px; transition:all var(--transition-normal); }
  .stat-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .stat-card .stat-icon { width:48px; height:48px; border-radius:var(--radius-md); display:flex; align-items:center; justify-content:center; font-size:1.2rem; margin-bottom:16px; }
  .stat-card .stat-value { font-size:1.8rem; font-weight:800; margin-bottom:4px; }
  .stat-card .stat-label { font-size:0.82rem; color:var(--text-muted); }

  .content-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:var(--radius-lg); overflow:hidden; margin-bottom:24px; }
  .content-card .card-header { display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid var(--border-color); }
  .content-card .card-header h3 { font-family:var(--font-sans); font-size:1rem; }
  .content-card .card-body { padding:24px; }

  table { width:100%; border-collapse:collapse; }
  thead th { text-align:left; padding:12px 16px; font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.3px; color:var(--text-muted); background:var(--gray-50); border-bottom:1px solid var(--border-color); }
  tbody td { padding:14px 16px; font-size:0.88rem; border-bottom:1px solid var(--border-color); }
  tbody tr:hover { background:var(--gray-50); }
  .book-cell { display:flex; align-items:center; gap:12px; }
  .book-cell img { width:40px; height:54px; object-fit:cover; border-radius:4px; }
  .book-cell .book-name { font-weight:600; }
  .book-cell .book-cat { font-size:0.75rem; color:var(--text-muted); }

  .action-btn { padding:6px 12px; border-radius:var(--radius-sm); font-size:0.78rem; font-weight:600; border:none; cursor:pointer; transition:all 0.2s; font-family:var(--font-sans); }
  .action-btn.edit { background:#EFF6FF; color:#2563EB; }
  .action-btn.edit:hover { background:#2563EB; color:#fff; }
  .action-btn.delete { background:#FEE2E2; color:#DC2626; }
  .action-btn.delete:hover { background:#DC2626; color:#fff; }

  /* Wallet Cards */
  .wallet-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:32px; }
  .wallet-card {
    background:var(--bg-card); border:1px solid var(--border-color);
    border-radius:var(--radius-lg); padding:24px; text-align:center;
    transition:all 0.2s; position:relative; overflow:hidden;
  }
  .wallet-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-lg); }
  .wallet-card .wallet-icon { font-size:1.5rem; margin-bottom:8px; }
  .wallet-card .wallet-amount { font-size:1.6rem; font-weight:800; margin-bottom:4px; }
  .wallet-card .wallet-label { font-size:0.82rem; color:var(--text-muted); font-weight:600; }
  .wallet-card.total { border-bottom:3px solid #2563EB; }
  .wallet-card.holding { border-bottom:3px solid #D97706; }
  .wallet-card.available { border-bottom:3px solid #059669; }
  .wallet-card.withdrawn { border-bottom:3px solid #7C3AED; }

  /* Withdraw Form */
  .withdraw-section {
    background:var(--bg-card); border:1px solid var(--border-color);
    border-radius:var(--radius-lg); padding:28px; margin-bottom:24px;
  }
  .withdraw-section h3 { font-size:1rem; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
  .withdraw-form { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  .withdraw-form .full { grid-column:1/-1; }
  .form-group { display:flex; flex-direction:column; gap:5px; }
  .form-group label { font-size:0.82rem; font-weight:600; color:var(--text-secondary); }
  .form-group input, .form-group select {
    padding:12px 14px; border:1.5px solid var(--border-color); border-radius:var(--radius-md);
    font-size:0.88rem; font-family:var(--font-sans); outline:none;
    background:var(--bg-secondary); color:var(--text-primary); transition:all 0.2s;
  }
  .form-group input:focus, .form-group select:focus { border-color:#7C3AED; box-shadow:0 0 0 3px rgba(124,58,237,0.1); }
  .withdraw-btn {
    padding:14px 32px; border:none; border-radius:var(--radius-md);
    background:linear-gradient(135deg,#7C3AED,#6D28D9); color:#fff;
    font-size:0.9rem; font-weight:700; cursor:pointer; font-family:var(--font-sans);
    transition:all 0.2s; display:inline-flex; align-items:center; gap:8px;
  }
  .withdraw-btn:hover { transform:translateY(-2px); box-shadow:0 4px 16px rgba(124,58,237,0.3); }
  .withdraw-btn:disabled { opacity:0.5; cursor:not-allowed; transform:none; }

  .badge { display:inline-flex; align-items:center; padding:4px 10px; border-radius:20px; font-size:0.72rem; font-weight:600; }
  .badge-success { background:#D1FAE5; color:#059669; }
  .badge-warning { background:#FEF3C7; color:#D97706; }
  .badge-danger { background:#FEE2E2; color:#DC2626; }
  .badge-info { background:#DBEAFE; color:#2563EB; }
  .badge-primary { background:#EDE9FE; color:#7C3AED; }

  .mobile-toggle { display:none; background:none; border:none; font-size:1.3rem; color:var(--text-primary); cursor:pointer; }

  /* Payment method selector */
  .method-options { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  .method-option {
    display:flex; align-items:center; gap:10px; padding:14px 16px;
    border:2px solid var(--border-color); border-radius:var(--radius-md);
    cursor:pointer; transition:all 0.2s;
  }
  .method-option:hover { border-color:#A78BFA; }
  .method-option.selected { border-color:#7C3AED; background:rgba(124,58,237,0.04); }
  .method-option i { font-size:1.2rem; color:#7C3AED; }
  .method-option span { font-size:0.85rem; font-weight:600; }

  .bank-fields { display:none; }
  .bank-fields.show { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; }

  @media (max-width:992px) { .writer-sidebar { transform:translateX(-100%); transition:transform 0.3s; } .writer-sidebar.open { transform:translateX(0); } .writer-main { margin-left:0; } .stats-grid, .wallet-grid { grid-template-columns:repeat(2,1fr); } .mobile-toggle { display:block; } .withdraw-form { grid-template-columns:1fr; } }
  @media (max-width:576px) { .stats-grid, .wallet-grid { grid-template-columns:1fr; } .writer-content { padding:16px; } .method-options { grid-template-columns:1fr; } .bank-fields.show { grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="writer-layout">
  <aside class="writer-sidebar" id="writerSidebar">
    <a href="dashboard.php" class="sidebar-logo"><div class="logo-icon"><i class="fas fa-pen-nib"></i></div><div class="logo-text">Writer<span>Hub</span></div></a>

    <div class="sidebar-label">Main</div>
    <ul class="sidebar-nav">
      <li><a href="?tab=dashboard" class="<?= $tab==='dashboard'?'active':''; ?>"><i class="fas fa-chart-pie"></i> Dashboard</a></li>
      <li><a href="?tab=books" class="<?= $tab==='books'?'active':''; ?>"><i class="fas fa-book"></i> My Books</a></li>
      <li><a href="?tab=reviews" class="<?= $tab==='reviews'?'active':''; ?>"><i class="fas fa-star"></i> Reviews <?php if($totalReviewCount > 0): ?><span style="background:#7C3AED;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $totalReviewCount; ?></span><?php endif; ?></a></li>
      <li><a href="?tab=readers" class="<?= $tab==='readers'?'active':''; ?>"><i class="fas fa-users"></i> Readers <?php if($totalReaderCount > 0): ?><span style="background:#059669;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $totalReaderCount; ?></span><?php endif; ?></a></li>
      <!-- <li><a href="?tab=orders" class="<?= $tab==='orders'?'active':''; ?>"><i class="fas fa-shopping-bag"></i> Orders <?php if($writerOrderCount > 0): ?><span style="background:#059669;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $writerOrderCount; ?></span><?php endif; ?></a></li> -->
      <li><a href="add_book.php"><i class="fas fa-plus-circle"></i> Add Book</a></li>
    </ul>
    <div class="sidebar-label">Finance</div>
    <ul class="sidebar-nav">
      <li><a href="?tab=earnings" class="<?= $tab==='earnings'?'active':''; ?>"><i class="fas fa-wallet"></i> Earnings</a></li>
      <li><a href="writer_notifications.php"><i class="fas fa-bell"></i> Notifications <?php if($writerNotifCount > 0): ?><span style="background:#EF4444;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $writerNotifCount; ?></span><?php endif; ?></a></li>
      <li><a href="?tab=chat" class="<?= $tab==='chat'?'active':''; ?>"><i class="fas fa-comments"></i> Chat <?php if($writerChatUnread > 0): ?><span style="background:#2563EB;color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:auto;"><?= $writerChatUnread; ?></span><?php endif; ?></a></li>
    </ul>
    <div class="sidebar-label">Account</div>
    <ul class="sidebar-nav">
      <li><a href="?tab=profile" class="<?= $tab==='profile'?'active':''; ?>"><i class="fas fa-user"></i> My Profile</a></li>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>

    <div class="sidebar-bottom">
      <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($writer_name,0,1)); ?></div>
        <div class="user-info"><div class="name"><?= htmlspecialchars($writer_name); ?></div><div class="role">Writer</div></div>
      </div>
    </div>
  </aside>

  <main class="writer-main">
    <div class="writer-topbar">
      <div style="display:flex;align-items:center;gap:16px;">
        <button class="mobile-toggle" onclick="document.getElementById('writerSidebar').classList.toggle('open');"><i class="fas fa-bars"></i></button>
        <h2><?= $tab==='dashboard'?'Dashboard':($tab==='books'?'My Books':($tab==='reviews'?'Reviews':($tab==='readers'?'Readers':($tab==='orders'?'Orders':($tab==='earnings'?'Earnings':($tab==='withdrawals'?'Withdrawals':($tab==='chat'?'Chat':'Profile'))))))); ?></h2>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <!-- Notification Bell -->
        <div class="writer-notif-menu" style="position:relative;">
          <button id="writerNotifBtn" style="width:38px;height:38px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-card);cursor:pointer;color:var(--text-secondary);font-size:1rem;position:relative;display:flex;align-items:center;justify-content:center;transition:all 0.2s;" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if($writerNotifCount > 0): ?><span class="writer-notif-badge" id="writerNotifBadge" style="position:absolute;top:2px;right:2px;min-width:18px;height:18px;background:#EF4444;color:#fff;font-size:0.65rem;font-weight:700;border-radius:50%;display:flex;align-items:center;justify-content:center;padding:0 4px;"><?= $writerNotifCount; ?></span><?php endif; ?>
          </button>
          <div class="writer-notif-dropdown" id="writerNotifDropdown" style="display:none;position:absolute;right:0;top:48px;width:340px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,0.15);z-index:999;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
              <span style="font-weight:700;font-size:0.92rem;">Notifications</span>
              <?php if($writerNotifCount > 0): ?><button onclick="writerMarkAllRead()" style="font-size:0.75rem;color:#7C3AED;background:none;border:none;cursor:pointer;font-weight:600;">Mark all read</button><?php endif; ?>
            </div>
            <div style="max-height:320px;overflow-y:auto;" id="writerNotifList">
              <?php if(!empty($writerNotifications)): foreach($writerNotifications as $nf): ?>
              <div class="notif-item" style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;gap:10px;align-items:flex-start;<?= $nf['is_read'] ? '' : 'background:rgba(124,58,237,0.04);'; ?>">
                <div style="width:32px;height:32px;border-radius:50%;background:<?= $nf['type']==='success'?'#D1FAE5':($nf['type']==='warning'?'#FEF3C7':'#EDE9FE'); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <i class="fas <?= $nf['type']==='success'?'fa-check':($nf['type']==='warning'?'fa-exclamation':'fa-info'); ?>" style="font-size:0.7rem;color:<?= $nf['type']==='success'?'#059669':($nf['type']==='warning'?'#D97706':'#7C3AED'); ?>;">
                  </i>
                </div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:0.82rem;font-weight:600;"><?= htmlspecialchars($nf['title']); ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars(substr($nf['message'],0,80)); ?></div>
                  <div style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;"><?= date('M d, g:i A', strtotime($nf['created_at'])); ?></div>
                </div>
              </div>
              <?php endforeach; else: ?>
              <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No notifications</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <a href="../pages/home.php" style="font-size:0.85rem;color:#7C3AED;text-decoration:none;"><i class="fas fa-external-link-alt"></i> View Store</a>
      </div>
    </div>

    <div class="writer-content">
      <?php if($tab === 'dashboard'): ?>
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
          <div class="stat-card"><div class="stat-icon" style="background:#EFF6FF;color:#2563EB;"><i class="fas fa-book"></i></div><div class="stat-value"><?= $totalBooks; ?></div><div class="stat-label">Total Books</div></div>
          <div class="stat-card"><div class="stat-icon" style="background:#F0FDF4;color:#16A34A;"><i class="fas fa-shopping-bag"></i></div><div class="stat-value"><?= number_format($writerOrderCount); ?></div><div class="stat-label">Total Orders</div></div>
          <div class="stat-card"><div class="stat-icon" style="background:#FEF3C7;color:#D97706;"><i class="fas fa-rupee-sign"></i></div><div class="stat-value">₹<?= number_format($totalWalletEarnings + $subTotalEarnings, 0); ?></div><div class="stat-label">Revenue</div><div class="stat-label" style="font-size:0.7rem;color:#94A3B8;">Orders + Subscription</div></div>
          <div class="stat-card"><div class="stat-icon" style="background:#FDF2F8;color:#EC4899;"><i class="fas fa-eye"></i></div><div class="stat-value"><?= number_format($totalReaders); ?></div><div class="stat-label">Active Readers</div></div>
        </div>

        <!-- Subscription Earnings Stats -->
        <!-- <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:32px;">
          <div class="stat-card" style="border-bottom:3px solid #10B981;">
            <div class="stat-icon" style="background:#D1FAE5;color:#059669;"><i class="fas fa-coins"></i></div>
            <div class="stat-value" style="color:#059669;">₹<?= number_format($subTotalEarnings,0); ?></div>
            <div class="stat-label">Sub Earnings (Total)</div>
          </div>
          <div class="stat-card" style="border-bottom:3px solid #6366F1;">
            <div class="stat-icon" style="background:#EEF2FF;color:#6366F1;"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-value" style="color:#6366F1;">₹<?= number_format($subMonthlyEarnings,0); ?></div>
            <div class="stat-label">This Month (Sub)</div>
          </div>
          <div class="stat-card" style="border-bottom:3px solid #F59E0B;">
            <div class="stat-icon" style="background:#FEF3C7;color:#F59E0B;"><i class="fas fa-book-reader"></i></div>
            <div class="stat-value" style="color:#F59E0B;"><?= number_format($subTotalReads); ?></div>
            <div class="stat-label">Subscription Reads</div>
          </div>
          <div class="stat-card" style="border-bottom:3px solid #EC4899;">
            <div class="stat-icon" style="background:#FCE7F3;color:#EC4899;"><i class="fas fa-trophy"></i></div>
            <div class="stat-value" style="font-size:1rem;color:#EC4899;"><?= htmlspecialchars(mb_substr($subTopBookTitle,0,18)); ?></div>
            <div class="stat-label">Top Book (₹<?= number_format($subTopBookEarning,0); ?>)</div>
          </div>
        </div> -->



        <!-- Charts Row 1 -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
          <div class="content-card"><div class="card-header"><h3><i class="fas fa-chart-line" style="color:#7C3AED;margin-right:6px;"></i>Monthly Earnings</h3></div><div style="padding:20px;"><canvas id="monthlySalesChart" height="180"></canvas></div></div>
          <div class="content-card"><div class="card-header"><h3><i class="fas fa-chart-bar" style="color:#2563EB;margin-right:6px;"></i>Book-wise Earnings</h3></div><div style="padding:20px;"><canvas id="bookEarningsChart" height="180"></canvas></div></div>
        </div>

        <!-- Charts Row 3 -->
        <div style="display:grid;grid-template-columns:1fr;gap:24px;margin-bottom:24px;">
          <div class="content-card"><div class="card-header"><h3>Revenue by Category</h3></div><div style="padding:20px;"><canvas id="writerCatChart" height="180"></canvas></div></div>
        </div>

        <div class="content-card">
          <div class="card-header"><h3>Recent Books</h3><a href="?tab=books" style="font-size:0.85rem;color:var(--primary);">View All</a></div>
          <table>
            <thead><tr><th>Book</th><th>Category</th><th>Price</th><th>Rating</th><th>Sales</th><th>Readers</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach(array_slice($myBooks,0,5) as $bk): ?>
              <tr>
                <td><div class="book-cell"><img src="<?= htmlspecialchars($bk['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><div class="book-name"><?= htmlspecialchars($bk['title']); ?></div></div></div></td>
                <td><span class="badge badge-primary"><?= htmlspecialchars($bk['category']); ?></span></td>
                <td>₹<?= number_format($bk['price'],0); ?></td>
                <td><span style="color:var(--accent);">★</span> <?= number_format($bk['book_avg_rating'] ?? $bk['rate'],1); ?></td>
                <td><?= number_format($bk['purchase_count']); ?></td>
                <td><i class="fas fa-eye" style="color:#EC4899;font-size:0.75rem;"></i> <?= number_format($bk['reader_count'] ?? 0); ?></td>
                <td><span class="badge <?= ($bk['status']??'approved')==='approved'?'badge-success':'badge-warning'; ?>"><?= ucfirst($bk['status']??'approved'); ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($myBooks)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted);">No books yet. <a href="add_book.php" style="color:var(--primary);">Add your first book</a></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php elseif($tab === 'books'): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
          <p style="color:var(--text-muted);"><?= count($myBooks); ?> books published</p>
          <a href="add_book.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Book</a>
        </div>
        <div class="content-card">
          <table>
            <thead><tr><th>Book</th><th>Category</th><th>Price</th><th>Sales</th><th>Readers</th><th>Rating</th><th>Reviews</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach($myBooks as $bk): ?>
              <tr>
                <td><div class="book-cell"><img src="<?= htmlspecialchars($bk['image']); ?>" onerror="this.src='../assets/images/default.jpg'"><div><div class="book-name"><?= htmlspecialchars($bk['title']); ?></div><div class="book-cat">by <?= htmlspecialchars($bk['author']); ?></div></div></div></td>
                <td><?= htmlspecialchars($bk['category']); ?></td>
                <td>₹<?= number_format($bk['price'],0); ?></td>
                <td><strong><?= number_format($bk['purchase_count']); ?></strong></td>
                <td><i class="fas fa-eye" style="color:#EC4899;font-size:0.7rem;"></i> <?= number_format($bk['reader_count'] ?? 0); ?></td>
                <td><span style="color:var(--accent);">★</span> <?= number_format($bk['book_avg_rating'] ?? 0, 1); ?></td>
                <td><?= intval($bk['review_count'] ?? 0); ?></td>
                <td>
                  <input type="number" class="stock-input" value="<?= intval($bk['stock'] ?? 0); ?>" min="0" data-book-id="<?= $bk['id']; ?>" onchange="updateStock(this)" style="width:65px;padding:5px 8px;border:1.5px solid var(--border-color);border-radius:var(--radius-sm);font-size:0.82rem;text-align:center;font-family:var(--font-sans);background:var(--bg-secondary);color:var(--text-primary);outline:none;">
                </td>
                <td><span class="badge <?= ($bk['status']??'approved')==='approved'?'badge-success':'badge-warning'; ?>"><?= ucfirst($bk['status']??'approved'); ?></span></td>
                <td style="display:flex;gap:6px;">
                  <a href="edit_book.php?id=<?= $bk['id']; ?>" class="action-btn edit"><i class="fas fa-edit"></i></a>
                  <a href="delete_book.php?id=<?= $bk['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this book?');"><i class="fas fa-trash"></i></a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($myBooks)): ?><tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted);">No books yet</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php elseif($tab === 'reviews'): ?>
        <!-- Reviews Tab -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
          <p style="color:var(--text-muted);"><?= $totalReviewCount; ?> reviews on your books</p>
          <div style="display:flex;align-items:center;gap:12px;">
            <div class="stat-card" style="padding:12px 20px;margin:0;"><span style="color:var(--accent);font-size:1.2rem;">★</span> <strong style="font-size:1.1rem;"><?= number_format($avgRating,1); ?></strong> <span style="color:var(--text-muted);font-size:0.82rem;">avg rating</span></div>
          </div>
        </div>

        <?php if(!empty($writerReviews)): ?>
        <div style="display:grid;gap:16px;">
          <?php foreach($writerReviews as $rv): ?>
          <div class="content-card" style="padding:20px;">
            <div style="display:flex;gap:16px;align-items:flex-start;">
              <img src="<?= htmlspecialchars($rv['book_image']); ?>" style="width:48px;height:64px;border-radius:8px;object-fit:cover;" onerror="this.src='../assets/images/default.jpg'">
              <div style="flex:1;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                  <div>
                    <strong style="font-size:0.92rem;"><?= htmlspecialchars($rv['book_title']); ?></strong>
                    <span style="color:var(--text-muted);font-size:0.82rem;margin-left:8px;">by <?= htmlspecialchars($rv['full_name']); ?></span>
                  </div>
                  <span style="font-size:0.75rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($rv['created_at'])); ?></span>
                </div>
                <div style="margin-bottom:6px;"><?php for($i=1;$i<=5;$i++): ?><span style="color:<?= $i<=($rv['rating']??5)?'#F59E0B':'#E2E8F0'; ?>;font-size:0.9rem;">&#9733;</span><?php endfor; ?></div>
                <p style="font-size:0.88rem;color:var(--text-secondary);line-height:1.6;"><?= htmlspecialchars($rv['review_text'] ?? ''); ?></p>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="content-card" style="text-align:center;padding:64px;"><i class="fas fa-star" style="font-size:2.5rem;color:var(--text-muted);margin-bottom:12px;display:block;"></i><h3 style="color:var(--text-muted);">No reviews yet</h3><p style="color:var(--text-muted);">Reviews will appear here when readers rate your books.</p></div>
        <?php endif; ?>

      <?php elseif($tab === 'readers'): ?>
        <!-- Readers Tab -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
          <p style="color:var(--text-muted);"><?= $totalReaderCount; ?> readers discovered your books</p>
        </div>

        <?php if(!empty($writerReaders)): ?>
        <div class="content-card">
          <table>
            <thead>
              <tr>
                <th>Reader</th>
                <th>Email</th>
                <th>Books Purchased</th>
                <th>Books Read</th>
                <th>Total Spent</th>
                <th>Subscription</th>
                <th>Last Activity</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($writerReaders as $rd): ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#EEF2FF,#E0E7FF);display:flex;align-items:center;justify-content:center;font-weight:700;color:#6366F1;font-size:0.8rem;overflow:hidden;flex-shrink:0;">
                      <?php if(!empty($rd['profile_image'])): ?><img src="../uploads/profiles/<?= htmlspecialchars($rd['profile_image']); ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><?= strtoupper(substr($rd['full_name'],0,1)); ?><?php endif; ?>
                    </div>
                    <strong style="font-size:0.88rem;"><?= htmlspecialchars($rd['full_name']); ?></strong>
                  </div>
                </td>
                <td style="font-size:0.82rem;color:var(--text-muted);"><?= htmlspecialchars($rd['email']); ?></td>
                <td style="text-align:center;font-weight:700;color:#2563EB;"><?= intval($rd['books_purchased']); ?></td>
                <td style="text-align:center;font-weight:700;color:#059669;"><?= intval($rd['books_read']); ?></td>
                <td style="font-weight:700;color:#7C3AED;">₹<?= number_format($rd['total_spent'],0); ?></td>
                <td>
                  <?php if(!empty($rd['subscription_plan'])): ?>
                    <span class="badge badge-info"><?= ucfirst($rd['subscription_plan']); ?></span>
                  <?php else: ?>
                    <span style="font-size:0.78rem;color:#94A3B8;">None</span>
                  <?php endif; ?>
                </td>
                <td style="font-size:0.78rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($rd['last_activity'])); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div class="content-card" style="text-align:center;padding:64px;"><i class="fas fa-users" style="font-size:2.5rem;color:var(--text-muted);margin-bottom:12px;display:block;"></i><h3 style="color:var(--text-muted);">No readers yet</h3><p style="color:var(--text-muted);">Readers who purchase or read your books will appear here.</p></div>
        <?php endif; ?>

      <?php elseif($tab === 'earnings'): ?>
        <!-- Earnings Cards -->
        <div class="wallet-grid">
          <div class="wallet-card total">
            <div class="wallet-icon">💰</div>
            <div class="wallet-amount" style="color:#2563EB;">₹<?= number_format($totalWalletEarnings + $subTotalEarnings,0); ?></div>
            <div class="wallet-label">Total Earning</div>
          </div>
          <div class="wallet-card available">
            <div class="wallet-icon">✅</div>
            <div class="wallet-amount" style="color:#059669;">₹<?= number_format($availableBalance,0); ?></div>
            <div class="wallet-label">Available Balance</div>
          </div>
          <div class="wallet-card withdrawn">
            <div class="wallet-icon">💸</div>
            <div class="wallet-amount" style="color:#7C3AED;">₹<?= number_format($withdrawnBalance,0); ?></div>
            <div class="wallet-label">Withdrawn</div>
          </div>
          <div class="wallet-card holding">
            <div class="wallet-icon">⏳</div>
            <div class="wallet-amount" style="color:#D97706;">₹<?= number_format($holdingBalance,0); ?></div>
            <div class="wallet-label">Holding</div>
          </div>
        </div>

        <!-- Info Banner -->
        <?php if($holdingBalance > 0): ?>
        <div style="background:#FEF3C7;border:1px solid #FCD34D;border-radius:12px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;gap:12px;font-size:0.88rem;">
          <i class="fas fa-info-circle" style="color:#D97706;font-size:1.1rem;"></i>
          <span><strong>Holding funds:</strong> ₹<?= number_format($holdingBalance,0); ?> is in holding period. It will become available automatically. <a href="javascript:location.reload();" style="color:#D97706;font-weight:600;">Refresh</a></span>
        </div>
        <?php endif; ?>

        <!-- Withdraw Button -->
        <?php if($availableBalance > 0): ?>
        <div style="margin-bottom:24px;">
          <a href="?tab=withdrawals" class="withdraw-btn"><i class="fas fa-wallet"></i> Withdraw Funds — ₹<?= number_format($availableBalance,0); ?> Available</a>
        </div>
        <?php endif; ?>

        <!-- Combined Transactions Table (Order + Subscription) -->
        <?php
        // Merge order wallet + subscription earnings into one list
        $allEarnings = [];
        foreach($walletTransactions as $wt) {
          $allEarnings[] = ['type'=>'Order','book'=>$wt['book_title']??'N/A','amount'=>$wt['amount'],'status'=>$wt['status'],'date'=>$wt['created_at'],'ref'=>'#'.$wt['order_id']];
        }
        // Fetch subscription earnings for this writer
        $subEarnQ = $conn->prepare("SELECT we.*, b.title FROM writer_earnings we JOIN books b ON we.book_id=b.id WHERE we.writer_id=? ORDER BY we.created_at DESC LIMIT 30");
        if($subEarnQ) { $subEarnQ->bind_param("i",$writer_id); $subEarnQ->execute(); $subEarnR=$subEarnQ->get_result(); while($se=$subEarnR->fetch_assoc()) { $allEarnings[]=['type'=>'Subscription','book'=>$se['title'],'amount'=>$se['earning_amount'],'status'=>'Completed','date'=>$se['created_at'],'ref'=>'Sub Read']; } $subEarnQ->close(); }
        // Sort by date descending
        usort($allEarnings, function($a,$b){ return strtotime($b['date'])-strtotime($a['date']); });
        ?>
        <div class="content-card">
          <div class="card-header"><h3>Transactions</h3></div>
          <table>
            <thead><tr><th>Type</th><th>Ref</th><th>Book</th><th>Earning</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach($allEarnings as $e): ?>
              <tr>
                <td><span style="padding:3px 10px;border-radius:20px;font-size:0.72rem;font-weight:600;<?= $e['type']==='Order'?'background:#DBEAFE;color:#2563EB;':'background:#F3E8FF;color:#7C3AED;'; ?>"><?= $e['type']; ?></span></td>
                <td style="font-weight:600;"><?= $e['ref']; ?></td>
                <td><?= htmlspecialchars($e['book']); ?></td>
                <td style="font-weight:700;color:#059669;">₹<?= number_format($e['amount'],0); ?></td>
                <td><span class="badge <?= $e['status']==='Available'||$e['status']==='Completed'?'badge-success':($e['status']==='Holding'?'badge-warning':'badge-info'); ?>"><?= $e['status']; ?></span></td>
                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y H:i', strtotime($e['date'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($allEarnings)): ?><tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted);">No earnings yet. Start selling books to earn!</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php elseif($tab === 'withdrawals'): ?>
        <!-- Withdrawal Form -->
        <?php if($availableBalance > 0): ?>
        <div class="withdraw-section">
          <h3><i class="fas fa-money-bill-transfer" style="color:#7C3AED;"></i> Request Withdrawal</h3>
          <p style="color:var(--text-muted);font-size:0.88rem;margin-bottom:20px;">Available balance: <strong style="color:#059669;">₹<?= number_format($availableBalance,0); ?></strong></p>

          <form method="POST" action="withdraw.php" id="withdrawForm">
            <div class="withdraw-form">
              <div class="form-group">
                <label>Amount (₹)</label>
                <input type="number" name="amount" id="withdrawAmount" placeholder="Enter amount" required min="1" max="<?= $availableBalance; ?>" step="1">
              </div>

              <div class="form-group">
                <label>Payment Method</label>
                <input type="hidden" name="payment_method" id="payMethodInput" value="upi">
                <div class="method-options">
                  <div class="method-option selected" onclick="selectPayMethod('upi', this)"><i class="fas fa-mobile-alt"></i><span>UPI</span></div>
                  <div class="method-option" onclick="selectPayMethod('bank', this)"><i class="fas fa-university"></i><span>Bank Transfer</span></div>
                </div>
              </div>

              <div class="form-group full" id="upiField">
                <label>UPI ID</label>
                <input type="text" name="upi_id" placeholder="yourname@upi" id="upiInput">
              </div>

              <div class="bank-fields" id="bankFields">
                <div class="form-group">
                  <label>Bank Name</label>
                  <input type="text" name="bank_name" placeholder="e.g., State Bank of India">
                </div>
                <div class="form-group">
                  <label>Account Number</label>
                  <input type="text" name="bank_account" placeholder="Account number">
                </div>
                <div class="form-group">
                  <label>IFSC Code</label>
                  <input type="text" name="bank_ifsc" placeholder="e.g., SBIN0001234">
                </div>
              </div>

              <div class="full" style="margin-top:8px;">
                <button type="submit" class="withdraw-btn" id="submitWithdraw"><i class="fas fa-paper-plane"></i> Submit Withdrawal Request</button>
              </div>
            </div>
          </form>
        </div>
        <?php else: ?>
        <div style="background:#F8FAFC;border:1px solid var(--border-color);border-radius:12px;padding:32px;text-align:center;margin-bottom:24px;">
          <i class="fas fa-wallet" style="font-size:2rem;color:var(--text-muted);margin-bottom:12px;display:block;"></i>
          <h3 style="margin-bottom:6px;">No Funds Available</h3>
          <p style="color:var(--text-muted);font-size:0.88rem;">
            <?php if($holdingBalance > 0): ?>
              You have ₹<?= number_format($holdingBalance,0); ?> in holding. It will become available after the holding period.
            <?php else: ?>
              Start selling books to earn and withdraw funds.
            <?php endif; ?>
          </p>
        </div>
        <?php endif; ?>

        <!-- Withdrawal History -->
        <div class="content-card">
          <div class="card-header"><h3>Withdrawal History</h3></div>
          <table>
            <thead><tr><th>ID</th><th>Amount</th><th>Method</th><th>Details</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach($withdrawals as $w): ?>
              <tr>
                <td style="font-weight:700;color:var(--text-muted);">#<?= $w['id']; ?></td>
                <td style="font-weight:700;">₹<?= number_format($w['amount'],0); ?></td>
                <td><span class="badge badge-info"><?= strtoupper($w['payment_method'] ?? 'UPI'); ?></span></td>
                <td style="font-size:0.82rem;">
                  <?php if(($w['payment_method'] ?? 'upi') === 'upi'): ?>
                    <?= htmlspecialchars($w['upi_id'] ?? '—'); ?>
                  <?php else: ?>
                    <?= htmlspecialchars(($w['bank_name'] ?? '') . ' / ' . ($w['bank_account'] ?? '')); ?>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= $w['status']==='completed'?'badge-success':($w['status']==='rejected'?'badge-danger':'badge-warning'); ?>">
                    <?= ucfirst($w['status']); ?>
                  </span>
                </td>
                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($w['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($withdrawals)): ?><tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted);">No withdrawal requests yet</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php elseif($tab === 'orders'): ?>
        <!-- Orders Tab (#14) -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
          <p style="color:var(--text-muted);"><?= $writerOrderCount; ?> orders on your books</p>
        </div>
        <div class="content-card">
          <table>
            <thead><tr><th>Order ID</th><th>Buyer</th><th>Books</th><th>Total Qty</th><th>Revenue</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach($writerOrders as $wo): ?>
              <tr>
                <td style="font-weight:700;">#<?= $wo['id']; ?></td>
                <td>
                  <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($wo['buyer_name']); ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($wo['buyer_email']); ?></div>
                </td>
                <td><?= $wo['total_books']; ?></td>
                <td><?= $wo['total_qty']; ?></td>
                <td style="font-weight:700;color:#059669;">₹<?= number_format($wo['total_price'],0); ?></td>
                <td><span class="badge badge-info"><?= strtoupper($wo['payment_method'] ?? 'COD'); ?></span></td>
                <td>
                  <?php
                  $os = $wo['order_status'] ?? 'pending';
                  $osBadge = $os==='completed'?'badge-success':($os==='cancelled'?'badge-danger':'badge-warning');
                  ?>
                  <span class="badge <?= $osBadge; ?>"><?= ucfirst($os); ?></span>
                </td>
                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($wo['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if(empty($writerOrders)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-muted);">No orders yet. Your sales will appear here.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php elseif($tab === 'profile'): ?>
        <div class="content-card">
          <div class="card-body">
            <div style="display:flex;align-items:center;gap:24px;margin-bottom:32px;">
              <div style="width:80px;height:80px;border-radius:50%;background:#7C3AED;display:flex;align-items:center;justify-content:center;color:#fff;font-size:2rem;font-weight:700;">
                <?php if(!empty($writer['profile_image'])): ?>
                  <img src="../uploads/profiles/<?= htmlspecialchars($writer['profile_image']); ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;">
                <?php else: ?>
                  <?= strtoupper(substr($writer_name,0,1)); ?>
                <?php endif; ?>
              </div>
              <div><h3><?= htmlspecialchars($writer_name); ?></h3><p style="color:var(--text-muted);font-size:0.88rem;"><?= htmlspecialchars($writer['email']); ?></p><span class="badge badge-success">Approved Writer</span></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
              <div class="info-card" style="padding:16px;background:var(--gray-50);border-radius:var(--radius-md);"><div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Email</div><div style="font-weight:600;"><?= htmlspecialchars($writer['email']); ?></div></div>
              <div class="info-card" style="padding:16px;background:var(--gray-50);border-radius:var(--radius-md);"><div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Mobile</div><div style="font-weight:600;"><?= htmlspecialchars($writer['mobile'] ?? 'Not provided'); ?></div></div>
              <div class="info-card" style="padding:16px;background:var(--gray-50);border-radius:var(--radius-md);grid-column:1/-1;"><div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Bio</div><div style="font-weight:500;line-height:1.6;"><?= htmlspecialchars($writer['bio'] ?? 'No bio added yet'); ?></div></div>
              <div class="info-card" style="padding:16px;background:var(--gray-50);border-radius:var(--radius-md);grid-column:1/-1;"><div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Social Links</div><div style="font-weight:500;"><?= htmlspecialchars($writer['social_links'] ?? 'None'); ?></div></div>
              <div class="info-card" style="padding:16px;background:var(--gray-50);border-radius:var(--radius-md);"><div style="font-size:0.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Member Since</div><div style="font-weight:600;"><?= date('M d, Y', strtotime($writer['created_at'])); ?></div></div>
            </div>
          </div>
        </div>


      <?php elseif($tab === 'chat'): ?>
      <!-- ==================== WRITER CHAT UI ==================== -->
      <style>
        .writer-topbar { display:none !important; }
        .writer-content { padding:0 !important; }

        .chat-layout { display:flex; height:100vh; background:var(--bg-card); border-radius:0; overflow:hidden; }
        .chat-sidebar { width:320px; border-right:1px solid var(--border-color); display:flex; flex-direction:column; background:var(--bg-card); flex-shrink:0; }
        .chat-sidebar-header { padding:16px; border-bottom:1px solid var(--border-color); }
        .chat-sidebar-header h3 { font-size:1rem; font-weight:700; margin-bottom:0; }
        .chat-contact-list { flex:1; overflow-y:auto; }
        .chat-contact { display:flex; align-items:center; gap:12px; padding:14px 16px; cursor:pointer; transition:background 0.15s; border-bottom:1px solid var(--border-color); position:relative; }
        .chat-contact:hover { background:var(--gray-50); }
        .chat-contact.active { background:rgba(124,58,237,0.08); border-right:3px solid #7C3AED; }
        .chat-contact-av { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#2563EB,#7C3AED); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.9rem; flex-shrink:0; position:relative; }
        .chat-contact-av .online-dot { position:absolute; bottom:0; right:0; width:10px; height:10px; background:#10B981; border-radius:50%; border:2px solid var(--bg-card); }
        .chat-contact-info { flex:1; min-width:0; }
        .chat-contact-name { font-weight:600; font-size:0.88rem; color:var(--text-primary); }
        .chat-contact-preview { font-size:0.78rem; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px; }
        .chat-contact-meta { display:flex; flex-direction:column; align-items:flex-end; gap:4px; flex-shrink:0; }
        .chat-contact-time { font-size:0.68rem; color:var(--text-muted); }
        .chat-unread-badge { background:#7C3AED; color:#fff; font-size:0.65rem; font-weight:700; min-width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; padding:0 4px; }

        .chat-main { flex:1; display:flex; flex-direction:column; background:#FAFBFC; }
        .chat-main-header { padding:14px 20px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between; background:var(--bg-card); }
        .chat-main-header .chat-user-info { display:flex; align-items:center; gap:12px; }
        .chat-main-header .chat-hdr-av { width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,#2563EB,#7C3AED); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.85rem; }
        .chat-main-header h4 { font-size:0.95rem; font-weight:600; }
        .chat-main-header .online-text { font-size:0.72rem; color:#10B981; }
        .chat-main-header .offline-text { font-size:0.72rem; color:var(--text-muted); }

        .chat-messages { flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:8px; }
        .chat-msg { max-width:70%; padding:10px 16px; border-radius:16px; font-size:0.88rem; line-height:1.5; animation:msgIn 0.15s ease; position:relative; }
        .chat-msg.sent { align-self:flex-end; background:linear-gradient(135deg,#7C3AED,#6D28D9); color:#fff; border-bottom-right-radius:4px; }
        .chat-msg.received { align-self:flex-start; background:#fff; color:var(--text-primary); border:1px solid var(--border-color); border-bottom-left-radius:4px; }
        .chat-msg .msg-time { font-size:0.65rem; opacity:0.7; margin-top:4px; display:flex; align-items:center; gap:4px; }
        .chat-msg.sent .msg-time { justify-content:flex-end; }

        .chat-input-bar { padding:14px 20px; border-top:1px solid var(--border-color); display:flex; gap:12px; align-items:center; background:var(--bg-card); }
        .chat-input-bar input { flex:1; padding:12px 18px; border:1.5px solid var(--border-color); border-radius:24px; font-size:0.9rem; font-family:var(--font-sans); outline:none; background:var(--bg-secondary); color:var(--text-primary); transition:border-color 0.2s; }
        .chat-input-bar input:focus { border-color:#7C3AED; }
        .chat-send-btn { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#7C3AED,#6D28D9); color:#fff; border:none; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; transition:all 0.2s; flex-shrink:0; }
        .chat-send-btn:hover { transform:scale(1.06); box-shadow:0 4px 12px rgba(124,58,237,0.3); }

        .chat-empty { flex:1; display:flex; align-items:center; justify-content:center; flex-direction:column; gap:12px; color:var(--text-muted); }
        .chat-empty i { font-size:3rem; opacity:0.3; }
        .chat-empty p { font-size:0.9rem; }

        @keyframes msgIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
        @media(max-width:768px) { .chat-sidebar { width:80px; } .chat-contact-info, .chat-contact-meta, .chat-sidebar-header h3 { display:none; } .chat-sidebar-header { padding:12px 8px; } }
      </style>

      <div class="chat-layout" id="writerChatLayout">
        <!-- Sidebar — Admin only -->
        <div class="chat-sidebar">
          <div class="chat-sidebar-header">
            <h3><i class="fas fa-comments" style="color:#7C3AED;margin-right:6px;"></i> Messages</h3>
          </div>
          <div class="chat-contact-list" id="writerChatContactList">
            <div style="text-align:center;padding:32px;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>
          </div>
        </div>
        <!-- Main Chat Area -->
        <div class="chat-main" id="writerChatMainArea">
          <div class="chat-empty">
            <i class="fas fa-comments"></i>
            <p>Select Admin to start chatting</p>
          </div>
        </div>
      </div>

      <script>
      // ===== WRITER CHAT SYSTEM =====
      let wActiveContactId = null;
      let wActiveContactRole = 'admin';
      let wLastChatMsgId = 0;
      let wChatPollInterval = null;
      let wStatusPollInterval = null;

      function wLoadContacts() {
        fetch('../includes/ajax_chat.php?action=get_contacts&caller=writer')
          .then(r=>r.json()).then(d=>{
            if(d.status==='success') wRenderContacts(d.contacts);
          });
      }

      function wRenderContacts(contacts) {
        const list = document.getElementById('writerChatContactList');
        if(contacts.length === 0) {
          list.innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);font-size:0.85rem;">No contacts yet</div>';
          return;
        }
        list.innerHTML = contacts.map(c => {
          const initial = 'A';
          const onlineDot = c.online ? '<div class="online-dot"></div>' : '';
          const unread = parseInt(c.unread_count) > 0 ? `<div class="chat-unread-badge">${c.unread_count}</div>` : '';
          const preview = c.last_message ? wEsc(c.last_message.substring(0,35)) + (c.last_message.length > 35 ? '...' : '') : '<em style="opacity:0.5;">No messages yet</em>';
          return `<div class="chat-contact ${c.id == wActiveContactId ? 'active' : ''}" onclick="wOpenChat(${c.id},'admin','${wEsc(c.full_name || 'Admin')}')">
            <div class="chat-contact-av">${initial}${onlineDot}</div>
            <div class="chat-contact-info">
              <div class="chat-contact-name">${wEsc(c.full_name || 'Admin')}</div>
              <div class="chat-contact-preview">${preview}</div>
            </div>
            <div class="chat-contact-meta">
              <span class="chat-contact-time">${c.last_message_ago || ''}</span>
              ${unread}
            </div>
          </div>`;
        }).join('');
      }

      function wOpenChat(contactId, contactRole, name) {
        wActiveContactId = contactId;
        wActiveContactRole = contactRole;
        wLastChatMsgId = 0;

        const mainArea = document.getElementById('writerChatMainArea');
        mainArea.innerHTML = `
          <div class="chat-main-header">
            <div class="chat-user-info">
              <div class="chat-hdr-av">A</div>
              <div><h4>${wEsc(name)}</h4><div id="wChatOnlineStatus" class="offline-text">Checking...</div></div>
            </div>
          </div>
          <div class="chat-messages" id="wChatMessagesArea">
            <div style="text-align:center;padding:20px;color:var(--text-muted);"><i class="fas fa-spinner fa-spin"></i></div>
          </div>
          <div class="chat-input-bar">
            <input type="text" id="wChatMsgInput" placeholder="Type a message..." onkeydown="if(event.key==='Enter')wSendMessage()">
            <button class="chat-send-btn" onclick="wSendMessage()" title="Send"><i class="fas fa-paper-plane"></i></button>
          </div>`;

        // Mark active in sidebar
        document.querySelectorAll('.chat-contact').forEach(el => el.classList.remove('active'));
        event.target.closest('.chat-contact')?.classList.add('active');

        // Load history
        fetch(`../includes/ajax_chat.php?action=fetch_old_messages&contact_id=${contactId}&contact_role=${contactRole}&caller=writer`)
          .then(r=>r.json()).then(d=>{
            const area = document.getElementById('wChatMessagesArea');
            area.innerHTML = '';
            if(d.status==='success' && d.messages.length > 0) {
              d.messages.forEach(m => wAppendChatMsg(m));
              area.scrollTop = area.scrollHeight;
            } else {
              area.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-comments" style="font-size:2rem;display:block;margin-bottom:8px;opacity:0.3;"></i>Start a conversation with Admin</div>';
            }
          });

        // Mark as seen
        const seenFd = new FormData();
        seenFd.append('action','mark_seen');
        seenFd.append('contact_id', contactId);
        seenFd.append('contact_role', contactRole);
        seenFd.append('caller','writer');
        fetch('../includes/ajax_chat.php', {method:'POST', body:seenFd});

        // Start polling
        if(wChatPollInterval) clearInterval(wChatPollInterval);
        if(wStatusPollInterval) clearInterval(wStatusPollInterval);
        wChatPollInterval = setInterval(wPollNewMessages, 5000);
        wStatusPollInterval = setInterval(wCheckOnline, 3000);
        wCheckOnline();
      }

      function wAppendChatMsg(m) {
        const area = document.getElementById('wChatMessagesArea');
        if(!area) return;
        const empty = area.querySelector('[style*="text-align:center"]');
        if(empty && (empty.textContent.includes('Start') || empty.textContent.includes('Loading'))) empty.remove();

        const div = document.createElement('div');
        div.className = 'chat-msg ' + (m.is_mine ? 'sent' : 'received');
        const seenIcon = m.is_mine ? (m.is_seen == 1 ? ' <i class="fas fa-check-double" style="font-size:0.6rem;"></i>' : ' <i class="fas fa-check" style="font-size:0.6rem;"></i>') : '';
        div.innerHTML = wEsc(m.message) + `<div class="msg-time">${m.time}${seenIcon}</div>`;
        area.appendChild(div);
        if(m.id && m.id > wLastChatMsgId) wLastChatMsgId = m.id;
        area.scrollTop = area.scrollHeight;
      }

      function wSendMessage() {
        if(!wActiveContactId) return;
        const input = document.getElementById('wChatMsgInput');
        const msg = input.value.trim();
        if(!msg) return;
        input.value = '';

        const fd = new FormData();
        fd.append('action','send_message');
        fd.append('receiver_id', wActiveContactId);
        fd.append('receiver_role', wActiveContactRole);
        fd.append('message', msg);

        fd.append('caller','writer');
        fetch('../includes/ajax_chat.php', {method:'POST', body:fd})
          .then(r=>r.json()).then(d=>{
            if(d.status==='success') {
              d.message.is_mine = true;
              wAppendChatMsg(d.message);
              wLoadContacts();
            }
          });
      }

      function wPollNewMessages() {
        if(!wActiveContactId) return;
        fetch(`../includes/ajax_chat.php?action=fetch_messages&contact_id=${wActiveContactId}&contact_role=${wActiveContactRole}&last_id=${wLastChatMsgId}&caller=writer`)
          .then(r=>r.json()).then(d=>{
            if(d.status==='success' && d.messages.length > 0) {
              d.messages.forEach(m => {
                if(!m.is_mine) wAppendChatMsg(m);
                if(m.id > wLastChatMsgId) wLastChatMsgId = m.id;
              });
              const fd = new FormData();
              fd.append('action','mark_seen');
              fd.append('contact_id', wActiveContactId);
              fd.append('contact_role', wActiveContactRole);
              fd.append('caller','writer');
              fetch('../includes/ajax_chat.php', {method:'POST', body:fd});
              wLoadContacts();
            }
          }).catch(()=>{});
      }

      function wCheckOnline() {
        if(!wActiveContactId) return;
        fetch(`../includes/ajax_chat.php?action=online_status&contact_id=${wActiveContactId}&contact_role=${wActiveContactRole}&caller=writer`)
          .then(r=>r.json()).then(d=>{
            const el = document.getElementById('wChatOnlineStatus');
            if(el) {
              el.textContent = d.online ? 'Online' : 'Offline';
              el.className = d.online ? 'online-text' : 'offline-text';
            }
          }).catch(()=>{});
        // Heartbeat
        fetch('../includes/ajax_chat.php?action=heartbeat&caller=writer').catch(()=>{});
      }

      function wEsc(s) { if(!s)return''; const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

      // Initial load
      wLoadContacts();
      setInterval(wLoadContacts, 5000);

      // Auto-open admin if only one contact
      setTimeout(() => {
        const contacts = document.querySelectorAll('#writerChatContactList .chat-contact');
        if(contacts.length === 1) contacts[0].click();
      }, 800);
      </script>

      <?php endif; ?>
    </div>
  </main>
</div>

<script>
// Payment method selector for withdrawal
function selectPayMethod(method, el) {
  document.getElementById('payMethodInput').value = method;
  document.querySelectorAll('.method-option').forEach(e => e.classList.remove('selected'));
  el.classList.add('selected');

  const upiField = document.getElementById('upiField');
  const bankFields = document.getElementById('bankFields');

  if (method === 'upi') {
    upiField.style.display = 'flex';
    bankFields.classList.remove('show');
    document.getElementById('upiInput').required = true;
  } else {
    upiField.style.display = 'none';
    bankFields.classList.add('show');
    document.getElementById('upiInput').required = false;
  }
}

// Withdrawal form validation
const withdrawForm = document.getElementById('withdrawForm');
if (withdrawForm) {
  withdrawForm.addEventListener('submit', function(e) {
    const amount = parseFloat(document.getElementById('withdrawAmount').value);
    const available = <?= $availableBalance; ?>;

    if (amount <= 0) {
      e.preventDefault();
      alert('Amount must be greater than 0');
      return;
    }
    if (amount > available) {
      e.preventDefault();
      alert('Amount exceeds available balance of ₹' + available.toLocaleString());
      return;
    }

    const method = document.getElementById('payMethodInput').value;
    if (method === 'upi') {
      const upi = document.getElementById('upiInput').value.trim();
      if (!upi || !upi.includes('@')) {
        e.preventDefault();
        alert('Please enter a valid UPI ID (e.g., name@upi)');
        return;
      }
    }

    document.getElementById('submitWithdraw').disabled = true;
    document.getElementById('submitWithdraw').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
  });
}

// Auto-refresh wallet availability check
setInterval(() => {
  fetch('../includes/check_wallet_availability.php')
    .then(r => r.json())
    .then(data => {
      if (data.updated > 0) location.reload();
    })
    .catch(() => {});
}, 30000); // Check every 30 seconds

// ===== WRITER NOTIFICATION SYSTEM =====
const writerNotifBtn = document.getElementById('writerNotifBtn');
const writerNotifDrop = document.getElementById('writerNotifDropdown');
if (writerNotifBtn && writerNotifDrop) {
  writerNotifBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    writerNotifDrop.style.display = writerNotifDrop.style.display === 'none' ? 'block' : 'none';
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.writer-notif-menu')) writerNotifDrop.style.display = 'none';
  });
}

function writerMarkAllRead() {
  fetch('../includes/mark_notifications.php', { method: 'POST' })
    .then(r => r.json()).then(d => {
      if (d.status === 'ok') {
        const badge = document.getElementById('writerNotifBadge');
        if (badge) badge.remove();
        document.querySelectorAll('#writerNotifList .notif-item').forEach(i => i.style.background = '');
        writerRefreshNotifications();
      }
    }).catch(() => {});
}

let writerLastNotifCount = <?= $writerNotifCount; ?>;
function writerRefreshNotifications() {
  fetch('../includes/ajax_notifications.php')
    .then(r => r.json())
    .then(data => {
      // Update badge
      let badge = document.getElementById('writerNotifBadge');
      if (data.count > 0) {
        if (!badge && writerNotifBtn) {
          badge = document.createElement('span');
          badge.id = 'writerNotifBadge';
          badge.style.cssText = 'position:absolute;top:2px;right:2px;min-width:18px;height:18px;background:#EF4444;color:#fff;font-size:0.65rem;font-weight:700;border-radius:50%;display:flex;align-items:center;justify-content:center;padding:0 4px;';
          writerNotifBtn.appendChild(badge);
        }
        if (badge) badge.textContent = data.count;
      } else {
        if (badge) badge.remove();
      }

      // Play sound on new notifications
      if (data.count > writerLastNotifCount && writerLastNotifCount >= 0 && data.count - writerLastNotifCount > 0) {
        try {
          const snd = new Audio('../assets/sound/notication.wav');
          snd.volume = 0.5;
          snd.play().catch(() => {});
        } catch(e) {}
      }
      writerLastNotifCount = data.count;

      // Update dropdown content
      const list = document.getElementById('writerNotifList');
      if (list && data.notifications) {
        const iconMap = { success: 'fa-check', info: 'fa-info', warning: 'fa-exclamation' };
        const colorMap = { success: '#059669', info: '#7C3AED', warning: '#D97706' };
        const bgMap = { success: '#D1FAE5', info: '#EDE9FE', warning: '#FEF3C7' };
        let html = '';
        if (data.notifications.length > 0) {
          data.notifications.forEach(n => {
            const t = n.type || 'info';
            const ub = !n.is_read ? 'background:rgba(124,58,237,0.04);' : '';
            html += '<div class="notif-item" style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;gap:10px;align-items:flex-start;' + ub + '">';
            html += '<div style="width:32px;height:32px;border-radius:50%;background:' + (bgMap[t]||bgMap.info) + ';display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fas ' + (iconMap[t]||iconMap.info) + '" style="font-size:0.7rem;color:' + (colorMap[t]||colorMap.info) + ';"></i></div>';
            html += '<div style="flex:1;min-width:0;"><div style="font-size:0.82rem;font-weight:600;">' + escHtml(n.title) + '</div>';
            html += '<div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">' + escHtml((n.message||'').substring(0,80)) + '</div>';
            html += '<div style="font-size:0.68rem;color:var(--text-muted);margin-top:4px;">' + escHtml(n.time_ago) + '</div></div></div>';
          });
        } else {
          html = '<div style="padding:32px;text-align:center;color:var(--text-muted);font-size:0.85rem;"><i class="fas fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>No notifications</div>';
        }
        list.innerHTML = html;
      }
    }).catch(() => {});
}
function escHtml(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
setInterval(writerRefreshNotifications, 5000);
</script>

<!-- Chart.js Initialization -->
<script>
// Monthly Earnings (single line — order + subscription combined)
if(document.getElementById('monthlySalesChart')) {
  new Chart(document.getElementById('monthlySalesChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($monthlySalesLabels); ?>,
      datasets: [{
        label: 'Earnings (₹)',
        data: <?= json_encode($monthlyEarningsData); ?>,
        borderColor: '#7C3AED',
        backgroundColor: 'rgba(124,58,237,0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#7C3AED',
        pointRadius: 5,
        pointHoverRadius: 7,
        borderWidth: 2.5
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } } },
      scales: {
        y: { beginAtZero: true, title: { display: true, text: 'Earnings (₹)' }, grid: { color: 'rgba(0,0,0,0.04)' } },
        x: { grid: { display: false } }
      }
    }
  });
}

// Book-wise Earnings (order + subscription combined)
if(document.getElementById('bookEarningsChart')) {
  new Chart(document.getElementById('bookEarningsChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($bookChartLabels); ?>,
      datasets: [{
        label: 'Earnings (₹)',
        data: <?= json_encode($bookChartEarnings); ?>,
        backgroundColor: 'rgba(37,99,235,0.7)',
        borderColor: '#2563EB',
        borderWidth: 2,
        borderRadius: 6,
        barThickness: 28
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } },
      scales: {
        y: { beginAtZero: true, title: { display: true, text: 'Earnings (₹)' }, grid: { color: 'rgba(0,0,0,0.04)' } },
        x: { grid: { display: false } }
      }
    }
  });
}

// Category Revenue (line chart) — kept as-is
<?php if(!empty($writerCatLabels)): ?>
if(document.getElementById('writerCatChart')) {
  new Chart(document.getElementById('writerCatChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode($writerCatLabels); ?>,
      datasets: [{
        label: 'Revenue (₹)',
        data: <?= json_encode($writerCatRevenue); ?>,
        borderColor: '#10B981',
        backgroundColor: 'rgba(16,185,129,0.1)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#10B981',
        pointRadius: 5,
        pointHoverRadius: 7,
        borderWidth: 2.5
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } },
      scales: {
        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.04)' } },
        x: { grid: { display: false } }
      }
    }
  });
}
<?php endif; ?>
</script>



<!-- Stock Update AJAX -->
<script>
function updateStock(input) {
  const bookId = input.dataset.bookId;
  const stock = parseInt(input.value);
  if(isNaN(stock) || stock < 0) { alert('Stock must be 0 or more'); return; }

  const fd = new FormData();
  fd.append('book_id', bookId);
  fd.append('stock', stock);

  fetch('update_stock.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'ok') {
        input.style.borderColor = '#10B981';
        setTimeout(() => input.style.borderColor = '', 1500);
      } else {
        alert(data.message || 'Failed to update stock');
      }
    })
    .catch(() => alert('Failed to update stock'));
}
</script>
</body>
</html>
