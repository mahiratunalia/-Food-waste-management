<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$message = '';

// Fetch pending requests with donation info
$stmt = $conn->prepare("
    SELECT rr.request_id, rr.donation_id, rr.recipient_id, rr.requested_quantity, rr.approval_status,
           d.food_item, d.amount, d.allocated_quantity
    FROM recipient_requests rr
    JOIN donations d ON rr.donation_id = d.donation_id
    WHERE rr.approval_status = 'Pending'
");
$stmt->execute();
$pending_requests = $stmt->get_result();

// Approve a request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = intval($_POST['request_id'] ?? 0);
    $donation_id = intval($_POST['donation_id'] ?? 0);
    $approved_quantity = floatval($_POST['approved_quantity'] ?? 0);

    if ($request_id > 0 && $donation_id > 0 && $approved_quantity > 0) {
        $update_req = $conn->prepare("UPDATE recipient_requests SET approval_status='Approved', approved_quantity=? WHERE request_id=?");
        $update_req->bind_param("di", $approved_quantity, $request_id);
        $update_req->execute();

        $update_donation = $conn->prepare("UPDATE donations SET allocated_quantity = allocated_quantity + ? WHERE donation_id=?");
        $update_donation->bind_param("di", $approved_quantity, $donation_id);
        $update_donation->execute();

        // Check leftover
        $stmt_chk = $conn->prepare("SELECT amount, allocated_quantity FROM donations WHERE donation_id = ?");
        $stmt_chk->bind_param("i", $donation_id);
        $stmt_chk->execute();
        $res_chk = $stmt_chk->get_result();
        $don = $res_chk->fetch_assoc();

        $leftover = $don['amount'] - $don['allocated_quantity'];

        if ($leftover > 0) {
            // Insert or update event allocation for leftover to event_id=1
            // To avoid duplicates, check existing
            $stmt_exist = $conn->prepare("SELECT allocation_id FROM event_allocations WHERE donation_id=? AND event_id=1");
            $stmt_exist->bind_param("i", $donation_id);
            $stmt_exist->execute();
            $res_exist = $stmt_exist->get_result();

            if ($res_exist->num_rows > 0) {
                // Update existing record
                $row_exist = $res_exist->fetch_assoc();
                $allocation_id = $row_exist['allocation_id'];
                $stmt_update = $conn->prepare("UPDATE event_allocations SET quantity_allocated=? WHERE allocation_id=?");
                $stmt_update->bind_param("di", $leftover, $allocation_id);
                $stmt_update->execute();
            } else {
                // Insert new record
                $stmt_insert = $conn->prepare("INSERT INTO event_allocations (donation_id, event_id, quantity_allocated) VALUES (?, 1, ?)");
                $stmt_insert->bind_param("id", $donation_id, $leftover);
                $stmt_insert->execute();
            }
        }
        $message = "Request approved and allocations updated.";
        header('Location: manager_approve.php');
        exit();
    } else {
        $message = 'Invalid input for approval.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8" /><title>Manage Recipient Requests</title></head>
<body>
<h2>Manage Recipient Requests</h2>

<?php if ($message): ?>
<p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if ($pending_requests->num_rows === 0): ?>
<p>No pending requests.</p>
<?php else: ?>
<table border="1" cellpadding="8" cellspacing="0">
<thead>
<tr>
    <th>Request ID</th>
    <th>Food Item</th>
    <th>Requested Quantity</th>
    <th>Donation Total</th>
    <th>Allocated Quantity</th>
    <th>Approve Quantity</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php while ($row = $pending_requests->fetch_assoc()): ?>
<tr>
    <form method="POST" action="manager_approve.php">
        <td><?= htmlspecialchars($row['request_id']) ?></td>
        <td><?= htmlspecialchars($row['food_item']) ?></td>
        <td><?= htmlspecialchars(number_format($row['requested_quantity'], 2)) ?></td>
        <td><?= htmlspecialchars(number_format($row['amount'], 2)) ?></td>
        <td><?= htmlspecialchars(number_format($row['allocated_quantity'], 2)) ?></td>
        <td>
            <input type="number" step="0.01" min="0" max="<?= $row['amount'] - $row['allocated_quantity'] ?>" name="approved_quantity" value="<?= htmlspecialchars(number_format($row['requested_quantity'], 2)) ?>" required />
            <input type="hidden" name="request_id" value="<?= $row['request_id'] ?>" />
            <input type="hidden" name="donation_id" value="<?= $row['donation_id'] ?>" />
        </td>
        <td><button type="submit">Approve</button></td>
    </form>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php endif; ?>
<a href="dashboard.php">Back to Dashboard</a>
</body>
</html>
