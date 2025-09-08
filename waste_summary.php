<?php
include('db.php');
// Fetch daily summary grouped by Food Item name
$query = "
SELECT f.Name AS ItemName, SUM(w.Quantity) AS TotalQuantity
FROM wasterecord w
JOIN fooditem f ON w.ItemID = f.ItemID
WHERE DATE(w.Timestamp) = CURDATE()
GROUP BY w.ItemID
";
$result = $conn->query($query);

$items = [];
$quantities = [];

while($row = $result->fetch_assoc()) {
    $items[] = $row['ItemName'];
    $quantities[] = $row['TotalQuantity'];
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Daily Waste Summary</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<h2>Today's Waste Summary by Food Item</h2>
<canvas id="wasteChart" width="400" height="400"></canvas>

<script>
const ctx = document.getElementById('wasteChart').getContext('2d');
const wasteChart = new Chart(ctx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($items); ?>,
        datasets: [{
            label: 'Waste Quantity',
            data: <?php echo json_encode($quantities); ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.6)',
                'rgba(54, 162, 235, 0.6)',
                'rgba(255, 206, 86, 0.6)',
                'rgba(75, 192, 192, 0.6)',
                'rgba(153, 102, 255, 0.6)',
                'rgba(255, 159, 64, 0.6)'
            ],
            borderWidth: 1
        }]
    }
});
</script>
</body>
</html>
