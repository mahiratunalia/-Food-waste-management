<?php
session_start();
require 'db_connection.php';


if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'kitchenstaff') {
    header("Location: kitchenstaff_login.php");
    exit();
}


$message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $waste_id = intval($_POST['waste_id']);
    $condition = $_POST['condition'];  // 'Perfect' or 'Not Perfect'
    $comments = trim($_POST['comments']);


    $allowed_conditions = ['Perfect', 'Not Perfect'];
    if (!in_array($condition, $allowed_conditions)) {
        $message = "Invalid condition selected.";
    } else {
        $stmt = $conn->prepare("INSERT INTO food_condition_checks (waste_id, kitchenstaff_id, condition_status, comments)
            VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $waste_id, $_SESSION['userid'], $condition, $comments);
        $stmt->execute();
        $stmt->close();


        // Update wasterecord status based on condition
        $new_status = ($condition === 'Perfect') ? 'ConditionOK' : 'ConditionFail';
        $update_stmt = $conn->prepare("UPDATE wasterecord SET status = ? WHERE waste_id = ?");
        $update_stmt->bind_param("si", $new_status, $waste_id);
        $update_stmt->execute();
        $update_stmt->close();


        $message = "Condition submitted successfully.";
    }
}


// Show waste records with "WaitingConditionCheck" status assigned to this kitchenstaff


$sql = "SELECT waste_id, (SELECT name FROM fooditems WHERE item_id = item_id LIMIT 1) AS food_name, quantity, status 
        FROM wasterecord
        WHERE status = 'WaitingConditionCheck' AND user_id = ?";


$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['userid']);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>


<!DOCTYPE html>
<html>
<head><title>Kitchen Staff Condition Check</title></head>
<body>
<h1>Condition Check for Waste Records</h1>


<?php if ($message): ?>
<p><strong><?= htmlspecialchars($message) ?></strong></p>
<?php endif; ?>


<?php if ($result->num_rows > 0): ?>
<form method="post" action="">
    <label>Waste Record:
        <select name="waste_id" required>
            <?php while($row = $result->fetch_assoc()): ?>
            <option value="<?= $row['waste_id'] ?>">
                #<?= $row['waste_id'] ?> - <?= htmlspecialchars($row['food_name']) ?> - Qty: <?= $row['quantity'] ?>
            </option>
            <?php endwhile; ?>
        </select>
    </label><br><br>
    <label>Condition:
        <select name="condition" required>
            <option value="">-- Select Condition --</option>
            <option value="Perfect">Perfect</option>
            <option value="Not Perfect">Not Perfect</option>
        </select>
    </label><br><br>
    <label>Comments:<br>
        <textarea name="comments" rows="4" cols="50"></textarea>
    </label><br><br>
    <button type="submit">Submit Condition</button>
</form>
<?php else: ?>
<p>No waste records needing condition checks assigned to you.</p>
<?php endif; ?>


<p><a href="kitchenstaff_dashboard.php">Back to Dashboard</a></p>
</body>
</html>