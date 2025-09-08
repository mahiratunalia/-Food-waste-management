<?php
session_start();
require 'db_connection.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = intval($_POST['item_id']);
    $quantity = intval($_POST['quantity']);
    $user_id = intval($_POST['user_id']);
    $restaurant_id = intval($_POST['restaurant_id']);


    $stmt = $conn->prepare("INSERT INTO wasterecord (item_id, quantity, status, user_id, restaurant_id, timestamp) VALUES (?, ?, 'Pending', ?, ?, NOW())");
    $stmt->bind_param("iiii", $item_id, $quantity, $user_id, $restaurant_id);
    if ($stmt->execute()) {
        echo "Waste record submitted successfully.";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>