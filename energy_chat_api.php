<?php
/**
 * Energy Chat API v2 - Simplified and Robust
 * Fixed version with better error handling and logging
 */

// Initialize
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
require_once 'connect.php';

header('Content-Type: application/json');

// Log file for debugging
$log_file = __DIR__ . '/logs/chatbot_api.log';
if (!is_dir(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

/**
 * Log messages to file
 */
function log_message($msg) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $msg\n", FILE_APPEND);
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

try {
    log_message("=== Request: action=$action, user_id=$user_id ===");

    if ($action === 'chat') {
        // Get input
        $json_input = file_get_contents('php://input');
        log_message("Raw input: " . substr($json_input, 0, 200));

        $input = json_decode($json_input, true);
        if (!$input) {
            throw new Exception("Invalid JSON input");
        }

        $message = $input['message'] ?? '';
        if (empty($message)) {
            throw new Exception("Message is required");
        }

        log_message("Message: $message");

        // Get energy data
        $energy_data = getEnergyData($user_id);
        log_message("Energy data: " . json_encode($energy_data));

        // Try AI response
        $ai_response = getAIResponse($message, $energy_data);
        log_message("AI response: " . substr(json_encode($ai_response), 0, 300));

        // Save to database
        saveChat($user_id, $message, $ai_response['response']);

        // Return response
        $ai_response['user_message'] = $message;
        $ai_response['timestamp'] = date('c');
        echo json_encode($ai_response);

    } elseif ($action === 'get_energy_summary') {
        $data = getEnergyData($user_id);
        echo json_encode($data);

    } elseif ($action === 'get_chat_history') {
        $limit = intval($_GET['limit'] ?? 10);
        $history = getChatHistory($user_id, $limit);
        echo json_encode(['history' => $history]);

    } else {
        throw new Exception("Invalid action: $action");
    }

} catch (Exception $e) {
    log_message("ERROR: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage(),
        'code' => 500
    ]);
}

// ============ HELPER FUNCTIONS ============

/**
 * Get energy data for user from ndjson file
 */
function getEnergyData($user_id, $month = null) {
    log_message("getEnergyData called for user_id=$user_id, month=$month");

    $default_data = [
        'daily_average' => 15.5,
        'daily_peak' => 22.3,
        'monthly_estimate' => 450.2,
        'monthly_cost_estimate' => 2931.30,
        'highest_device' => 'AC Unit',
        'trend' => 'stable',
        'peak_hours' => '18:00-22:00',
        'offpeak_hours' => '22:00-6:00'
    ];

    // Determine year and month
    if ($month) {
        // Parse month parameter (e.g., "2026-02" or "February 2026")
        if (preg_match('/(\d{4})-(\d{2})/', $month, $matches)) {
            $year = $matches[1];
            $month_num = $matches[2];
        } else {
            log_message("Invalid month format: $month");
            return $default_data;
        }
    } else {
        $year = date('Y');
        $month_num = date('m');
    }

    // Determine month name
    $month_names = [
        '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
        '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
        '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
    ];
    $month_name = $month_names[$month_num] ?? '';

    // Build ndjson file path
    $ndjson_file = __DIR__ . "/data_{$month_name}_{$year}.ndjson";
    log_message("Looking for ndjson file: $ndjson_file");

    if (!file_exists($ndjson_file)) {
        log_message("NDJSON file not found: $ndjson_file, trying generic data.ndjson");
        // Fallback to generic data.ndjson
        $ndjson_file = __DIR__ . "/data.ndjson";
        if (!file_exists($ndjson_file)) {
            log_message("Generic data.ndjson also not found");
            return $default_data;
        }
        log_message("Using generic data.ndjson");
    }

    // Parse ndjson file - extract last energy reading for each day
    $daily_energy = [];    // [date => last_energy_reading]
    $daily_start = [];     // [date => first_energy_reading]
    $hourly_max = [];      // [date_hour => max_energy]

    $file_handle = fopen($ndjson_file, 'r');

    if (!$file_handle) {
        log_message("Failed to open ndjson file: $ndjson_file");
        return $default_data;
    }

    $line_count = 0;
    while (($line = fgets($file_handle)) !== false) {
        $line = trim($line);
        if (empty($line)) continue;

        $record = json_decode($line, true);
        if (!$record) continue;

        $line_count++;

        // Extract timestamp and energy
        $timestamp = $record['timestamp'] ?? 0;
        $energy_val = $record['energy'] ?? 0;

        if ($timestamp > 0 && $energy_val > 0) {
            $date = date('Y-m-d', $timestamp);
            $hour = date('H', $timestamp);
            $date_hour = $date . ' ' . $hour . ':00';

            // Track first reading of day (to calculate consumption via difference)
            if (!isset($daily_start[$date])) {
                $daily_start[$date] = $energy_val;
            }

            // Always update to last reading of day (cumulative total at end of day)
            $daily_energy[$date] = $energy_val;

            // Track maximum energy for this hour
            if (!isset($hourly_max[$date_hour]) || $hourly_max[$date_hour] < $energy_val) {
                $hourly_max[$date_hour] = $energy_val;
            }
        }
    }

    fclose($file_handle);
    log_message("Parsed $line_count lines from ndjson");

    if (empty($daily_energy)) {
        log_message("No energy data found in ndjson file");
        return $default_data;
    }

    // Calculate daily consumption by differencing (end - start of day)
    $daily_consumption = [];
    foreach ($daily_energy as $date => $end_reading) {
        $start_reading = $daily_start[$date] ?? 0;
        $daily_consumption[$date] = max(0, $end_reading - $start_reading);
    }

    // Calculate metrics
    if (empty($daily_consumption)) {
        log_message("No consumption data calculated");
        return $default_data;
    }

    $consumption_values = array_values($daily_consumption);
    $daily_average = round(array_sum($consumption_values) / count($consumption_values), 2);
    $daily_peak = round(max($consumption_values), 2);
    $monthly_total = round(array_sum($consumption_values), 2);
    $monthly_cost = round($monthly_total * 6.50, 2);  // ₹6.50 per kWh

    // Find peak hours (hours with highest readings)
    if (!empty($hourly_max)) {
        arsort($hourly_max);
        $peak_hours_list = array_slice(array_keys($hourly_max), 0, 2);
        $peak_hours_str = implode(' and ', array_map(function($h) {
            return substr($h, 11, 5);
        }, $peak_hours_list));
    } else {
        $peak_hours_str = '18:00-22:00';
    }

    log_message("Daily average: $daily_average, Peak: $daily_peak, Monthly: $monthly_total");

    return [
        'daily_average' => $daily_average,
        'daily_peak' => $daily_peak,
        'monthly_estimate' => $monthly_total,
        'monthly_cost_estimate' => $monthly_cost,
        'highest_device' => 'Main Meter',
        'trend' => $daily_average > 20 ? 'high' : 'stable',
        'peak_hours' => $peak_hours_str ?: '18:00-22:00',
        'offpeak_hours' => '22:00-6:00'
    ];
}

/**
 * Get AI response from Python or fallback
 */
function getAIResponse($message, $energy_data) {
    log_message("Getting AI response for: $message");

    // Try Python AI first
    $python_response = callPythonAI($message, $energy_data);
    if ($python_response) {
        return $python_response;
    }

    log_message("Python AI failed, using fallback");

    // Fallback to simple response
    return getFallbackResponse($message, $energy_data);
}

/**
 * Call Python AI script
 */
function callPythonAI($message, $energy_data) {
    log_message("Calling Python AI...");

    // Find Python
    $python_cmd = null;

    // Try python3
    $check = shell_exec('python3 --version 2>&1 || echo "NOT_FOUND"');
    if (strpos($check, 'NOT_FOUND') === false && strpos($check, 'not found') === false) {
        $python_cmd = 'python3';
        log_message("Using python3");
    } else {
        // Try python
        $check = shell_exec('python --version 2>&1 || echo "NOT_FOUND"');
        if (strpos($check, 'NOT_FOUND') === false && strpos($check, 'not found') === false) {
            $python_cmd = 'python';
            log_message("Using python");
        }
    }

    if (!$python_cmd) {
        log_message("Python not found");
        return null;
    }

    $script_path = __DIR__ . '/ai_energy_chat.py';
    if (!file_exists($script_path)) {
        log_message("Script not found: $script_path");
        return null;
    }

    // Build command - use proper argument escaping
    $json_data = json_encode($energy_data);
    $cmd = escapeshellarg($python_cmd) . ' ' . escapeshellarg($script_path) . ' ' .
           escapeshellarg($json_data) . ' ' . escapeshellarg($message) . ' 2>&1';

    log_message("Command: $cmd");

    // Execute
    $output = shell_exec($cmd);
    log_message("Python output: " . substr($output, 0, 300));

    if (!$output) {
        log_message("No output from Python");
        return null;
    }

    // Parse JSON
    $result = json_decode($output, true);
    if (!is_array($result)) {
        log_message("Invalid JSON from Python: $output");
        return null;
    }

    if (isset($result['error'])) {
        log_message("Python error: " . $result['error']);
        return null;
    }

    return $result;
}

/**
 * Fallback response generator
 */
function getFallbackResponse($question, $data) {
    $daily_avg = $data['daily_average'] ?? 15;
    $cost = $data['monthly_cost_estimate'] ?? 2950;
    $device = $data['highest_device'] ?? 'AC Unit';

    $q = strtolower($question);

    if (strpos($q, 'why') !== false || strpos($q, 'high') !== false) {
        $response = "Your daily energy consumption averages {$daily_avg} kWh. The main consumer is your {$device}. Try shifting heavy appliance usage to off-peak hours (22:00-6:00) to save money.";
    } elseif (strpos($q, 'save') !== false || strpos($q, 'reduce') !== false) {
        $response = "To reduce energy consumption: 1) Use {$device} during off-peak hours, 2) Set AC temperature 1-2°C higher, 3) Use LED bulbs. This could save 15-20% on your bill.";
    } elseif (strpos($q, 'peak') !== false) {
        $response = "Peak hours are 18:00-22:00 with rates at ₹8.50/kWh. Off-peak: 22:00-06:00 at ₹4.00/kWh. Schedule heavy loads during off-peak times.";
    } else {
        $response = "Your daily usage is {$daily_avg} kWh with monthly cost ₹{$cost}. Your {$device} uses the most energy. Ask me about specific devices or peak hours.";
    }

    return [
        'response' => $response,
        'source' => 'fallback',
        'recommendations' => [
            'Use off-peak hours for heavy loads',
            'Reduce ' . $device . ' usage during peak hours',
            'Use energy-saving mode on appliances'
        ],
        'insight_level' => $daily_avg > 20 ? 'high' : 'moderate'
    ];
}

/**
 * Save chat to database
 */
function saveChat($user_id, $message, $response) {
    global $conn;

    if (!$conn) {
        return;
    }

    $query = "
        INSERT INTO energy_chat_history (user_id, user_message, ai_response, insight_level, created_at)
        VALUES (?, ?, ?, 'moderate', NOW())
        ON DUPLICATE KEY UPDATE created_at = NOW()
    ";

    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("iss", $user_id, $message, $response);
        $stmt->execute();
    }
}

/**
 * Get chat history
 */
function getChatHistory($user_id, $limit = 10) {
    global $conn;

    if (!$conn) {
        return [];
    }

    $history = [];
    $query = "
        SELECT user_message, ai_response, created_at
        FROM energy_chat_history
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ";

    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
    }

    return array_reverse($history);
}

?>
