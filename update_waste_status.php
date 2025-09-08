<?php
// update_waste_status.php


session_start();
require 'db_connection.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    die("Unauthorized access.");
}


if (!isset($_GET['waste_id'])) {
    die("No waste ID specified.");
}


$waste_id = intval($_GET['waste_id']);


// Update the waste record status to 'ApprovedByManager'
$stmt = $conn->prepare("UPDATE wasterecord SET status = 'ApprovedByManager' WHERE waste_id = ?");
$stmt->bind_param("i", $waste_id);
if ($stmt->execute()) {
    echo "Waste record ID $waste_id successfully approved for auditor.";
} else {
    echo "Failed to update waste record: " . $stmt->error;
}
$stmt->close();
$conn->close();
?>