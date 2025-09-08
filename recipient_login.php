<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'recipient') {
    header("Location: recipient_dashboard.php");
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $password = $_POST['password'] ?? '';

    // Use 'name' instead of 'username'
    $stmt = $conn->prepare("SELECT recipient_id, name, password FROM recipients WHERE name = ?");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($user_id, $db_name, $db_password);

    if ($stmt->num_rows > 0) {
        $stmt->fetch();
        if (password_verify($password, $db_password)) {
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $db_name;
            $_SESSION['role'] = 'recipient';

            header("Location: recipient_dashboard.php");
            exit();
        } else {
            $error_message = "Invalid name or password.";
        }
    } else {
        $error_message = "No user found with that name.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Recipient Login</title>
</head>
<body>
<div class="login-container">
    <h2>Recipient Login</h2>
    <?php if ($error_message): ?>
        <div class="error"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    <form method="POST" action="">
        <label for="name">Name:</label>
        <input type="text" name="name" required>
        <label for="password">Password:</label>
        <input type="password" name="password" required>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>
