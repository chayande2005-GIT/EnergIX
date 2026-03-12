<?php
session_start();
require_once 'connect.php';
require_once 'encryption_config.php';

header('Content-Type: application/json');

if (isset($_POST['verify_otp'])) {
    $otp = $_POST['otp'] ?? '';
    $email = $_POST['email'] ?? '';

    if (empty($otp) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    // Get pending registration
    $stmt = $conn->prepare("SELECT id, username, password, phone, reg_otp, reg_otp_expiry FROM pending_registration WHERE email = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending = $result->fetch_assoc();
    $stmt->close();

    if (!$pending) {
        echo json_encode(['success' => false, 'message' => 'No pending registration found']);
        exit;
    }

    // Check OTP expiry
    $current_time = new DateTime();
    $expiry_time = new DateTime($pending['reg_otp_expiry']);

    if ($current_time > $expiry_time) {
        echo json_encode(['success' => false, 'message' => 'OTP has expired']);
        exit;
    }

    // Verify OTP
    if ($otp !== $pending['reg_otp']) {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP']);
        exit;
    }

    // OTP verified - move to users table
    try {
        $insertStmt = $conn->prepare("INSERT INTO users (username, email, phone, password) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("ssss", $pending['username'], $email, $pending['phone'], $pending['password']);

        if ($insertStmt->execute()) {
            $user_id = $conn->insert_id;
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $pending['username'];
            $_SESSION['email'] = $email;

            // Delete from pending_registration
            $delStmt = $conn->prepare("DELETE FROM pending_registration WHERE email = ?");
            $delStmt->bind_param("s", $email);
            $delStmt->execute();
            $delStmt->close();

            echo json_encode(['success' => true, 'message' => 'Registration successful']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Registration failed']);
        }
        $insertStmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>