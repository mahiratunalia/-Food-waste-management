<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['manager', 'event_manager'])) {
    header("Location: login.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT ea.allocation_id, d.food_item, ea.quantity_allocated, ea.allocated_at 
    FROM event_allocations ea
    JOIN donations d ON ea.donation_id = d.donation_id
    WHERE ea.event_id = 1
");
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Mega Donation Event Expo Allocations</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f4f7fa;
        margin: 0;
        padding: 20px;
    }
    .container {
        max-width: 1000px;
        margin: auto;
        background: #fff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    h2 {
        text-align: center;
        color: #1976d2;
        margin-bottom: 30px;
        font-size: 2rem;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 12px;
        text-align: center;
    }
    th {
        background-color: #1976d2;
        color: white;
    }
    tr:nth-child(even) {
        background-color: #f1f1f1;
    }
    .btn-back {
        display: block;
        width: 100%;
        padding: 10px 20px;
        margin-top: 20px;
        text-align: center;
        background-color: #1976d2;
        color: white;
        border: none;
        border-radius: 5px;
        font-size: 1.1rem;
    }
    .btn-back:hover {
        background-color: #1565c0;
        text-decoration: none;
    }
</style>
</head>
<body>

<div class="container">
    <h2>Mega Donation Event Expo Allocations</h2>

    <?php if ($result->num_rows === 0): ?>
        <p class="alert alert-warning text-center">No allocations found for the event.</p>
    <?php else: ?>
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>Allocation ID</th>
                    <th>Food Item</th>
                    <th>Quantity Allocated</th>
                    <th>Allocated At</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['allocation_id']) ?></td>
                    <td><?= htmlspecialchars($row['food_item']) ?></td>
                    <td><?= htmlspecialchars(number_format($row['quantity_allocated'], 2)) ?></td>
                    <td><?= htmlspecialchars($row['allocated_at']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="dashboard.php" class="btn-back">Back to Dashboard</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>