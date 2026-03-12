<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['mpin'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$mpin = trim($data['mpin']);
$user_id = $_SESSION['user_id'];

// STEP 1: Validate mPIN format (4 digits)
if (!preg_match('/^\d{4}$/', $mpin)) {
    error_log("mPIN Disable: Invalid format for user " . $user_id . ". Got: " . $mpin);
    echo json_encode(['success' => false, 'message' => 'Invalid mPIN format (must be 4 digits)']);
    exit;
}

// STEP 2: Fetch user's current mpin hash from database
$stmt = $conn->prepare("SELECT mpin FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    error_log("mPIN Disable: User not found: " . $user_id);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// STEP 3: Check if mPin is stored
if (empty($user['mpin'])) {
    error_log("mPIN Disable: No mpin stored for user " . $user_id);
    echo json_encode(['success' => false, 'message' => 'Admin mode is not enabled']);
    exit;
}

// STEP 4: Check for corrupted data (mpin stored as 0)
if ($user['mpin'] === '0' || $user['mpin'] == 0) {
    error_log("mPIN Disable: CRITICAL - mpin is stored as 0 for user " . $user_id . ". Column type issue detected.");
    echo json_encode(['success' => false, 'message' => 'Database error - mpin data corrupted. Contact support.']);
    exit;
}

error_log("mPIN Disable: Stored mpin hash found. Length: " . strlen($user['mpin']) . ", Starts with: " . substr($user['mpin'], 0, 10));

// STEP 5: Verify the provided mpin matches the stored hash
$verify_result = password_verify($mpin, $user['mpin']);

if (!$verify_result) {
    error_log("mPIN Disable: Verification failed. password_verify returned false for user " . $user_id);
    echo json_encode(['success' => false, 'message' => 'Incorrect mPIN']);
    exit;
}

error_log("mPIN Disable: mPIN verified successfully for user " . $user_id);

// STEP 6: Clear mpin hash from database
$disable_stmt = $conn->prepare("UPDATE users SET mpin = NULL WHERE id = ?");
$disable_stmt->bind_param("i", $user_id);

if (!$disable_stmt->execute()) {
    error_log("mPIN Disable: Failed to clear mpin: " . $disable_stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to disable admin mode']);
    $disable_stmt->close();
    exit;
}

$disable_stmt->close();

error_log("mPIN Disable: mpin cleared successfully for user " . $user_id);

// STEP 7: Now set is_mpin_enabled to 0 (ONLY after mpin is confirmed cleared)
$flag_stmt = $conn->prepare("UPDATE users SET is_mpin_enabled = 0 WHERE id = ?");
$flag_stmt->bind_param("i", $user_id);

if (!$flag_stmt->execute()) {
    error_log("mPIN Disable: Failed to set is_mpin_enabled to 0: " . $flag_stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to update admin mode flag']);
    $flag_stmt->close();
    exit;
}

$flag_stmt->close();

// STEP 8: Verify the changes
$verify_stmt = $conn->prepare("SELECT mpin, is_mpin_enabled FROM users WHERE id = ?");
$verify_stmt->bind_param("i", $user_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();
$verify_row = $verify_result->fetch_assoc();
$verify_stmt->close();

if (!empty($verify_row['mpin']) || $verify_row['is_mpin_enabled'] != 0) {
    error_log("mPIN Disable: Verification failed. mpin: " . (!empty($verify_row['mpin']) ? "NOT clear" : "clear") . ", is_mpin_enabled: " . $verify_row['is_mpin_enabled']);
    echo json_encode(['success' => false, 'message' => 'Verification failed']);
    exit;
}

error_log("mPIN Disable: Admin mode disabled successfully for user " . $user_id);

echo json_encode(['success' => true, 'message' => 'Admin mode disabled successfully']);
?>
