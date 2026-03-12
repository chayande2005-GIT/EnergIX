<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['anomaly_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing anomaly_id']);
    exit;
}

$anomaly_id = intval($input['anomaly_id']);

// Update anomaly to mark as acknowledged
header('Content-Type: application/json');

try {
    $stmt = $conn->prepare("
        UPDATE anomaly_alerts
        SET acknowledged = TRUE, acknowledged_at = NOW()
        WHERE id = ? AND user_id = ?
    ");
    
    $stmt->bind_param("ii", $anomaly_id, $user_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Anomaly acknowledged']);
    } else {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Anomaly not found']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Acknowledge Anomaly Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Internal server error']);
}
?>
