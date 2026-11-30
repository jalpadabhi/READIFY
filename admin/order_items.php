

<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Fetch all order items with book and order details
$orderItemsQuery = "
    SELECT oi.id, o.id AS order_id, u.full_name, b.title AS book_title, 
           oi.quantity, oi.price, oi.created_at, oi.updated_at
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN users u ON o.user_id = u.id
    JOIN books b ON oi.book_id = b.id
    ORDER BY oi.id ASC
";
$orderItemsResult = mysqli_query($conn, $orderItemsQuery);

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        .order-items-table {
    max-width: 1200px;
    margin: 50px auto 50px 250px; /* Adjust for sidebar */
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.order-items-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.order-items-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

.order-items-table table th,
.order-items-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
}

.order-items-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.order-items-table table tbody tr:hover {
    background-color: #f1f1f1;
}

.order-items-table a {
    text-decoration: none;
    color: #3E2723;
    font-weight: bold;
    margin-right: 5px;
}

.order-items-table a:hover {
    color: #5D4037;
}
    </style>
</head>
<body>


    <div class="order-items-table">
        <h2>All Order Items</h2>

        <table>

        <thead>
                <tr>
                    <th>ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Book Title</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Created At</th>
                    <th>Updated At</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if($orderItemsResult && mysqli_num_rows($orderItemsResult) > 0): ?>
                    <?php while($item = mysqli_fetch_assoc($orderItemsResult)): ?>
                        <tr>
                            <td><?php echo $item['id']; ?></td>
                            <td><?php echo $item['order_id']; ?></td>
                            <td><?php echo htmlspecialchars($item['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['book_title']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['created_at']; ?></td>
                            <td><?php echo $item['updated_at'] ?? '-'; ?></td>
                            <td>
                                <a href="update_order_item.php?id=<?php echo $item['id']; ?>">Update</a> | 
                                <a href="delete_order_item.php?id=<?php echo $item['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9">No order items found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>

        </table>

    </div>


</body>
</html>