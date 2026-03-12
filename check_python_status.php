<?php
// check_python_status.php
// Check if monitor_ndjson.py is running

$isRunning = false;

// Check for Python process running monitor_ndjson.py
$output = shell_exec('tasklist /FI "IMAGENAME eq python.exe" 2>&1');

if ($output && strpos($output, 'python.exe') !== false) {
    // Python is running, now check if it's our script by checking for listening ports
    // Alternative: check if the Socket.IO server is responding on port 5000
    $connection = @fsockopen('127.0.0.1', 5000, $errno, $errstr, 1);
    if ($connection) {
        fclose($connection);
        $isRunning = true;
    }
}

header('Content-Type: application/json');
echo json_encode(['running' => $isRunning]);
?>