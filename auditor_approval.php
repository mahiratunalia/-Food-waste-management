<?php
// Fetch pending requests
$request_sql = "SELECT r.request_id, rc.name AS recipient_name, r.food_item, r.amount_needed
    FROM requests r
    JOIN recipients rc ON r.recipient_id = rc.recipient_id
    WHERE r.status = 'Pending'";
$request_res = $conn->query($request_sql);


// Fetch available food
$available_sql = "SELECT w.waste_id, f.name AS food_item, w.quantity
    FROM wasterecord w
    JOIN fooditems f ON w.item_id = f.item_id
    WHERE w.status = 'Available'";
$available_res = $conn->query($available_sql);


// Approval form handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_request'])) {
    $request_id = intval($_POST['request_id']);
    $recipient_name = $_POST['recipient_name'];
    $food_item = $_POST['food_item'];
    $amount = intval($_POST['amount']);


    // Insert into donations
    $manager_id = $_SESSION['userid']; // or from logged-in manager/auditor
    $stmt = $conn->prepare("INSERT INTO donations (manager_id, recipient_name, food_item, amount, status) VALUES (?, ?, ?, ?, 'Approved')");
    $stmt->bind_param("isss", $manager_id, $recipient_name, $food_item, $amount);
    $stmt->execute();
    $stmt->close();


    // Update request to Fulfilled
    $conn->query("UPDATE requests SET status='Fulfilled' WHERE request_id=$request_id");


    // Optionally update wasterecord to Donated


    echo "<p style='color:green;'>Donation approved and logged!</p>";
}
?>


<!-- Display Recipient Requests and Available Food -->
<h2>Recipient Requests</h2>
<table>
  <tr><th>Request ID</th><th>Recipient</th><th>Food</th><th>Amount Needed</th><th>Actions</th></tr>
  <?php while ($r = $request_res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['request_id'] ?></td>
      <td><?= htmlspecialchars($r['recipient_name']) ?></td>
      <td><?= htmlspecialchars($r['food_item']) ?></td>
      <td><?= $r['amount_needed'] ?></td>
      <td>
        <form method="post">
          <input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
          <input type="hidden" name="recipient_name" value="<?= htmlspecialchars($r['recipient_name']) ?>">
          <input type="hidden" name="food_item" value="<?= htmlspecialchars($r['food_item']) ?>">
          <input type="number" name="amount" min="1" max="<?= $r['amount_needed'] ?>" value="<?= $r['amount_needed'] ?>" required>
          <button type="submit" name="approve_request">Approve & Donate</button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>


<h2>Available Food</h2>
<table>
  <tr><th>Waste ID</th><th>Food Item</th><th>Quantity</th></tr>
  <?php while ($a = $available_res->fetch_assoc()): ?>
    <tr>
      <td><?= $a['waste_id'] ?></td>
      <td><?= htmlspecialchars($a['food_item']) ?></td>
      <td><?= $a['quantity'] ?></td>
    </tr>
  <?php endwhile; ?>
</table>