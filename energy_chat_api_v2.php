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
 * Get energy data for user
 */
function getEnergyData($user_id) {
    global $conn;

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

    if (!$conn) {
        return $default_data;
    }

    // Try to fetch real data from database
    $query = "
        SELECT
            AVG(energy) as daily_average,
            MAX(energy) as daily_peak
        FROM pzem_data
        WHERE user_id = ? AND DATE(timestamp) = CURDATE()
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if ($row['daily_average']) {
                $default_data['daily_average'] = round($row['daily_average'], 2);
                $default_data['daily_peak'] = round($row['daily_peak'] ?? 22, 2);
                $default_data['monthly_estimate'] = round($default_data['daily_average'] * 30, 2);
                $default_data['monthly_cost_estimate'] = round($default_data['monthly_estimate'] * 6.50, 2);
            }
        }
    }

    return $default_data;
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

    // Build command
    $json_data = json_encode($energy_data);
    $cmd = escapeshellcmd($python_cmd) . ' ' . escapeshellarg($script_path) . ' ' .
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
