<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'db.php';

// Sample IDs: Replace with actual/existing values!
$recipient_id    = 19;                     // Exists in recipients
$donation_id     = 1;                      // Must exist in donations
$waste_id        = 1;                      // Must exist in wasterecord
$manager_id      = 1;                      // Must exist in users/managers table
$location_id     = 1;                      // Must exist in locations table

// Example values (from a form or hardcoded)
$reason = "Community distribution";
$requested_quantity = 10;

// Prepare and execute statement
$stmt = $conn->prepare(
    "INSERT INTO recipient_requests 
    (recipient_id, donation_id, waste_id, reason, requested_quantity, approval_status, timestamp, manager_id, location_id)
    VALUES (?, ?, ?, ?, ?, 'Pending', NOW(), ?, ?)"
);

$stmt->bind_param(
    'iiisiii',
    $recipient_id,
    $donation_id,
    $waste_id,
    $reason,
    $requested_quantity,
    $manager_id,
    $location_id
);

if ($stmt->execute()) {
    echo "Application submitted successfully!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
