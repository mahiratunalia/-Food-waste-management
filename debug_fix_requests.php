<?php
require 'db.php';


// Set your auditor's location ID here for fixing mismatches
$target_location_id = 1; // Change this to your auditor's actual location ID


echo "<h2>Requests with status 'Pending' or 'ApprovedByManager'</h2>";


// Fetch all requests with relevant statuses
$sql = "SELECT request_id, recipient_id, food_item_id, amount_needed, reason, status, location_id, timestamp FROM requests WHERE status IN ('Pending', 'ApprovedByManager')";
$result = $conn->query($sql);


if (!$result) {
    die("Query error: " . $conn->error);
}


echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr>
        <th>Request ID</th>
        <th>Recipient ID</th>
        <th>Food Item ID</th>
        <th>Amount Needed</th>
        <th>Reason</th>
        <th>Status</th>
        <th>Location ID</th>
        <th>Timestamp</th>
        <th>Action</th>
    </tr>";


while ($row = $result->fetch_assoc()) {
    $fix_action = '';
    if ($row['location_id'] != $target_location_id) {
        // Display a fix link to update location_id
        $fix_action = "<a href='?fix_id={$row['request_id']}'>Fix Location ID</a>";
    } else {
        $fix_action = "OK";
    }


    echo "<tr>
            <td>{$row['request_id']}</td>
            <td>{$row['recipient_id']}</td>
            <td>{$row['food_item_id']}</td>
            <td>{$row['amount_needed']}</td>
            <td>" . htmlspecialchars($row['reason']) . "</td>
            <td>{$row['status']}</td>
            <td>{$row['location_id']}</td>
            <td>{$row['timestamp']}</td>
            <td>$fix_action</td>
          </tr>";
}


echo "</table>";


// Fix location_id if requested
if (isset($_GET['fix_id'])) {
    $fix_id = intval($_GET['fix_id']);
    $stmt = $conn->prepare("UPDATE requests SET location_id = ? WHERE request_id = ?");
    $stmt->bind_param("ii", $target_location_id, $fix_id);
    if ($stmt->execute()) {
        echo "<p>Updated request ID $fix_id to location ID $target_location_id.</p>";
    } else {
        echo "<p>Failed to update: " . $stmt->error . "</p>";
    }
    $stmt->close();


    // Reload the page to show updated data
    echo "<script>window.location.href = window.location.href.split('?')[0];</script>";
}
?>