<?php
// get_power_state.php
// Returns the current desired power state from the latest NDJSON data
// ESP32 polls this endpoint to determine whether the relay should be ON or OFF

header('Content-Type: application/json');

// Get current month's file
$monthYear = date('F_Y');
$fn = __DIR__ . '/data_' . $monthYear . '.ndjson';

// Fallback to data.ndjson if month file doesn't exist
if (!file_exists($fn)) {
    $fn = __DIR__ . '/data.ndjson';
}

if (!file_exists($fn)) {
    http_response_code(404);
    echo json_encode(['error' => 'Data file not found', 'power' => 0]);
    exit;
}

// Read last line
$lines = file($fn, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (empty($lines)) {
    http_response_code(404);
    echo json_encode(['error' => 'No data in file', 'power' => 0]);
    exit;
}

$last_line = end($lines);
$data = json_decode($last_line, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid JSON data', 'power' => 0]);
    exit;
}

// Extract power state (1 = ON, 0 = OFF)
$powerState = isset($data['power']) ? intval($data['power']) : 0;

// Return the power state
http_response_code(200);
echo json_encode([
    'power' => $powerState,
    'power_state' => $powerState === 1 ? 'ON' : 'OFF',
    'timestamp' => $data['timestamp'] ?? time(),
    'message' => 'Current power state from server'
]);
?>
