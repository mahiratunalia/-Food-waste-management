<?php
require 'db.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Change these values to your actual intended ones:
$old_location_id = 56;    // The current location_id in requests you want to fix
$new_location_id = 1;     // The auditor's correct location_id

echo "<h2>Batch location_id update</h2>";

$sql = "UPDATE requests SET location_id = ? WHERE location_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo "<p>Prepare failed: (" . $conn->errno . ") " . $conn->error . "</p>";
    exit();
}

$stmt->bind_param("ii", $new_location_id, $old_location_id);
if ($stmt->execute()) {
    echo "<p>Requests location_id updated from <b>$old_location_id</b> to <b>$new_location_id</b>.</p>";
    echo "<p>Affected rows: <b>" . $stmt->affected_rows . "</b></p>";
} else {
    echo "<p>Update failed: (" . $stmt->errno . ") " . $stmt->error . "</p>";
}
$stmt->close();

// Show a table of current location_ids in requests
$res = $conn->query("SELECT request_id, location_id, status FROM requests WHERE status IN ('Pending','ApprovedByManager') ORDER BY request_id");
if ($res) {
    echo "<h3>Current requests (Pending or ApprovedByManager):</h3>";
    echo "<table border='1' cellpadding='5'><tr><th>Request ID</th><th>Location ID</th><th>Status</th></tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr><td>{$row['request_id']}</td><td>{$row['location_id']}</td><td>{$row['status']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No requests found or query error.</p>";
}
?>
