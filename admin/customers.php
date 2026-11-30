


<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Fetch all customers/users
$userQuery = "SELECT * FROM users ORDER BY id ASC";
$userResult = mysqli_query($conn, $userQuery);

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        .customers-table {
    max-width: 1200px;
    margin: 50px auto 50px 250px; /* Adjust for sidebar */
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.customers-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.customers-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

.customers-table table th,
.customers-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
}

.customers-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.customers-table table tbody tr:hover {
    background-color: #f1f1f1;
}

.customers-table a {
    text-decoration: none;
    color: #3E2723;
    font-weight: bold;
    margin-right: 5px;
}

.customers-table a:hover {
    color: #5D4037;
}
    </style>
</head>
<body>
    

    <div class="customers-table">
        <h2>All Customers</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th>Updated At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($userResult && mysqli_num_rows($userResult) > 0): ?>
                    <?php while($user = mysqli_fetch_assoc($userResult)): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo $user['created_at']; ?></td>
                            <td><?php echo $user['updated_at'] ?? '-'; ?></td>
                            <td>
                                <a href="update_customer.php?id=<?php echo $user['id']; ?>">Update</a> | 
                                <a href="delete_customer.php?id=<?php echo $user['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No customers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>