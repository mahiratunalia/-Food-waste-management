<?php
session_start();
require 'db.php'; // Your database connection


// Fetch pending donations
$sql = "SELECT donation_id, manager_id, recipient_name, food_item, amount, status, created_at FROM donations WHERE status='Pending' ORDER BY created_at DESC";
$result = $conn->query($sql);


// Process form submission for approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['donation_id'], $_POST['action'])) {
    $donation_id = intval($_POST['donation_id']);
    $action = $_POST['action']; // 'approve' or 'reject'
    $recipient_name_input = trim($_POST['recipient_name']);
    $amount_input = intval($_POST['amount']);


    // Fetch donation record to validate
    $stmt = $conn->prepare("SELECT recipient_name, amount FROM donations WHERE donation_id = ?");
    $stmt->bind_param("i", $donation_id);
    $stmt->execute();
    $stmt->bind_result($db_recipient_name, $db_amount);
    if ($stmt->fetch()) {
        // Validate recipient name and amount match
        if ($db_recipient_name === $recipient_name_input && $db_amount === $amount_input) {
            // Names and amounts match
            if ($action === 'approve') {
                $new_status = 'Approved';
            } else {
                $new_status = 'Stalled'; // Keep in stall for upcoming recipients
            }
        } else {
            // Do not approve if data mismatch, mark failed
            $new_status = 'Failed';
        }


        $stmt->close();


        // Update donation status
        $update_stmt = $conn->prepare("UPDATE donations SET status=? WHERE donation_id=?");
        $update_stmt->bind_param("si", $new_status, $donation_id);
        $update_stmt->execute();
        $update_stmt->close();


        // Redirect to self to refresh the list
        header("Location: auditor_donation_review.php");
        exit();
    } else {
        $stmt->close();
        echo "Donation record not found.";
    }
}


?>


<!DOCTYPE html>
<html>
<head><title>Auditor - Donation Review</title></head>
<body>
<h2>Pending Donation Reviews</h2>
<?php
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        ?>
        <form method="post" style="border:1px solid #ccc; margin-bottom:10px; padding:10px;">
            <input type="hidden" name="donation_id" value="<?= htmlspecialchars($row['donation_id']) ?>">
            <p>Manager ID: <?= htmlspecialchars($row['manager_id']) ?></p>
            <p>
                Recipient Name: 
                <input type="text" name="recipient_name" value="<?= htmlspecialchars($row['recipient_name']) ?>" required>
            </p>
            <p>
                Food Item: <?= htmlspecialchars($row['food_item']) ?>
            </p>
            <p>
                Amount: 
                <input type="number" name="amount" value="<?= htmlspecialchars($row['amount']) ?>" required>
            </p>
            <p>Status: <?= htmlspecialchars($row['status']) ?></p>
            <p>
                <button type="submit" name="action" value="approve">Approve</button>
                <button type="submit" name="action" value="reject">Reject</button>
            </p>
        </form>
        <?php
    }
} else {
    echo "<p>No pending donations.</p>";
}
?>
</body>
</html>