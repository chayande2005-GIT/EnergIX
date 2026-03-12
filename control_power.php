<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
error_log("[POWER CONTROL] User {$user_id} attempting power control");

// Get the requested state from POST body
$input = json_decode(file_get_contents('php://input'), true);
$state = $input['state'] ?? null;

if (!$state || !in_array($state, ['on', 'off'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid state: ' . $state]);
    exit;
}

error_log("[POWER CONTROL] Requested state: {$state}");

// Get current month's file
$monthYear = date('F_Y');
$fn = __DIR__ . '/data_' . $monthYear . '.ndjson';

// Fallback to data.ndjson if month file doesn't exist
if (!file_exists($fn)) {
    $fn = __DIR__ . '/data.ndjson';
}

if (!file_exists($fn)) {
    error_log("[POWER CONTROL ERROR] Data file not found: {$fn}");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Data file not found: ' . basename($fn)]);
    exit;
}

// Read last line
$lines = file($fn, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (empty($lines)) {
    error_log("[POWER CONTROL ERROR] No data in file: {$fn}");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'No data in file']);
    exit;
}

$last_line = end($lines);
$lastData = json_decode($last_line, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("[POWER CONTROL ERROR] Invalid JSON in last line: " . json_last_error_msg());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Invalid last data']);
    exit;
}

error_log("[POWER CONTROL] Last data power state: " . $lastData['power']);

// Update power state to 1 (on) or 0 (off)
$lastData['power'] = ($state === 'on') ? 1 : 0;
$lastData['timestamp'] = time();

error_log("[POWER CONTROL] New power state: " . $lastData['power'] . " at " . $lastData['timestamp']);

// Append new line to file
$newLine = json_encode($lastData) . PHP_EOL;
$written = file_put_contents($fn, $newLine, FILE_APPEND | LOCK_EX);

if ($written === false) {
    error_log("[POWER CONTROL ERROR] Failed to write to file: {$fn}");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update data file']);
    exit;
}

error_log("[POWER CONTROL SUCCESS] Wrote {$written} bytes to {$fn}");

// Also create a relay command file for ESP32 to read
$command = ($state === 'on') ? 'power_on' : 'power_off';
$relayCommandFile = __DIR__ . '/relay_command.json';
$relayCommandData = json_encode(['command' => $command, 'ts' => time()]);
$relayCommandWritten = file_put_contents($relayCommandFile, $relayCommandData);

if ($relayCommandWritten === false) {
    error_log("[POWER CONTROL WARNING] Failed to write relay command file");
} else {
    error_log("[POWER CONTROL] Relay command created: {$command}");
}

// Persist desired state for recovery/polling
$relayStateFile = __DIR__ . '/relay_state.json';
$relayState = [];
if (file_exists($relayStateFile)) {
    $relayState = json_decode(file_get_contents($relayStateFile), true) ?: [];
}
$relayState['power'] = $state;
$relayState['updated_at'] = time();
file_put_contents($relayStateFile, json_encode($relayState));
error_log("[POWER CONTROL] Relay state persisted: " . json_encode($relayState));

echo json_encode(['success' => true, 'message' => "Power control set to $state", 'file' => basename($fn), 'command' => $command]);
?>
