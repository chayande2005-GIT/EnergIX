<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$userMpin = $input['mpin'] ?? '';

if (!$userMpin || strlen($userMpin) !== 4 || !ctype_digit($userMpin)) {
    echo json_encode(['success' => false, 'message' => 'Invalid mPIN format']);
    exit;
}

// Fetch bcrypt hashed mPIN from database
$stmt = $conn->prepare("SELECT mpin FROM users WHERE id = ? AND is_mpin_enabled = 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !$user['mpin']) {
    error_log("[mPIN Verify] No mPIN found or admin not enabled for user {$user_id}");
    echo json_encode(['success' => false, 'message' => 'Admin mode not enabled']);
    exit;
}

$storedMpinHash = $user['mpin'];
error_log("[mPIN Verify] User {$user_id} attempting mPIN verification");
error_log("[mPIN Verify] Hash format check - Length: " . strlen($storedMpinHash) . ", Starts with: " . substr($storedMpinHash, 0, 10));

// Use password_verify to verify bcrypt hash (this is how it was stored in verify_mpin_otp.php)
$isValid = password_verify($userMpin, $storedMpinHash);

error_log("[mPIN Verify] password_verify result: " . ($isValid ? 'TRUE (MATCH)' : 'FALSE (MISMATCH)'));

if ($isValid) {
    error_log("[mPIN Verify] SUCCESS - Correct mPIN verified for user {$user_id}");
    echo json_encode(['success' => true, 'message' => 'mPIN verified successfully']);
} else {
    error_log("[mPIN Verify] FAILED - Incorrect mPIN entered for user {$user_id}");
    echo json_encode(['success' => false, 'message' => 'Incorrect mPIN']);
}
?>
