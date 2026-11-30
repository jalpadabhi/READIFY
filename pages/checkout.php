<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
include("../includes/db.php");
include("../config/config.php");

use Razorpay\Api\Api;

if (!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }
$user_id = $_SESSION['user_id'];

// Get cart items from DATABASE (not session)
$cart_items = [];
$lines = [];
$grand_total = 0;

// Check for Buy Now (POST or GET)
if (isset($_GET['book_id']) && intval($_GET['book_id']) > 0) {
    $book_id = (int)$_GET['book_id'];
    $cart_items[$book_id] = 1;
    $stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
    $stmt->bind_param("i", $book_id); $stmt->execute(); $res = $stmt->get_result();
    if($b = $res->fetch_assoc()) {
        $lines[] = ['title'=>$b['title'], 'qty'=>1, 'price'=>$b['price'], 'line_total'=>$b['price'], 'image'=>$b['image']];
        $grand_total = $b['price'];
    }
    $stmt->close();
} elseif (isset($_POST['buy_now']) && isset($_POST['book_id'])) {
    $book_id = (int)$_POST['book_id'];
    $cart_items[$book_id] = 1;
    $stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
    $stmt->bind_param("i", $book_id); $stmt->execute(); $res = $stmt->get_result();
    if($b = $res->fetch_assoc()) {
        $lines[] = ['title'=>$b['title'], 'qty'=>1, 'price'=>$b['price'], 'line_total'=>$b['price'], 'image'=>$b['image']];
        $grand_total = $b['price'];
    }
    $stmt->close();
} else {
    // Read from DB cart
    $cq = $conn->prepare("SELECT c.book_id, c.quantity, b.title, b.price, b.image FROM cart c JOIN books b ON c.book_id = b.id WHERE c.user_id=?");
    $cq->bind_param("i", $user_id); $cq->execute(); $cr = $cq->get_result();
    while($row = $cr->fetch_assoc()) {
        $cart_items[$row['book_id']] = $row['quantity'];
        $lt = $row['price'] * $row['quantity'];
        $lines[] = ['title'=>$row['title'], 'qty'=>$row['quantity'], 'price'=>$row['price'], 'line_total'=>$lt, 'image'=>$row['image']];
        $grand_total += $lt;
    }
    $cq->close();
}

if(empty($cart_items)) { header("Location: cart.php"); exit; }

// Razorpay order
$razorpayOrderId = "";
if ($grand_total > 0) {
    try {
        $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
        $orderData = ['amount' => (int)($grand_total * 100), 'currency' => 'INR', 'receipt' => 'receipt_' . time()];
        $razorpayOrder = $api->order->create($orderData);
        $razorpayOrderId = $razorpayOrder['id'];
    } catch (Exception $e) {
        $razorpayOrderId = "DEMO_" . time();
    }
}

include "../includes/header.php";

// Get user info
$userInfo = [];
$uq = $conn->prepare("SELECT * FROM users WHERE id=?");
$uq->bind_param("i", $user_id); $uq->execute(); $ur = $uq->get_result();
$userInfo = $ur->fetch_assoc(); $uq->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — Readify</title>
<style>
  .checkout-page { padding: 40px 0 80px; }
  .checkout-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 32px; align-items: start; }
  .checkout-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 28px; margin-bottom: 20px; }
  .checkout-card h3 { font-size: 1rem; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; color: var(--text-primary); }
  .checkout-card h3 .step { width: 28px; height: 28px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 0.75rem; font-weight: 700; display: flex; align-items: center; justify-content: center; }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
  .form-row.full { grid-template-columns: 1fr; }
  .form-group { display: flex; flex-direction: column; gap: 5px; }
  .form-group label { font-size: 0.8rem; font-weight: 600; color: var(--text-secondary); }
  .form-group input, .form-group select, .form-group textarea {
    padding: 12px 14px; border: 1.5px solid var(--border-color); border-radius: var(--radius-md);
    font-size: 0.88rem; font-family: var(--font-sans); outline: none; background: var(--bg-secondary);
    color: var(--text-primary); transition: all 0.2s;
  }
  .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
  }
  .payment-methods { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .pay-option { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 16px 10px;
    border: 2px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; transition: all 0.2s; text-align: center; }
  .pay-option:hover { border-color: var(--primary-light); }
  .pay-option.selected { border-color: var(--primary); background: rgba(37,99,235,0.04); }
  .pay-option i { font-size: 1.3rem; color: var(--primary); }
  .pay-option span { font-size: 0.78rem; font-weight: 600; color: var(--text-secondary); }

  /* Summary */
  .summary-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 28px; position: sticky; top: calc(var(--nav-height) + 24px); }
  .summary-card h3 { font-size: 1rem; font-weight: 700; margin-bottom: 20px; }
  .summary-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border-color); }
  .summary-item:last-of-type { border-bottom: none; }
  .summary-item img { width: 48px; height: 64px; object-fit: cover; border-radius: var(--radius-sm); }
  .summary-item .info { flex: 1; }
  .summary-item .info .title { font-size: 0.85rem; font-weight: 600; }
  .summary-item .info .meta { font-size: 0.75rem; color: var(--text-muted); margin-top: 2px; }
  .summary-item .price { font-weight: 700; font-size: 0.9rem; white-space: nowrap; }
  .summary-totals { border-top: 2px solid var(--border-color); margin-top: 16px; padding-top: 16px; }
  .summary-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 0.88rem; color: var(--text-secondary); }
  .summary-row.grand { font-size: 1.15rem; font-weight: 800; color: var(--text-primary); padding-top: 12px; border-top: 1px solid var(--border-color); margin-top: 8px; }
  .place-btn { width: 100%; padding: 16px; border: none; border-radius: var(--radius-md); background: var(--primary); color: #fff; font-size: 0.95rem; font-weight: 700; cursor: pointer; font-family: var(--font-sans); margin-top: 20px; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; }
  .place-btn:hover { background: var(--primary-dark); transform: translateY(-1px) scale(1.05); }
  .secure-note { text-align: center; font-size: 0.75rem; color: var(--text-muted); margin-top: 12px; }
  .secure-note i { color: var(--success); }

  /* Success Modal */
  .success-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; backdrop-filter:blur(4px); }
  .success-overlay.show { display:flex; }
  .success-modal { background:#fff; border-radius:20px; padding:48px; text-align:center; max-width:420px; width:90%; animation:popIn 0.4s ease; }
  .success-modal .check { width:80px; height:80px; border-radius:50%; background:#D1FAE5; margin:0 auto 20px; display:flex; align-items:center; justify-content:center; }
  .success-modal .check i { font-size:2rem; color:#059669; }
  .success-modal h2 { font-size:1.3rem; margin-bottom:8px; color:#1E293B; }
  .success-modal p { color:#64748B; font-size:0.9rem; margin-bottom:24px; }
  .success-modal .ok-btn { padding:12px 40px; background:var(--primary); color:#fff; border:none; border-radius:var(--radius-md); font-size:0.9rem; font-weight:700; cursor:pointer; font-family:var(--font-sans); }
  @keyframes popIn { from { transform:scale(0.8); opacity:0; } to { transform:scale(1); opacity:1; } }

  @media (max-width: 992px) { .checkout-grid { grid-template-columns: 1fr; } .summary-card { position: static; } }
  @media (max-width: 576px) { .form-row { grid-template-columns: 1fr; } .payment-methods { grid-template-columns: 1fr; } }
</style>
</head>
<body>

<section class="checkout-page">
  <div class="container">
    <div style="margin-bottom:32px;">
      <h1>Checkout</h1>
      <p style="color:var(--text-muted);margin-top:4px;">Complete your order</p>
    </div>
    <form action="place_order.php" id="orderForm" method="post">
    <?php if(isset($_GET['book_id']) && intval($_GET['book_id']) > 0): ?>
      <input type="hidden" name="direct_book_id" value="<?= intval($_GET['book_id']); ?>">
    <?php elseif(isset($_POST['buy_now']) && isset($_POST['book_id'])): ?>
      <input type="hidden" name="direct_book_id" value="<?= intval($_POST['book_id']); ?>">
    <?php endif; ?>
    <div class="checkout-grid">
      <!-- Left: Form -->
      <div>
        <div class="checkout-card">
          <h3><span class="step">1</span> Delivery Information</h3>
          <div class="form-row">
            <div class="form-group"><label>Full Name</label><input type="text" name="fullname" placeholder="Your full name" required value="<?= htmlspecialchars($userInfo['full_name'] ?? ''); ?>"></div>
            <div class="form-group"><label>Mobile Number</label><input type="text" name="mobile" placeholder="10-digit mobile" required value="<?= htmlspecialchars($userInfo['mobile'] ?? ''); ?>"></div>
          </div>
          <div class="form-row full">
            <div class="form-group"><label>Delivery Address</label><textarea name="address" rows="3" placeholder="House no., Street, Area, Landmark" required></textarea></div>
          </div>
          <div class="form-row">
            <div class="form-group"><label>City</label><input type="text" name="city" placeholder="City" required></div>
            <div class="form-group"><label>Pincode</label><input type="text" name="pincode" placeholder="6-digit pincode" required></div>
          </div>
        </div>

        <div class="checkout-card">
          <h3><span class="step">2</span> Payment Method</h3>
          <input type="hidden" name="payment_method" id="payMethodInput" value="cod">
          <div class="payment-methods">
            <!-- <div class="pay-option selected" onclick="selectPay('cod', this)"><i class="fas fa-money-bill-wave"></i><span>Cash on Delivery</span></div> -->
            <div class="pay-option" onclick="selectPay('upi', this)"><i class="fas fa-mobile-alt"></i><span>UPI Payment</span></div>
          </div>
        </div>

        <input type="hidden" name="total_amount" value="<?= htmlspecialchars($grand_total); ?>">
      </div>

      <!-- Right: Summary -->
      <div class="summary-card">
        <h3><i class="fas fa-receipt" style="color:var(--primary);"></i> Order Summary</h3>
        <?php foreach($lines as $item): ?>
        <div class="summary-item">
          <img src="<?= htmlspecialchars($item['image']); ?>" alt="" onerror="this.src='../images/'+this.src.split('/').pop()">
          <div class="info">
            <div class="title"><?= htmlspecialchars($item['title']); ?></div>
            <div class="meta">Qty: <?= $item['qty']; ?> × ₹<?= number_format($item['price'],0); ?></div>
          </div>
          <div class="price">₹<?= number_format($item['line_total'],0); ?></div>
        </div>
        <?php endforeach; ?>
        <div class="summary-totals">
          <div class="summary-row"><span>Subtotal</span><span>₹<?= number_format($grand_total,0); ?></span></div>
          <div class="summary-row"><span>Shipping</span><span style="color:var(--success);">Free</span></div>
          <div class="summary-row grand"><span>Total</span><span>₹<?= number_format($grand_total,0); ?></span></div>
        </div>
        <button type="submit" class="place-btn"><i class="fas fa-lock"></i> Place Order — ₹<?= number_format($grand_total,0); ?></button>
        <div class="secure-note"><i class="fas fa-shield-alt"></i> Secure checkout. Your data is protected.</div>
      </div>
    </div>
    </form>
  </div>
</section>

<?php include "../includes/footer.php"; ?>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function selectPay(method, el) {
  document.getElementById('payMethodInput').value = method;
  document.querySelectorAll('.pay-option').forEach(e => e.classList.remove('selected'));
  el.classList.add('selected');
}

document.getElementById("orderForm").addEventListener("submit", function(e) {
  var paymentMethod = document.getElementById('payMethodInput').value;
  if(paymentMethod === "cod") return true;
  e.preventDefault();
  var options = {
    "key": "<?php echo RAZORPAY_KEY_ID; ?>",
    "amount": "<?php echo (int)($grand_total * 100); ?>",
    "currency": "INR",
    "name": "Readify Bookstore",
    "description": "Book Purchase",
    "order_id": "<?php echo $razorpayOrderId; ?>",
    "handler": function(response) {
      var form = document.getElementById("orderForm");
      ['razorpay_payment_id','razorpay_order_id','razorpay_signature'].forEach(function(n) {
        var h = document.createElement("input"); h.type="hidden"; h.name=n; h.value=response[n]; form.appendChild(h);
      });
      form.submit();
    }
  };
  var rzp = new Razorpay(options); rzp.open();
});
</script>
</body>
</html>
