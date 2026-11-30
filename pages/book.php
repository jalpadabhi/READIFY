<?php
session_start();

// ✅ Prevent form resubmission warning
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!-- Include Header -->
<?php include "../includes/header.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body{
            background-color: #ffe293ff;
        }
    </style>
</head>
<body>

<br><br><br><br>
<h1>This is Cart page</h1>
<br><br><br><br>

<!-- Include Footer -->
<?php include "../includes/footer.php"; ?>
</body>
</html>
