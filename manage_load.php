<?php
/**
 * Smart Load Management / Peak Shaving API
 * Handles device management, peak hour configuration, and AI recommendations
 */

session_start();
require_once 'connect.php';
require_once 'load_management_config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

header('Content-Type: application/json');

switch ($action) {
    case 'init_setup':
        initializeLoadManagement($user_id);
        break;
    
    case 'get_devices':
        getDevices($user_id);
        break;
    
    case 'add_device':
        addDevice($user_id);
        break;
    
    case 'update_device':
        updateDevice($user_id);
        break;
    
    case 'delete_device':
        deleteDevice($user_id);
        break;
    
    case 'get_peak_config':
        getPeakConfig($user_id);
        break;
    
    case 'update_peak_config':
        updatePeakConfig($user_id);
        break;
    
    case 'get_ai_recommendations':
        getAIRecommendations($user_id);
        break;
    
    case 'get_dashboard_data':
        getDashboardData($user_id);
        break;
    
    case 'apply_shaving':
        applyLoadShaving($user_id);
        break;
    
    case 'get_history':
        getLoadManagementHistory($user_id);
        break;
    
    case 'get_savings':
        getMonthlySavings($user_id);
        break;
    
    case 'set_tariff':
        setTariffConfig($user_id);
        break;
    
    case 'get_tariff':
        getTariffConfig($user_id);
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
}

// ============= CORE FUNCTIONS =============

function initializeLoadManagement($user_id) {
    global $conn;
    
    // Check if already initialized
    $stmt = $conn->prepare("SELECT id FROM peak_hour_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['message' => 'Already initialized']);
        return;
    }
    
    // Create peak hour config
    $stmt = $conn->prepare("INSERT INTO peak_hour_config (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Create tariff config
    $stmt = $conn->prepare("INSERT INTO tariff_config (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Load management initialized']);
}

function getDevices($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM devices WHERE user_id = ? ORDER BY priority_level ASC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $devices = [];
    while ($row = $result->fetch_assoc()) {
        $devices[] = $row;
    }
    
    echo json_encode(['devices' => $devices]);
}

function addDevice($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $device_name = $input['device_name'] ?? '';
    $device_type = $input['device_type'] ?? '';
    $power_rating = floatval($input['power_rating'] ?? 0);
    $priority_level = intval($input['priority_level'] ?? 5);
    $is_controllable = intval($input['is_controllable'] ?? 1);
    
    if (!$device_name || !$device_type || $power_rating <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid input']);
        return;
    }
    
    $stmt = $conn->prepare(
        "INSERT INTO devices (user_id, device_name, device_type, power_rating, priority_level, is_controllable) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("issdii", $user_id, $device_name, $device_type, $power_rating, $priority_level, $is_controllable);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'device_id' => $stmt->insert_id]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to add device']);
    }
}

function updateDevice($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $device_id = intval($input['device_id'] ?? 0);
    $priority_level = intval($input['priority_level'] ?? 5);
    $is_controllable = intval($input['is_controllable'] ?? 1);
    
    if (!$device_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Device ID required']);
        return;
    }
    
    // Verify device belongs to user
    $stmt = $conn->prepare("SELECT id FROM devices WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $device_id, $user_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['error' => 'Device not found']);
        return;
    }
    
    $stmt = $conn->prepare("UPDATE devices SET priority_level = ?, is_controllable = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("iiii", $priority_level, $is_controllable, $device_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to update device']);
    }
}

function deleteDevice($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $device_id = intval($input['device_id'] ?? 0);
    
    if (!$device_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Device ID required']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM devices WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $device_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to delete device']);
    }
}

function getPeakConfig($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM peak_hour_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        echo json_encode(['error' => 'Config not found']);
    }
}

function updatePeakConfig($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $peak_start_hour = intval($input['peak_start_hour'] ?? DEFAULT_PEAK_START_HOUR);
    $peak_end_hour = intval($input['peak_end_hour'] ?? DEFAULT_PEAK_END_HOUR);
    $consumption_threshold = floatval($input['consumption_threshold'] ?? DEFAULT_CONSUMPTION_THRESHOLD);
    $enable_auto_shaving = intval($input['enable_auto_shaving'] ?? 1);
    $enable_notifications = intval($input['enable_notifications'] ?? 1);
    
    $stmt = $conn->prepare(
        "UPDATE peak_hour_config SET peak_start_hour = ?, peak_end_hour = ?, 
         consumption_threshold = ?, enable_auto_shaving = ?, enable_notifications = ? 
         WHERE user_id = ?"
    );
    $stmt->bind_param("iiidii", $peak_start_hour, $peak_end_hour, $consumption_threshold, 
                      $enable_auto_shaving, $enable_notifications, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to update config']);
    }
}

function getTariffConfig($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM tariff_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        echo json_encode(['error' => 'Tariff config not found']);
    }
}

function setTariffConfig($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $normal_rate = floatval($input['normal_rate'] ?? DEFAULT_NORMAL_RATE);
    $peak_rate = floatval($input['peak_rate'] ?? DEFAULT_PEAK_RATE);
    $off_peak_rate = floatval($input['off_peak_rate'] ?? DEFAULT_OFF_PEAK_RATE);
    
    $stmt = $conn->prepare(
        "UPDATE tariff_config SET normal_rate = ?, peak_rate = ?, off_peak_rate = ? WHERE user_id = ?"
    );
    $stmt->bind_param("dddi", $normal_rate, $peak_rate, $off_peak_rate, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to update tariff']);
    }
}

function getAIRecommendations($user_id) {
    global $conn;
    
    // Get user devices
    $stmt = $conn->prepare("SELECT * FROM devices WHERE user_id = ? ORDER BY priority_level ASC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $devices_result = $stmt->get_result();
    
    $devices = [];
    while ($row = $devices_result->fetch_assoc()) {
        $devices[] = $row;
    }
    
    // Get peak config
    $stmt = $conn->prepare("SELECT * FROM peak_hour_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $config = $stmt->get_result()->fetch_assoc();
    
    // Get tariff config
    $stmt = $conn->prepare("SELECT * FROM tariff_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $tariff = $stmt->get_result()->fetch_assoc();
    
    // Build data for Python script
    $user_data = [
        'current_consumption' => $_POST['current_consumption'] ?? 4500,
        'threshold' => $config['consumption_threshold'] ?? DEFAULT_CONSUMPTION_THRESHOLD,
        'devices' => $devices,
        'peak_rate' => $tariff['peak_rate'] ?? DEFAULT_PEAK_RATE,
        'normal_rate' => $tariff['normal_rate'] ?? DEFAULT_NORMAL_RATE,
        'peak_start_hour' => $config['peak_start_hour'] ?? DEFAULT_PEAK_START_HOUR,
        'peak_end_hour' => $config['peak_end_hour'] ?? DEFAULT_PEAK_END_HOUR
    ];
    
    // Check if devices list is empty
    if (empty($devices)) {
        echo json_encode([
            'error' => 'No devices added',
            'message' => 'Please add devices first to get AI recommendations',
            'priority_shaving_list' => [],
            'tips' => [
                'Add at least one device to get personalized recommendations',
                'Specify device power ratings for accurate analysis',
                'Set priority levels based on device importance'
            ],
            'estimated_savings' => 0,
            'confidence_score' => 0
        ]);
        return;
    }
    
    // Call Python script
    $python_path = getenv('PYTHON_PATH') ?: 'python';
    $script_path = __DIR__ . '/ai_load_management.py';
    
    // Verify script exists
    if (!file_exists($script_path)) {
        http_response_code(500);
        echo json_encode(['error' => 'AI script not found at ' . $script_path]);
        return;
    }
    
    $cmd = escapeshellcmd($python_path) . " " . escapeshellarg($script_path) . " " . escapeshellarg(json_encode($user_data)) . " 2>&1";
    
    $output = shell_exec($cmd);
    
    if ($output === null) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to execute Python script. Please check server configuration. shell_exec may be disabled.']);
        return;
    }
    
    $recommendations = json_decode($output, true);
    
    if ($recommendations && !isset($recommendations['error'])) {
        // Store in database
        $stmt = $conn->prepare(
            "INSERT INTO ai_recommendations (user_id, recommendation_text, current_consumption, 
             threshold, confidence_score, suggested_actions, estimated_savings) 
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        
        $recommendation_text = json_encode($recommendations);
        $current_consumption = $user_data['current_consumption'];
        $threshold = $user_data['threshold'];
        $confidence = $recommendations['confidence_score'] ?? 0.85;
        $suggested_actions = json_encode($recommendations['priority_shaving_list'] ?? []);
        $estimated_savings = $recommendations['estimated_savings'] ?? 0;
        
        $stmt->bind_param("isdddsdd", $user_id, $recommendation_text, $current_consumption, 
                         $threshold, $confidence, $suggested_actions, $estimated_savings);
        $stmt->execute();
        
        echo json_encode($recommendations);
    } else {
        http_response_code(500);
        $error_msg = 'Failed to parse Python response';
        if (is_array($recommendations) && isset($recommendations['error'])) {
            $error_msg = $recommendations['error'];
        }
        echo json_encode([
            'error' => $error_msg,
            'details' => $recommendations,
            'raw_output' => substr($output, 0, 500)
        ]);
    }
}

function applyLoadShaving($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $device_id = intval($input['device_id'] ?? 0);
    $action = $input['action'] ?? 'reduce';
    $reduction_percentage = intval($input['reduction_percentage'] ?? 50);
    
    if (!$device_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Device ID required']);
        return;
    }
    
    // Get device info
    $stmt = $conn->prepare("SELECT * FROM devices WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $device_id, $user_id);
    $stmt->execute();
    $device = $stmt->get_result()->fetch_assoc();
    
    if (!$device) {
        http_response_code(403);
        echo json_encode(['error' => 'Device not found']);
        return;
    }
    
    $power_reduction = ($device['power_rating'] * $reduction_percentage) / 100;
    
    // Record in history
    $stmt = $conn->prepare(
        "INSERT INTO load_management_history (user_id, device_id, action_type, action_value, 
         previous_power, new_power, ai_triggered) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    
    $new_power = $device['power_rating'] - $power_reduction;
    $ai_triggered = intval($input['ai_triggered'] ?? 0);
    
    $stmt->bind_param("iisdddi", $user_id, $device_id, $action, $power_reduction, 
                     $device['power_rating'], $new_power, $ai_triggered);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'power_reduction' => $power_reduction]);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Failed to apply shaving']);
    }
}

function getLoadManagementHistory($user_id) {
    global $conn;
    
    $days = intval($_GET['days'] ?? 30);
    
    $stmt = $conn->prepare(
        "SELECT h.*, d.device_name, d.device_type FROM load_management_history h 
         JOIN devices d ON h.device_id = d.id 
         WHERE h.user_id = ? AND h.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) 
         ORDER BY h.created_at DESC"
    );
    $stmt->bind_param("ii", $user_id, $days);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $history = [];
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
    
    echo json_encode(['history' => $history]);
}

function getMonthlySavings($user_id) {
    global $conn;
    
    $stmt = $conn->prepare(
        "SELECT 
            COALESCE(SUM(money_saved), 0) as total_savings,
            COUNT(*) as total_actions,
            AVG(action_value) as avg_reduction,
            DATE(created_at) as date
         FROM load_management_history 
         WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
         GROUP BY DATE(created_at) 
         ORDER BY date DESC"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $savings = [];
    $total = 0;
    while ($row = $result->fetch_assoc()) {
        $savings[] = $row;
        $total += $row['total_savings'];
    }
    
    echo json_encode(['daily_savings' => $savings, 'total_monthly_savings' => $total]);
}

function getDashboardData($user_id) {
    global $conn;
    
    // Get devices
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM devices WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $device_count = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get peak config
    $stmt = $conn->prepare("SELECT * FROM peak_hour_config WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $peak_config = $stmt->get_result()->fetch_assoc();
    
    // Get recent recommendations
    $stmt = $conn->prepare(
        "SELECT * FROM ai_recommendations WHERE user_id = ? ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $latest_recommendation = $stmt->get_result()->fetch_assoc();
    
    // Get monthly savings
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(money_saved), 0) as total FROM load_management_history 
         WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $monthly_savings = $stmt->get_result()->fetch_assoc()['total'];
    
    echo json_encode([
        'device_count' => $device_count,
        'peak_config' => $peak_config,
        'latest_recommendation' => $latest_recommendation,
        'monthly_savings' => $monthly_savings,
        'is_peak_hour' => isPeakHour($peak_config)
    ]);
}

function isPeakHour($config) {
    $current_hour = intval(date('H'));
    $peak_start = $config['peak_start_hour'] ?? 18;
    $peak_end = $config['peak_end_hour'] ?? 22;
    
    return $current_hour >= $peak_start && $current_hour < $peak_end;
}

?>
