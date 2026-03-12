<?php
// get_consumption_data.php
// Retrieves hourly consumption data for a specific date
// Automatically finds the correct month's NDJSON file

session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

header('Content-Type: application/json');

$selected_date = $_GET['date'] ?? date('Y-m-d');

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    echo json_encode(['error' => 'Invalid date format']);
    exit;
}

try {
    // Parse the selected date to determine month and year
    $dateObj = DateTime::createFromFormat('Y-m-d', $selected_date);
    if (!$dateObj) {
        echo json_encode(['error' => 'Invalid date']);
        exit;
    }
    
    $month = $dateObj->format('F');      // e.g., "February"
    $year = $dateObj->format('Y');       // e.g., "2026"
    $monthYear = $dateObj->format('F_Y'); // e.g., "February_2026"
    
    // Determine which NDJSON file to use
    $ndjsonFile = __DIR__ . '/data_' . $monthYear . '.ndjson';
    
    // Fallback to data.ndjson if month file doesn't exist
    if (!file_exists($ndjsonFile)) {
        $ndjsonFile = __DIR__ . '/data.ndjson';
    }
    
    // Check if any data file exists
    if (!file_exists($ndjsonFile)) {
        echo json_encode([
            'date' => $selected_date,
            'month' => $month,
            'year' => $year,
            'data' => [],
            'message' => 'No data file found'
        ]);
        exit;
    }
    
    // Execute Python script to get hourly consumption
    $pythonScript = __DIR__ . '/get_daily_consumption.py';
    
    if (!file_exists($pythonScript)) {
        echo json_encode([
            'error' => 'Python script not found',
            'data' => []
        ]);
        exit;
    }
    
    // Run Python script with the correct file and date
    $pythonScriptEscaped = escapeshellarg($pythonScript);
    $ndjsonEscaped = escapeshellarg($ndjsonFile);
    $dateEscaped = escapeshellarg($selected_date);
    
    $command = "python {$pythonScriptEscaped} {$ndjsonEscaped} {$dateEscaped}";
    $output = shell_exec($command);
    
    if ($output === null || $output === '') {
        echo json_encode([
            'date' => $selected_date,
            'month' => $month,
            'year' => $year,
            'data' => [],
            'message' => 'No output from Python script'
        ]);
        exit;
    }
    
    $hourly_data = json_decode($output, true);
    
    if (!is_array($hourly_data)) {
        echo json_encode([
            'date' => $selected_date,
            'month' => $month,
            'year' => $year,
            'data' => [],
            'message' => 'Invalid output from Python script'
        ]);
        exit;
    }
    
    // Return success response with all data
    echo json_encode([
        'success' => true,
        'date' => $selected_date,
        'month' => $month,
        'year' => $year,
        'ndjson_file' => basename($ndjsonFile),
        'data' => $hourly_data
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
