<?php
// view_reports.php - Complete fixed manager review page with approve/deny and error handling
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php');
    exit();
}

require 'db.php'; // Make sure $conn is defined here

// Process POST action approve or deny
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waste_id'], $_POST['action'])) {
    $waste_id = intval($_POST['waste_id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        $status = 'Donated';
    } elseif ($action === 'deny') {
        $status = 'Denied';
    } else {
        http_response_code(400);
        exit("Invalid action");
    }

    $stmt = $conn->prepare("UPDATE wasterecord SET status = ? WHERE waste_id = ?");
    $stmt->bind_param("si", $status, $waste_id);
    if (!$stmt->execute()) {
        die("Error updating status: " . $stmt->error);
    }
    $stmt->close();

    // Optional: Notify kitchen staff about update here (notification code skipped for brevity)

    header("Location: view_reports.php");
    exit();
}

// Fetch pending waste records to review
$sql = "SELECT 
            w.waste_id, f.name AS food_item, w.quantity, r.name AS restaurant, l.name AS location,
            w.reason, u.name AS kitchenstaff, w.timestamp
        FROM wasterecord w
        JOIN fooditems f ON w.item_id = f.item_id
        JOIN restaurants r ON w.restaurant_id = r.restaurant_id
        JOIN locations l ON r.location_id = l.location_id
        JOIN users u ON w.user_id = u.user_id
        WHERE w.status = 'Pending'
        ORDER BY w.timestamp DESC";

$res = $conn->query($sql);
if (!$res) {
    die("Query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Manager - Review Waste Records</title>
    <style>
        body {
            background: #121212;
            color: #eee;
            font-family: 'Nunito', sans-serif;
            margin: 0; padding: 2rem;
        }
        h2 {
            text-align: center;
            margin-bottom: 2rem;
            font-weight: 700;
        }
        table {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto 40px auto;
            border-collapse: collapse;
            background: #1f1f1f;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 0 14px rgba(0,0,0,0.8);
        }
        th, td {
            padding: 12px 18px;
            border-bottom: 1px solid #393939;
            text-align: left;
            font-size: 0.95rem;
        }
        th {
            background-color: #272727;
            font-weight: 700;
        }
        tr:hover {
            background-color: #333333;
        }
        button {
            padding: 8px 16px;
            margin-right: 8px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.9rem;
            border: none;
            color: white;
        }
        button.approve {
            background-color: #4CAF50;
        }
        button.deny {
            background-color: #e74c3c;
        }
        form {
            display: inline;
        }
        @media (max-width: 700px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            tr {
                margin-bottom: 1rem;
                border-radius: 12px;
                background: #222;
                box-shadow: 0 2px 10px rgba(0,0,0,0.6);
            }
            th {
                display: none;
            }
            td {
                padding-left: 50%;
                position: relative;
            }
            td::before {
                position: absolute;
                left: 15px;
                width: 45%;
                white-space: nowrap;
                font-weight: 700;
                content: attr(data-label);
                color: #999;
            }
            button {
                margin: 10px 0 10px 0;
                width: 48%;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
<h2>Review Pending Waste Records</h2>
<table>
    <thead>
        <tr>
            <th>Food Item</th>
            <th>Qty</th>
            <th>Restaurant</th>
            <th>Location</th>
            <th>Reason</th>
            <th>Kitchen Staff</th>
            <th>Timestamp</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php if($res->num_rows === 0): ?>
        <tr><td colspan="8" style="text-align:center; padding:20px;">No pending waste records.</td></tr>
    <?php else: ?>
        <?php while ($row = $res->fetch_assoc()): ?>
            <tr>
                <td data-label="Food Item"><?= htmlspecialchars($row['food_item']) ?></td>
                <td data-label="Qty"><?= htmlspecialchars($row['quantity']) ?></td>
                <td data-label="Restaurant"><?= htmlspecialchars($row['restaurant']) ?></td>
                <td data-label="Location"><?= htmlspecialchars($row['location']) ?></td>
                <td data-label="Reason"><?= htmlspecialchars($row['reason']) ?></td>
                <td data-label="Kitchen Staff"><?= htmlspecialchars($row['kitchenstaff']) ?></td>
                <td data-label="Timestamp"><?= htmlspecialchars($row['timestamp']) ?></td>
                <td data-label="Action">
                    <form method="post" onsubmit="return confirm('Approve this waste record for donation?');">
                        <input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>">
                        <button type="submit" name="action" value="approve" class="approve" aria-label="Approve waste record">Approve</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Deny donation for this waste record?');">
                        <input type="hidden" name="waste_id" value="<?= $row['waste_id'] ?>">
                        <button type="submit" name="action" value="deny" class="deny" aria-label="Deny waste record">Deny</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php endif; ?>
    </tbody>
</table>
</body>
</html>
