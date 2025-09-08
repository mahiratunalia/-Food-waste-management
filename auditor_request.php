<?php
// auditor_request.php
session_start();
require 'db.php';

// Enable error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if user is logged in and is auditor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'auditor') {
    header('Location: auditor_login.php');
    exit();
}

$auditor_id = $_SESSION['user_id'];
$location_id = $_SESSION['location_id'];
$message = '';

// Handle the auditor's approval or rejection action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['request_id'])) {
    $action = $_POST['action']; // 'approve' or 'reject'
    $request_id = intval($_POST['request_id']);

    // Fetch the matching request for validation
    $stmt = $conn->prepare(
        "SELECT recipient_id, food_item_id, amount_needed, status 
         FROM requests WHERE request_id = ? AND location_id = ?"
    );
    $stmt->bind_param("ii", $request_id, $location_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows === 1) {
        $request = $res->fetch_assoc();
        $stmt->close();

        // Only process if request status allows auditor to act
        if (!in_array($request['status'], ['Pending', 'ApprovedByManager'])) {
            $message = "Request status cannot be changed.";
        } else {
            if ($action === 'approve') {
                // Check available wasterecord with enough quantity for requested food
                $stmt2 = $conn->prepare(
                    "SELECT waste_id, quantity 
                     FROM wasterecord 
                     WHERE item_id = ? 
                       AND location_id = ? 
                       AND status = 'Available' 
                       AND quantity >= ? 
                     ORDER BY timestamp ASC 
                     LIMIT 1"
                );
                $stmt2->bind_param("iii", $request['food_item_id'], $location_id, $request['amount_needed']);
                $stmt2->execute();
                $available_res = $stmt2->get_result();

                if ($available_res && $available_res->num_rows === 1) {
                    $food_data = $available_res->fetch_assoc();
                    $stmt2->close();

                    // Insert record into donations (auditor approves)
                    $stmt3 = $conn->prepare(
                        "INSERT INTO donations (manager_id, recipient_id, waste_id, amount, status) 
                         VALUES (?, ?, ?, ?, 'Approved')"
                    );
                    $stmt3->bind_param("iiii", $auditor_id, $request['recipient_id'], $food_data['waste_id'], $request['amount_needed']);
                    $stmt3->execute();
                    $stmt3->close();

                    // Update request status to Fulfilled and link auditor id
                    $stmt4 = $conn->prepare(
                        "UPDATE requests SET status = 'Fulfilled', auditor_id = ? WHERE request_id = ?"
                    );
                    $stmt4->bind_param("ii", $auditor_id, $request_id);
                    $stmt4->execute();
                    $stmt4->close();

                    // Update wasterecord quantity, adjust or mark donated if depleted
                    $new_quantity = $food_data['quantity'] - $request['amount_needed'];
                    $update_status = ($new_quantity <= 0) ? 'Donated' : 'Available';

                    $stmt5 = $conn->prepare(
                        "UPDATE wasterecord SET quantity = ?, status = ? WHERE waste_id = ?"
                    );
                    $stmt5->bind_param("isi", $new_quantity, $update_status, $food_data['waste_id']);
                    $stmt5->execute();
                    $stmt5->close();

                    $message = "Request #$request_id approved and donation logged.";
                } else {
                    $stmt2->close();
                    $message = "No sufficient food available to fulfill the request.";
                }
            } elseif ($action === 'reject') {
                // Reject the request
                $stmt6 = $conn->prepare(
                    "UPDATE requests SET status = 'Rejected', auditor_id = ? WHERE request_id = ?"
                );
                $stmt6->bind_param("ii", $auditor_id, $request_id);
                $stmt6->execute();
                $stmt6->close();

                $message = "Request #$request_id has been rejected.";
            } else {
                $message = "Invalid action.";
            }
        }
    } else {
        $message = "Request not found or access denied.";
        if ($stmt) $stmt->close();
    }
}

// Fetch requests pending auditor approval for auditor's location
$sql = "SELECT r.request_id, rec.name AS recipient_name, f.name AS food_name, r.amount_needed, r.reason, r.status, r.timestamp
        FROM requests r
        JOIN recipients rec ON r.recipient_id = rec.recipient_id
        JOIN fooditems f ON r.food_item_id = f.item_id
        WHERE r.status IN ('Pending', 'ApprovedByManager') AND r.location_id = ?
        ORDER BY r.timestamp DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $location_id);
$stmt->execute();
$requests_res = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Auditor Request Review</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; max-width: 1100px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        form { margin: 0; }
        button { margin: 2px; padding: 6px 10px; }
        .message { margin-bottom: 20px; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; border-radius: 4px; }
        a.button-link {
            display: inline-block; padding: 8px 15px; margin-top: 15px;
            background-color: #007bff; color: white; text-decoration: none; border-radius: 4px;
        }
        a.button-link:hover { background-color: #0056b3; }
    </style>
</head>
<body>

<h2>Requests Pending Auditor Approval</h2>

<?php if ($message): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($requests_res->num_rows > 0): ?>
    <table>
        <thead>
        <tr>
            <th>Request ID</th>
            <th>Recipient</th>
            <th>Food Item</th>
            <th>Amount Needed</th>
            <th>Reason for Request</th>
            <th>Status</th>
            <th>Submitted On</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($row = $requests_res->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['request_id']) ?></td>
                <td><?= htmlspecialchars($row['recipient_name']) ?></td>
                <td><?= htmlspecialchars($row['food_name']) ?></td>
                <td><?= htmlspecialchars($row['amount_needed']) ?></td>
                <td><?= nl2br(htmlspecialchars($row['reason'])) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td><?= htmlspecialchars($row['timestamp']) ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="request_id" value="<?= htmlspecialchars($row['request_id']) ?>">
                        <button type="submit" name="action" value="approve" onclick="return confirm('Approve this request?');">Approve</button>
                        <button type="submit" name="action" value="reject" onclick="return confirm('Reject this request?');">Reject</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No requests pending for your approval.</p>
<?php endif; ?>

<p><a href="auditor_dashboard.php" class="button-link">Back to Dashboard</a> | <a href="logout.php" class="button-link">Logout</a></p>

</body>
</html>
