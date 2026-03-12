<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['admin_enabled' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user's mPIN status from database
$stmt = $conn->prepare("SELECT is_mpin_enabled FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    http_response_code(401);
    echo json_encode(['admin_enabled' => false]);
    exit;
}

// Return if admin mode is enabled
$admin_enabled = isset($user['is_mpin_enabled']) && $user['is_mpin_enabled'] == 1;
echo json_encode(['admin_enabled' => $admin_enabled]);
?>
