

<?php
session_start();
include("../includes/db.php");
include("../includes/admin_header.php");

// Only admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: ../user/login.php");
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);


// get  data from html form and store into database
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1️⃣ Get form data safely
    $title       = mysqli_real_escape_string($conn, $_POST['title']);
    $author      = mysqli_real_escape_string($conn, $_POST['author']);
    $category    = mysqli_real_escape_string($conn, $_POST['category']);
    $price       = mysqli_real_escape_string($conn, $_POST['price']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $rate        = isset($_POST['rating']) ? (float)$_POST['rating'] : 0;

    // 2️⃣ Handle image upload
    $upload_dir = __DIR__ . '/../assets/images/'; // admin folder -> assets/images
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $image_name = time() . '_' . basename($_FILES['image']['name']);
    $image_tmp  = $_FILES['image']['tmp_name'];

    if ($image_tmp && move_uploaded_file($image_tmp, $upload_dir . $image_name)) {
        // store relative path exactly like old books
        $image_path = '../assets/images/' . $image_name;
    } else {
        die("Failed to upload image. Check folder permissions.");
    }

    // 3️⃣ Insert into database using prepared statement to avoid issues
    $stmt = $conn->prepare("INSERT INTO books (title, author, category, price, description, image, rate, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("sssissd", $title, $author, $category, $price, $description, $image_path, $rate);

    if($stmt->execute()){
        echo "<script>alert('Book added successfully!'); window.location.href='books.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}


?>

<!-- INSERT INTO books (title, author, category, price, description, image) VALUES
('Don Quixote', 'Miguel de Cervantes', 'Fiction', 720, 
 'A Spanish classic following the adventures of Don Quixote and his loyal squire Sancho Panza, blending comedy, tragedy, and social satire.', 
 '../assets/images/don_quixote.jpg'), -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
    .admin-book-form {
        max-width: 800px;
        margin: 50px auto;
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        font-family: "Segoe UI", Arial, sans-serif;
    }

    .admin-book-form h2 {
        text-align: center;
        margin-bottom: 25px;
        color: #333;
    }

    .admin-book-form form {
        display: grid;
        gap: 15px;
    }

    .admin-book-form input,
    .admin-book-form select,
    .admin-book-form button,
    .admin-book-form textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    .admin-book-form input:focus,
    .admin-book-form select:focus,
    .admin-book-form textarea:focus {
        border-color: #4CAF50;
        outline: none;
        box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
    }

    .admin-book-form button {
        background: #4CAF50;
        color: white;
        font-weight: bold;
        border: none;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .admin-book-form button:hover {
        background: #43a047;
    }

    /* Star rating styles */
    .rating {
        display: flex;
        flex-direction: row-reverse;
        justify-content: flex-start;
    }

    .rating input {
        display: none;
    }


.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-start;
    font-size: 25px;
    cursor: pointer;
}

.star-rating span {
    color: #ccc;
    transition: color 0.2s;
}

.star-rating span.selected {
    color: #f5b301;
}

.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-start;
    font-size: 25px;
    cursor: pointer;
}
.star-rating span {
    color: #ccc;
    transition: color 0.2s;
}
.star-rating span.selected {
    color: #f5b301;
}

    .rating label {
        font-size: 25px;
        color: #ccc;
        cursor: pointer;
        transition: color 0.2s;
    }

    .rating input:checked ~ label,
    .rating label:hover,
    .rating label:hover ~ label {
        color: #f5b301;
    }
</style>
</head>
<body>
    <!-- $insertQuery = "INSERT INTO books (title, author, category, price, description, image created_at)
                    VALUES ('$title', '$author', '$category', '$price', '$description', '$image', '$rating', NOW())"; -->
    
    <!-- HTML Form: shown when GET request -->
<div class="admin-book-form">
    <h2>Add New Book</h2>
    <form action="insert_book.php" method="post" enctype="multipart/form-data">
        <input type="text" name="title" placeholder="Book Title" required>
        <input type="text" name="author" placeholder="Author Name" required>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="novels">Novel</option>
            <option value="horror">Horror</option>
            <option value="mystery">Mystery</option>
            <option value="fiction">Fiction</option>
            <option value="historical">Historical</option>
        </select>
        <input type="number" step="0.01" name="price" placeholder="Price" required>
        <textarea name="description" rows="4" placeholder="Book Description"></textarea>
        <input type="file" name="image" accept="image/*" required>

        <!-- Integer Rating -->
        <label>Rating (1-5):</label>
        <input type="number" name="rating" min="1" max="5" step="1" value="0" required>

        <!-- Star Rating -->
        <label>Rating:</label>
        <div class="star-rating">
            <span data-value="5">&#9733;</span>
            <span data-value="4">&#9733;</span>
            <span data-value="3">&#9733;</span>
            <span data-value="2">&#9733;</span>
            <span data-value="1">&#9733;</span>
        </div>
        <input type="hidden" name="rating" id="rate" value="0">

        <button type="submit">Add Book</button>
    </form>
</div>




<!-- JS for star rating -->
<script>
const stars = document.querySelectorAll(".star-rating span");
const rateInput = document.getElementById("rate");
stars.forEach(star => {
    star.addEventListener("click", () => {
        let value = star.getAttribute("data-value");
        rateInput.value = value;
        stars.forEach(s => s.getAttribute("data-value") <= value ? s.classList.add("selected") : s.classList.remove("selected"));
    });
});
</script>


</body>
</html>