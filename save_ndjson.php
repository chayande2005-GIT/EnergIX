<?php
/**
 * save_ndjson.php - Saves energy consumption readings to monthly NDJSON files
 * 
 * This file receives JSON body and appends it as a newline to the current month's data file.
 * A new file is created automatically on the 1st of each month (e.g., data_February_2026.ndjson).
 * All consumption data for that month is stored in that month's file.
 * 
 * File naming convention: data_MonthName_Year.ndjson
 * Example: data_February_2026.ndjson, data_March_2026.ndjson
 * 
 * WARNING: Only this file should write to the monthly data files.
 * No other files should modify the data files.
 */

$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'empty body']);
    exit;
}

// Validate that $raw is JSON
$json = json_decode($raw);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'invalid json']);
    exit;
}

// Create filename based on current month and year
// New file created automatically on the 1st of each month
$monthYear = date('F_Y'); // e.g., "February_2026"
$fn = __DIR__ . '/data_' . $monthYear . '.ndjson';

// Append to NDJSON file with file locking to prevent corruption
$res = file_put_contents($fn, trim($raw) . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($res === false) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'write failed']);
} else {
    echo json_encode([
        'status'=>'ok',
        'msg'=>'Energy reading recorded',
        'file'=>basename($fn),
        'timestamp'=>date('Y-m-d H:i:s')
    ]);
}
?>