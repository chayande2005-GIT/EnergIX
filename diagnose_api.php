<?php
/**
 * Simple Chatbot Diagnostic
 * Directly shows errors without suppression
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

require_once 'connect.php';

// Enable all error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    // Test 1: Check Python
    $test_cmd = 'python --version 2>&1';
    $python_output = shell_exec($test_cmd);

    // Test 2: Check script file
    $script_path = __DIR__ . '/ai_energy_chat.py';
    $script_exists = file_exists($script_path);

    // Test 3: Try calling the Python script
    $test_data = json_encode([
        'daily_consumption' => 45.5,
        'daily_average' => 38.2,
        'highest_hour' => 22,
        'highest_consumption' => 8.5
    ]);

    $test_message = "Test message";
    $cmd = 'python "' . $script_path . '" ' .
           escapeshellarg($test_data) . ' ' .
           escapeshellarg($test_message) . ' 2>&1';

    $output = shell_exec($cmd);

    // Return diagnostics
    $result = [
        'status' => 'diagnostic',
        'python_version' => trim($python_output),
        'script_exists' => $script_exists,
        'script_path' => $script_path,
        'python_output' => $output ? substr($output, 0, 500) : 'NO OUTPUT',
        'full_command' => $cmd,
        'database_connected' => $conn ? true : false,
    ];

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
