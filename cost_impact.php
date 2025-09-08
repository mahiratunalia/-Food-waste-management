<?php
include('db.php');

$sql = "
SELECT f.Name, 
       SUM(w.Quantity) AS TotalQuantity,
       f.CostPerUnit,
       SUM(w.Quantity * f.CostPerUnit) AS TotalCostLost
FROM wasterecord w
JOIN fooditem f ON w.ItemID = f.ItemID
GROUP BY f.ItemID
ORDER BY TotalCostLost DESC;
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Waste Cost & Impact Report</title>
</head>
<body>
<h2>Waste Cost & Impact Estimation by Food Item</h2>
<table border="1" cellpadding="8" cellspacing="0">
    <thead>
        <tr>
            <th>Food Item</th>
            <th>Total Quantity Wasted</th>
            <th>Cost per Unit</th>
            <th>Total Cost Lost</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?php echo htmlspecialchars($row['Name']); ?></td>
            <td><?php echo htmlspecialchars($row['TotalQuantity']); ?></td>
            <td><?php echo number_format($row['CostPerUnit'], 2); ?></td>
            <td><?php echo number_format($row['TotalCostLost'], 2); ?></td>
        </tr>
    <?php } ?>
    </tbody>
</table>
</body>
</html>
