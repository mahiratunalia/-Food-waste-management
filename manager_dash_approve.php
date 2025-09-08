<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require 'db_connection.php';


// Only allow managers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php');
    exit();
}
$location_id = $_SESSION['location_id'] ?? 0;


// Handle approval
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $waste_id = intval($_POST['approve_id']);
    $stmt = $conn->prepare("UPDATE wasterecord SET status = 'ApprovedByManager' WHERE waste_id = ?");
    $stmt->bind_param("i", $waste_id);
    if ($stmt->execute()) {
        $message = "Waste record #$waste_id approved for auditor.";
    } else {
        $message = "Approval failed: " . $stmt->error;
    }
    $stmt->close();
}


// Get unapproved records for this location (you can filter this as needed)
$sql = "SELECT w.waste_id, f.name AS food_item, w.quantity, w.status, w.timestamp
        FROM wasterecord w
        JOIN fooditems f ON w.item_id = f.item_id
        WHERE w.restaurant_id = ? AND w.status != 'ApprovedByManager'
        ORDER BY w.timestamp DESC";


$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $location_id);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manager Approve Waste Records</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f6f8fa; padding: 32px; }
        h1 { color: #1a4e8a; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { padding: 10px; border: 1px solid #bbb; text-align: center; }
        th { background: #e4efff; }
        .btn { padding: 7px 18px; background: #178e36; color: #fff; font-weight: 600; border: none; border-radius: 5px; cursor: pointer;}
        .btn:hover { background: #135e24; }
        .msg { padding: 12px; background: #fffbe7; border: 1px solid #ffe18a; margin-bottom: 18px; }
    </style>
</head>
<body>
    <h1>Approve Waste Records for Auditor</h1>
    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>


    <?php if ($res->num_rows > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Food Item</th>
                <th>Quantity</th>
                <th>Status</th>
                <th>Timestamp</th>
                <th>Action</th>
            </tr>
            <?php while ($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['waste_id']) ?></td>
                    <td><?= htmlspecialchars($row['food_item']) ?></td>
                    <td><?= htmlspecialchars($row['quantity']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td><?= htmlspecialchars($row['timestamp']) ?></td>
                    <td>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="approve_id" value="<?= $row['waste_id'] ?>">
                            <button type="submit" class="btn">Approve</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <div class="msg">No unapproved waste records for your location.</div>
    <?php endif; ?>


    <p style="margin-top:32px;"><a href="manager_dashboard.php">Back to Manager Dashboard</a></p>
</body>
</html>