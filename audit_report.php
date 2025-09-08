<?php
session_start();
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'auditor') {
  header('Location: auditor_login.php');
  exit();
}

$username = htmlspecialchars($_SESSION['username']);

// Database connection assumed: $conn
$sql = "SELECT d.DonationID, f.Name AS FoodItem, d.Recipient, d.AmountDonated, w.Timestamp
        FROM donationlog d
        JOIN wasterecord w ON d.WasteID = w.WasteID
        JOIN fooditem f ON w.ItemID = f.ItemID
        ORDER BY w.Timestamp DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Audit Report</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    :root {
      --primary-color: #5cb85c;
      --secondary-color: #f0ad4e;
      --background-color: #f9f9f9;
      --text-color: #333;
      --border-radius: 12px;
      --font-family: 'Nunito', sans-serif;
    }
    body {
      background-color: var(--background-color);
      color: var(--text-color);
      font-family: var(--font-family);
      margin: 0;
      padding: 20px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      animation: fadeIn 1s ease forwards;
    }
    th, td {
      border: 1px solid #ccc;
      padding: 8px;
      text-align: left;
    }
    th {
      background-color: var(--primary-color);
      color: white;
    }
    h1 {
      margin-top: 0;
    }
    .empty-state {
      text-align: center;
      color: var(--secondary-color);
      font-weight: 600;
      margin-top: 50px;
    }
    @keyframes fadeIn {
      to {
        opacity: 1;
      }
    }
    body.dark-theme {
      background-color: #222;
      color: #eee;
    }
    body.dark-theme table th {
      background-color: #444;
    }
    body.dark-theme table, body.dark-theme th, body.dark-theme td {
      border-color: #666;
    }
  </style>
</head>
<body>

<h1>Audit Report</h1>
<p>Welcome, Auditor <?php echo $username; ?>! Review donation logs below.</p>

<?php if ($result && $result->num_rows > 0): ?>
  <table aria-label="Donation Logs Table">
    <thead>
      <tr>
        <th>Donation ID</th>
        <th>Food Item</th>
        <th>Recipient</th>
        <th>Amount Donated</th>
        <th>Donation Date</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?php echo htmlspecialchars($row['DonationID']); ?></td>
          <td><?php echo htmlspecialchars($row['FoodItem']); ?></td>
          <td><?php echo htmlspecialchars($row['Recipient']); ?></td>
          <td><?php echo (int)$row['AmountDonated']; ?></td>
          <td><?php echo htmlspecialchars($row['Timestamp']); ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
<?php else: ?>
  <div class="empty-state">
    <p>No donation records found.</p>
  </div>
<?php endif; ?>

</body>
</html>
