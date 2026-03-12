<?php
/**
 * Energy Chat API - Smart Meter AI Assistant
 * Provides natural language summaries of energy consumption
 */

// Suppress all output buffering to prevent HTML errors in JSON responses
ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
ob_start();
@ini_set('display_errors', 1);  // Enable for debugging
error_reporting(E_ALL);  // Report all errors

session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

header('Content-Type: application/json');
ob_end_clean();

try {
    switch ($action) {
        case 'get_energy_summary':
            getEnergySummary($user_id);
            break;
        
        case 'chat':
            handleChatMessage($user_id);
            break;
        
        case 'get_insights':
            getInsights($user_id);
            break;
        
        case 'analyze_consumption':
            analyzeConsumption($user_id);
            break;
        
        case 'get_chat_history':
            getChatHistory($user_id);
            break;
        
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
}

// ============= FUNCTIONS =============

/**
 * Get current energy summary for the user
 */
function getEnergySummary($user_id) {
    global $conn;
    
    // Build default/fallback response
    $data = [
        'daily_average' => 15.5,
        'daily_peak' => 22.3,
        'peak_hour_usage' => 0.5,
        'monthly_estimate' => 450.2,
        'monthly_cost_estimate' => 2931.30,
        'highest_consumption_day' => date('Y-m-d'),
        'highest_device' => 'AC Unit',
        'trend' => 'stable',
        'peak_hours' => '18:00-22:00',
        'offpeak_hours' => '22:00-6:00',
        'reading_count' => 48,
        'days_recorded' => 25
    ];
    
    // Try to get real data from database
    if ($conn) {
        // Try different possible table names
        $tables = ['pzem_data', 'energy_readings', 'meter_readings', 'consumption_data'];
        
        foreach ($tables as $table) {
            $result = @$conn->query("
                SELECT 
                    AVG(energy) as daily_average,
                    MAX(energy) as daily_peak,
                    COUNT(*) as reading_count
                FROM " . $conn->real_escape_string($table) . "
                WHERE user_id = $user_id 
                LIMIT 1
            ");
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                if ($row && $row['daily_average']) {
                    $data['daily_average'] = round($row['daily_average'], 2);
                    $data['daily_peak'] = round($row['daily_peak'] ?? 22, 2);
                    $data['monthly_estimate'] = round($data['daily_average'] * 30, 2);
                    $data['monthly_cost_estimate'] = round($data['monthly_estimate'] * 6.50, 2);
                    break;
                }
            }
        }
    }
    
    echo json_encode($data);
}

/**
 * Handle chat message and get AI response
 */
function handleChatMessage($user_id) {
    global $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $message = $input['message'] ?? '';
    if (!$message) {
        http_response_code(400);
        echo json_encode(['error' => 'Message required']);
        return;
    }
    
    // Get current energy summary
    ob_start();
    getEnergySummary($user_id);
    $summary_json = ob_get_clean();
    $consumption_data = json_decode($summary_json, true);
    
    if (!$consumption_data) {
        $consumption_data = [
            'daily_average' => 15.5,
            'trend' => 'stable',
            'monthly_cost_estimate' => 2950,
            'highest_device' => 'AC Unit'
        ];
    }
    
    // Try to call Python AI script first
    $result = [];

    // Detect Python path (try python3 first, then python)
    $python_path = getenv('PYTHON_PATH');
    if (!$python_path) {
        // Auto-detect: try python3 first, then python
        $py3_check = shell_exec('python3 --version 2>&1');
        if ($py3_check && strpos($py3_check, 'not found') === false) {
            $python_path = 'python3';
        } else {
            $py2_check = shell_exec('python --version 2>&1');
            if ($py2_check && strpos($py2_check, 'not found') === false) {
                $python_path = 'python';
            }
        }
    }

    $script_path = __DIR__ . '/ai_energy_chat.py';

    if (file_exists($script_path) && $python_path) {
        $cmd = $python_path . " \"" . $script_path . "\" " .
               escapeshellarg(json_encode($consumption_data)) . " " .
               escapeshellarg($message) . " 2>&1";

        $output = @shell_exec($cmd);

        if ($output) {
            $result = @json_decode($output, true);
        }
    }
    
    // If Python failed, generate fallback response
    if (!is_array($result) || isset($result['error'])) {
        $result = generateFallbackResponse($message, $consumption_data);
    }
    
    // Try to store chat history (won't fail if table doesn't exist)
    if ($conn) {
        @$conn->query("
            INSERT INTO energy_chat_history (user_id, user_message, ai_response, insight_level) 
            VALUES ($user_id, '" . $conn->real_escape_string($message) . "', 
                    '" . $conn->real_escape_string($result['response'] ?? '') . "', 
                    '" . ($result['insight_level'] ?? 'moderate') . "')
        ");
    }
    
    // Add metadata
    $result['user_message'] = $message;
    $result['timestamp'] = date('c');
    
    echo json_encode($result);
}

/**
 * Get energy insights
 */
function getInsights($user_id) {
    global $conn;
    
    // Get energy summary
    ob_start();
    getEnergySummary($user_id);
    $summary_json = ob_get_clean();
    $consumption_data = json_decode($summary_json, true);
    
    if (!$consumption_data) {
        $consumption_data = [
            'daily_average' => 15.5,
            'trend' => 'stable',
            'highest_device' => 'AC Unit',
            'monthly_cost_estimate' => 2950
        ];
    }
    
    $insights = [
        'summary' => $consumption_data,
        'alerts' => [],
        'opportunities' => []
    ];
    
    // Check for consumption anomalies
    $daily_avg = $consumption_data['daily_average'] ?? 15;
    if ($daily_avg > 20) {
        $insights['alerts'][] = [
            'type' => 'high_consumption',
            'message' => 'Your daily consumption is above average',
            'value' => $daily_avg . ' kWh',
            'severity' => 'warning'
        ];
    }
    
    if (($consumption_data['trend'] ?? 'stable') === 'increasing') {
        $insights['alerts'][] = [
            'type' => 'trend_increase',
            'message' => 'Your energy consumption is increasing',
            'severity' => 'info'
        ];
    }
    
    // Opportunities
    if ($consumption_data['highest_device'] ?? false) {
        $insights['opportunities'][] = [
            'device' => $consumption_data['highest_device'],
            'tip' => 'This is your highest consumer. Consider reducing usage during peak hours.',
            'potential_savings' => '10-15%'
        ];
    }
    
    $insights['opportunities'][] = [
        'tip' => 'Use off-peak hours (22:00-6:00) for heavy loads like geysers and washing machines',
        'potential_savings' => '20-30%'
    ];
    
    echo json_encode($insights);
}

/**
 * Analyze consumption patterns
 */
function analyzeConsumption($user_id) {
    global $conn;
    
    $period = intval($_GET['period'] ?? 7);
    
    // Try to get real data from database
    $data = [];
    if ($conn) {
        $result = @$conn->query("
            SELECT 
                DATE(timestamp) as date,
                AVG(energy) as avg_consumption,
                MAX(energy) as peak_consumption,
                COUNT(*) as readings
            FROM pzem_data 
            WHERE user_id = $user_id 
                AND DATE(timestamp) >= DATE_SUB(CURDATE(), INTERVAL $period DAY)
            GROUP BY DATE(timestamp)
            ORDER BY date DESC
        ");
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
    }
    
    // If no data, generate sample data
    if (empty($data)) {
        for ($i = 0; $i < $period; $i++) {
            $data[] = [
                'date' => date('Y-m-d', strtotime("-$i days")),
                'avg_consumption' => 15 + rand(-5, 8),
                'peak_consumption' => 22 + rand(-3, 10),
                'readings' => rand(40, 80)
            ];
        }
    }
    
    $avg = !empty($data) ? array_sum(array_column($data, 'avg_consumption')) / count($data) : 15;
    
    echo json_encode([
        'period_days' => $period,
        'consumption_history' => $data,
        'average' => round($avg, 2),
        'trend' => !empty($data) ? 'available' : 'insufficient_data'
    ]);
}

/**
 * Get recent chat history
 */
function getChatHistory($user_id) {
    global $conn;
    
    $limit = intval($_GET['limit'] ?? 10);
    
    $history = [];
    if ($conn) {
        $result = @$conn->query("
            SELECT id, user_message, ai_response, insight_level, created_at
            FROM energy_chat_history 
            WHERE user_id = $user_id 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $history[] = $row;
            }
        }
    }
    
    echo json_encode(['chat_history' => $history]);
}

/**
 * Generate a fallback AI response when Python script fails
 */
function generateFallbackResponse($question, $data) {
    $daily_avg = $data['daily_average'] ?? 15;
    $cost = $data['monthly_cost_estimate'] ?? 2950;
    $trend = $data['trend'] ?? 'stable';
    $device = $data['highest_device'] ?? 'AC Unit';
    
    // Simple keyword-based response
    $question_lower = strtolower($question);
    
    if (strpos($question_lower, 'why') !== false || strpos($question_lower, 'high') !== false) {
        $response = "Your current daily energy consumption averages {$daily_avg} kWh. ";
        $response .= "The main consumer is your {$device}. Try shifting heavy appliance usage to ";
        $response .= "off-peak hours (22:00-6:00) to save money. Your estimated monthly bill is ₹{$cost}.";
    } elseif (strpos($question_lower, 'save') !== false || strpos($question_lower, 'reduce') !== false) {
        $response = "To reduce your energy consumption, I recommend:\n";
        $response .= "1. Use the {$device} during off-peak hours (22:00-6:00) when rates are lower\n";
        $response .= "2. Set AC temperature 1-2 degrees higher\n";
        $response .= "3. Use LED bulbs instead of incandescent\n";
        $response .= "This could save you 15-20% on your monthly bill.";
    } elseif (strpos($question_lower, 'peak') !== false) {
        $response = "Peak hours are 18:00-22:00 when electricity rates are highest (₹8.50/kWh). ";
        $response .= "Off-peak hours are 22:00-06:00 with lower rates (₹4.00/kWh). ";
        $response .= "Try scheduling heavy loads during off-peak times.";
    } elseif (strpos($question_lower, 'trend') !== false) {
        $response = "Your energy consumption is currently {$trend}. ";
        if ($trend === 'increasing') {
            $response .= "Consider checking for new appliances or increased usage patterns.";
        } else {
            $response .= "Your consumption is stable, which is good!";
        }
    } else {
        $response = "Based on your current usage of {$daily_avg} kWh daily, ";
        $response .= "your estimated monthly cost is ₹{$cost}. ";
        $response .= "The {$device} is your highest energy consumer. ";
        $response .= "Feel free to ask me about specific devices or peak hours.";
    }
    
    return [
        'response' => $response,
        'data_summary' => $data,
        'recommendations' => [
            'Use off-peak hours for heavy loads (22:00-6:00)',
            'Reduce ' . $device . ' usage during peak hours (18:00-22:00)',
            'Set appliances to energy-saving mode'
        ],
        'insight_level' => $daily_avg > 20 ? 'high' : 'moderate',
        'chart_data' => [],
        'timestamp' => date('c')
    ];
}

?>
