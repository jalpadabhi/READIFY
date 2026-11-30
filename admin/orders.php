
<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Fetch all orders with customer details
$ordersQuery = "
    SELECT o.id, u.full_name, o.total_amount, o.status, o.created_at, o.updated_at
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.id ASC
";
$ordersResult = mysqli_query($conn, $ordersQuery);


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>

        body{
            margin-left: 80px;
        }

        .orders-table {
            max-width: 1200px;
            margin: 50px auto 50px 250px; /* Adjust for sidebar */
            font-family: Arial, sans-serif;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .orders-table h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        .orders-table table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        .orders-table table th,
        .orders-table table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        .orders-table table thead {
            background-color: #3E2723;
            color: #fff;
        }

        .orders-table table tbody tr:hover {
            background-color: #f1f1f1;
        }

        .orders-table a {
            text-decoration: none;
            color: #3E2723;
            font-weight: bold;
            margin-right: 5px;
        }

        .orders-table a:hover {
            color: #5D4037;
        }
    </style>
</head>
<body>
    <div class="orders-table">
        <h2>All Orders</h2>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Total Price</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Updated At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($ordersResult && mysqli_num_rows($ordersResult) > 0): ?>
                    <?php while($order = mysqli_fetch_assoc($ordersResult)): ?>
                        <tr>
                            <td><?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($order['status']); ?></td>
                            <td><?php echo $order['created_at']; ?></td>
                            <td><?php echo $order['updated_at'] ?? '-'; ?></td>
                            <td>
                                <a href="update_order.php?id=<?php echo $order['id']; ?>">Update</a> | 
                                <a href="delete_order.php?id=<?php echo $order['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>