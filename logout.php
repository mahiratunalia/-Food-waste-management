<?php
session_start();
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Logging out...</title>
  <style>
    :root {
      --primary-color: #5cb85c;
      --background-color: #f9f9f9;
      --text-color: #333;
      --font-family: 'Nunito', sans-serif;
    }
    body {
      background-color: var(--background-color);
      color: var(--text-color);
      font-family: var(--font-family);
      margin: 0;
      padding: 40px 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100vh;
      text-align: center;
    }
    .message {
      font-weight: 700;
      color: var(--primary-color);
      font-size: 24px;
      margin-bottom: 20px;
    }
  </style>
  <meta http-equiv="refresh" content="2;url=login.php" />
</head>
<body>
  <div class="message">You have been logged out.<br>Redirecting to login page...</div>
</body>
</html>
