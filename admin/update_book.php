<?php
session_start();
include("../includes/db.php");

// Only admin access
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

// Default empty book
$book = [
    'title' => '',
    'author' => '',
    'category' => '',
    'price' => '',
    'description' => '',
    'image' => '',
    'rate' => 0
];

$book_id = null;

// Fetch book if ID is provided
if (isset($_GET['id'])) {
    $book_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($fetched_book = $result->fetch_assoc()) {
        $book = $fetched_book;
    } else {
        echo "<p>Book not found. Showing empty form.</p>";
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = mysqli_real_escape_string($conn, $_POST['title']);
    $author      = mysqli_real_escape_string($conn, $_POST['author']);
    $category    = mysqli_real_escape_string($conn, $_POST['category']);
    $price       = floatval($_POST['price']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $rate        = isset($_POST['rating']) ? floatval($_POST['rating']) : 0;

    // Handle image
    $image_path = $book['image']; // default old image
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = __DIR__ . '/../assets/images/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $image_tmp  = $_FILES['image']['tmp_name'];

        if (move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
            // Delete old image
            if ($book['image'] && file_exists($upload_dir . basename($book['image']))) {
                unlink($upload_dir . basename($book['image']));
            }
            $image_path = '../assets/images/' . $image_name; // relative path
        } else {
            die("Failed to upload image. Check folder permissions.");
        }
    }

    // Update book in DB
    if ($book_id) {
        $stmt = $conn->prepare("UPDATE books SET title=?, author=?, category=?, price=?, description=?, image=?, rate=? WHERE id=?");
        $stmt->bind_param("sssdssdi", $title, $author, $category, $price, $description, $image_path, $rate, $book_id);
        $stmt->execute();
        $stmt->close();

        echo "<script>alert('Book updated successfully!'); window.location.href='books.php';</script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Book</title>
<style>
/* Form styling */
.admin-book-form {
    max-width: 800px;
    margin: 50px auto;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    font-family: Arial, sans-serif;
}
.admin-book-form h2 {
    text-align: center;
    margin-bottom: 25px;
}
.admin-book-form form { display: grid; gap: 15px; }
.admin-book-form input,
.admin-book-form select,
.admin-book-form textarea,
.admin-book-form button {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 15px;
}
.admin-book-form button {
    background: #4CAF50;
    color: #fff;
    font-weight: bold;
    border: none;
    cursor: pointer;
}
.admin-book-form button:hover { background: #43a047; }
</style>
</head>
<body>

<div class="admin-book-form">
<h2>Update Book</h2>
<form action="update_book.php?id=<?= $book_id; ?>" method="post" enctype="multipart/form-data">
    <input type="text" name="title" placeholder="Book Title" value="<?= htmlspecialchars($book['title']); ?>" required>
    <input type="text" name="author" placeholder="Author Name" value="<?= htmlspecialchars($book['author']); ?>" required>

    <select name="category" required>
        <option value="">Select Category</option>
        <option value="Novel" <?= $book['category']=='Novel'?'selected':''; ?>>Novel</option>
        <option value="Horror" <?= $book['category']=='Horror'?'selected':''; ?>>Horror</option>
        <option value="Mystery" <?= $book['category']=='Mystery'?'selected':''; ?>>Mystery</option>
        <option value="Fiction" <?= $book['category']=='Fiction'?'selected':''; ?>>Fiction</option>
        <option value="Historical" <?= $book['category']=='Historical'?'selected':''; ?>>Historical</option>
    </select>

    <input type="number" step="0.01" name="price" placeholder="Price" value="<?= $book['price']; ?>" required>
    <textarea name="description" rows="4" placeholder="Book Description"><?= htmlspecialchars($book['description']); ?></textarea>

    <?php if($book['image'] && file_exists(__DIR__ . '/../' . $book['image'])): ?>
        <p>Current Image:</p>
        <img src="<?= $book['image']; ?>" width="100">
    <?php endif; ?>

    <p>Change Image:</p>
    <input type="file" name="image" accept="image/*">

    <label>Rating:</label>
    <input type="number" name="rating" value="<?= $book['rate']; ?>" step="0.1" min="0" max="5">

    <button type="submit">Update Book</button>
</form>
</div>

</body>
</html>