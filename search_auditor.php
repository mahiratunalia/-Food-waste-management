<?php
require 'db.php';
$q = $_GET['q'] ?? '';


if ($q) {
    $stmt = $conn->prepare("SELECT auditor_id, name FROM auditors WHERE name LIKE CONCAT('%', ?, '%') LIMIT 10");
    $stmt->bind_param("s", $q);
    $stmt->execute();
    $res = $stmt->get_result();
    while($row = $res->fetch_assoc()) {
        echo "<option value='{$row['auditor_id']}'>" . htmlspecialchars($row['name']) . "</option>";
    }
    $stmt->close();
}
?>