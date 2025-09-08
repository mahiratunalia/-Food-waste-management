<?php
session_start();
if (!isset($_SESSION['userid'])) {
  header('Location: login.php');
  exit();
}

$userid = $_SESSION['userid'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'db_connection.php'; // Assuming this has the $conn

    $newName = $_POST['newName'] ?? '';
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    // Validate current password
    $stmt = $conn->prepare("SELECT Password FROM user WHERE UserID = ?");
    $stmt->bind_param("i", $userid);
    $stmt->execute();
    $stmt->bind_result($hashedPassword);
    $stmt->fetch();
    $stmt->close();

    if (!password_verify($currentPassword, $hashedPassword)) {
        $message = "Current password is incorrect.";
    } else {
        if (!empty($newPassword)) {
            if ($newPassword !== $confirmPassword) {
                $message = "New passwords do not match.";
            } else {
                $newHashedPass = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE user SET Name = ?, Password = ? WHERE UserID = ?");
                $stmt->bind_param("ssi", $newName, $newHashedPass, $userid);
                if ($stmt->execute()) {
                    $message = "Profile and password updated successfully.";
                    $_SESSION['username'] = $newName;
                } else {
                    $message = "Error updating profile.";
                }
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare("UPDATE user SET Name = ? WHERE UserID = ?");
            $stmt->bind_param("si", $newName, $userid);
            if ($stmt->execute()) {
                $message = "Profile updated successfully.";
                $_SESSION['username'] = $newName;
            } else {
                $message = "Error updating profile.";
            }
            $stmt->close();
        }
    }
}

// Fetch user details
$stmt = $conn->prepare("SELECT Name, Role FROM user WHERE UserID = ?");
$stmt->bind_param("i", $userid);
$stmt->execute();
$stmt->bind_result($name, $role);
$stmt->fetch();
$stmt->close();

$username = htmlspecialchars($name);
$userrole = htmlspecialchars($role);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Profile</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    /* Reuse styles for colors, buttons, dark mode */
    :root {
      --primary-color: #5cb85c;
      --secondary-color: #f0ad4e;
      --background-color: #f9f9f9;
      --text-color: #333;
      --border-radius: 12px;
      --font-family: 'Nunito', sans-serif;
    }
    body {
      background-color: var(--background-color);
      color: var(--text-color);
      font-family: var(--font-family);
      margin: 0;
      padding: 20px;
    }
    label {
      font-weight: 600;
      display: block;
      margin-bottom: 5px;
    }
    input[type="text"], input[type="password"] {
      width: 100%;
      padding: 8px;
      border-radius: var(--border-radius);
      border: 1px solid #ccc;
      margin-bottom: 15px;
      font-family: var(--font-family);
    }
    button, .btn {
      background-color: var(--primary-color);
      color: white;
      border: none;
      border-radius: var(--border-radius);
      padding: 10px 20px;
      cursor: pointer;
      font-weight: 600;
      transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.2s ease;
    }
    button:hover, .btn:hover {
      background-color: var(--secondary-color);
      transform: scale(1.1);
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .message {
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 20px;
    }
    .field-group {
      max-width: 400px;
      margin: auto;
    }
    h1 {
      text-align: center;
      margin-bottom: 20px;
    }
    body.dark-theme {
      background-color: #222;
      color: #eee;
    }
    body.dark-theme button, body.dark-theme .btn {
      background-color: #444;
      color: #eee;
    }
    body.dark-theme button:hover, body.dark-theme .btn:hover {
      background-color: #666;
    }
    #theme-toggle {
      float: right;
      margin-bottom: 20px;
    }
  </style>
</head>
<body>

<button id="theme-toggle" class="btn"><i class="fas fa-adjust"></i> Toggle Dark Mode</button>

<h1>Your Profile</h1>

<p class="message"><?php echo $message; ?></p>

<div class="field-group">
  <form method="post" action="">
    <label for="newName">Name</label>
    <input type="text" id="newName" name="newName" required value="<?php echo $username; ?>" />

    <label>Role</label>
    <p><?php echo $userrole; ?></p>

    <label for="currentPassword">Current Password</label>
    <input type="password" id="currentPassword" name="currentPassword" required />

    <label for="newPassword">New Password (Leave blank to keep current)</label>
    <input type="password" id="newPassword" name="newPassword" />

    <label for="confirmPassword">Confirm New Password</label>
    <input type="password" id="confirmPassword" name="confirmPassword" />

    <button type="submit" class="btn">Update Profile</button>
  </form>
</div>

<script>
  const toggle = document.getElementById('theme-toggle');
  toggle.addEventListener('click', () => {
    document.body.classList.toggle('dark-theme');
    if(document.body.classList.contains('dark-theme')) {
      localStorage.setItem('theme', 'dark');
    } else {
      localStorage.setItem('theme', 'light');
    }
  });
  if(localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark-theme');
  }
</script>

</body>
</html>
