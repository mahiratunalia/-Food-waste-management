<?php
session_start();
require 'db.php';


$current_manager_id = $_SESSION['user_id'] ?? null;
if (!$current_manager_id || ($_SESSION['role'] ?? '') !== 'manager') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}


$data = json_decode(file_get_contents('php://input'), true);
$queue_id = intval($data['queue_id']);
$action = $data['action'] ?? '';


if (!in_array($action, ['Approved', 'Rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}


// Get queue item data
$stmt = $conn->prepare("SELECT item_type, target_id, status FROM approval_queue WHERE queue_id = ?");
$stmt->bind_param('i', $queue_id);
$stmt->execute();
$stmt->bind_result($item_type, $target_id, $status);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
    exit;
}
$stmt->close();


if ($status !== 'Pending') {
    echo json_encode(['success' => false, 'message' => 'Item already processed']);
    exit;
}


// Begin transaction to update approval and underlying tables atomically
$conn->begin_transaction();


try {
    // Update approval queue
    $stmt = $conn->prepare("UPDATE approval_queue SET status = ?, manager_id = ? WHERE queue_id = ?");
    $stmt->bind_param('sii', $action, $current_manager_id, $queue_id);
    $stmt->execute();
    $stmt->close();


    if ($action === 'Approved') {
        if ($item_type === 'waste') {
            // Mark waste record as Available, set manager_id, set remaining_quantity = quantity
            $stmt = $conn->prepare("UPDATE wasterecord SET status = 'Available', manager_id = ?, remaining_quantity = quantity WHERE waste_id = ?");
            $stmt->bind_param('ii', $current_manager_id, $target_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($item_type === 'recipient_request') {
            // Approve recipient request - your detailed logic here (e.g., partial approval logic)
            // For demo, set approval_status in recipient_requests to 'Approved'
            $stmt = $conn->prepare("UPDATE recipient_requests SET approval_status = 'Approved', manager_id = ? WHERE request_id = ?");
            $stmt->bind_param('ii', $current_manager_id, $target_id);
            $stmt->execute();
            $stmt->close();


            // Optionally adjust wasterecord.remaining_quantity and close post if needed
            // This logic can be more elaborate depending on your business rules
        }
    }


    $conn->commit();
    echo json_encode(['success' => true]);


} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
}