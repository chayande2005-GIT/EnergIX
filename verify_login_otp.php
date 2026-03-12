<?php
session_start();
require_once 'connect.php';
require_once 'encryption_config.php';
require_once 'session_token_manager.php';

header('Content-Type: application/json');

if (isset($_POST['verify_login_otp'])) {
    $otp = $_POST['otp'] ?? '';
    $email = $_POST['email'] ?? '';

    if (empty($otp) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    // Get pending login
    $stmt = $conn->prepare("SELECT id, username, login_otp, login_otp_expiry FROM pending_login WHERE email = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending = $result->fetch_assoc();
    $stmt->close();

    if (!$pending) {
        echo json_encode(['success' => false, 'message' => 'No pending login found']);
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

    // OTP verified - fetch user from users table and set session
    try {
        $userStmt = $conn->prepare("SELECT id, username, email FROM users WHERE email = ?");
        $userStmt->bind_param("s", $email);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $user = $userResult->fetch_assoc();
        $userStmt->close();

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            // Generate persistent session token
            $browser_id = $_POST['browser_id'] ?? bin2hex(random_bytes(16));
            $token_result = $token_manager->generateToken($user['id'], $browser_id);

            if ($token_result['success']) {
                // Delete from pending_login
                $delStmt = $conn->prepare("DELETE FROM pending_login WHERE email = ?");
                $delStmt->bind_param("s", $email);
                $delStmt->execute();
                $delStmt->close();

                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'token' => $token_result['token'],
                    'expires_in' => $token_result['expires_in_seconds'],
                    'browser_id' => $browser_id
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to create session token',
                    'error' => $token_result['error']
                ]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>