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
    $category = trim($_POST['category']);
    $cost = $_POST['cost'];


    if (empty($name) || empty($category) || !is_numeric($cost)) {
        $message = "Please fill in all fields correctly.";
    } else {
        $stmt = $conn->prepare("INSERT INTO fooditem (Name, Category, CostPerUnit) VALUES (?, ?, ?)");
        $stmt->bind_param("ssd", $name, $category, $cost);
        if ($stmt->execute()) {
            $message = "Food item added successfully.";
        } else {
            $message = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html>
<head><title>Add Food Item</title></head>
<body>


<h2>Add New Food Item</h2>


<?php if ($message) echo "<p>" . htmlspecialchars($message) . "</p>"; ?>


<form method="POST" action="">
    <label>Name:</label><br>
    <input type="text" name="name" required><br><br>


    <label>Category:</label><br>
    <input type="text" name="category" required><br><br>


    <label>Cost Per Unit:</label><br>
    <input type="number" step="0.01" name="cost" required><br><br>


    <button type="submit">Add Food Item</button>
</form>


</body>
</html>