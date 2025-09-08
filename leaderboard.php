<?php
session_start();
require 'db.php';


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$period = 'weekly';


$stmt = $conn->prepare(
   "SELECT l.*, u.name FROM leaderboard l
    JOIN users u ON l.kitchenstaff_id = u.user_id
    WHERE l.period = ? ORDER BY l.total_score DESC"
);
$stmt->bind_param("s", $period);
$stmt->execute();
$leaderboard_result = $stmt->get_result();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Kitchen Staff Leaderboard - <?= htmlspecialchars(ucfirst($period)) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
   body { background: #eef2f7; }
   .leaderboard-container {
       margin: 40px auto;
       background: #fff;
       padding: 35px 30px;
       border-radius: 18px;
       box-shadow: 0 4px 32px rgba(80,80,170,0.11);
       max-width: 1000px;
   }
   h1 {
       font-size: 2.25rem;
       text-align: center;
       color: #175d9c;
       font-weight: 700;
       margin-bottom: 24px;
   }
   table thead tr { background: #1976d2; color: #fff; }
   table tbody tr:nth-child(1) { background-color: #ffd70026 !important; font-weight:600 } /* Gold */
   table tbody tr:nth-child(2) { background-color: #c0c0c040 !important; font-weight:600 } /* Silver */
   table tbody tr:nth-child(3) { background-color: #cd7f3233 !important; font-weight:600 } /* Bronze */
   th, td { text-align: center; padding:13px 8px; }
   th { font-size: 1rem; }
   td.staff { font-weight:500; font-size:1.1rem; color:#1976d2;}
   td.top-score { color:#009e60; font-weight:700;}
</style>
</head>
<body>
<div class="leaderboard-container">
   <h1>🏆 Kitchen Staff Leaderboard <span class="fw-normal" style="font-size:20px;">- <?= htmlspecialchars(ucfirst($period)) ?></span></h1>
   <table class="table table-bordered table-hover table-responsive">
       <thead>
           <tr>
               <th>Rank</th>
               <th>Staff Name</th>
               <th>Waste Recorded</th>
               <th>Donations</th>
               <th>Improvement</th>
               <th>Compliance</th>
               <th>Collaboration</th>
               <th>Total Score</th>
               <th>Last Updated</th>
           </tr>
       </thead>
       <tbody>
       <?php
       $rank = 1;
       while ($row = $leaderboard_result->fetch_assoc()) {
           echo "<tr>";
           echo "<td>{$rank}</td>";
           echo "<td class='staff'>" . htmlspecialchars($row['name']) . "</td>";
           echo "<td>" . intval($row['waste_recorded_points']) . "</td>";
           echo "<td>" . intval($row['donation_points']) . "</td>";
           echo "<td>" . intval($row['improvement_points']) . "</td>";
           echo "<td>" . intval($row['compliance_points']) . "</td>";
           echo "<td>" . intval($row['collaboration_points']) . "</td>";
           echo "<td class='top-score'>" . number_format($row['total_score'], 2) . "</td>";
           echo "<td>" . htmlspecialchars(date("M d, H:i", strtotime($row['updated_at']))) . "</td>";
           echo "</tr>";
           $rank++;
       }
       if ($rank === 1) {
           echo "<tr><td colspan='9' class='text-muted' style='padding:30px;'>No leaderboard results found for this period.</td></tr>";
       }
       ?>
       </tbody>
   </table>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>




