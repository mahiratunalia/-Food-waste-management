<?php
session_start();
require 'db.php';


// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// Dump session data
echo "<h2>Session Data</h2><pre>" . print_r($_SESSION, true) . "</pre>";


// Validate session data
if (!isset($_SESSION['user_id'], $_SESSION['location_id'], $_SESSION['role']) || $_SESSION['role'] !== 'auditor') {
    die("You must be logged in as an auditor. Please login properly.");
}


$auditor_id = $_SESSION['user_id'];
$location_id = $_SESSION['location_id'];


// These must be valid IDs from your DB
$recipient_id = 3;      // Example recipient user_id
$food_item_id = 1;      // Example food item id
$amount_needed = 5;
$reason = "Test request inserted via auditor_test.php script";


// Insert a pending request matching auditor session data
$stmt = $conn->prepare("
    INSERT INTO requests (
        recipient_id, food_item_id, amount_needed, reason, status, auditor_id, location_id, timestamp
    ) VALUES (?, ?, ?, ?, 'Pending', ?, ?, NOW())");


if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}


$stmt->bind_param("iiisii", $recipient_id, $food_item_id, $amount_needed, $reason, $auditor_id, $location_id);


if ($stmt->execute()) {
    echo "<p>Inserted pending request successfully with request_id: " . $stmt->insert_id . "</p>";
} else {
    die("Insert request error: " . $stmt->error);
}


$stmt->close();


// Now select all pending requests for this auditor and location
$stmt2 = $conn->prepare("
    SELECT r.request_id, u.name AS recipient_name, f.name AS food_name, r.amount_needed, r.reason, r.timestamp 
    FROM requests r
    JOIN users u ON r.recipient_id = u.user_id
    JOIN fooditems f ON r.food_item_id = f.item_id
    WHERE r.status = 'Pending' AND r.auditor_id = ? AND r.location_id = ?
    ORDER BY r.timestamp DESC
");
$stmt2->bind_param("ii", $auditor_id, $location_id);
$stmt2->execute();
$result = $stmt2->get_result();


echo "<h2>Pending Requests for Approval</h2>";


if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Recipient</th><th>Food Item</th><th>Amount</th><th>Reason</th><th>Timestamp</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['request_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['recipient_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['food_name']) . "</td>";
        echo "<td>" . $row['amount_needed'] . "</td>";
        echo "<td>" . nl2br(htmlspecialchars($row['reason'])) . "</td>";
        echo "<td>" . $row['timestamp'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No pending requests found for your auditor and location.</p>";
}


$stmt2->close();


?>