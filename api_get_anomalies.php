<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$last_hours = isset($_GET['hours']) ? intval($_GET['hours']) : 72; // Default: last 72 hours

/**
 * Fetch hourly energy data from NDJSON files or database
 * Returns array of [energy_values, timestamps]
 */
function get_energy_data_for_anomaly_detection($user_id, $last_hours = 72) {
    global $conn;
    
    // Calculate date range
    $now = time();
    $start_time = $now - ($last_hours * 3600);
    
    // Read from NDJSON files
    $current_date = new DateTime();
    $energy_values = [];
    $timestamps = [];
    
    // Go back through months to collect data
    for ($i = 0; $i < $last_hours; $i++) {
        $check_time = $now - ($i * 3600);
        $check_date = new DateTime();
        $check_date->setTimestamp($check_time);
        
        $month_name = $check_date->format('B'); // e.g., "February"
        $year = $check_date->format('Y');
        $filename = __DIR__ . "/data_{$month_name}_{$year}.ndjson";
        
        if (!file_exists($filename)) {
            continue;
        }
        
        // Read NDJSON file
        $lines = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            continue;
        }
        
        // Find readings in this hour
        $hour_start = strtotime($check_date->format('Y-m-d H:00:00'));
        $hour_end = $hour_start + 3600;
        $hour_energy = null;
        
        foreach (array_reverse($lines) as $line) {
            $data = json_decode($line, true);
            if (!$data || !isset($data['timestamp'])) {
                continue;
            }
            
            if ($data['timestamp'] >= $hour_start && $data['timestamp'] < $hour_end) {
                $hour_energy = $data['energy'] ?? 0;
                break;
            }
        }
        
        if ($hour_energy !== null) {
            array_unshift($energy_values, floatval($hour_energy));
            array_unshift($timestamps, $hour_start);
        }
    }
    
    return [$energy_values, $timestamps];
}

/**
 * Call Python anomaly detection script
 */
function detect_anomalies_python($energy_values, $timestamps, $last_hours) {
    // Prepare input for Python script
    $input = json_encode([
        'energy_values' => array_values($energy_values),
        'timestamps' => array_values($timestamps),
        'last_hours' => $last_hours
    ]);
    
    // Call Python script
    $cmd = sprintf(
        '%s -u "%s" %s',
        escapeshellarg(PYTHON_EXECUTABLE),
        escapeshellarg(__DIR__ . '/ai_anomaly_detection.py'),
        ''
    );
    
    $process = proc_open(
        $cmd,
        [
            0 => ['pipe', 'r'],   // stdin
            1 => ['pipe', 'w'],   // stdout
            2 => ['pipe', 'w']    // stderr
        ],
        $pipes
    );
    
    if (!is_resource($process)) {
        return null;
    }
    
    // Send data to script
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    
    // Get output
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    
    if ($error) {
        error_log("Anomaly Detection Error: " . $error);
        return null;
    }
    
    return json_decode($output, true);
}

/**
 * Store anomalies in database
 */
function store_anomalies($user_id, $anomalies) {
    global $conn;
    
    if (!$anomalies || empty($anomalies['anomalies'])) {
        return;
    }
    
    foreach ($anomalies['anomalies'] as $anomaly) {
        // Check if this anomaly already exists
        $stmt = $conn->prepare("
            SELECT id FROM anomaly_alerts 
            WHERE user_id = ? AND timestamp = ? AND anomaly_type = ?
            LIMIT 1
        ");
        $stmt->bind_param("iis", $user_id, $anomaly['timestamp'], $anomaly['anomaly_type']);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        if ($result->num_rows === 0) {
            // Insert new anomaly
            $stmt = $conn->prepare("
                INSERT INTO anomaly_alerts 
                (user_id, alert_date, alert_hour, timestamp, actual_kwh, expected_kwh, z_score, anomaly_type, severity, explanation)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $alert_date = date('Y-m-d', $anomaly['timestamp']);
            $alert_hour = intval($anomaly['hour']);
            
            $stmt->bind_param(
                "isilddisis",
                $user_id,
                $alert_date,
                $alert_hour,
                $anomaly['timestamp'],
                $anomaly['actual_kwh'],
                $anomaly['expected_kwh'],
                $anomaly['z_score'],
                $anomaly['anomaly_type'],
                $anomaly['severity'],
                $anomaly['explanation']
            );
            
            $stmt->execute();
            $stmt->close();
        }
    }
    
    // Store sustained anomalies
    if (!empty($anomalies['sustained_anomalies'])) {
        foreach ($anomalies['sustained_anomalies'] as $sustained) {
            $stmt = $conn->prepare("
                INSERT INTO sustained_anomalies
                (user_id, anomaly_date, start_hour, end_hour, duration_hours, severity, explanation)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param(
                "isiiis",
                $user_id,
                $sustained['date'],
                $sustained['start_hour'],
                $sustained['end_hour'],
                $sustained['duration_hours'],
                $sustained['severity'],
                $sustained['explanation']
            );
            
            $stmt->execute();
            $stmt->close();
        }
    }
}

/**
 * Fetch recent anomalies from database
 */
function get_recent_anomalies($user_id, $limit = 10) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            id, alert_date, alert_hour, actual_kwh, expected_kwh, 
            z_score, anomaly_type, severity, explanation, acknowledged
        FROM anomaly_alerts
        WHERE user_id = ? AND acknowledged = FALSE
        ORDER BY severity DESC, created_at DESC
        LIMIT ?
    ");
    
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $anomalies = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $anomalies;
}

// Determine Python executable path
$python_executable = 'python3';
if (PHP_OS_FAMILY === 'Windows') {
    $python_executable = __DIR__ . '\\.venv\\Scripts\\python.exe';
    if (!file_exists($python_executable)) {
        $python_executable = 'python';
    }
}
define('PYTHON_EXECUTABLE', $python_executable);

// Main API logic
header('Content-Type: application/json');

try {
    // Get energy data
    list($energy_values, $timestamps) = get_energy_data_for_anomaly_detection($user_id, $last_hours);
    
    if (empty($energy_values)) {
        echo json_encode([
            'status' => 'success',
            'anomalies' => [],
            'message' => 'No anomalies detected. Insufficient data.',
            'data_points' => 0
        ]);
        exit;
    }
    
    // Run anomaly detection
    $anomalies = detect_anomalies_python($energy_values, $timestamps, $last_hours);
    
    if (!$anomalies) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Anomaly detection failed'
        ]);
        exit;
    }
    
    // Store anomalies in database
    store_anomalies($user_id, $anomalies);
    
    // Fetch recent unacknowledged anomalies
    $recent_anomalies = get_recent_anomalies($user_id, 10);
    
    echo json_encode([
        'status' => 'success',
        'total_detected' => $anomalies['total_anomalies'] ?? 0,
        'anomalies' => $recent_anomalies,
        'summary' => [
            'total_anomalies' => $anomalies['total_anomalies'] ?? 0,
            'total_sustained' => $anomalies['total_sustained'] ?? 0,
            'last_hours_analyzed' => $last_hours,
            'detection_timestamp' => $anomalies['timestamp'] ?? date('c')
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Anomaly API Error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal server error'
    ]);
}
?>
