<?php
session_start();
require 'db.php';
// Ensure only managers can access the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}
// Fetch pending waste records including kitchen staff reason if exists
$sql = "SELECT wr.*, wr.reason AS staff_reason, u.name AS staff_name 
        FROM wasterecord wr 
        LEFT JOIN users u ON wr.user_id = u.user_id 
        WHERE wr.status = 'Available'";
$result = $conn->query($sql);

// Handle waste approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $waste_id = $_POST['waste_id'];
    $status = ($action === 'approve') ? 'UpForGrabs' : 'Rejected';
    $sql = "UPDATE wasterecord SET status = ? WHERE waste_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $status, $waste_id);
    if ($stmt->execute()) {
        $success_message = "Waste record has been $status successfully.";
    } else {
        $error_message = "Error: " . $stmt->error;
    }
}

// Fetch recipient applications for approved donations
$sql_requests = "SELECT rr.request_id, rr.recipient_id, rr.waste_id, rr.reason, rr.approval_status, wr.food_item, wr.quantity 
                 FROM recipient_requests rr
                 JOIN wasterecord wr ON rr.waste_id = wr.waste_id 
                 WHERE rr.approval_status = 'Pending' AND wr.status = 'UpForGrabs'";
$request_result = $conn->query($sql_requests);

// Handle recipient application approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_request'])) {
    $action_request = $_POST['action_request'];
    $request_id = $_POST['request_id'];
    $status_request = ($action_request === 'approve') ? 'Approved' : 'Rejected';
    $sql_request = "UPDATE recipient_requests SET approval_status = ? WHERE request_id = ?";
    $stmt_request = $conn->prepare($sql_request);
    $stmt_request->bind_param('si', $status_request, $request_id);
    if ($stmt_request->execute()) {
        $success_message = "Application has been $status_request successfully.";
    } else {
        $error_message = "Error: " . $stmt_request->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="css/styles.css" />
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: #f5f6fa;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 50px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #3c4b5c;
            margin-bottom: 30px;
        }
        .table-container {
            margin-top: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
        }
        th {
            background-color: #2d3436;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f1f2f6;
        }
        tr:hover {
            background-color: #e1e2e6;
        }
        .btn {
            padding: 10px 15px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-approve {
            background-color: #27ae60;
            color: white;
        }
        .btn-reject {
            background-color: #e74c3c;
            color: white;
        }
        .btn:hover {
            opacity: 0.8;
        }
        .card {
            background-color: #fff;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .card h3 {
            color: #2d3436;
            margin-bottom: 15px;
        }
        .success, .error {
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .success {
            background-color: #2ecc71;
            color: white;
        }
        .error {
            background-color: #e74c3c;
            color: white;
        }
        @media (max-width: 768px) {
            .container {
                width: 100%;
                padding: 15px;
            }
            table, th, td {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Manager Dashboard</h2>
    <!-- Success/Error messages -->
    <?php if (!empty($success_message)): ?>
        <div class="success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    <!-- All Waste Records Section -->
    <div class="card">
        <h3>Pending Waste Records</h3>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>Food Item</th>
                    <th>Quantity</th>
                    <th>Location</th>
                    <th>Timestamp</th>
                    <th>Reason</th>
                    <th>Reported By</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_item']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['location_id']) ?></td>
                        <td><?= htmlspecialchars($row['timestamp']) ?></td>
                        <td><?= htmlspecialchars($row['staff_reason']) ?></td>
                        <td><?= htmlspecialchars($row['staff_name']) ?></td>
                        <td>
                            <form method="POST" style="display: inline-block;">
                                <input type="hidden" name="waste_id" value="<?= (int)$row['waste_id'] ?>">
                                <button type="submit" name="action" value="approve" class="btn btn-approve">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn btn-reject">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Pending Recipient Applications Section -->
    <div class="card">
        <h3>Pending Recipient Applications</h3>
        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>Recipient</th>
                    <th>Food Item</th>
                    <th>Requested Quantity</th>
                    <th>Reason</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($request_row = $request_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($request_row['recipient_id']) ?></td>
                        <td><?= htmlspecialchars($request_row['food_item']) ?></td>
                        <td><?= htmlspecialchars($request_row['quantity']) ?></td>
                        <td><?= htmlspecialchars($request_row['reason']) ?></td>
                        <td>
                            <form method="POST" style="display: inline-block;">
                                <input type="hidden" name="request_id" value="<?= (int)$request_row['request_id'] ?>">
                                <button type="submit" name="action_request" value="approve" class="btn btn-approve">Approve</button>
                                <button type="submit" name="action_request" value="reject" class="btn btn-reject">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
<a href="request_food.php">Request Food</a> | 
<a href="manager_approve.php">Manage Requests</a> | 
<a href="event_dashboard.php">Event Dashboard</a>
