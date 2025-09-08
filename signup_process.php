<?php
session_start();
$conn = new mysqli("localhost", "root", "", "foodwaste");


$role = $_POST['role'];
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$locationid = intval($_POST['locationid']);
$restaurantid = isset($_POST['restaurantid']) ? intval($_POST['restaurantid']) : NULL;


// Validation
if ($role=='kitchenstaff' && (!$locationid || !$restaurantid)) {
    die("Please select both location and restaurant.");
}
if (($role=='manager' || $role=='auditor') && !$locationid) {
    die("Please select a location.");
}


$stmt = $conn->prepare("INSERT INTO users (name, password, role, location_id, restaurant_id) VALUES (?,?,?,?,?)");
$stmt->bind_param("sssii", $username, $password, $role, $locationid, $restaurantid);
$stmt->execute();
$user_id = $stmt->insert_id;


// Login and redirect
$_SESSION['user_id'] = $user_id;
$_SESSION['username'] = $username;
$_SESSION['role'] = $role;
$_SESSION['location_id'] = $locationid;
$_SESSION['restaurant_id'] = $restaurantid;


if ($role=='manager') header('Location: manager_dashboard.php');
else if ($role=='kitchenstaff') header('Location: kitchenstaff_dashboard.php');
else if ($role=='auditor') header('Location: auditor_dashboard.php');
exit();
?>