<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli("localhost", "root", "", "foodwaste");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kitchenstaff') {
    header('Location: kitchenstaff_login.php');
    exit();
}
$user_id = intval($_SESSION['user_id']);
// Fetch restaurant_id for the logged-in kitchen staff user and save in session
$stmt = $conn->prepare("SELECT restaurant_id FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($restaurant_id);
if ($stmt->fetch()) {
    $_SESSION['restaurant_id'] = $restaurant_id;
} else {
    die("Could not find restaurant for this user.");
}
$stmt->close();
// Fetch food items (sorted by name)
$items = [];
$q = $conn->query("SELECT item_id, name FROM fooditems ORDER BY name ASC");
while ($row = $q->fetch_assoc()) {
    $items[] = $row;
}
// Fetch locations (sorted by name)
$locations = [];
$lq = $conn->query("SELECT location_id, name FROM locations ORDER BY name ASC");
while ($lrow = $lq->fetch_assoc()) {
    $locations[] = $lrow;
}

// Initialize variables for user input and errors
$message = '';
$errors = [];
$input = [
    'item_id' => '',
    'quantity' => '',
    'reason' => '',
    'location_id' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input['item_id'] = $_POST['item_id'] ?? '';
    $input['quantity'] = $_POST['quantity'] ?? '';
    $input['reason'] = $_POST['reason'] ?? '';
    $input['location_id'] = $_POST['location_id'] ?? '';

    // Validate inputs
    if (!filter_var($input['item_id'], FILTER_VALIDATE_INT)) {
        $errors[] = "Please select a valid food item.";
    }
    if (!filter_var($input['quantity'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])) {
        $errors[] = "Quantity must be a positive number.";
    }
    if (trim($input['reason']) === '') {
        $errors[] = "Reason cannot be empty.";
    }
    if (!filter_var($input['location_id'], FILTER_VALIDATE_INT)) {
        $errors[] = "Please select a valid location.";
    }

    if (!$errors) {
        $item_id = intval($input['item_id']);
        $quantity = intval($input['quantity']);
        $reason = htmlspecialchars(trim($input['reason']), ENT_QUOTES, 'UTF-8');
        $restaurant_id = intval($_SESSION['restaurant_id']);
        $location_id = intval($input['location_id']);
        $shift_id = NULL;
        $status = 'Available';

        // Fetch food_item name from fooditems table
        $food_item = '';
        $item_stmt = $conn->prepare("SELECT name FROM fooditems WHERE item_id = ?");
        $item_stmt->bind_param("i", $item_id);
        $item_stmt->execute();
        $item_stmt->bind_result($food_item_name);
        if ($item_stmt->fetch()) {
            $food_item = $food_item_name;
        }
        $item_stmt->close();

        // Correct: 9 variables and 9 types
        $stmt = $conn->prepare("INSERT INTO wasterecord (item_id, restaurant_id, user_id, quantity, reason, donation_flag, shift_id, location_id, food_item, status) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?)");
        $stmt->bind_param('iiiisiiss',
            $item_id,         // int
            $restaurant_id,   // int
            $user_id,         // int
            $quantity,        // int
            $reason,          // string
            $shift_id,        // int
            $location_id,     // int
            $food_item,       // string
            $status           // string
        );
        if ($stmt->execute()) {
            $message = "Waste record sent for manager review and donation!";
            $input = ['item_id' => '', 'quantity' => '', 'reason' => '', 'location_id' => ''];
        } else {
            $errors[] = "Error adding record: " . $conn->error;
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Enter Waste Record</title>
    <style>
        body { font-family:sans-serif; background:#212121; color:#eee; }
        form { background:#282828; padding:32px; border-radius:18px; width:360px; margin:36px auto; box-shadow: 0 0 12px #0007;}
        label {margin-top:15px;display:block;}
        select,input,textarea {
          width:98%; padding:8px; border-radius:7px; border:none;
          margin-top:2px; margin-bottom:16px; font-size:1em;
          background:#454545; color:#eee;
        }
        button {
          background:#49d949;
          padding:11px 26px;
          border:none;
          border-radius:10px;
          font-size:1em;
          font-weight:700;
          color:#fff;
          cursor:pointer;
          transition: background 0.3s ease;
        }
        button:hover { background:#3ea63e;}
        .message { color:#49d949; font-weight: 600; margin-bottom: 18px; text-align:center; }
        .errors { background:#b22; padding:14px; border-radius:8px; margin-bottom:18px; }
        .errors ul { margin:0; padding:0 20px; }
        .errors li { margin-bottom:8px; }
        .btn-back {
          margin-top: 8px;
          background:#595959;
          display: block;
          width: 100%;
          padding: 9px 0;
          text-align: center;
          border-radius: 10px;
          color: #ddd;
          text-decoration: none;
          font-size: 0.9em;
        }
        .btn-back:hover {
          background:#444;
          color:#fff;
        }
    </style>
</head>
<body>
<h2 style="text-align:center;">Enter Waste Record</h2>
<?php if($message): ?>
    <p class="message"><?php echo $message; ?></p>
<?php endif; ?>

<?php if($errors): ?>
    <div class="errors">
        <strong>Please fix the following errors:</strong>
        <ul>
            <?php foreach($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" novalidate>
  <label for="item_id">Select Food Item:</label>
  <select name="item_id" id="item_id" required>
    <option value="" disabled <?= $input['item_id'] === '' ? 'selected' : '' ?>>Select item</option>
    <?php foreach($items as $item): ?>
      <option value="<?= $item['item_id'] ?>" <?= $input['item_id'] == $item['item_id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($item['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <label for="location_id">Select Location:</label>
  <select name="location_id" id="location_id" required>
    <option value="" disabled <?= $input['location_id'] === '' ? 'selected' : '' ?>>Select location</option>
    <?php foreach($locations as $loc): ?>
      <option value="<?= $loc['location_id'] ?>" <?= $input['location_id'] == $loc['location_id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($loc['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <label for="quantity">Quantity:</label>
  <input type="number" min="1" name="quantity" id="quantity" required value="<?= htmlspecialchars($input['quantity']) ?>" />
  <label for="reason">Reason:</label>
  <textarea name="reason" id="reason" required rows="2"><?= htmlspecialchars($input['reason']) ?></textarea>
  <button type="submit">Send to Manager</button>
</form>

<a href="kitchenstaff_dashboard.php" class="btn-back">← Back to Dashboard</a>
</body>
</html>
