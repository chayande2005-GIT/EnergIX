<?php
session_start();
require_once 'connect.php';

// Set response header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['profile_picture'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit;
}

$file = $_FILES['profile_picture'];
$user_id = $_SESSION['user_id'];

// Validate file
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
$max_size = 5 * 1024 * 1024; // 5MB

// Check file type
if (!in_array($file['type'], $allowed_types)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
    exit;
}

// Check file size
if ($file['size'] > $max_size) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
    exit;
}

// Check for upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Upload failed with error code: ' . $file['error']]);
    exit;
}

// Create upload directory if it doesn't exist
$upload_dir = 'uploads/profiles/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }
}

// Generate file path (use jpg extension for consistency)
$file_path = $upload_dir . $user_id . '.jpg';

// If file exists, delete it first
if (file_exists($file_path)) {
    unlink($file_path);
}

// Handle different image types and convert to JPG
$image = null;
$mime_type = $file['type'];

try {
    // Load image based on type
    if ($mime_type === 'image/jpeg' || $mime_type === 'image/jpg') {
        $image = imagecreatefromjpeg($file['tmp_name']);
    } elseif ($mime_type === 'image/png') {
        $image = imagecreatefrompng($file['tmp_name']);
    } elseif ($mime_type === 'image/gif') {
        $image = imagecreatefromgif($file['tmp_name']);
    }

    if (!$image) {
        throw new Exception('Failed to load image');
    }

    // Save as JPEG
    if (!imagejpeg($image, $file_path, 90)) {
        throw new Exception('Failed to save image');
    }

    // Free up memory
    imagedestroy($image);

    // Verify file was created
    if (!file_exists($file_path)) {
        throw new Exception('File was not saved properly');
    }

    // Set proper permissions
    chmod($file_path, 0644);

    // Return success response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Profile picture uploaded successfully',
        'image_path' => $file_path
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit;
}
?>
