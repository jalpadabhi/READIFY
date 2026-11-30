<?php
// AJAX Cart Handler
session_start();
include_once(__DIR__ . "/db.php");

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login_required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$book_id = intval($_POST['book_id'] ?? 0);
$action = $_POST['action'] ?? 'add';
$quantity = max(1, intval($_POST['quantity'] ?? 1));

if ($book_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid book']);
    exit;
}

// Get book price and stock
$bk = $conn->prepare("SELECT price, stock FROM books WHERE id=?");
$bk->bind_param("i", $book_id);
$bk->execute();
$bk->bind_result($unit_price, $book_stock);
if (!$bk->fetch()) { echo json_encode(['status'=>'error','message'=>'Book not found']); exit; }
$bk->close();

if ($action === 'add') {
    // Check stock availability (#17)
    if ($book_stock <= 0) {
        echo json_encode(['status'=>'error','message'=>'This book is out of stock']);
        exit;
    }

    $check = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND book_id=?");
    $check->bind_param("ii", $user_id, $book_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->bind_result($cart_id, $existing_qty);
        $check->fetch();
        $new_qty = $existing_qty + $quantity;

        // Cart limit: max 15 per book (#18)
        if ($new_qty > 15) $new_qty = 15;

        // Stock limit check
        if ($new_qty > $book_stock) $new_qty = $book_stock;

        $new_price = $unit_price * $new_qty;
        $check->close();
        $upd = $conn->prepare("UPDATE cart SET quantity=?, price=? WHERE id=?");
        $upd->bind_param("idi", $new_qty, $new_price, $cart_id);
        $upd->execute();
        $upd->close();
    } else {
        $check->close();
        // Cart limit: max 15 per book (#18)
        if ($quantity > 15) $quantity = 15;
        // Stock limit check
        if ($quantity > $book_stock) $quantity = $book_stock;

        $subtotal = $unit_price * $quantity;
        $ins = $conn->prepare("INSERT INTO cart (user_id, book_id, quantity, price) VALUES (?,?,?,?)");
        $ins->bind_param("iiid", $user_id, $book_id, $quantity, $subtotal);
        $ins->execute();
        $ins->close();
    }
} elseif ($action === 'remove') {
    $del = $conn->prepare("DELETE FROM cart WHERE user_id=? AND book_id=?");
    $del->bind_param("ii", $user_id, $book_id);
    $del->execute();
    $del->close();
} elseif ($action === 'update') {
    $new_price = $unit_price * $quantity;
    $upd = $conn->prepare("UPDATE cart SET quantity=?, price=? WHERE user_id=? AND book_id=?");
    $upd->bind_param("idii", $quantity, $new_price, $user_id, $book_id);
    $upd->execute();
    $upd->close();
}

// Get updated cart count
$cnt = $conn->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id=?");
$cnt->bind_param("i", $user_id);
$cnt->execute();
$cnt->bind_result($count);
$cnt->fetch();
$cnt->close();

echo json_encode(['status' => 'ok', 'action' => $action, 'count' => $count]);
