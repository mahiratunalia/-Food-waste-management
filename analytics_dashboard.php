<?php
// analytics_dashboard.php
session_start();
ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php'); exit();
}
$conn = new mysqli("localhost", "root", "", "foodwaste");
if ($conn->connect_error) die("Loading failed: " . $conn->connect_error);

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$location_id = $_GET['location_id'] ?? null;

$sql = "SELECT l.name AS location, f.name AS food_item, SUM(w.quantity) AS total_quantity
FROM wasterecord w
JOIN restaurants r ON w.restaurant_id = r.restaurant_id
JOIN locations l ON r.location_id = l.location_id
JOIN fooditems f ON w.item_id = f.item_id
WHERE MONTH(w.timestamp) = ? AND YEAR(w.timestamp) = ?";

$params = [$month, $year];
$paramTypes = "ii";

if ($location_id) {
    $sql .= " AND l.location_id = ?";
    $paramTypes .= "i";
    $params[] = $location_id;
}

$sql .= " GROUP BY l.location_id, f.item_id ORDER BY total_quantity DESC LIMIT 50";

$stmt = $conn->prepare($sql);
$stmt->bind_param($paramTypes, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$locations = [];
$q = $conn->query("SELECT location_id, name FROM locations");
while ($row = $q->fetch_assoc()) {
    $locations[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Waste Analytics Dashboard</title>
<style>
body {background:#212121; color:#eee; font-family:Nunito,sans-serif;}
.filter {margin:20px auto; text-align:center;}
table {margin:auto; width:80%; border-collapse:collapse; background:#232323;}
th,td {border:1px solid #444; padding:9px;}
th {background:#333;}
</style>
</head>
<body>
<h2 style="text-align:center;">Analytics Dashboard</h2>
<div class="filter">
    <form method="get" action="">
        <label>Month: <input type="number" name="month" min="1" max="12" value="<?= htmlspecialchars($month) ?>"></label>
        <label>Year: <input type="number" name="year" min="2020" value="<?= htmlspecialchars($year) ?>"></label>
        <label>Location:
            <select name="location_id">
                <option value="">All Locations</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['location_id'] ?>" <?= ($location_id == $loc['location_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($loc['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Show</button>
    </form>
</div>
<table>
<tr><th>Location</th><th>Food Item</th><th>Total Quantity</th></tr>
<?php while ($row = $res->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['location']) ?></td>
    <td><?= htmlspecialchars($row['food_item']) ?></td>
    <td><?= htmlspecialchars($row['total_quantity']) ?></td>
</tr>
<?php endwhile; ?>
</table>
</body>
</html>
