<?php
require_once 'connect.php';
require_once 'encryption_config.php';

header('Content-Type: application/json');

if (isset($_POST['update_password'])) {
    $email = $_POST['email'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    if (empty($email) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    try {
        // Encrypt new password
        $encryptedPassword = encryptPassword($newPassword);

        // Update password in users table
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $encryptedPassword, $email);
        
        if ($stmt->execute()) {
            // Delete from pending_login
            $delStmt = $conn->prepare("DELETE FROM pending_login WHERE email = ?");
            $delStmt->bind_param("s", $email);
            $delStmt->execute();
            $delStmt->close();

            echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update password']);
        }
        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>