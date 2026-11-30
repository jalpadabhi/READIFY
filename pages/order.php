<?php
// Redirect to new checkout page
session_start();
// If it's a POST with buy_now, forward to checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pass POST data to checkout.php via a form redirect
    echo '<form id="redir" method="POST" action="checkout.php">';
    foreach($_POST as $k => $v) {
        echo '<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">';
    }
    echo '</form><script>document.getElementById("redir").submit();</script>';
    exit;
}
header("Location: checkout.php");
exit;
