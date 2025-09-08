<?php
session_start();
$allowed_roles = ['manager'];
$page_role = 'manager';
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== $page_role) {
    header('Location: manager_login.php');
    exit();
}
include('navbar.php');
include('db_connect.php');


$message = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];


    if (empty($name) || empty($start_time) || empty($end_time)) {
        $message = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO shift (Name, StartTime, EndTime) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $start_time, $end_time);
        if ($stmt->execute()) {
            $message = "Shift added successfully.";
        } else {
            $message = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html>
<head><title>Add Shift</title></head>
<body>


<h2>Add New Shift</h2>


<?php if ($message) echo "<p>" . htmlspecialchars($message) . "</p>"; ?>


<form method="POST" action="">
    <label>Shift Name:</label><br>
    <input type="text" name="name" required><br><br>


    <label>Start Time:</label><br>
    <input type="time" name="start_time" required><br><br>


    <label>End Time:</label><br>
    <input type="time" name="end_time" required><br><br>


    <button type="submit">Add Shift</button>
</form>


</body>
</html>