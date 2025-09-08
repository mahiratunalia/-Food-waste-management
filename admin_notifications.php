<?php
session_start();
require 'db.php';


if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}


// Mark notification read
if (isset($_GET['mark_read'])) {
    $notif_id = intval($_GET['mark_read']);
    $stmt = $conn->prepare("UPDATE admin_notifications SET status = 'Read' WHERE id = ?");
    $stmt->bind_param("i", $notif_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_notifications.php");
    exit();
}


// Fetch notifications
$res = $conn->query("SELECT id, message, status, created_at FROM admin_notifications ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head><title>Admin Notifications</title></head>
<body>
<h2>Admin Notifications</h2>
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
<p><a href="admin_dashboard.php">Back to Dashboard</a></p>
</body>
</html>