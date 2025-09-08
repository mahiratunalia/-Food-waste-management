<?php
session_start();
require 'db.php';


if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'auditor') {
    header("Location: auditor_login.php");
    exit();
}


$location_id = $_SESSION['location_id'] ?? 0;


// Mark notification as read if requested
if (isset($_GET['mark_read'])) {
    $notif_id = intval($_GET['mark_read']);
    $stmt = $conn->prepare("UPDATE auditor_notifications SET status = 'Read' WHERE id = ? AND location_id = ?");
    $stmt->bind_param("ii", $notif_id, $location_id);
    $stmt->execute();
    $stmt->close();
    header("Location: auditor_notifications.php");
    exit();
}


// Fetch notifications
$stmt = $conn->prepare("SELECT id, message, status, created_at FROM auditor_notifications WHERE location_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $location_id);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head><title>Auditor Notifications</title></head>
<body>
<h2>Auditor Notifications</h2>
<table border="1" cellpadding="5" cellspacing="0">
    <tr><th>Message</th><th>Status</th><th>Time</th><th>Action</th></tr>
    <?php while ($row = $res->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['message']) ?></td>
        <td><?= $row['status'] ?></td>
        <td><?= $row['created_at'] ?></td>
        <td>
        <?php if ($row['status'] === 'Unread'): ?>
            <a href="?mark_read=<?= $row['id'] ?>">Mark as Read</a>
        <?php else: ?>
            -
        <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<p><a href="auditor_dashboard.php">Back to Dashboard</a></p>
</body>
</html>