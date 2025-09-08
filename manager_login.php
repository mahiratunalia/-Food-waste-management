<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$message = ''; // Initialize message variable

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'db.php';  // Ensure this file defines $conn as your DB connection

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Check if the username exists for a manager and fetch the password hash
    $stmt = $conn->prepare("SELECT user_id, password FROM users WHERE name = ? AND role = 'manager'");
    if (!$stmt) {
        die("DB Prepare Failed: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($userid, $hashedPassword);

    if ($stmt->fetch()) {
        if ($hashedPassword !== null && password_verify($password, $hashedPassword)) {
            // Start the session and store user info
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userid;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'manager';

            header("Location: manager_dashboard.php"); // Redirect to the dashboard
            exit();
        } else {
            $message = "Invalid username or password.";
        }
    } else {
        $message = "Invalid username or password.";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manager Login</title>
    <style>
        /* Add your styling here */
        body {
            font-family: Arial, sans-serif;
            background: #f0f0f0;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            padding: 10px;
            background-color: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            margin-top: 10px;
            cursor: pointer;
        }

        button:hover {
            background-color: #219150;
        }

        .error {
            color: red;
            text-align: center;
        }

        .success {
            color: green;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <h2>Manager Login</h2>

        <?php if (!empty($message)): ?>
            <div class="error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" required />

            <label for="password">Password</label>
            <input type="password" name="password" id="password" required />

            <button type="submit">Login</button>
        </form>
    </div>

</body>
</html>