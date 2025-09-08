<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';  // Adjust if needed

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'recipient') {
    header("Location: login.php");
    exit();
}

$message = '';
$donation_list = [];

// Fetch donations with remaining quantity
$stmt = $conn->prepare("SELECT donation_id, food_item, amount, allocated_quantity FROM donations WHERE allocated_quantity < amount");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $donation_list[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donation_id = intval($_POST['donation_id'] ?? 0);
    $requested_percentage = floatval($_POST['requested_percentage'] ?? 0);
    $recipient_id = $_SESSION['user_id'];

    if ($donation_id <= 0 || $requested_percentage <= 0 || $requested_percentage > 100) {
        $message = "Invalid donation or percentage selected.";
    } else {
        $stmt = $conn->prepare("SELECT amount FROM donations WHERE donation_id = ?");
        $stmt->bind_param("i", $donation_id);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($don = $res->fetch_assoc()) {
            $total_amount = floatval($don['amount']);
            $requested_quantity = ($requested_percentage / 100) * $total_amount;

            $insert = $conn->prepare("INSERT INTO recipient_requests (donation_id, recipient_id, requested_quantity, approval_status) VALUES (?, ?, ?, 'Pending')");
            $insert->bind_param("iid", $donation_id, $recipient_id, $requested_quantity);
            if ($insert->execute()) {
                $message = "Request submitted successfully.";
            } else {
                $message = "Failed to submit request: " . $insert->error;
            }
        } else {
            $message = "Donation not found.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Request Partial Food</title>
    <style>
        body { font-family: Arial,sans-serif; background: #eef2f7; padding: 40px; }
        h2 { color: #1976d2; }
        .form-box { max-width: 400px; margin:auto; background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 8px rgba(23,94,192,0.09);}
        label { font-weight: 600; margin-bottom: 6px; display: block; color: #123; }
        select, input[type=number] { width: 100%; padding: 10px; margin-bottom: 20px; font-size: 1rem; border-radius: 6px; border: 1px solid #c5d0e5; }
        button { background: #1976d2; color: #fff; border: none; border-radius: 8px; padding: 14px; font-size: 1rem; cursor: pointer; }
        button:hover { background: #14549e; }
        .msg { color: red; margin-bottom: 10px; font-weight: 600; }
        a { display: inline-block; margin-top: 10px; color: #1976d2; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="form-box">
    <h2>Request Partial Food</h2>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="donation_id">Select Donation:</label>
        <select id="donation_id" name="donation_id" required>
            <option value="">--Select--</option>
            <?php foreach ($donation_list as $donation): ?>
                <option value="<?= $donation['donation_id'] ?>">
                    <?= htmlspecialchars($donation['food_item']) ?> (Remaining: <?= htmlspecialchars($donation['amount'] - $donation['allocated_quantity']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="requested_percentage">Request Percentage (1-100):</label>
        <input type="number" id="requested_percentage" name="requested_percentage" min="1" max="100" required />

        <button type="submit">Submit Request</button>
    </form>
    <a href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
