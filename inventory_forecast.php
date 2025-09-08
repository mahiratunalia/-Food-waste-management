<?php
// inventory_forecast.php
session_start();
ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: manager_login.php');
    exit();
}

$conn = new mysqli("localhost", "root", "", "foodwaste");
if ($conn->connect_error) die("Error loading: " . $conn->connect_error);

// Get locations
$locations = [];
$resLoc = $conn->query("SELECT location_id, name FROM locations ORDER BY name");
while ($r = $resLoc->fetch_assoc()) $locations[] = $r;

// Filters with defaults
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$location_id = isset($_GET['location_id']) ? (int)$_GET['location_id'] : 0;

// Build SQL query
$sql = "SELECT f.name AS food_item, l.name AS location, 
        SUM(w.quantity) AS total_waste, 
        ROUND(AVG(w.quantity), 2) AS avg_daily_waste 
    FROM wasterecord w 
    JOIN fooditems f ON w.item_id = f.item_id 
    JOIN restaurants r ON w.restaurant_id = r.restaurant_id 
    JOIN locations l ON r.location_id = l.location_id 
    WHERE MONTH(w.timestamp) = ? AND YEAR(w.timestamp) = ?";

$params = [$month, $year];
$types = "ii";

if ($location_id > 0) {
    $sql .= " AND l.location_id = ?";
    $params[] = $location_id;
    $types .= "i";
}

$sql .= " GROUP BY l.location_id, f.item_id ORDER BY avg_daily_waste DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Inventory Forecast</title>
    <style>
        body {
            background: #212121;
            color: #eee;
            font-family: "Nunito", sans-serif;
            margin: 0;
            padding: 2rem;
        }
        h2 {
            text-align: center;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        form {
            text-align: center;
            margin-bottom: 2rem;
        }
        label {
            margin: 0 0.5rem;
            font-weight: 600;
        }
        select, input[type=number] {
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            border: none;
            font-size: 1rem;
            margin-left: 0.3rem;
            background: #444;
            color: #eee;
            outline: none;
            min-width: 120px;
        }
        button {
            background: #5cb85c;
            border: none;
            border-radius: 14px;
            padding: 0.6rem 1.2rem;
            cursor: pointer;
            margin-left: 1rem;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            transition: background 0.3s;
        }
        button:hover {
            background: #4aa64a;
        }
        table {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            border-collapse: collapse;
            background: #282828;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 0 12px rgba(0,0,0,0.8);
        }
        th, td {
            padding: 12px 18px;
            border-bottom: 1px solid #444;
            text-align: left;
            font-size: 1rem;
        }
        th {
            background: #323232;
            cursor: pointer;
            user-select: none;
        }
        tr:nth-child(even) {
            background: #212121;
        }
        tr:hover {
            background: #3a3a3a;
        }
        caption {
            caption-side: bottom;
            padding: 10px 0;
            font-style: italic;
            color: #aaa;
            font-size: 0.9rem;
        }
        @media (max-width: 600px) {
            table, thead, tbody, th, td, tr { display: block; }
            tr { margin-bottom: 24px; }
            th, td {
                padding: 12px 24px;
                text-align: right !important;
            }
            th::before, td::before {
                float: left;
                font-weight: 700;
                content: attr(data-label);
                text-transform: capitalize;
            }
            th {
                background: transparent;
                border-bottom: 1px solid #444;
            }
        }
        .tooltip {
            border-bottom: 1px dotted #aaa;
            cursor: help;
        }
    </style>
    <script>
        // Simple sort function for table (client side)
        document.addEventListener("DOMContentLoaded",() => {
          const table = document.getElementById('forecastTable');
          if (!table) return;
          const headers = table.querySelectorAll('th');
          headers.forEach((th, idx) => {
            th.addEventListener('click', ()=> {
              const tbody = table.querySelector('tbody');
              let rows = Array.from(tbody.querySelectorAll('tr'));
              const asc = !th.classList.contains('asc');
              rows.sort((a,b) => {
                let aVal = a.cells[idx].innerText.trim();
                let bVal = b.cells[idx].innerText.trim();
                if(!isNaN(parseFloat(aVal)) && !isNaN(parseFloat(bVal))){
                  return asc ? parseFloat(aVal) - parseFloat(bVal) : parseFloat(bVal) - parseFloat(aVal);
                }
                return asc ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
              });
              rows.forEach(r => tbody.appendChild(r));
              headers.forEach(h => h.classList.remove('asc','desc'));
              th.classList.toggle('asc', asc);
              th.classList.toggle('desc', !asc);
            });
          });
        });
    </script>
</head>
<body>
    <h2>Inventory Forecast Based on Waste (Monthly View)</h2>

    <form method="get" action="">
        <label for="month">Month:
            <input type="number" id="month" name="month" min="1" max="12" value="<?= htmlspecialchars($month) ?>" required />
        </label>
        <label for="year">Year:
            <input type="number" id="year" name="year" min="2020" max="<?= date('Y') ?>" value="<?= htmlspecialchars($year) ?>" required />
        </label>
        <label for="location_id">Location:
            <select id="location_id" name="location_id">
                <option value="0" <?= $location_id === 0 ? 'selected' : '' ?> >All Locations</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['location_id'] ?>" <?= ($location_id == $loc['location_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($loc['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Filter</button>
    </form>

    <table id="forecastTable" role="table" aria-label="Inventory forecast table">
        <thead>
            <tr>
                <th scope="col" tabindex="0" aria-sort="none">Food Item &#x25B2;&#x25BC;</th>
                <th scope="col" tabindex="0" aria-sort="none">Location &#x25B2;&#x25BC;</th>
                <th scope="col" tabindex="0" aria-sort="none">Total Waste (last 30 days)</th>
                <th scope="col" tabindex="0" aria-sort="none">Average Daily Waste</th>
                <th scope="col" tabindex="0" aria-sort="none" title="Suggested daily inventory = 80% of average daily waste to reduce overstock and waste" class="tooltip">Suggested Daily Inventory</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $res->fetch_assoc()): ?>
            <tr>
                <td data-label="Food Item"><?= htmlspecialchars($row['food_item']) ?></td>
                <td data-label="Location"><?= htmlspecialchars($row['location']) ?></td>
                <td data-label="Total Waste"><?= htmlspecialchars($row['total_waste']) ?></td>
                <td data-label="Average Daily Waste"><?= number_format($row['avg_daily_waste'], 2) ?></td>
                <td data-label="Suggested Inventory"><?= max(0, round($row['avg_daily_waste'] * 0.8)) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <p style="text-align:center; color:#aaa; font-size:0.9rem; margin-top:1rem;">
        * Suggested daily inventory is 80% of average daily waste to help reduce food waste by adjusting orders.
    </p>
</body>
</html>
