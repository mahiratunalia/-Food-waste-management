<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'manager') {
    header("Location: manager_login.php");
    exit();
}

$current_manager_id = intval($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? 'Manager';

// Approve or reject waste posts
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waste_action'], $_POST['waste_id'])) {
    $waste_id = intval($_POST['waste_id']);
    $action = ($_POST['waste_action'] === 'approve') ? 'UpForGrabs' : 'Rejected';

    $stmt = $conn->prepare("UPDATE wasterecord SET status = ?, manager_id = ?, remaining_quantity = quantity WHERE waste_id = ? AND status = 'Pending'");
    $stmt->bind_param('sii', $action, $current_manager_id, $waste_id);
    $stmt->execute();
    $stmt->close();

    header("Location: manager_dashboard.php");
    exit();
}

// Approve or reject recipient requests with partial quantity approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_action'], $_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    $action = ($_POST['request_action'] === 'approve') ? 'Approved' : 'Rejected';
    $approved_qty = isset($_POST['approved_quantity']) ? intval($_POST['approved_quantity']) : 0;

    if ($action === 'Approved' && $approved_qty > 0) {
        $conn->begin_transaction();

        // Approve recipient request with approved quantity and manager ID
        $stmt = $conn->prepare("UPDATE recipient_requests SET approval_status = ?, approved_quantity = ?, manager_id = ? WHERE request_id = ?");
        $stmt->bind_param('siii', $action, $approved_qty, $current_manager_id, $request_id);
        $stmt->execute();
        $stmt->close();

        // Deduct approved quantity from waste post remaining_quantity
        $stmt = $conn->prepare("UPDATE wasterecord SET remaining_quantity = remaining_quantity - ? WHERE waste_id = (SELECT waste_id FROM recipient_requests WHERE request_id = ?)");
        $stmt->bind_param('ii', $approved_qty, $request_id);
        $stmt->execute();
        $stmt->close();

        // Check remaining quantity and close waste post if zero or less
        $stmt = $conn->prepare("SELECT remaining_quantity, waste_id FROM wasterecord WHERE waste_id = (SELECT waste_id FROM recipient_requests WHERE request_id = ?)");
        $stmt->bind_param('i', $request_id);
        $stmt->execute();
        $stmt->bind_result($remaining_qty, $waste_id);
        $stmt->fetch();
        $stmt->close();

        if ($remaining_qty <= 0) {
            $stmt = $conn->prepare("UPDATE wasterecord SET status = 'Closed' WHERE waste_id = ?");
            $stmt->bind_param('i', $waste_id);
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();
    } else {
        // Reject the request
        $stmt = $conn->prepare("UPDATE recipient_requests SET approval_status = ? WHERE request_id = ?");
        $stmt->bind_param('si', $action, $request_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: manager_dashboard.php");
    exit();
}

// Fetch pending waste posts for approval
$waste_sql = "
    SELECT waste_id, food_item, quantity, timestamp 
    FROM wasterecord 
    WHERE status = 'Pending'
    ORDER BY timestamp DESC";
$waste_result = $conn->query($waste_sql);

// Fetch pending recipient requests linked to manager's approved waste posts
$req_sql = "
    SELECT rr.request_id, rr.reason, rr.timestamp, rr.requested_quantity,
           r.name AS recipient_name,
           wr.waste_id, wr.food_item, wr.remaining_quantity
    FROM recipient_requests rr
    JOIN recipients r ON rr.recipient_id = r.recipient_id
    JOIN wasterecord wr ON rr.waste_id = wr.waste_id
    WHERE rr.approval_status = 'Pending' 
      AND wr.status = 'UpForGrabs' 
      AND wr.manager_id = ?
    ORDER BY rr.timestamp DESC";
$stmt = $conn->prepare($req_sql);
$stmt->bind_param('i', $current_manager_id);
$stmt->execute();
$req_result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Manager Dashboard</title>
<style>
/* Add your CSS styling similar to provided examples */
</style>
</head>
<body>
<h1>Manager Dashboard</h1>
<p>Welcome, <?= htmlspecialchars($user_name) ?> | <a href="manager_logout.php">Logout</a></p>

<h2>Waste Posts Pending Approval</h2>
<?php if ($waste_result && $waste_result->num_rows > 0): ?>
<table>
<thead><tr><th>Food Item</th><th>Quantity</th><th>Timestamp</th><th>Actions</th></tr></thead>
<tbody>
<?php while ($row = $waste_result->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($row['food_item']) ?></td>
<td><?= htmlspecialchars($row['quantity']) ?></td>
<td><?= htmlspecialchars($row['timestamp']) ?></td>
<td>
<form method="post" style="display:inline;">
<input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>" />
<button type="submit" name="waste_action" value="approve">Approve</button>
</form>
<form method="post" style="display:inline;">
<input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>" />
<button type="submit" name="waste_action" value="reject">Reject</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<p>No waste posts pending approval.</p>
<?php endif; ?>

<h2>Recipient Requests Pending Approval</h2>
<?php if ($req_result && $req_result->num_rows > 0): ?>
<table>
<thead>
<tr>
<th>Recipient</th><th>Food Item</th><th>Reason</th><th>Requested Qty</th><th>Remaining Qty</th><th>Timestamp</th><th>Approve Qty</th><th>Actions</th>
</tr>
</thead>
<tbody>
<?php while ($req = $req_result->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($req['recipient_name']) ?></td>
<td><?= htmlspecialchars($req['food_item']) ?></td>
<td><?= htmlspecialchars($req['reason']) ?></td>
<td><?= htmlspecialchars($req['requested_quantity']) ?></td>
<td><?= htmlspecialchars($req['remaining_quantity']) ?></td>
<td><?= htmlspecialchars($req['timestamp']) ?></td>
<td>
<form method="post" onsubmit="return validateQuantity(this, <?= (int)$req['requested_quantity'] ?>, <?= (int)$req['remaining_quantity'] ?>);">
<input type="hidden" name="request_id" value="<?= $req['request_id'] ?>" />
<input type="number" name="approved_quantity" min="1" max="<?= min((int)$req['requested_quantity'], (int)$req['remaining_quantity']) ?>" value="<?= min((int)$req['requested_quantity'], (int)$req['remaining_quantity']) ?>" required />
</td>
<td>
<button type="submit" name="request_action" value="approve">Approve</button>
</form>
<form method="post" style="display:inline;">
<input type="hidden" name="request_id" value="<?= $req['request_id'] ?>" />
<button type="submit" name="request_action" value="reject">Reject</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?>
<p>No recipient requests pending approval.</p>
<?php endif; ?>
<script>
function validateQuantity(form, requested, remaining) {
    let approved = parseInt(form.approved_quantity.value, 10);
    let maxVal = Math.min(requested, remaining);
    if (approved > maxVal || approved < 1) {
        alert("Approved quantity must be between 1 and the lesser of requested and remaining quantities.");
        return false;
    }
    return true;
}
</script>
</body>
</html>
