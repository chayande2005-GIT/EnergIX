<?php
require_once 'connect.php';

header('Content-Type: application/json');

if (isset($_POST['check_user'])) {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';

    $email = trim($email);
    $phone = trim($phone);

    // Check if email or phone already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
    $stmt->bind_param("ss", $email, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['exists' => true]);
    } else {
        echo json_encode(['exists' => false]);
    }

    $stmt->close();
} else {
    echo json_encode(['exists' => false]);
}
exit;
?>