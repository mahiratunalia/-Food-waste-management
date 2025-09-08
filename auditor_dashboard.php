<?php
session_start();
require 'db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure only auditors can access the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'auditor') {
    header("Location: login.php");
    exit();
}

// Get auditor's location_id from session or database (assuming stored in session)
$auditor_location_id = $_SESSION['location_id'] ?? null;

// Fetch donation transactions for auditor (donation data with waste data and location)
$sql_transactions = "
    SELECT
        d.donation_id,
        d.food_item AS donated_food_item,
        d.amount AS donated_quantity,
        IFNULL(wr.quantity, 0) AS waste_quantity,
        IFNULL(wr.remaining_quantity, d.remaining_quantity) AS remaining_quantity,
        l.name AS location_name,
        r.name AS restaurant_name,
        d.status AS donation_status,
        d.recipient_name,
        d.created_at AS purchase_date
    FROM donations d
    LEFT JOIN wasterecord wr ON d.food_item = wr.food_item
    LEFT JOIN locations l ON l.location_id = d.location_id
    LEFT JOIN restaurants r ON wr.restaurant_id = r.restaurant_id
    WHERE d.manager_id = ?
    ORDER BY d.created_at DESC, d.donation_id DESC
";

$stmt_transactions = $conn->prepare($sql_transactions);
$stmt_transactions->bind_param('i', $auditor_location_id); // Ensure location ID is correct
$stmt_transactions->execute();
$result_transactions = $stmt_transactions->get_result();

if (!$result_transactions) {
    die("Donation Transactions Query failed: " . $conn->error);
}

// Waste analytics query
$time_filter = $_GET['time_filter'] ?? 'monthly';

switch ($time_filter) {
    case 'weekly':
        $date_condition = "wr.timestamp >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'yearly':
        $date_condition = "wr.timestamp >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
        break;
    case 'monthly':
    default:
        $date_condition = "wr.timestamp >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
        break;
}

$sql_analytics = "
    SELECT
        wr.food_item,
        COUNT(wr.food_item) AS waste_count,
        SUM(wr.quantity) AS total_wasted,
        SUM(wr.remaining_quantity) AS total_remaining,
        wr.location_id,
        l.name AS location_name
    FROM wasterecord wr
    JOIN locations l ON wr.location_id = l.location_id
    WHERE wr.location_id = ? AND $date_condition
    GROUP BY wr.food_item, wr.location_id
    ORDER BY total_wasted DESC
";

$stmt_analytics = $conn->prepare($sql_analytics);
$stmt_analytics->bind_param('i', $auditor_location_id);
$stmt_analytics->execute();
$result_analytics = $stmt_analytics->get_result();

if (!$result_analytics) {
    die("Analytics Query failed: " . $conn->error);
}

// Fetch manager-approved recipient applications only
$sql_requests = "
    SELECT rr.request_id, rr.recipient_id, rr.waste_id, rr.reason, rr.approval_status, wr.food_item, wr.quantity 
    FROM recipient_requests rr
    JOIN wasterecord wr ON rr.waste_id = wr.waste_id
    WHERE rr.approval_status = 'Approved'
";
$request_result = $conn->query($sql_requests);
if (!$request_result) {
    die("Recipient Requests Query failed: " . $conn->error);
}

// Suggestion function
function generate_suggestion($food_item, $total_wasted, $total_remaining) {
    $suggestions = [];
    if ($total_wasted > 50) {
        $suggestions[] = "Consider monitoring portion sizes or adjusting inventory for $food_item.";
    }
    if ($total_remaining > 20) {
        $suggestions[] = "Suggest better storage methods or freezing leftovers for $food_item.";
    }
    if (empty($suggestions)) {
        $suggestions[] = "Continue current process for $food_item.";
    }
    return implode(' ', $suggestions);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Auditor Dashboard</title>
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
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: rgba(0,0,0,0.1) 0 6px 18px;
        }
        h2, h3 {
            text-align: center;
            color: #3c4b5c;
            margin-bottom: 30px;
        }
        .table-container {
            margin-top: 30px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        th, td {
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
            word-wrap: break-word;
        }
        th {
            background: #2d3436;
            color: #fff;
        }
        tr:nth-child(even) {
            background: #f1f2f6;
        }
        tr:hover {
            background: #e1e2e6;
        }
        .card {
            background: #fff;
            padding: 20px;
            margin-bottom: 40px;
            border-radius: 8px;
            box-shadow: rgba(0,0,0,0.1) 0 4px 10px;
        }
        .filter-form {
            text-align: center;
            margin-bottom: 15px;
        }
        select, button {
            padding: 8px 15px;
            margin-left: 10px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Auditor Dashboard</h2>

    <div class="card">
        <h3>Overall Donation Transactions (Location-wise)</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Donation ID</th>
                        <th>Food Item</th>
                        <th>Donated Quantity</th>
                        <th>Waste Quantity</th>
                        <th>Remaining Quantity</th>
                        <th>Location</th>
                        <th>Restaurant</th>
                        <th>Donation Status</th>
                        <th>Recipient Name</th>
                        <th>Purchase Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result_transactions->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['donation_id'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['donated_food_item'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['donated_quantity'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['waste_quantity'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['remaining_quantity'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['location_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['restaurant_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['donation_status'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['recipient_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['purchase_date'] ?? 'N/A') ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>Overall Analytical Report</h3>
        <form class="filter-form" method="GET">
            <label for="time_filter">Select Time Frame:</label>
            <select name="time_filter" id="time_filter" onchange="this.form.submit()">
                <option value="weekly" <?= ($time_filter == 'weekly' ? 'selected' : '') ?>>Weekly</option>
                <option value="monthly" <?= ($time_filter == 'monthly' ? 'selected' : '') ?>>Monthly</option>
                <option value="yearly" <?= ($time_filter == 'yearly' ? 'selected' : '') ?>>Yearly</option>
            </select>
        </form>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Food Item</th>
                        <th>Times Wasted</th>
                        <th>Total Quantity Wasted</th>
                        <th>Total Remaining Quantity</th>
                        <th>Waste Reduction Suggestion</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result_analytics->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_item']) ?></td>
                        <td><?= htmlspecialchars($row['waste_count']) ?></td>
                        <td><?= htmlspecialchars($row['total_wasted']) ?></td>
                        <td><?= htmlspecialchars($row['total_remaining']) ?></td>
                        <td><?= htmlspecialchars(generate_suggestion($row['food_item'], $row['total_wasted'], $row['total_remaining'])) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>Manager Approved Recipient Applications</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Recipient</th>
                        <th>Food Item</th>
                        <th>Requested Quantity</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($request_row = $request_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($request_row['recipient_id']) ?></td>
                        <td><?= htmlspecialchars($request_row['food_item']) ?></td>
                        <td><?= htmlspecialchars($request_row['quantity']) ?></td>
                        <td><?= htmlspecialchars($request_row['reason']) ?></td>
                        <td><?= htmlspecialchars($request_row['approval_status']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
