<?php
session_start();
require_once 'connect.php';
require_once 'session_token_manager.php';

header('Content-Type: application/json');

$response = [
    'logged_in' => false,
    'user_id' => null,
    'username' => null,
    'email' => null
];

// Check if user has active PHP session
if (isset($_SESSION['user_id'])) {
    $response['logged_in'] = true;
    $response['user_id'] = $_SESSION['user_id'];
    $response['username'] = $_SESSION['username'] ?? null;
    $response['email'] = $_SESSION['email'] ?? null;
    echo json_encode($response);
    exit;
}

// Check if user has valid persistent token
$token = $_POST['token'] ?? $_GET['token'] ?? null;
if ($token) {
    $validation = $token_manager->validateToken($token);

    if ($validation['valid']) {
        // Restore PHP session from token
        $user_id = $validation['user_id'];

        // Fetch user data to restore session
        $stmt = $conn->prepare("SELECT id, username, email FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            $response['logged_in'] = true;
            $response['user_id'] = $user['id'];
            $response['username'] = $user['username'];
            $response['email'] = $user['email'];
            $response['restored_from_token'] = true;

            // Include expiration time for frontend
            if (isset($validation['expires_in_seconds'])) {
                $response['expires_in_seconds'] = $validation['expires_in_seconds'];
            }

            echo json_encode($response);
            exit;
        }
    } elseif (isset($validation['expired']) && $validation['expired']) {
        echo json_encode([
            'logged_in' => false,
            'expired' => true,
            'message' => 'Session expired'
        ]);
        exit;
    }
}

// No valid session or token
echo json_encode($response);
exit;
?>