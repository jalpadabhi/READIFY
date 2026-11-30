<?php
  session_start();
  include("../includes/db.php");

  // AJAX suggestion request
  if(isset($_GET['q'])){

    $q = mysqli_real_escape_string($conn, $_GET['q']);

    $sql = "SELECT title, author 
            FROM books
            WHERE title LIKE '%$q%'
            OR author LIKE '%$q%'
            OR category LIKE '%$q%'";

    $result = mysqli_query($conn,$sql);

    if(mysqli_num_rows($result) > 0){

      while($row = mysqli_fetch_assoc($result)){

        echo "<div class='search-item'>".$row['title']." - ".$row['author']."</div>";

      }

    }else{

    echo "<div class='search-item'>No result</div>";

    }

    exit; // IMPORTANT (stop page loading)

  }

  // Get query from URL
  $searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';

  $searchResults = [];

  if ($searchQuery !== '') {
    $searchQueryEscaped = mysqli_real_escape_string($conn, $searchQuery);

      // search in title, author, category_name
    $sql = "SELECT * FROM books 
          WHERE title LIKE '%$searchQueryEscaped%' 
          OR author LIKE '%$searchQueryEscaped%' 
          OR category LIKE '%$searchQueryEscaped%'";

      $result = mysqli_query($conn, $sql);

      if ($result && mysqli_num_rows($result) > 0) {
          $searchResults = mysqli_fetch_all($result, MYSQLI_ASSOC);
      }
  }

  $conn->close();
// Fetch results and display them
?>

<?php
  session_start();
  include("../includes/header.php"); // Header

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <!-- <link rel="stylesheet" href="../assets/css/style_book.css"> -->
    <link rel="stylesheet" href="../assets/css/style_book.css">
    <style>
        body{
            background-color: #FDF6E3;
        }
        h3{
            color: #4a2e16;
            font-weight: 500;
        }
        
    </style>
</head>
<body>

<div class="books-container">
<?php if (!empty($searchResults)) : ?>
  <div class="books-grid">
    <?php foreach ($searchResults as $book): 
      $rating = !empty($book['rate']) ? $book['rate'] : 0;
    ?>
      <div class="book-card">
        <span class="border-left"></span>
        <span class="border-right"></span>

        
        <div class="book-image">
          <img src="<?php echo htmlspecialchars($book['image']); ?>" 
               alt="<?php echo htmlspecialchars($book['title']); ?>">
        </div>
        <div class="book-info">
          <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
          <p class="book-author"><?php echo htmlspecialchars($book['author']); ?></p>
          <p class="book-price">$<?php echo number_format($book['price'], 2); ?></p>

          <div class="book-rating">
            <?php
            $rounded = round($rating);
            for ($i = 1; $i <= 5; $i++) {
              echo $i <= $rounded 
                   ? '<span class="star filled">&#9733;</span>' 
                   : '<span class="star">&#9733;</span>';
            }
            echo " (" . number_format($rating, 1) . ")";
            ?>
          </div>

          <div class="book-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
              <!-- Buy Now -->
              <form action="order.php" method="post">
                <input type="hidden" name="book_id" value="<?= $book['id']; ?>">
                <button type="submit" class="btn-buy">Buy Now</button>
              </form>

              <!-- Add to Cart -->
              <form action="cart.php" method="post">
                <input type="hidden" name="book_id" value="<?= $book['id']; ?>">
                <input type="hidden" name="price" value="<?= $book['price']; ?>">
                <button type="submit" class="btn-cart">Add to Cart</button>
              </form>
            <?php else: ?>
              <a href="../user/login.php?redirect=books.php" class="btn-buy">Buy Now</a>
              <a href="../user/login.php?redirect=books.php" class="btn-cart">Add to Cart</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <p style="text-align:center;">No results found.</p>
<?php endif; ?>
</div>
<!-- Include Footer -->
<?php include "../includes/footer.php"; ?>
</body>
</html>
