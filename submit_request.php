<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'recipient') {
    header("Location: recipient_login.php");
    exit();
}

$recipient_id = intval($_SESSION['user_id']);
$location_id = intval($_SESSION['location_id'] ?? 0);
$error_message = '';
$success_message = '';

$waste_result = $conn->query("SELECT waste_id, food_item, remaining_quantity FROM wasterecord WHERE status = 'UpForGrabs' ORDER BY timestamp DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $waste_id = intval($_POST['waste_id'] ?? 0);
    $requested_quantity = intval($_POST['requested_quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($waste_id <= 0 || $requested_quantity <= 0 || $reason === '') {
        $error_message = "All fields are required and quantity must be greater than zero.";
    } else {
        $stmt = $conn->prepare("SELECT remaining_quantity FROM wasterecord WHERE waste_id = ? AND status = 'UpForGrabs'");
        $stmt->bind_param('i', $waste_id);
        $stmt->execute();
        $stmt->bind_result($remaining_quantity);
        if ($stmt->fetch()) {
            $stmt->close();
            if ($requested_quantity > $remaining_quantity) {
                $error_message = "Requested quantity exceeds remaining available quantity ($remaining_quantity).";
            } else {
                $stmt = $conn->prepare("INSERT INTO recipient_requests (recipient_id, waste_id, reason, requested_quantity, approval_status, timestamp, manager_id, location_id) VALUES (?, ?, ?, ?, 'Pending', NOW(), NULL, ?)");
                $stmt->bind_param('iisii', $recipient_id, $waste_id, $reason, $requested_quantity, $location_id);
                if ($stmt->execute()) {
                    $success_message = "Request submitted successfully and is pending manager approval.";
                } else {
                    $error_message = "Failed to submit request: " . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            $error_message = "The selected food post is no longer available.";
            $stmt->close();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Donation Request</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; }
        label { display: block; margin-top: 10px; }
        input, select, textarea { width: 100%; padding: 8px; margin-top: 5px; }
        button { margin-top: 15px; padding: 10px 20px; }
        .message { padding: 10px; margin-top: 10px; font-weight: bold; }
        .error { color: #b33; }
        .success { color: #060; }
    </style>
</head>
<body>
<h1>Submit Donation Request</h1>

<?php if ($error_message): ?>
    <div class="message error"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>
<?php if ($success_message): ?>
    <div class="message success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>

<form method="post" action="">
    <label for="waste_id">Select Food Post</label>
    <select name="waste_id" id="waste_id" required onchange="updateQuantityLimit()">
        <option value="">-- Select --</option>
        <?php while ($row = $waste_result->fetch_assoc()): ?>
            <option value="<?= $row['waste_id'] ?>" data-remaining="<?= $row['remaining_quantity'] ?>">
                <?= htmlspecialchars($row['food_item']) ?> (Remaining: <?= $row['remaining_quantity'] ?>)
            </option>
        <?php endwhile; ?>
    </select>

    <label for="requested_quantity">Requested Quantity</label>
    <input type="number" name="requested_quantity" id="requested_quantity" min="1" required />

    <label for="reason">Reason for Request</label>
    <textarea name="reason" id="reason" rows="4" required></textarea>

    <button type="submit">Submit Request</button>
</form>

<script>
function updateQuantityLimit() {
    const select = document.getElementById('waste_id');
    const quantityInput = document.getElementById('requested_quantity');
    const selectedOption = select.options[select.selectedIndex];
    if (selectedOption && selectedOption.dataset.remaining) {
        const maxQty = parseInt(selectedOption.dataset.remaining);
        quantityInput.max = maxQty;
        if (!quantityInput.value || quantityInput.value > maxQty) {
            quantityInput.value = maxQty;
        }
    } else {
        quantityInput.removeAttribute('max');
    }
}
</script>

</body>
</html>
