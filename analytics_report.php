<?php
session_start();
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'manager') {
  header('Location: manager_login.php');
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Analytics Dashboard</title>
  <style>
    body { font-family: 'Nunito', sans-serif; background: #f9f9f9; padding: 40px; }
    .container { background: #fff; border-radius: 14px; padding: 40px; box-shadow: 0 2px 8px #ddd; max-width: 600px; margin: 40px auto; text-align:center;}
    h1 { color: #5cb85c; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Analytics Dashboard</h1>
    <p>This page will show charts and waste analytics soon.</p>
    <!-- Insert chart here in the future -->
  </div>
</body>
</html>
