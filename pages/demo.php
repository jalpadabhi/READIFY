




<td><?php echo $member['created_at']; ?></td>
<td><?php echo $member['updated_at'] ?? '-'; ?></td>




<?php
session_start();

// Include database connection
include("../includes/db.php"); // Make sure this path is correct

// Fetch all books
$sql = "SELECT * FROM books ORDER BY id ASC";
$result = mysqli_query($conn, $sql);

if(!$result){
    die("Query Failed: " . mysqli_error($conn));
}

$books = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Include Header
include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Books</title>
    <link rel="stylesheet" href="../assets/css/style_book.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f8f8;
        }
        .container {
            width: 90%;
            margin: 20px auto;
        }
        h1 {
            text-align: center;
            margin-bottom: 30px;
        }
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        .book-card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 15px;
            text-align: center;
        }
        .book-card img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 8px;
        }
        .book-card h3 {
            font-size: 18px;
            margin: 10px 0 5px 0;
        }
        .book-card p {
            font-size: 14px;
            margin: 5px 0;
        }
        .book-card .price {
            font-weight: bold;
            color: #2c3e50;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>All Books</h1>
        <div class="books-grid">
            <?php foreach($books as $book) { ?>
                <div class="book-card">
                    <img src="../assets/images/<?php echo htmlspecialchars($book['image']); ?>" alt="<?php echo htmlspecialchars($book['title']); ?>">
                    <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                    <p>Author: <?php echo htmlspecialchars($book['author']); ?></p>
                    <p>Category: <?php echo htmlspecialchars($book['category']); ?></p>
                    <p class="price">$<?php echo number_format($book['price'], 2); ?></p>
                </div>
            <?php } ?>
        </div>
    </div>

    <!-- Include Footer -->
    <?php include "../includes/footer.php"; ?>
</body>
</html>
