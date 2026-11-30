<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../includes/db.php"); // Database connection (mysqli OOP)
include("../includes/admin_header.php"); // Header + sidebar

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// ============ ACTIONS (using prepared statements) ============

// Approve a pending book
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $bid = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE books SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location='books.php';</script>";
    exit;
}

// Reject a pending book
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $bid = intval($_GET['reject']);
    $stmt = $conn->prepare("UPDATE books SET status='rejected' WHERE id=?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location='books.php';</script>";
    exit;
}

// Delete a book (soft delete)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $bid = intval($_GET['delete']);
    $stmt = $conn->prepare("UPDATE books SET status='deleted' WHERE id=?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location='books.php';</script>";
    exit;
}

// ============ FILTER LOGIC ============
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : 'all';

// Build query based on filter
$sql = "SELECT b.id, b.title, b.author, b.price, b.category, b.rate, b.description, b.image, b.status,
               c.name AS category_name
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id";

if ($filter === 'pending') {
    $sql .= " WHERE b.status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " WHERE b.status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " WHERE b.status = 'rejected'";
} else {
    // 'all' — show everything except deleted
    $sql .= " WHERE (b.status != 'deleted' OR b.status IS NULL)";
}

$sql .= " ORDER BY b.id DESC";
$result = mysqli_query($conn, $sql);

// Counts for filter badges
$countAll     = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status != 'deleted' OR status IS NULL"))['c'] ?? 0);
$countPending = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='pending'"))['c'] ?? 0);
$countApproved= (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='approved'"))['c'] ?? 0);
$countRejected= (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM books WHERE status='rejected'"))['c'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Books — Admin</title>
    <style>
        /* Container for the table with left margin for sidebar */
        .books-table {
            max-width: 1400px;
            margin: 50px auto 50px 250px;
            font-family: Arial, sans-serif;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        .books-table h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }

        /* Filter tabs */
        .filter-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .filter-tabs a {
            padding: 8px 18px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #555;
            text-decoration: none;
            background: #e8e8e8;
            transition: all 0.2s;
        }
        .filter-tabs a:hover { background: #d0d0d0; }
        .filter-tabs a.active { background: #3E2723; color: #fff; }
        .filter-tabs a .badge-count {
            background: #DC2626;
            color: #fff;
            font-size: 0.7rem;
            padding: 2px 7px;
            border-radius: 20px;
            margin-left: 4px;
        }

        /* Table styles */
        .books-table table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }
        .books-table table thead {
            background-color: #3E2723;
            color: #fff;
        }
        .books-table table th,
        .books-table table td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
            font-size: 14px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .books-table table tbody tr:hover {
            background-color: #f1f1f1;
        }
        .books-table img {
            border-radius: 5px;
            max-width: 80px;
            height: auto;
        }

        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-pending   { background: #FEF3C7; color: #92400E; }
        .status-approved  { background: #D1FAE5; color: #065F46; }
        .status-rejected  { background: #FEE2E2; color: #991B1B; }

        /* Action buttons */
        .action-btn {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            margin-right: 3px;
            transition: all 0.2s;
        }
        .btn-approve { background: #D1FAE5; color: #059669; }
        .btn-approve:hover { background: #059669; color: #fff; }
        .btn-reject  { background: #FEE2E2; color: #DC2626; }
        .btn-reject:hover  { background: #DC2626; color: #fff; }
        .btn-edit    { background: #e0f2f1; color: #00796B; border: 1px solid #00796B; }
        .btn-edit:hover    { background: #00796B; color: #fff; }
        .btn-delete  { background: #ffebee; color: #C62828; border: 1px solid #C62828; }
        .btn-delete:hover  { background: #C62828; color: #fff; }

        @media (max-width: 768px) {
            .books-table { margin-left: 20px; padding: 15px; }
            .books-table table th, .books-table table td { padding: 8px; font-size: 10px; }
            .books-table img { max-width: 60px; }
        }
    </style>
</head>
<body>

    <div class="books-table">

    <h2>All Books</h2>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <a href="?filter=all" class="<?= $filter==='all'?'active':''; ?>">All (<?= $countAll; ?>)</a>
        <a href="?filter=pending" class="<?= $filter==='pending'?'active':''; ?>">Pending <?php if($countPending > 0): ?><span class="badge-count"><?= $countPending; ?></span><?php endif; ?></a>
        <a href="?filter=approved" class="<?= $filter==='approved'?'active':''; ?>">Approved (<?= $countApproved; ?>)</a>
        <a href="?filter=rejected" class="<?= $filter==='rejected'?'active':''; ?>">Rejected (<?= $countRejected; ?>)</a>
    </div>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Author</th>
                <th>Category</th>
                <th>Price</th>
                <th>Rate</th>
                <th>Status</th>
                <th>Image</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result && mysqli_num_rows($result) > 0): ?>
                <?php while($book = mysqli_fetch_assoc($result)): ?>
                    <?php
                    $st = $book['status'] ?? 'approved';
                    $badgeClass = 'status-pending';
                    if ($st === 'approved') $badgeClass = 'status-approved';
                    elseif ($st === 'rejected') $badgeClass = 'status-rejected';
                    ?>
                    <tr>
                        <td><?= $book['id']; ?></td>
                        <td><?= htmlspecialchars($book['title']); ?></td>
                        <td><?= htmlspecialchars($book['author']); ?></td>
                        <td><?= htmlspecialchars($book['category_name'] ?? $book['category']); ?></td>
                        <td>₹<?= number_format($book['price'], 2); ?></td>
                        <td><?= $book['rate'] ?? '0'; ?></td>
                        <td><span class="status-badge <?= $badgeClass; ?>"><?= ucfirst($st); ?></span></td>
                        <td>
                            <?php if(!empty($book['image'])): ?>
                                <img src="<?= htmlspecialchars($book['image']); ?>" alt="<?= htmlspecialchars($book['title']); ?>" width="80" onerror="this.src='../assets/images/default.jpg'">
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($st === 'pending'): ?>
                                <a href="?approve=<?= $book['id']; ?>" class="action-btn btn-approve" onclick="return confirm('Approve this book?');">✓ Approve</a>
                                <a href="?reject=<?= $book['id']; ?>" class="action-btn btn-reject" onclick="return confirm('Reject this book?');">✗ Reject</a>
                            <?php endif; ?>
                            <a href="update_book.php?id=<?= $book['id']; ?>" class="action-btn btn-edit">Edit</a>
                            <a href="delete_book.php?id=<?= $book['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this book?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9" style="text-align:center; padding:32px; color:#888;">No books found for this filter.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

</body>
</html>