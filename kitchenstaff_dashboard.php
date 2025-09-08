<?php
// kitchenstaff_dashboard.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'kitchenstaff') {
    header('Location: kitchenstaff_login.php');
    exit();
}

$username = htmlspecialchars($_SESSION['username']);
?>
<a href="leaderboard.php">View Leaderboard</a>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Kitchen Staff Dashboard</title>
    <style>
        body {
            font-family: 'Nunito', Arial, sans-serif;
            background-color: #1a1a1a;
            color: #eee;
            padding: 40px;
            text-align: center;
            min-height: 100vh;
            margin: 0;
        }
        h1 {
            font-size: 2.8rem;
            margin-bottom: 20px;
            font-weight: 800;
        }
        p {
            font-size: 1.3rem;
            margin-bottom: 40px;
        }
        .btn {
            background-color: #444;
            color: #eee;
            border: none;
            border-radius: 18px;
            padding: 16px 40px;
            font-weight: 700;
            font-size: 1.2rem;
            margin: 0 20px;
            cursor: pointer;
            transition: background-color 0.25s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background-color: #5cb85c;
            color: white;
        }
        @media (max-width: 600px) {
            .btn {
                display: block;
                width: 80%;
                margin: 15px auto;
            }
        }
    </style>
</head>
<body>
    <h1>Welcome, Chef <?= $username ?>!</h1>
    <p>This dashboard allows you to manage waste records efficiently.</p>

    <a href="waste_entry.php" class="btn">+ Enter Waste Record</a>
    <a href="search_records.php" class="btn">🔍 Search Waste Records</a>
</body>
</html>
