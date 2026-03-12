<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get optional date parameter from query string (default to today)
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit;
}

// Get the same NDJSON file path as billing.php (NOT the monthly one)
$ndjson_file = __DIR__ . '/data.ndjson';

// Path to Python script
$python_script = __DIR__ . '/get_daily_consumption.py';

// Check if Python script exists
if (!file_exists($python_script)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Python script not found']);
    exit;
}

// Check if NDJSON file exists (but don't create it - only save_ndjson.php should write)
if (!file_exists($ndjson_file)) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Data collection triggered successfully',
        'data' => []
    ]);
    exit;
}

// Escape paths for shell execution
$python_script_escaped = escapeshellarg($python_script);
$ndjson_escaped = escapeshellarg($ndjson_file);

try {
    // Execute Python script to extract hourly consumption data (READ ONLY)
    // Pass the date parameter to the Python script
    $python_script_escaped = escapeshellarg($python_script);
    $ndjson_escaped = escapeshellarg($ndjson_file);
    $date_param = escapeshellarg($selected_date);
    
    $command = "python {$python_script_escaped} {$ndjson_escaped} {$date_param}";
    $output = shell_exec($command);
    
    if ($output) {
        $data = json_decode($output, true);
        if (is_array($data)) {
            http_response_code(200);
            echo json_encode([
                'success' => true, 
                'message' => 'Data collection triggered successfully',
                'data' => $data
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON response from Python script']);
        }
    } else {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Data collection triggered successfully',
            'data' => []
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

exit;
?>
                'data' => $data
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON response from Python script']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Python script returned no output']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

exit;
?>
