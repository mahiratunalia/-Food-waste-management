
<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if the user is logged in and if the role is 'recipient'
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'recipient') {
    header("Location: recipient_login.php");
    exit();
}

require 'db.php';

$user_id = intval($_SESSION['user_id']);
$message = '';
$errors = [];

// Set a default manager id for recipient requests, can be dynamically set from session or default to 1
$default_manager_id = 1;

// Handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waste_id'], $_POST['reason'], $_POST['requested_quantity'])) {
    $waste_id = intval($_POST['waste_id']);
    $requested_quantity = intval($_POST['requested_quantity']);
    $reason = trim($_POST['reason']);
    $manager_id = $default_manager_id;

    // Fetch location_id from the selected waste record
    $location_id = NULL;
    $loc_stmt = $conn->prepare("SELECT location_id FROM wasterecord WHERE waste_id = ?");
    $loc_stmt->bind_param("i", $waste_id);
    $loc_stmt->execute();
    $loc_stmt->bind_result($location_id_val);
    if ($loc_stmt->fetch()) {
        $location_id = $location_id_val;
    }
    $loc_stmt->close();

    // Check if the recipient_id exists in the recipients table
    $check_recipient_stmt = $conn->prepare("SELECT COUNT(*) FROM recipients WHERE recipient_id = ?");
    $check_recipient_stmt->bind_param("i", $user_id);  // Assuming $user_id is the recipient_id stored in session
    $check_recipient_stmt->execute();
    $check_recipient_stmt->bind_result($count);
    $check_recipient_stmt->fetch();
    $check_recipient_stmt->close();

    if ($count == 0) {
        // recipient_id does not exist
        $errors[] = "Invalid recipient ID. Please try again or contact the administrator.";
    } elseif ($reason === '') {
        $errors[] = "Please provide a reason for your donation request.";
    } elseif ($requested_quantity <= 0) {
        $errors[] = "Please provide a valid requested quantity.";
    } elseif ($location_id === NULL) {
        $errors[] = "Could not find location for the chosen donation.";
    } else {
        // Insert donation request into recipient_requests table
        $stmt = $conn->prepare(
            "INSERT INTO recipient_requests 
            (recipient_id, waste_id, requested_quantity, reason, approval_status, timestamp, manager_id, location_id)
            VALUES (?, ?, ?, ?, 'Pending', NOW(), ?, ?)"
        );
        $stmt->bind_param('iiisii', $user_id, $waste_id, $requested_quantity, $reason, $manager_id, $location_id);
        if ($stmt->execute()) {
            $message = "Donation application submitted successfully and is pending approval.";
        } else {
            $errors[] = "Error submitting application: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch 'UpForGrabs' donations
$sql = "SELECT waste_id, food_item, quantity, timestamp 
        FROM wasterecord 
        WHERE status='UpForGrabs' 
        ORDER BY timestamp DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head> 
    <title>Recipient Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 80%;
            max-width: 900px;
            margin: 40px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #2d3436;
            text-align: center;
            font-size: 28px;
            margin-bottom: 20px;
        }
        .message {
            color: #1e7e34;
            background: #d4edda;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
        }
        .errors {
            color: #721c24;
            background: #f8d7da;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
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
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #3498db;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f1f2f6;
        }
        tr:hover {
            background-color: #e1e2e6;
        }
        textarea, input[type="number"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        button {
            padding: 12px 20px;
            background-color: #2ecc71;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }
        button:hover {
            background-color: #27ae60;
        }
        .form-container {
            background-color: #f7f7f7;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .form-container h3 {
            margin-bottom: 20px;
            font-size: 24px;
            color: #2d3436;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Recipient Dashboard</h1>
    <p>Welcome, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Recipient') ?></p>
    <p><a href="recipient_logout.php">Logout</a></p>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <h2>Available Donations</h2>
    
    <?php if ($result && $result->num_rows > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr><th>Food Item</th><th>Quantity</th><th>Date</th><th>Apply</th></tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_item']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['timestamp']) ?></td>
                        <td>
                            <form method="post" class="form-container">
                                <input type="hidden" name="waste_id" value="<?= htmlspecialchars($row['waste_id']) ?>">
                                <input type="number" name="requested_quantity" min="1" max="<?= htmlspecialchars($row['quantity']) ?>" placeholder="Quantity" required><br/>
                                <textarea name="reason" placeholder="Reason for application" required></textarea><br/>
                                <button type="submit">Apply</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p>No donations are currently available.</p>
    <?php endif; ?>
</div>

</body>
</html>
