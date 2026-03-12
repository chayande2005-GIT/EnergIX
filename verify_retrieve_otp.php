<?php
header('Content-Type: application/json');

require_once 'connect.php';

if (isset($_POST['verify_retrieve_otp'])) {
    $otp = $_POST['otp'] ?? '';
    $email = $_POST['email'] ?? '';

    if (empty($otp) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    // Get pending login for password reset
    $stmt = $conn->prepare("SELECT id, login_otp, login_otp_expiry FROM pending_login WHERE email = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending = $result->fetch_assoc();
    $stmt->close();

    if (!$pending) {
        echo json_encode(['success' => false, 'message' => 'No pending reset found']);
        exit;
    }

    // Check OTP expiry
    $current_time = new DateTime();
    $expiry_time = new DateTime($pending['login_otp_expiry']);

    if ($current_time > $expiry_time) {
        echo json_encode(['success' => false, 'message' => 'OTP has expired']);
        exit;
    }

    // Verify OTP
    if ($otp !== $pending['login_otp']) {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
        exit;
    }

    // OTP verified
    echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>
