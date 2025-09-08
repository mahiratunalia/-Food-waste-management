<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php'; // Make sure this file defines $conn properly

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT user_id, Password FROM users WHERE Name = ? AND Role = 'auditor'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($userid, $hashedPassword);
    
    if ($stmt->fetch()) {
        if (password_verify($password, $hashedPassword)) {
            // Set session variables
            $_SESSION['userid'] = $userid;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'auditor';

            // Set location_id for session if your user table or related table has location info
            // Example:
            // $_SESSION['location_id'] = getUserLocationId($userid); // Implement this function if needed

            header("Location: auditor_dashboard.php");
            exit();
        } else {
            $message = "Invalid username or password.";
        }
    } else {
        $message = "Invalid username or password.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Auditor Login</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 30px;
      background: #f3f3f3;
    }
    form {
      background: #fff;
      padding: 20px;
      max-width: 400px;
      margin: 0 auto;
      border-radius: 8px;
      box-shadow: 0 0 10px #aaa;
    }
    label {
      display: block;
      margin: 15px 0 5px;
    }
    input[type="text"], input[type="password"] {
      width: 100%;
      padding: 8px;
      box-sizing: border-box;
    }
    button {
      margin-top: 20px;
      padding: 10px;
      width: 100%;
      background: #007BFF;
      border: none;
      color: white;
      font-size: 16px;
      border-radius: 4px;
      cursor: pointer;
    }
    button:hover {
      background: #0056b3;
    }
    .error {
      color: red;
      margin-bottom: 15px;
      font-weight: bold;
      text-align: center;
    }
  </style>
</head>
<body>
  <form method="post" action="">
    <h2>Auditor Login</h2>
    <?php if ($message): ?>
      <div class="error"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required autofocus />

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required />

    <button type="submit">Login</button>
  </form>
</body>
</html>
