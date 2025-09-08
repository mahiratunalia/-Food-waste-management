<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require 'db_connection.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php');
    exit();
}


$location_id = $_SESSION['location_id'] ?? 0;


$message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waste_id'])) {
    $waste_id = intval($_POST['waste_id']);
    $stmt = $conn->prepare("UPDATE wasterecord SET status = 'ApprovedByManager' WHERE waste_id = ?");
    $stmt->bind_param("i", $waste_id);
    if ($stmt->execute()) {
        $message = "Waste record #$waste_id approved for auditor.";
    } else {
        $message = "Failed to approve record: " . $stmt->error;
    }
    $stmt->close();
}


// Fetch waste records for location not yet approved
$sql = "SELECT w.waste_id, f.name AS food_item, w.quantity, w.status, w.timestamp
        FROM wasterecord w
        JOIN fooditems f ON w.item_id = f.item_id
        WHERE w.restaurant_id = ? AND w.status != 'ApprovedByManager'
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
    <title>Manager Approval Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px; }
        h1 { color: #004080; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #e0eaff; }
        .message { color: green; margin-bottom: 10px; }
        button { padding: 6px 12px; background-color: #0055cc; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #003d99; }
    </style>
</head>
<body>
    <h1>Manager Approval Dashboard</h1>


    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>


    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food Item</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Timestamp</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['waste_id']) ?></td>
                    <td><?= htmlspecialchars($row['food_item']) ?></td>
                    <td><?= htmlspecialchars($row['quantity']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td><?= htmlspecialchars($row['timestamp']) ?></td>
                    <td>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>">
                            <button type="submit">Approve</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No waste records need approval at this time.</p>
    <?php endif; ?>


    <p><a href="manager_dashboard.php">Back to Manager Dashboard</a></p>
</body>
</html>