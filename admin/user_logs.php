

<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// ===== Fetch all user logs =====
$sql = "SELECT * FROM user_logs ORDER BY login_time ASC";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body{
            margin-left: 22%;
           
        }
        .user-logs-table {
    max-width: 1200px;
    margin: 50px auto;
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.user-logs-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.user-logs-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    table-layout: fixed;
}

.user-logs-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.user-logs-table table th,
.user-logs-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
    vertical-align: middle;
    word-wrap: break-word;
}

/* Column widths */
.user-logs-table table th.id-col { width: 5%; }
.user-logs-table table th.user-col { width: 15%; }
.user-logs-table table th.email-col { width: 25%; }
.user-logs-table table th.login-col { width: 15%; }
.user-logs-table table th.logout-col { width: 15%; }
.user-logs-table table th.ip-col { width: 25%; }

/* Table row hover effect */
.user-logs-table table tbody tr:hover {
    background-color: #f1f1f1;
}
    </style>
</head>
<body>
    


<div class="user-logs-table">
    <h2>User Logs</h2>
    <table>
        <thead>
            <tr>
                <th class="id-col">ID</th>
                <th class="user-col">User ID</th>
                <th class="email-col">Email</th>
                <th class="login-col">Login Time</th>
                <th class="logout-col">Logout Time</th>
                <th class="ip-col">IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['id']) ?></td>
                        <td><?= htmlspecialchars($row['user_id']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['login_time']) ?></td>
                        <td><?= htmlspecialchars($row['logout_time'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($row['ip_address']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No logs found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>