<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php');
    exit();
}

$location_id = $_SESSION['location_id'] ?? 0;

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $waste_id = intval($_POST['waste_id']);
    $new_status = $_POST['new_status'];
    $allowed = ['ApprovedByManager', 'DeniedByManager', 'ReadyToDonate'];

    if (in_array($new_status, $allowed)) {
        $stmt = $conn->prepare("UPDATE wasterecord SET status = ? WHERE waste_id = ?");
        $stmt->bind_param("si", $new_status, $waste_id);
        $stmt->execute();
        $stmt->close();
        $message = "Waste record #$waste_id status updated to $new_status.";
    } else {
        $message = "Invalid status selected.";
    }
}

$sql = "
SELECT w.waste_id, f.name AS food_item, w.quantity, w.status, w.timestamp, u.name AS kitchenstaff
FROM wasterecord w
JOIN fooditems f ON w.item_id = f.item_id
JOIN users u ON w.user_id = u.user_id
JOIN restaurants r ON w.restaurant_id = r.restaurant_id
WHERE r.location_id = ?
ORDER BY w.timestamp DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $location_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manager Admin Menu - Waste Records</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f6f8fa; padding: 32px; }
        h2 { color: #1a4e8a; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { padding: 10px; border: 1px solid #bbb; text-align: center; }
        th { background: #e4efff; }
        .btn { padding: 7px 18px; background: #178e36; color: #fff; font-weight: 600; border: none; border-radius: 5px; cursor: pointer; }
        .btn:hover { background: #135e24; }
        .msg { padding: 12px; background: #fffbe7; border: 1px solid #ffe18a; margin-bottom: 18px; }
        a { color: #1a4e8a; font-weight: bold; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h2>Waste Records Management</h2>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Food Item</th>
                <th>Quantity</th>
                <th>Kitchen Staff</th>
                <th>Timestamp</th>
                <th>Status</th>
                <th>Update Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['waste_id'] ?></td>
                        <td><?= htmlspecialchars($row['food_item']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td><?= htmlspecialchars($row['kitchenstaff']) ?></td>
                        <td><?= $row['timestamp'] ?></td>
                        <td><?= $row['status'] ?></td>
                        <td>
                            <form method="post" style="margin:0;">
                                <input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>">
                                <select name="new_status" required>
                                    <option value="">-- Select --</option>
                                    <option value="ApprovedByManager" <?= ($row['status'] == 'ApprovedByManager') ? 'selected' : '' ?>>Approve</option>
                                    <option value="DeniedByManager" <?= ($row['status'] == 'DeniedByManager') ? 'selected' : '' ?>>Deny</option>
                                    <option value="ReadyToDonate" <?= ($row['status'] == 'ReadyToDonate') ? 'selected' : '' ?>>Ready to Donate</option>
                                </select>
                                <button type="submit" name="update_status" class="btn">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">No waste records found for your location.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <p><a href="manager_dashboard.php">Back to Manager Dashboard</a></p>
</body>
</html>
