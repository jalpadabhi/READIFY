<?php
session_start();
include("../includes/db.php");
include("../config/config.php");

// Check login
if(!isset($_SESSION['user_id'])) {
    header("Location: ../user/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Store book_id for return redirect after subscription
if(isset($_GET['book_id']) && intval($_GET['book_id']) > 0) {
    $_SESSION['sub_return_book_id'] = intval($_GET['book_id']);
}
$returnBookId = $_SESSION['sub_return_book_id'] ?? null;

// Get current subscription
$currentPlan = null;
$subExpiry = null;
$booksUsed = 0;
$booksLimit = 0;
$uq = $conn->prepare("SELECT u.subscription_plan, u.subscription_expiry, s.books_used, s.books_limit 
    FROM users u 
    LEFT JOIN subscriptions s ON s.user_id = u.id AND s.status = 'active' AND s.end_date >= CURDATE()
    WHERE u.id = ?
    ORDER BY s.id DESC LIMIT 1");
$uq->bind_param("i", $user_id);
$uq->execute();
$uq->bind_result($currentPlan, $subExpiry, $booksUsed, $booksLimit);
$uq->fetch();
$uq->close();

$isActive = ($currentPlan && $subExpiry && strtotime($subExpiry) > time());

// Fetch premium books (price > 900)
$premiumBooks = [];
$pbq = mysqli_query($conn, "SELECT id, title, author, image, price FROM books WHERE price > 900 AND (status='approved' OR status IS NULL) ORDER BY price DESC LIMIT 8");
if($pbq) { while($pb = mysqli_fetch_assoc($pbq)) $premiumBooks[] = $pb; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Subscription Plans — Readify</title>
<meta name="description" content="Choose a Readify subscription plan to access our book reading library. Basic, Standard, and Premium plans available.">
<link rel="stylesheet" href="../assets/css/theme.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { min-height:100vh; background:linear-gradient(135deg,#0F172A 0%,#1E293B 40%,#1E1B4B 100%); font-family:var(--font-sans); color:#F1F5F9; }

  /* Header bar */
  .sub-header { height:64px; background:rgba(15,23,42,0.85); backdrop-filter:blur(16px); border-bottom:1px solid rgba(255,255,255,0.06); display:flex; align-items:center; padding:0 32px; position:sticky; top:0; z-index:100; }
  .sub-header .back-btn { display:inline-flex; align-items:center; gap:8px; color:#CBD5E1; text-decoration:none; font-size:0.9rem; font-weight:600; padding:8px 16px; border-radius:100px; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.05); transition:all 0.3s; }
  .sub-header .back-btn:hover { background:rgba(255,255,255,0.1); color:#fff; transform:scale(1.05); }
  .sub-header .logo { margin-left:auto; margin-right:auto; font-family:var(--font-serif); font-size:1.3rem; font-weight:700; color:#F1F5F9; text-decoration:none; }
  .sub-header .logo span { color:#818CF8; }

  /* Content */
  .sub-content { max-width:1100px; margin:0 auto; padding:48px 24px 80px; }
  .sub-title { text-align:center; margin-bottom:16px; }
  .sub-title h1 { font-size:2.4rem; font-weight:800; margin-bottom:8px; background:linear-gradient(135deg,#60A5FA,#A78BFA,#F472B6); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
  .sub-title p { color:#94A3B8; font-size:1.05rem; max-width:500px; margin:0 auto; }

  /* Current plan badge */
  .current-plan-badge { text-align:center; margin:20px 0 40px; }
  .current-plan-badge .badge { display:inline-flex; align-items:center; gap:8px; padding:10px 24px; border-radius:100px; font-size:0.88rem; font-weight:600; }
  .badge-active { background:rgba(16,185,129,0.15); color:#34D399; border:1px solid rgba(16,185,129,0.3); }
  .badge-none { background:rgba(148,163,184,0.1); color:#94A3B8; border:1px solid rgba(148,163,184,0.2); }
  .usage-info { display:inline-flex; align-items:center; gap:6px; margin-left:12px; padding:6px 14px; background:rgba(99,102,241,0.12); border:1px solid rgba(99,102,241,0.2); border-radius:100px; font-size:0.8rem; color:#A5B4FC; }

  /* Plans grid */
  .plans-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:24px; margin-bottom:64px; }

  /* Card */
  .plan-card { background:rgba(255,255,255,0.04); border:1.5px solid rgba(255,255,255,0.08); border-radius:20px; padding:36px 28px; position:relative; transition:all 0.4s cubic-bezier(0.4,0,0.2,1); overflow:hidden; }
  .plan-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; transition:all 0.4s; }
  .plan-card:hover { transform:translateY(-8px); border-color:rgba(255,255,255,0.15); box-shadow:0 20px 60px rgba(0,0,0,0.3); }

  /* Basic card */
  .plan-card.basic::before { background:linear-gradient(90deg,#10B981,#34D399); }
  .plan-card.basic:hover { border-color:rgba(16,185,129,0.3); box-shadow:0 20px 60px rgba(16,185,129,0.15); }

  /* Standard card */
  .plan-card.standard::before { background:linear-gradient(90deg,#2563EB,#06B6D4); }
  .plan-card.standard:hover { border-color:rgba(37,99,235,0.3); box-shadow:0 20px 60px rgba(37,99,235,0.15); }

  /* Premium card */
  .plan-card.premium { border-color:rgba(167,139,250,0.2); }
  .plan-card.premium::before { background:linear-gradient(90deg,#A78BFA,#F472B6); }
  .plan-card.premium:hover { border-color:rgba(167,139,250,0.4); box-shadow:0 20px 60px rgba(124,58,237,0.2); }
  .premium-badge { position:absolute; top:20px; right:20px; display:inline-flex; align-items:center; gap:4px; padding:4px 12px; background:linear-gradient(135deg,#F59E0B,#EF4444); border-radius:100px; font-size:0.7rem; font-weight:700; color:#fff; }

  .plan-icon { width:56px; height:56px; border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; margin-bottom:20px; }
  .basic .plan-icon { background:linear-gradient(135deg,rgba(16,185,129,0.15),rgba(52,211,153,0.15)); color:#34D399; }
  .standard .plan-icon { background:linear-gradient(135deg,rgba(37,99,235,0.15),rgba(6,182,212,0.15)); color:#60A5FA; }
  .premium .plan-icon { background:linear-gradient(135deg,rgba(167,139,250,0.15),rgba(244,114,182,0.15)); color:#A78BFA; }

  .plan-name { font-size:1.3rem; font-weight:700; margin-bottom:4px; }
  .plan-desc { font-size:0.85rem; color:#64748B; margin-bottom:24px; }

  .plan-price { margin-bottom:24px; }
  .plan-price .amount { font-size:2.8rem; font-weight:800; line-height:1; }
  .basic .plan-price .amount { background:linear-gradient(135deg,#10B981,#34D399); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
  .standard .plan-price .amount { background:linear-gradient(135deg,#60A5FA,#06B6D4); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
  .premium .plan-price .amount { background:linear-gradient(135deg,#A78BFA,#F472B6); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
  .plan-price .period { font-size:0.88rem; color:#64748B; margin-left:4px; }

  .plan-features { list-style:none; padding:0; margin-bottom:32px; }
  .plan-features li { padding:8px 0; font-size:0.88rem; color:#CBD5E1; display:flex; align-items:center; gap:10px; }
  .plan-features li i { font-size:0.75rem; width:20px; height:20px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .basic .plan-features li i { background:rgba(16,185,129,0.15); color:#34D399; }
  .standard .plan-features li i { background:rgba(37,99,235,0.15); color:#60A5FA; }
  .premium .plan-features li i { background:rgba(167,139,250,0.15); color:#A78BFA; }

  .subscribe-btn { width:100%; padding:14px; border:none; border-radius:12px; font-family:var(--font-sans); font-size:0.95rem; font-weight:700; cursor:pointer; transition:all 0.3s; display:flex; align-items:center; justify-content:center; gap:8px; }
  .basic .subscribe-btn { background:linear-gradient(135deg,#059669,#10B981); color:#fff; }
  .basic .subscribe-btn:hover { box-shadow:0 8px 24px rgba(5,150,105,0.35); transform:translateY(-2px); }
  .standard .subscribe-btn { background:linear-gradient(135deg,#2563EB,#06B6D4); color:#fff; }
  .standard .subscribe-btn:hover { box-shadow:0 8px 24px rgba(37,99,235,0.35); transform:translateY(-2px); }
  .premium .subscribe-btn { background:linear-gradient(135deg,#7C3AED,#EC4899); color:#fff; }
  .premium .subscribe-btn:hover { box-shadow:0 8px 24px rgba(124,58,237,0.35); transform:translateY(-2px); }
  .subscribe-btn:disabled { opacity:0.5; cursor:not-allowed; transform:none !important; box-shadow:none !important; }
  .subscribe-btn .active-check { display:inline-flex; align-items:center; gap:6px; }

  /* Premium books section */
  .premium-section { margin-top:20px; }
  .premium-section-title { text-align:center; margin-bottom:32px; }
  .premium-section-title h2 { font-size:1.8rem; font-weight:800; color:#F1F5F9; margin-bottom:8px; }
  .premium-section-title p { color:#94A3B8; font-size:0.95rem; }
  .premium-books-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }
  .premium-book-card { background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08); border-radius:14px; overflow:hidden; transition:all 0.3s; }
  .premium-book-card:hover { transform:translateY(-4px); border-color:rgba(167,139,250,0.3); box-shadow:0 12px 40px rgba(124,58,237,0.15); }
  .premium-book-card img { width:100%; height:200px; object-fit:cover; }
  .premium-book-card .pbc-info { padding:14px; }
  .premium-book-card .pbc-title { font-size:0.85rem; font-weight:600; color:#F1F5F9; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .premium-book-card .pbc-author { font-size:0.75rem; color:#94A3B8; margin-bottom:6px; }
  .premium-book-card .pbc-price { font-size:0.9rem; font-weight:700; color:#A78BFA; }
  .premium-book-card .pbc-badge { position:absolute; top:10px; left:10px; padding:3px 10px; background:linear-gradient(135deg,#F59E0B,#EF4444); border-radius:100px; font-size:0.65rem; font-weight:700; color:#fff; }

  /* Success popup */
  .success-overlay { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.7); backdrop-filter:blur(8px); z-index:9999; align-items:center; justify-content:center; }
  .success-overlay.show { display:flex; }
  .success-modal { background:linear-gradient(135deg,#1E293B,#0F172A); border:1px solid rgba(255,255,255,0.1); border-radius:24px; padding:48px; text-align:center; max-width:440px; width:90%; animation:popIn 0.5s cubic-bezier(0.34,1.56,0.64,1); box-shadow:0 25px 60px rgba(0,0,0,0.5); }
  @keyframes popIn { from { opacity:0; transform:scale(0.8); } to { opacity:1; transform:scale(1); } }
  .success-modal .confetti { font-size:3.5rem; margin-bottom:16px; display:block; }
  .success-modal h2 { font-size:1.5rem; margin-bottom:8px; background:linear-gradient(135deg,#34D399,#60A5FA); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
  .success-modal p { color:#94A3B8; font-size:0.92rem; line-height:1.7; margin-bottom:28px; }
  .success-modal .ok-btn { padding:12px 40px; background:linear-gradient(135deg,#2563EB,#7C3AED); color:#fff; border:none; border-radius:100px; font-family:var(--font-sans); font-size:0.95rem; font-weight:600; cursor:pointer; transition:all 0.3s; }
  .success-modal .ok-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(37,99,235,0.4); }

  @media (max-width:992px) {
    .plans-grid { grid-template-columns:1fr; max-width:420px; margin:0 auto 64px; }
    .premium-books-grid { grid-template-columns:repeat(2,1fr); }
  }
  @media (max-width:768px) {
    .sub-title h1 { font-size:1.8rem; }
    .plan-price .amount { font-size:2.2rem; }
    .premium-books-grid { grid-template-columns:repeat(2,1fr); }
  }
  @media (max-width:480px) {
    .premium-books-grid { grid-template-columns:1fr; }
  }
</style>
</head>
<body>

<!-- Header -->
<div class="sub-header">
  <a href="javascript:void(0)" onclick="window.history.back();" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
  <a href="home.php" class="logo">Read<span>ify</span></a>
  <div style="width:80px;"></div>
</div>

<!-- Content -->
<div class="sub-content">
  <div class="sub-title">
    <h1>Choose Your Reading Plan</h1>
    <p>Unlock access to our curated book library with flexible monthly plans</p>
  </div>

  <!-- Current plan status -->
  <div class="current-plan-badge">
    <?php if($isActive): ?>
      <div class="badge badge-active">
        <i class="fas fa-check-circle"></i>
        Current Plan: <strong><?= ucfirst($currentPlan); ?></strong> — Expires <?= date('M d, Y', strtotime($subExpiry)); ?>
      </div>
      <?php if($booksLimit > 0): ?>
      <span class="usage-info">
        <i class="fas fa-book"></i> <?= intval($booksUsed); ?>/<?= intval($booksLimit); ?> books used this month
      </span>
      <?php endif; ?>
    <?php else: ?>
      <div class="badge badge-none">
        <i class="fas fa-info-circle"></i> No active subscription
      </div>
    <?php endif; ?>
  </div>

  <!-- Plans -->
  <div class="plans-grid">
    <!-- Basic Plan -->
    <div class="plan-card basic">
      <div class="plan-icon"><i class="fas fa-book-open"></i></div>
      <div class="plan-name">Basic Plan</div>
      <div class="plan-desc">Perfect for light readers</div>
      <div class="plan-price">
        <span class="amount">₹349</span>
        <span class="period">/month</span>
      </div>
      <ul class="plan-features">
        <li><i class="fas fa-check"></i> Enjoy 3 books every month</li>
        <li><i class="fas fa-check"></i> Access books up to ₹760 value</li>
        <li><i class="fas fa-check"></i> Affordable way to start your reading journey</li>
        <li><i class="fas fa-check"></i> Read on any device</li>
        <li><i class="fas fa-check"></i> Reading progress sync</li>
      </ul>
      <?php if($isActive && $currentPlan === 'basic'): ?>
        <button class="subscribe-btn" disabled><span class="active-check"><i class="fas fa-check-circle"></i> Current Plan</span></button>
      <?php else: ?>
        <button class="subscribe-btn" onclick="subscribe('basic')"><i class="fas fa-bolt"></i> Subscribe Now</button>
      <?php endif; ?>
    </div>

    <!-- Standard Plan -->
    <div class="plan-card standard">
      <div class="plan-icon"><i class="fas fa-book-reader"></i></div>
      <div class="plan-name">Standard Plan</div>
      <div class="plan-desc">Best for regular readers</div>
      <div class="plan-price">
        <span class="amount">₹549</span>
        <span class="period">/month</span>
      </div>
      <ul class="plan-features">
        <li><i class="fas fa-check"></i> Unlock 5 books every month</li>
        <li><i class="fas fa-check"></i> Read books up to ₹880 value</li>
        <li><i class="fas fa-check"></i> More stories, more value</li>
        <li><i class="fas fa-check"></i> Read on any device</li>
        <li><i class="fas fa-check"></i> Reading progress sync</li>
      </ul>
      <?php if($isActive && $currentPlan === 'standard'): ?>
        <button class="subscribe-btn" disabled><span class="active-check"><i class="fas fa-check-circle"></i> Current Plan</span></button>
      <?php else: ?>
        <button class="subscribe-btn" onclick="subscribe('standard')"><i class="fas fa-rocket"></i> Subscribe Now</button>
      <?php endif; ?>
    </div>

    <!-- Premium Plan -->
    <div class="plan-card premium">
      <span class="premium-badge"><i class="fas fa-crown"></i> BEST VALUE</span>
      <div class="plan-icon"><i class="fas fa-crown"></i></div>
      <div class="plan-name">Premium Plan 👑</div>
      <div class="plan-desc">For true book lovers</div>
      <div class="plan-price">
        <span class="amount">₹799</span>
        <span class="period">/month</span>
      </div>
      <ul class="plan-features">
        <li><i class="fas fa-check"></i> Access 8 books every month</li>
        <li><i class="fas fa-check"></i> Includes premium books up to ₹1000</li>
        <li><i class="fas fa-check"></i> Unlock the complete reading experience</li>
        <li><i class="fas fa-check"></i> Read on any device</li>
        <li><i class="fas fa-check"></i> Priority support</li>
      </ul>
      <?php if($isActive && $currentPlan === 'premium'): ?>
        <button class="subscribe-btn" disabled><span class="active-check"><i class="fas fa-check-circle"></i> Current Plan</span></button>
      <?php else: ?>
        <button class="subscribe-btn" onclick="subscribe('premium')"><i class="fas fa-gem"></i> Subscribe Now</button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Premium Books Collection -->
  <?php if(!empty($premiumBooks)): ?>
  <div class="premium-section">
    <div class="premium-section-title">
      <h2>👑 Premium Collection</h2>
      <p>These exclusive books are only available with the Premium Plan (₹799/month)</p>
    </div>
    <div class="premium-books-grid">
      <?php foreach($premiumBooks as $pb): ?>
      <div class="premium-book-card" style="position:relative;">
        <div class="pbc-badge"><i class="fas fa-crown"></i> Premium</div>
        <img src="<?= htmlspecialchars($pb['image']); ?>" alt="<?= htmlspecialchars($pb['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
        <div class="pbc-info">
          <div class="pbc-title"><?= htmlspecialchars($pb['title']); ?></div>
          <div class="pbc-author"><?= htmlspecialchars($pb['author']); ?></div>
          <div class="pbc-price">₹<?= number_format($pb['price'],0); ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Success Popup -->
<div class="success-overlay" id="successOverlay">
  <div class="success-modal">
    <span class="confetti">🎉</span>
    <h2>Congratulations!</h2>
    <p>Your subscription has been activated successfully.<br>Thank you for choosing Readify. Enjoy your reading journey!</p>
    <button class="ok-btn" id="okBtn">Start Reading</button>
  </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
// Plan config (INR paise for Razorpay)
const planConfig = {
  basic:    { price: 349, paise: 34900, label: 'Basic' },
  standard: { price: 549, paise: 54900, label: 'Standard' },
  premium:  { price: 799, paise: 79900, label: 'Premium' }
};

function subscribe(plan) {
  const cfg = planConfig[plan];
  if(!cfg) return;

  const fd = new FormData();
  fd.append('action', 'create_order');
  fd.append('plan_name', plan);
  fd.append('plan_type', 'monthly');
  fd.append('price', cfg.price);
  fd.append('amount_paise', cfg.paise);

  fetch('../includes/subscribe_action.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      if(data.status === 'order_created') {
        const options = {
          key: '<?= RAZORPAY_KEY_ID; ?>',
          amount: cfg.paise,
          currency: 'INR',
          name: 'Readify',
          description: cfg.label + ' Monthly Plan',
          order_id: data.razorpay_order_id,
          handler: function(response) {
            const verifyFd = new FormData();
            verifyFd.append('action', 'verify_payment');
            verifyFd.append('plan_name', plan);
            verifyFd.append('plan_type', 'monthly');
            verifyFd.append('price', cfg.price);
            verifyFd.append('razorpay_order_id', response.razorpay_order_id);
            verifyFd.append('razorpay_payment_id', response.razorpay_payment_id);
            verifyFd.append('razorpay_signature', response.razorpay_signature);

            fetch('../includes/subscribe_action.php', { method: 'POST', body: verifyFd })
              .then(r => r.json())
              .then(vData => {
                if(vData.status === 'success') {
                  document.getElementById('successOverlay').classList.add('show');
                } else {
                  alert(vData.message || 'Payment verification failed.');
                }
              })
              .catch(() => alert('Payment verification failed. Please contact support.'));
          },
          prefill: {
            name: '<?= htmlspecialchars($_SESSION['full_name'] ?? ''); ?>',
            email: '<?= htmlspecialchars($_SESSION['email'] ?? ''); ?>'
          },
          theme: { color: '#7C3AED' },
          modal: { ondismiss: function() {} }
        };
        const rzp = new Razorpay(options);
        rzp.open();
      } else if(data.status === 'success') {
        document.getElementById('successOverlay').classList.add('show');
      } else {
        alert(data.message || 'Something went wrong. Please try again.');
      }
    })
    .catch(() => alert('Failed to process subscription. Please try again.'));
}

document.getElementById('okBtn').addEventListener('click', () => {
  document.getElementById('successOverlay').classList.remove('show');
  window.location.href = 'books.php';
});
</script>
</body>
</html>
