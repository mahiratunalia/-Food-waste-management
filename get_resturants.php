<?php
// signup.php - Complete working signup form with dynamic restaurant loading and login links

session_start();
$conn = new mysqli("localhost", "root", "", "foodwaste");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';

// Fetch locations for dropdown
function getLocations($conn) {
    $locs = [];
    $result = $conn->query("SELECT location_id, name FROM locations");
    while ($row = $result->fetch_assoc()) {
        $locs[] = $row;
    }
    return $locs;
}

$locations = getLocations($conn);

// Handle form submission (same as before)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['username']);
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $location_id = isset($_POST['locationid']) ? intval($_POST['locationid']) : null;
    $restaurant_id = isset($_POST['restaurantid']) ? intval($_POST['restaurantid']) : null;

    if (!$name || !$role || !$password) {
        $message = "Please fill in all required fields.";
    } elseif ($role === 'kitchenstaff' && (!$location_id || !$restaurant_id)) {
        $message = "Please select both location and restaurant.";
    } elseif (($role === 'manager' || $role === 'auditor') && !$location_id) {
        $message = "Please select a location.";
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $message = "Username already taken.";
        } else {
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO users (name, password, role, location_id, restaurant_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssii", $name, $password, $role, $location_id, $restaurant_id);
            if ($stmt->execute()) {
                $_SESSION['user_id'] = $stmt->insert_id;
                $_SESSION['username'] = $name;
                $_SESSION['role'] = $role;
                $_SESSION['location_id'] = $location_id;
                $_SESSION['restaurant_id'] = $restaurant_id;

                if ($role === 'manager') {
                    header("Location: manager_dashboard.php");
                } elseif ($role === 'kitchenstaff') {
                    header("Location: kitchenstaff_dashboard.php");
                } elseif ($role === 'auditor') {
                    header("Location: auditor_dashboard.php");
                } else {
                    header("Location: login.php");
                }
                exit();
            } else {
                $message = "Error registering user: " . $conn->error;
            }
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Food Waste Management Signup</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
      .login-links {
        margin-top: 30px;
        font-family: Arial, sans-serif;
      }
      .login-links a {
        margin: 0 10px;
        text-decoration: none;
        color: #5cb85c;
        font-weight: bold;
      }
      .login-links a:hover {
        text-decoration: underline;
      }
    </style>
</head>
<body>
<h2>Signup Form</h2>
<?php if ($message): ?>
    <p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>
<form method="POST" id="signupForm" action="">
    <label for="role">Role:</label>
    <select name="role" id="role" required>
        <option value="" disabled selected>Select role</option>
        <option value="kitchenstaff">Kitchenstaff</option>
        <option value="manager">Manager</option>
        <option value="auditor">Auditor</option>
    </select>
    <br><br>
    <label for="username">Username:</label>
    <input type="text" name="username" id="username" required />
    <br><br>
    <label for="password">Password:</label>
    <input type="password" name="password" id="password" required />
    <br><br>
    <label for="locationid">Location:</label>
    <select name="locationid" id="locationid" required>
        <option value="" disabled selected>Select location</option>
        <?php foreach ($locations as $loc): ?>
            <option value="<?php echo $loc['location_id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <br><br>
    <div id="restaurantDiv" style="display:none;">
        <label for="restaurantid">Restaurant:</label>
        <select name="restaurantid" id="restaurantid" required>
            <option value="" disabled selected>Select restaurant</option>
            <!-- Populated dynamically -->
        </select>
        <br><br>
    </div>
    <button type="submit">Sign Up</button>
</form>

<div class="login-links">
    <p>Already have an account? Login as:</p>
    <a href="kitchenstaff_login.php">Kitchenstaff</a> |
    <a href="manager_login.php">Manager</a> |
    <a href="auditor_login.php">Auditor</a>
</div>

<script>
$(document).ready(function() {
    $('#role').change(function() {
        if ($(this).val() === 'kitchenstaff') {
            $('#restaurantDiv').show();
            $('#restaurantid').attr('required', true);
            if($('#locationid').val()) {
                $('#locationid').trigger('change');
            }
        } else {
            $('#restaurantDiv').hide();
            $('#restaurantid').attr('required', false);
            $('#restaurantid').html('<option value="" disabled selected>Select restaurant</option>');
        }
    });

    $('#locationid').change(function() {
        var locationId = $(this).val();
        var role = $('#role').val();
        if (role === 'kitchenstaff' && locationId) {
            $.ajax({
                url: '',
                type: 'POST',
                data: {
                    fetch_restaurants: true,
                    locationid: locationId
                },
                success: function(data) {
                    $('#restaurantid').html(data);
                },
                error: function() {
                    $('#restaurantid').html('<option value="" disabled selected>Error loading restaurants</option>');
                }
            });
        } else {
            $('#restaurantid').html('<option value="" disabled selected>Select restaurant</option>');
        }
    });
});
</script>
</body>
</html>
