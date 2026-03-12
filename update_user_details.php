<?php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get the data from POST request
$gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
$state = isset($_POST['state']) ? trim($_POST['state']) : '';
$city = isset($_POST['city']) ? trim($_POST['city']) : '';
$dist = isset($_POST['dist']) ? trim($_POST['dist']) : '';
$pin = isset($_POST['pin']) ? trim($_POST['pin']) : '';

// Clean empty values to NULL for database
$gender = $gender === '' ? null : $gender;
$state = $state === '' ? null : $state;
$city = $city === '' ? null : $city;
$dist = $dist === '' ? null : $dist;
$pin = $pin === '' ? null : $pin;

// Validate PIN format if provided
if ($pin !== null) {
    if (!preg_match('/^[0-9]{6}$/', $pin)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid PIN format']);
        exit;
    }
}

// Update user details in database
$stmt = $conn->prepare("UPDATE users SET gender = ?, state = ?, city = ?, dist = ?, pin = ? WHERE id = ?");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("sssssi", $gender, $state, $city, $dist, $pin, $user_id);

if ($stmt->execute()) {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Details updated successfully']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update details: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
