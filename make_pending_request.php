<?php
require 'db.php';

// IDs to be updated to your actual data
$recipient_id = 3;   // existing recipient user_id
$food_item_id = 1;   // existing food item id
$amount_needed = 5;
$reason = "Test request with valid location_id";
$auditor_id = 2;     // existing auditor user_id
$location_id = 1;    // desired location_id

// First, verify the location_id exists
$stmt_check = $conn->prepare("SELECT location_id FROM locations WHERE location_id = ?");
$stmt_check->bind_param("i", $location_id);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows === 0) {
    die("Error: location_id $location_id does not exist in the database. Please use a valid location_id.");
}
$stmt_check->close();

// Insert the pending request
$stmt = $conn->prepare(
    "INSERT INTO requests (recipient_id, food_item_id, amount_needed, reason, status, auditor_id, location_id, timestamp)
    VALUES (?, ?, ?, ?, 'Pending', ?, ?, NOW())"
);

if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("iiisii", $recipient_id, $food_item_id, $amount_needed, $reason, $auditor_id, $location_id);

if ($stmt->execute()) {
    echo "Pending request successfully inserted with ID: " . $stmt->insert_id;
} else {
    echo "Insert failed: " . $stmt->error;
}

$stmt->close();
?>
