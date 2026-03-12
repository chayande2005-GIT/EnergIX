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

if (!$data || empty($data['otp']) || empty($data['mpin'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$otp = $data['otp'];
$mpin = trim($data['mpin']);
$user_id = $_SESSION['user_id'];

// STEP 1: Validate OTP matches
if (!isset($_SESSION['mpin_otp']) || $_SESSION['mpin_otp'] !== $otp) {
    error_log("mPIN Setup: OTP mismatch. Expected: " . ($_SESSION['mpin_otp'] ?? 'NONE') . ", Got: " . $otp);
    echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
    exit;
}

// STEP 2: Check if OTP has expired (5 minutes)
if (time() - $_SESSION['mpin_otp_time'] > 300) {
    error_log("mPIN Setup: OTP expired. Age: " . (time() - $_SESSION['mpin_otp_time']) . " seconds");
    echo json_encode(['success' => false, 'message' => 'OTP has expired']);
    exit;
}

// STEP 3: Verify user matches
if ($_SESSION['mpin_otp_user'] !== $user_id) {
    error_log("mPIN Setup: User mismatch. Expected: " . $_SESSION['mpin_otp_user'] . ", Got: " . $user_id);
    echo json_encode(['success' => false, 'message' => 'User mismatch']);
    exit;
}

// STEP 4: Validate mPIN format (4 digits)
if (!preg_match('/^\d{4}$/', $mpin)) {
    error_log("mPIN Setup: Invalid format. Got: " . $mpin);
    echo json_encode(['success' => false, 'message' => 'Invalid mPIN format (must be 4 digits)']);
    exit;
}

// STEP 5: Hash the mPIN using bcrypt
$hashed_mpin = password_hash($mpin, PASSWORD_BCRYPT);

if ($hashed_mpin === false) {
    error_log("mPIN Setup: Failed to create hash for user " . $user_id);
    echo json_encode(['success' => false, 'message' => 'Failed to create encryption']);
    exit;
}

error_log("mPIN Setup: Hash created. Length: " . strlen($hashed_mpin) . ", Starts with: " . substr($hashed_mpin, 0, 10));

// STEP 6: Verify the hash works correctly
if (!password_verify($mpin, $hashed_mpin)) {
    error_log("mPIN Setup: Hash verification failed (password_verify test)");
    echo json_encode(['success' => false, 'message' => 'Hash verification failed']);
    exit;
}

error_log("mPIN Setup: Hash verified successfully with password_verify");

// STEP 7: Store mpin hash in database (WITHOUT setting is_mpin_enabled yet)
$stmt = $conn->prepare("UPDATE users SET mpin = ? WHERE id = ?");
if (!$stmt) {
    error_log("mPIN Setup: Failed to prepare UPDATE statement: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt->bind_param("si", $hashed_mpin, $user_id);

if (!$stmt->execute()) {
    error_log("mPIN Setup: UPDATE execution failed: " . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to store mPIN']);
    $stmt->close();
    exit;
}

$affected = $stmt->affected_rows;
$stmt->close();

error_log("mPIN Setup: UPDATE executed. Affected rows: " . $affected . ", Hash length: " . strlen($hashed_mpin));

// STEP 8: Immediately verify the hash was actually stored in the database
$verify_stmt = $conn->prepare("SELECT mpin FROM users WHERE id = ?");
if (!$verify_stmt) {
    error_log("mPIN Setup: Failed to prepare verification statement: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database error during verification']);
    exit;
}

$verify_stmt->bind_param("i", $user_id);
if (!$verify_stmt->execute()) {
    error_log("mPIN Setup: Verification query failed: " . $verify_stmt->error);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    $verify_stmt->close();
    exit;
}

$verify_result = $verify_stmt->get_result();
$verify_row = $verify_result->fetch_assoc();
$verify_stmt->close();

if (!$verify_row) {
    error_log("mPIN Setup: User record not found after storage attempt");
    echo json_encode(['success' => false, 'message' => 'User record not found']);
    exit;
}

error_log("mPIN Setup: Verification query returned. Stored mpin length: " . strlen($verify_row['mpin'] ?? '') . ", Value: " . substr($verify_row['mpin'] ?? '', 0, 20) . "...");

// STEP 9: Check if the stored value is corrupted (converted to 0)
if ($verify_row['mpin'] === '0' || $verify_row['mpin'] == 0) {
    error_log("mPIN Setup: CRITICAL - mpin stored as 0! The database column is likely NUMERIC type, not VARCHAR(255).");
    echo json_encode(['success' => false, 'message' => 'Database column error - mpin column is NUMERIC type instead of VARCHAR. Please run fix_mpin_column.php']);
    exit;
}

// STEP 10: Check if mpin was actually stored (not NULL)
if (empty($verify_row['mpin'])) {
    error_log("mPIN Setup: mpin is NULL/empty after storage - UPDATE might not have worked. Affected rows: " . $affected);
    echo json_encode(['success' => false, 'message' => 'Failed to store mPIN in database']);
    exit;
}

// STEP 11: Verify the stored hash is a valid bcrypt hash
if (strlen($verify_row['mpin']) !== 60 || strpos($verify_row['mpin'], '$2y$') !== 0) {
    error_log("mPIN Setup: Stored hash doesn't look like a valid bcrypt hash. Length: " . strlen($verify_row['mpin']) . ", Starts with: " . substr($verify_row['mpin'], 0, 10));
    echo json_encode(['success' => false, 'message' => 'Invalid hash format stored']);
    exit;
}

// STEP 12: Verify the stored hash works with password_verify
if (!password_verify($mpin, $verify_row['mpin'])) {
    error_log("mPIN Setup: Stored hash failed password_verify test");
    echo json_encode(['success' => false, 'message' => 'Hash verification failed']);
    exit;
}

error_log("mPIN Setup: Hash successfully stored and verified. Ready to enable admin mode flag.");

// STEP 13: NOW set is_mpin_enabled to 1 (ONLY after hash is confirmed stored and verified)
$enable_stmt = $conn->prepare("UPDATE users SET is_mpin_enabled = 1 WHERE id = ?");
if (!$enable_stmt) {
    error_log("mPIN Setup: Failed to prepare is_mpin_enabled UPDATE: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$enable_stmt->bind_param("i", $user_id);

if (!$enable_stmt->execute()) {
    error_log("mPIN Setup: Failed to set is_mpin_enabled: " . $enable_stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to enable admin mode flag']);
    $enable_stmt->close();
    exit;
}

$enable_stmt->close();

// STEP 14: Final verification - confirm both mpin is stored AND is_mpin_enabled is 1
$final_verify = $conn->prepare("SELECT mpin, is_mpin_enabled FROM users WHERE id = ?");
if (!$final_verify) {
    error_log("mPIN Setup: Failed to prepare final verification: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$final_verify->bind_param("i", $user_id);
$final_verify->execute();
$final_result = $final_verify->get_result();
$final_row = $final_result->fetch_assoc();
$final_verify->close();

if (!$final_row || empty($final_row['mpin']) || $final_row['is_mpin_enabled'] != 1) {
    error_log("mPIN Setup: Final verification failed. mpin exists: " . (!empty($final_row['mpin']) ? "yes" : "no") . ", is_mpin_enabled: " . ($final_row['is_mpin_enabled'] ?? 'NULL'));
    echo json_encode(['success' => false, 'message' => 'Verification failed - database state incorrect']);
    exit;
}

error_log("mPIN Setup: Admin mode enabled successfully for user " . $user_id . ". mpin stored ✓, is_mpin_enabled=1 ✓");

// STEP 15: Clear OTP from session
unset($_SESSION['mpin_otp']);
unset($_SESSION['mpin_otp_time']);
unset($_SESSION['mpin_otp_user']);

echo json_encode(['success' => true, 'message' => 'Admin mode enabled successfully']);
?>

