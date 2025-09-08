<?php
session_start();
require 'db.php';

// Enable error reporting for development debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$message = '';

// Handle AJAX request for fetching restaurants by location
if (isset($_POST['fetch_restaurants'])) {
    $location_id = $_POST['locationid'] ?? 0;
    if ($location_id) {
        $restaurant_query = "SELECT restaurant_id, name FROM restaurants WHERE location_id = ?";
        $stmt = $conn->prepare($restaurant_query);
        $stmt->bind_param("i", $location_id);
        $stmt->execute();
        $restaurant_result = $stmt->get_result();
        while ($restaurant = $restaurant_result->fetch_assoc()) {
            echo "<option value='" . $restaurant['restaurant_id'] . "'>" . htmlspecialchars($restaurant['name']) . "</option>";
        }
        exit();
    }
}

// Process signup form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['fetch_restaurants'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $password_raw = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $location_id = $_POST['location_id'] ?? 0;
    $restaurant_id = !empty($_POST['restaurant_id']) ? intval($_POST['restaurant_id']) : null;

    // Validate inputs
    if (empty($name) || empty($role) || empty($password_raw)) {
        $message = "Please fill in all required fields.";
    } elseif ($password_raw !== $password_confirm) {
        $message = "Passwords do not match.";
    } elseif (
        ($role === 'kitchenstaff' && (!$location_id || !$restaurant_id)) ||
        ($role !== 'kitchenstaff' && $role !== 'recipient' && !$location_id)
    ) {
        $message = "Please select the required location and/or restaurant.";
    }

    // Check for duplicate email if email provided
    if (empty($message) && !empty($email)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $message = "This email is already registered. Please use a different email.";
        }
        $stmt->close();
    }

    // Insert user if no errors
    if (empty($message)) {
        $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
        $email_to_insert = !empty($email) ? $email : null;

        if ($role === 'recipient') {
            // Recipient insert without restaurant_id
            $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role, location_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $name, $email_to_insert, $password_hash, $role, $location_id);
        } else {
            // Other roles insert with restaurant_id
            $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role, location_id, restaurant_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssis", $name, $email_to_insert, $password_hash, $role, $location_id, $restaurant_id);
        }

        if ($stmt->execute()) {
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['username'] = $name;
            $_SESSION['role'] = $role;
            $_SESSION['location_id'] = $location_id;
            $_SESSION['restaurant_id'] = $restaurant_id;
            $stmt->close();

            switch ($role) {
                case 'manager':
                    header('Location: manager_dashboard.php');
                    break;
                case 'kitchenstaff':
                    header('Location: kitchenstaff_dashboard.php');
                    break;
                case 'auditor':
                    header('Location: auditor_dashboard.php');
                    break;
                case 'recipient':
                    header('Location: recipient_dashboard.php');
                    break;
                default:
                    header('Location: login.php');
                    break;
            }
            exit();
        } else {
            $message = "Error: " . $stmt->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Sign Up</title>
<style>
    body { font-family: Arial, sans-serif; background: #f0f0f0; }
    .signup-container { max-width: 500px; margin: 70px auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.12); }
    h2 { text-align: center; margin-bottom: 20px; }
    label, select, input { display: block; width: 100%; margin-bottom: 10px; }
    input, select { padding: 8px; border-radius: 4px; border: 1px solid #ccc; }
    button { width: 100%; padding: 10px; background: #27ae60; color: white; border: none; border-radius: 4px; font-size: 16px; margin-top: 10px; cursor: pointer; }
    button:hover { background: #219150; }
    .error, .success { text-align: center; margin-bottom: 15px; padding: 10px; border-radius: 5px; }
    .error { background: #e74c3c; color: white; }
    .success { background: #2ecc71; color: white; }
    .login-links {text-align:center; margin-top: 20px; font-size: 14px;}
    .login-links a {margin: 0 10px; color: #27ae60; text-decoration: none;}
    .login-links a:hover {text-decoration: underline;}
</style>
</head>
<body>
<div class="signup-container">
    <h2>Sign Up</h2>
    <?php if (!empty($message)) { echo "<div class='error'>" . htmlspecialchars($message) . "</div>"; } ?>
    <form method="POST" action="">
        <label for="name">Name</label>
        <input type="text" name="name" id="name" required />
        <label for="email">Email (optional)</label>
        <input type="email" name="email" id="email" />
        <label for="role">Role</label>
        <select name="role" id="role" required>
            <option value="">Select a role</option>
            <option value="manager">Manager</option>
            <option value="kitchenstaff">Kitchen Staff</option>
            <option value="auditor">Auditor</option>
            <option value="recipient">Recipient</option>
        </select>
        <label for="location_id">Location</label>
        <select name="location_id" id="location_id" required>
            <?php
            $locations_result = $conn->query("SELECT location_id, name FROM locations");
            while ($loc = $locations_result->fetch_assoc()) {
                echo "<option value='{$loc['location_id']}'>" . htmlspecialchars($loc['name']) . "</option>";
            }
            ?>
        </select>
        <label for="restaurant_id">Restaurant <em>(required for kitchen staff)</em></label>
        <select name="restaurant_id" id="restaurant_id" style="display: none;">
            <option value="">Select a restaurant</option>
            <?php
            $restaurants_result = $conn->query("SELECT restaurant_id, name FROM restaurants");
            while ($rest = $restaurants_result->fetch_assoc()) {
                echo "<option value='{$rest['restaurant_id']}'>" . htmlspecialchars($rest['name']) . "</option>";
            }
            ?>
        </select>
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required />
        <label for="password_confirm">Confirm Password</label>
        <input type="password" name="password_confirm" id="password_confirm" required />
        <button type="submit">Sign Up</button>
    </form>
    <div class="login-links">
        <p>Already have an account? Login as:</p>
        <a href="manager_login.php">Manager</a> |
        <a href="auditor_login.php">Auditor</a> |
        <a href="kitchenstaff_login.php">Kitchen Staff</a> |
        <a href="recipient_login.php">Recipient</a>
    </div>
</div>
<script>
    document.getElementById('role').addEventListener('change', function () {
        var role = this.value;
        if (role === 'kitchenstaff') {
            document.getElementById('restaurant_id').style.display = 'block';
        } else {
            document.getElementById('restaurant_id').style.display = 'none';
        }
    });
</script>
</body>
</html>
