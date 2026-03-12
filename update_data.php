<?php
// update_data.php
// Returns latest data from current month's NDJSON file

$current_month = date('F_Y'); // e.g., "February_2026"
$fn = __DIR__ . '/data_' . $current_month . '.ndjson';

// Fallback to data.ndjson if month file doesn't exist
if (!file_exists($fn)) {
    $fn = __DIR__ . '/data.ndjson';
}

if (!file_exists($fn)) {
    http_response_code(404);
    echo json_encode(['error' => 'No data file found']);
    exit;
}

$lines = file($fn, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (empty($lines)) {
    http_response_code(404);
    echo json_encode(['error' => 'No data']);
    exit;
}

$last_line = end($lines);
$data = json_decode($last_line, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid data']);
    exit;
}

header('Content-Type: application/json');
echo json_encode([
    'voltage' => floatval($data['voltage'] ?? 0),
    'current' => floatval($data['current'] ?? 0),
    'power' => floatval($data['power'] ?? 0),
    'energy' => floatval($data['energy'] ?? 0),
    'timestamp' => intval($data['timestamp'] ?? time()),
    'frequency' => floatval($data['freq'] ?? 50)
]);
?>
