<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$conn = new mysqli("localhost", "root", "", "foodwaste");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kitchenstaff') {
    header('Location: kitchenstaff_login.php');
    exit();
}

$locations = [];
$q = $conn->query("SELECT location_id, name FROM locations");
while($row=$q->fetch_assoc()) $locations[] = $row;

$selected_location = isset($_GET['location_id']) ? intval($_GET['location_id']) : null;

$sql = "SELECT w.waste_id, w.quantity, w.reason, w.timestamp, u.name AS kitchenstaff, l.name AS location, r.name AS restaurant
FROM wasterecord w
JOIN users u ON w.user_id = u.user_id
JOIN restaurants r ON w.restaurant_id = r.restaurant_id
JOIN locations l ON r.location_id = l.location_id";
if ($selected_location) {
    $sql .= " WHERE l.location_id = $selected_location";
}
$sql .= " ORDER BY w.timestamp DESC LIMIT 100";
$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Waste Records Search</title>
    <style>
        body {background:#212121;color:#eee;font-family:sans-serif;}
        .filter{margin:18px auto;text-align:center;}
        table{margin:auto;width:92%;border-collapse:collapse;background:#232323;}
        th,td{border:1px solid #444;padding:7px;}
        th{background:#313131;}
        tr:nth-child(even){background:#222;}
    </style>
</head>
<body>
<h2 style="text-align:center;">Search Waste Records</h2>
<div class="filter">
    <form method="get" action="">
        <label for="location_id">Filter by Location:</label>
        <select name="location_id" id="location_id">
            <option value="">All Locations</option>
            <?php foreach($locations as $loc): ?>
                <option value="<?= $loc['location_id'] ?>" <?= $selected_location == $loc['location_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($loc['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search</button>
    </form>
</div>
<table>
    <tr>
        <th>ID</th>
        <th>Restaurant</th>
        <th>Location</th>
        <th>Quantity</th>
        <th>Reason</th>
        <th>Kitchen Staff</th>
        <th>Date/Time</th>
    </tr>
    <?php while($row = $res->fetch_assoc()): ?>
        <tr>
            <td><?= $row['waste_id'] ?></td>
            <td><?= htmlspecialchars($row['restaurant']) ?></td>
            <td><?= htmlspecialchars($row['location']) ?></td>
            <td><?= htmlspecialchars($row['quantity']) ?></td>
            <td><?= htmlspecialchars($row['reason']) ?></td>
            <td><?= htmlspecialchars($row['kitchenstaff']) ?></td>
            <td><?= htmlspecialchars($row['timestamp']) ?></td>
        </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
