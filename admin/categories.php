

<?php
session_start();

include("../includes/db.php"); // Database connection
include("../includes/admin_header.php"); // Header

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Fetch all categories
$catQuery = "SELECT * FROM categories ORDER BY id ASC";
$catResult = mysqli_query($conn, $catQuery);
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

        .categories-table {
    max-width: 1000px;
    margin: 50px auto 50px 250px; /* adjust left margin if sidebar exists */
    font-family: Arial, sans-serif;
    background: #f9f9f9;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.categories-table h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.categories-table table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

.categories-table table th,
.categories-table table td {
    padding: 12px;
    text-align: left;
    border: 1px solid #ddd;
    font-size: 14px;
}

.categories-table table thead {
    background-color: #3E2723;
    color: #fff;
}

.categories-table table tbody tr:hover {
    background-color: #f1f1f1;
}

.categories-table a {
    text-decoration: none;
    color: #3E2723;
    font-weight: bold;
    margin-right: 5px;
}

.categories-table a:hover {
    color: #5D4037;
}
    </style>
</head>
<body>
    

    <div class="categories-table">
        <h2>All Categories</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Created At</th>
                    <th>Updated At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($catResult && mysqli_num_rows($catResult) > 0): ?>
                    <?php while($cat = mysqli_fetch_assoc($catResult)): ?>
                        <tr>
                            <td><?php echo $cat['id']; ?></td>
                            <td><?php echo htmlspecialchars($cat['name']); ?></td>
                            <td><?php echo $cat['created_at']; ?></td>
                            <td><?php echo $cat['updated_at'] ?? '-'; ?></td>
                            <td>
                                <a href="update_category.php?id=<?php echo $cat['id']; ?>">Update</a> | 
                                <a href="delete_category.php?id=<?php echo $cat['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">No categories found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


</body>
</html>