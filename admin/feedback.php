<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// ===== Fetch all feedback =====
$sql = "SELECT * FROM feedback ORDER BY created_at ASC"; // Ascending order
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

        .feedback-table {
    max-width: 1200px;
    margin: 50px auto;
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    overflow-x: auto;
}

.feedback-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.feedback-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    table-layout: fixed;
}

.feedback-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.feedback-table table th,
.feedback-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
    vertical-align: middle;
    word-wrap: break-word;
}

.feedback-table table th.action-col { width: 10%; }
.feedback-table table td a {
    text-decoration: none;
    color: #fff;
    background: #d9534f;
    padding: 5px 10px;
    border-radius: 5px;
    font-weight: bold;
}
.feedback-table table td a:hover {
    background: #c9302c;
}   

/* Column widths */
.feedback-table table th.id-col { width: 9%; }
.feedback-table table th.user-col { width: 12%; }
.feedback-table table th.rating-col { width: 10%; }
.feedback-table table th.message-col { width: 30%; }
.feedback-table table th.date-col { width: 20%; }

/* Table row hover effect */
.feedback-table table tbody tr:hover {
    background-color: #f1f1f1;
}
    </style>
</head>
<body>
    

<div class="feedback-table">
    <h2>User Feedback</h2>
    <table>
        <thead>
            <tr>
                <th class="id-col">ID</th>
                <th class="user-col">User ID</th>
                <th class="rating-col">Rating</th>
                <th class="message-col">Message</th>
                <th class="date-col">Created At</th>
                <th class="action-col">Action</th> <!-- New column -->
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['feedback_id']) ?></td>
                        <td><?= htmlspecialchars($row['user_id']) ?></td>
                        <td><?= htmlspecialchars($row['rating']) ?></td>
                        <td><?= htmlspecialchars($row['message']) ?></td>
                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                        <td>
                            <a href="delete_book.php?id=<?= $row['feedback_id'] ?>" onclick="return confirm('Are you sure you want to delete this feedback?');" style="color:red; font-weight:bold;">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No feedback found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


</body>
</html>