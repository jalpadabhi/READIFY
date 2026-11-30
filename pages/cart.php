<?php
session_start();
require_once("../includes/db.php");

if (!isset($_SESSION['user_id'])) { header("Location: ../user/login.php"); exit; }
$user_id = $_SESSION['user_id'];

// Add book to cart (form POST from other pages)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['book_id']) && !isset($_POST['update_id'])) {
    $book_id = intval($_POST['book_id']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $stmt = $conn->prepare("SELECT price FROM books WHERE id=?");
    $stmt->bind_param("i", $book_id); $stmt->execute();
    $stmt->bind_result($unit_price); $stmt->fetch(); $stmt->close();
    $subtotal = $unit_price * $quantity;

    $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND book_id=?");
    $check_stmt->bind_param("ii", $user_id, $book_id); $check_stmt->execute(); $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        $check_stmt->bind_result($cart_id, $existing_qty); $check_stmt->fetch();
        $new_qty = $existing_qty + $quantity; $new_subtotal = $unit_price * $new_qty;
        $update_stmt = $conn->prepare("UPDATE cart SET quantity=?, price=? WHERE id=?");
        $update_stmt->bind_param("idi", $new_qty, $new_subtotal, $cart_id); $update_stmt->execute(); $update_stmt->close();
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");
        $insert_stmt->bind_param("iiid", $user_id, $book_id, $quantity, $subtotal); $insert_stmt->execute(); $insert_stmt->close();
    }
    $check_stmt->close();
    header("Location: cart.php"); exit;
}

// Remove book from cart
if (isset($_GET['remove'])) {
    $remove_id = intval($_GET['remove']);
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id=? AND book_id=?");
    $stmt->bind_param("ii", $user_id, $remove_id); $stmt->execute(); $stmt->close();
    header("Location: cart.php"); exit;
}

// Update quantity
if (isset($_POST['update_id']) && isset($_POST['new_qty'])) {
    $update_id = intval($_POST['update_id']);
    $new_qty = max(1, intval($_POST['new_qty']));
    // Cart limit: max 15 per book (#18)
    if ($new_qty > 15) $new_qty = 15;
    $stmt = $conn->prepare("SELECT price, stock FROM books WHERE id=?");
    $stmt->bind_param("i", $update_id); $stmt->execute();
    $stmt->bind_result($unit_price, $avail_stock); $stmt->fetch(); $stmt->close();
    // Stock limit check
    if ($new_qty > $avail_stock) $new_qty = max(1, $avail_stock);
    $new_subtotal = $unit_price * $new_qty;
    $stmt = $conn->prepare("UPDATE cart SET quantity=?, price=? WHERE user_id=? AND book_id=?");
    $stmt->bind_param("idii", $new_qty, $new_subtotal, $user_id, $update_id); $stmt->execute(); $stmt->close();
    header("Location: cart.php"); exit;
}

include "../includes/header.php";

// ===== READ CART FROM DATABASE (NOT SESSION) =====
$books_in_cart = [];
$total_price = 0;
$cartItemCount = 0;
$cartQuery = $conn->prepare("SELECT c.book_id, c.quantity, b.title, b.author, b.price, b.image, b.category, b.rate FROM cart c JOIN books b ON c.book_id = b.id WHERE c.user_id=?");
$cartQuery->bind_param("i", $user_id);
$cartQuery->execute();
$cartResult = $cartQuery->get_result();
while($row = $cartResult->fetch_assoc()) {
    $subtotal = $row['price'] * $row['quantity'];
    $books_in_cart[$row['book_id']] = [
        'title' => $row['title'], 'price' => $row['price'], 'quantity' => $row['quantity'],
        'subtotal' => $subtotal, 'author' => $row['author'], 'rate' => $row['rate'],
        'image' => $row['image'], 'category' => $row['category']
    ];
    $total_price += $subtotal;
    $cartItemCount++;
}
$cartQuery->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Shopping Cart — Readify</title>
<style>
  .cart-page { padding: 48px 0 64px; }
  .cart-layout { display: grid; grid-template-columns: 1fr 360px; gap: 32px; align-items: start; }
  .cart-items-list { display: flex; flex-direction: column; gap: 16px; }
  .cart-item {
    display: flex; gap: 20px; padding: 20px;
    background: var(--bg-card); border: 1px solid var(--border-color);
    border-radius: var(--radius-lg); transition: all var(--transition-fast);
  }
  .cart-item:hover { box-shadow: var(--shadow-md); }
  .cart-item-img { width: 100px; height: 130px; border-radius: var(--radius-md); overflow: hidden; flex-shrink: 0; }
  .cart-item-img img { width: 100%; height: 100%; object-fit: cover; }
  .cart-item-details { flex: 1; }
  .cart-item-details .item-cat { font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 4px; }
  .cart-item-details h3 { font-family: var(--font-sans); font-size: 1rem; font-weight: 600; margin-bottom: 2px; }
  .cart-item-details .item-author { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 12px; }
  .qty-controls { display: flex; align-items: center; gap: 4px; }
  .qty-btn {
    width: 32px; height: 32px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);
    background: var(--bg-secondary); color: var(--text-primary); cursor: pointer;
    display: flex; align-items: center; justify-content: center; font-size: 0.9rem;
    transition: all var(--transition-fast); font-family: var(--font-sans);
  }
  .qty-btn:hover { border-color: var(--primary); color: var(--primary); }
  .qty-num { width: 40px; text-align: center; font-weight: 600; font-size: 0.9rem; }
  .cart-item-right { display: flex; flex-direction: column; align-items: flex-end; justify-content: space-between; }
  .cart-item-right .item-price { font-size: 1.1rem; font-weight: 700; color: var(--text-primary); }
  .cart-item-right .unit-price { font-size: 0.78rem; color: var(--text-muted); }
  .remove-link {
    font-size: 0.8rem; color: var(--danger); cursor: pointer; text-decoration: none;
    display: flex; align-items: center; gap: 4px; transition: opacity var(--transition-fast);
  }
  .remove-link:hover { opacity: 0.7; }
  .cart-summary {
    background: var(--bg-card); border: 1px solid var(--border-color);
    border-radius: var(--radius-lg); padding: 28px; position: sticky;
    top: calc(var(--nav-height) + 24px);
  }
  .cart-summary h3 { font-family: var(--font-sans); font-size: 1.1rem; margin-bottom: 24px; }
  .summary-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 0.9rem; color: var(--text-secondary); }
  .summary-row.total { border-top: 2px solid var(--border-color); margin-top: 12px; padding-top: 16px; font-size: 1.15rem; font-weight: 700; color: var(--text-primary); }
  .summary-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 24px; }
  .summary-actions .btn { width: 100%; padding: 14px; font-size: 0.92rem; }
  .empty-cart { text-align: center; padding: 80px 20px; background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color); }
  .empty-cart i { font-size: 3.5rem; color: var(--text-muted); margin-bottom: 16px; }
  .empty-cart h2 { margin-bottom: 8px; }
  .empty-cart p { color: var(--text-muted); margin-bottom: 24px; }
  @media (max-width: 992px) { .cart-layout { grid-template-columns: 1fr; } .cart-summary { position: static; } }
  @media (max-width: 576px) { .cart-item { flex-direction: column; } .cart-item-right { flex-direction: row; width: 100%; align-items: center; } }
</style>
</head>
<body>

<section class="cart-page">
  <div class="container">
    <div style="margin-bottom:32px;">
      <h1>Shopping Cart</h1>
      <p style="color:var(--text-muted);margin-top:4px;"><?= $cartItemCount; ?> item(s) in your cart</p>
    </div>

    <?php if (empty($books_in_cart)): ?>
    <div class="empty-cart">
      <i class="fas fa-shopping-bag"></i>
      <h2>Your cart is empty</h2>
      <p>Looks like you haven't added any books yet. Start exploring!</p>
      <a href="books.php" class="btn btn-primary btn-lg">Browse Books</a>
    </div>
    <?php else: ?>
    <div class="cart-layout">
      <div class="cart-items-list">
        <?php
        $grandTotal = 0;
        foreach($books_in_cart as $id => $book):
          $qty = $book['quantity'];
          $lineTotal = $book['price'] * $qty;
          $grandTotal += $lineTotal;
        ?>
        <div class="cart-item">
          <div class="cart-item-img">
            <a href="book_details.php?id=<?= $id; ?>">
              <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" onerror="this.src='../images/'+this.src.split('/').pop()">
            </a>
          </div>
          <div class="cart-item-details">
            <div class="item-cat"><?= htmlspecialchars($book['category'] ?? ''); ?></div>
            <h3><?= htmlspecialchars($book['title']); ?></h3>
            <p class="item-author">by <?= htmlspecialchars($book['author']); ?></p>
            <div class="qty-controls">
              <form method="post" style="display:inline;">
                <input type="hidden" name="update_id" value="<?= $id; ?>">
                <button type="submit" name="new_qty" value="<?= max(1,$qty-1); ?>" class="qty-btn">−</button>
              </form>
              <span class="qty-num"><?= $qty; ?></span>
              <form method="post" style="display:inline;">
                <input type="hidden" name="update_id" value="<?= $id; ?>">
                <button type="submit" name="new_qty" value="<?= $qty+1; ?>" class="qty-btn">+</button>
              </form>
            </div>
          </div>
          <div class="cart-item-right">
            <div>
              <div class="item-price">₹<?= number_format($lineTotal, 0); ?></div>
              <div class="unit-price">₹<?= number_format($book['price'], 0); ?> each</div>
            </div>
            <a href="cart.php?remove=<?= $id; ?>" class="remove-link"><i class="fas fa-trash-alt"></i> Remove</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="cart-summary">
        <h3>Order Summary</h3>
        <div class="summary-row"><span>Subtotal</span><span>₹<?= number_format($grandTotal, 0); ?></span></div>
        <div class="summary-row"><span>Shipping</span><span style="color:var(--success);">Free</span></div>
        <div class="summary-row total"><span>Total</span><span>₹<?= number_format($grandTotal, 0); ?></span></div>
        <div class="summary-actions">
          <a href="checkout.php" class="btn btn-primary"><i class="fas fa-lock"></i> Proceed to Checkout</a>
          <a href="books.php" class="btn btn-secondary" style="color: #fff !important;">Continue Shopping</a>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<a href="#" id="back-to-top"><i class="fas fa-arrow-up"></i></a>
<?php include "../includes/footer.php"; ?>
<script>
const scrollBtn = document.getElementById("back-to-top");
window.addEventListener('scroll',()=>{scrollBtn.classList.toggle('show',window.scrollY>300);});
scrollBtn.addEventListener("click",function(e){e.preventDefault();window.scrollTo({top:0,behavior:'smooth'});});
</script>
</body>
</html>
