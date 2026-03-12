<?php
require_once 'connect.php';

try {
    // Add current_location column if it doesn't exist
    $sql = "ALTER TABLE users ADD COLUMN IF NOT EXISTS current_location VARCHAR(500) DEFAULT NULL COMMENT 'Stores latitude,longitude format'";
    
    if ($conn->query($sql) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'Column added successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
$conn->close();
?>
