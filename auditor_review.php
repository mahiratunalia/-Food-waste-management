<?php
session_start(); require 'db.php';
if($_SESSION['role']!='auditor') { header('Location: register.php'); exit(); }
$message = '';
$res = $conn->query("SELECT dl.donation_id, w.item_name, w.quantity, r.name as restaurant_name, dl.recipient, dl.status, dl.donatable, dl.sold
  FROM donationlog dl
  JOIN wasterecord w ON dl.waste_id=w.waste_id
  JOIN restaurants r ON w.restaurant_id=r.restaurant_id
  WHERE dl.status='pending'");
if($_SERVER['REQUEST_METHOD']=='POST') {
  $donation_id = $_POST['donation_id'];
  $action = $_POST['action'];
  if($action=='approve') {
    $conn->query("UPDATE donationlog SET status='approved' WHERE donation_id=$donation_id");
    $message="Donation approved!";
  } else {
    $conn->query("UPDATE donationlog SET status='rejected' WHERE donation_id=$donation_id");
    $message="Donation rejected!";
  }
}
?>
<html><head><title>Feature: Auditor Review</title></head>
<body>
<h2>Auditor: Review Donations</h2>
<?php if($message) echo "<p style='color:green;'>$message</p>"; ?>
<form method="post">
  <select name="donation_id">
    <?php while($row=$res->fetch_assoc()): ?>
      <option value="<?=$row['donation_id']?>"><?= htmlspecialchars($row['item_name']." | ".$row['restaurant_name']." | ".$row['recipient']." | qty: ".$row['quantity']." | Donatable: ".$row['donatable']." | Sold: ".$row['sold']) ?></option>
    <?php endwhile; ?>
  </select>
  <button name="action" value="approve">Approve</button>
  <button name="action" value="reject">Reject</button>
</form>
</body>
</html>