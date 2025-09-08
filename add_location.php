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
    $address = trim($_POST['address']);


    if (empty($name) || empty($address)) {
        $message = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO location (Name, Address) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $address);
        if ($stmt->execute()) {
            $message = "Location added successfully.";
        } else {
            $message = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html>
<head><title>Add Location</title></head>
<body>


<h2>Add New Location</h2>


<?php if ($message) echo "<p>" . htmlspecialchars($message) . "</p>"; ?>


<form method="POST" action="">
    <label>Name:</label><br>
    <input type="text" name="name" required><br><br>


    <label>Address:</label><br>
    <textarea name="address" required></textarea><br><br>


    <button type="submit">Add Location</button>
</form>


</body>
</html>