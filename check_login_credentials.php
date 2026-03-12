<?php
require_once 'connect.php';
require_once 'encryption_config.php';

header('Content-Type: application/json');

if (isset($_POST['check_login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    // Check if user exists
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        // User not found
        echo json_encode(['success' => false, 'message' => 'user_not_found']);
        exit;
    }

    // User found, verify password
    if (!verifyPassword($password, $user['password'])) {
        // Password doesn't match
        echo json_encode(['success' => false, 'message' => 'invalid_password']);
        exit;
    }

    // Both email and password match
    echo json_encode(['success' => true, 'message' => 'credentials_valid']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>