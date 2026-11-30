

<?php
session_start();
include("../includes/db.php");
include("../includes/admin_header.php");

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Fetch all cart data
$cartQuery =    "SELECT c.id, u.full_name AS user_name, b.title AS book_title, 
                    c.quantity, c.price, (c.quantity * c.price) AS total_price, 
                    c.created_at
                FROM cart c
                JOIN users u ON c.user_id = u.id
                JOIN books b ON c.book_id = b.id
                ORDER BY c.id ASC"; // ascending order

$cartResult = mysqli_query($conn, $cartQuery);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body{
            margin-left: 150px;
        }
        .cart-table {
    max-width: 1400px;
    margin: 50px auto 50px 250px; /* Left margin for sidebar */
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.cart-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.cart-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    table-layout: fixed;
}

.cart-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.cart-table table th,
.cart-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
    vertical-align: middle;
    word-wrap: break-word;
}

/* Column widths */
.cart-table table th.id-col { width: 5%; }
.cart-table table th.user-col { width: 15%; }
.cart-table table th.book-col { width: 20%; }
.cart-table table th.qty-col { width: 10%; }
.cart-table table th.price-col { width: 10%; }
.cart-table table th.total-col { width: 10%; }
.cart-table table th.date-col { width: 15%; }
.cart-table table th.action-col { width: 15%; }

/* Table row hover effect */
.cart-table table tbody tr:hover {
    background-color: #f1f1f1;
}

.cart-table a {
    text-decoration: none;
    color: #3E2723;
    font-weight: bold;
    margin-right: 5px;
    transition: color 0.3s;
}

.cart-table a:hover {
    color: #5D4037;
}
    </style>
</head>
<body>
    

    <div class="cart-table">
    <h2>All Cart Items</h2>
    <table>
        <thead>
            <tr>
                <th class="id-col">ID</th>
                <th class="user-col">User</th>
                <th class="book-col">Book</th>
                <th class="qty-col">Quantity</th>
                <th class="price-col">Price</th>
                <th class="total-col">Total</th>
                <th class="date-col">Added On</th>
                <th class="action-col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if($cartResult && mysqli_num_rows($cartResult) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($cartResult)): ?>
                    <tr>
                        <td><?= $row['id']; ?></td>
                        <td><?= htmlspecialchars($row['user_name']); ?></td>
                        <td><?= htmlspecialchars($row['book_title']); ?></td>
                        <td><?= $row['quantity']; ?></td>
                        <td>$<?= number_format($row['price'],2); ?></td>
                        <td>$<?= number_format($row['total_price'],2); ?></td>
                        <td><?= $row['created_at']; ?></td>
                        <td>
                            <a href="delete_cart.php?id=<?= $row['id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8" style="text-align:center;">No items in cart.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>