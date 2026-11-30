<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');
// save_position.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $index = $_POST['index'];
    $top = $_POST['top'];
    $left = $_POST['left'];

    $file = '../includes/slider_positions.json';
    $data = json_decode(file_get_contents($file), true);

    if (isset($data[$index])) {
        $data[$index]['top'] = $top;
        $data[$index]['left'] = $left;
    }

    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
    echo json_encode(['status'=>'success']);
}
?>
