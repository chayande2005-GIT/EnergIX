<?php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';

if ($action === 'save_device_location') {
    // Save location from device geolocation
    $data = json_decode(file_get_contents('php://input'), true);
    $latitude = $data['latitude'] ?? null;
    $longitude = $data['longitude'] ?? null;
    
    if (!$latitude || !$longitude) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid location data']);
        exit;
    }
    
    $location = $latitude . ',' . $longitude;
    
    $stmt = $conn->prepare("UPDATE users SET current_location = ? WHERE id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("si", $location, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Location saved', 'location' => $location]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    
} else if ($action === 'save_map_location') {
    // Save location from map selection
    $data = json_decode(file_get_contents('php://input'), true);
    $latitude = $data['latitude'] ?? null;
    $longitude = $data['longitude'] ?? null;
    
    if (!$latitude || !$longitude) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid location data']);
        exit;
    }
    
    $location = $latitude . ',' . $longitude;
    
    $stmt = $conn->prepare("UPDATE users SET current_location = ? WHERE id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("si", $location, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Location saved', 'location' => $location]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    $stmt->close();
    
} else if ($action === 'get_location') {
    // Get user's current location
    $stmt = $conn->prepare("SELECT current_location FROM users WHERE id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $conn->error]);
        exit;
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if ($user && $user['current_location']) {
        echo json_encode(['success' => true, 'location' => $user['current_location']]);
    } else {
        echo json_encode(['success' => true, 'location' => null]);
    }
    
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

$conn->close();
?>
