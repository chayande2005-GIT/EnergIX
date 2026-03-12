<?php
/**
 * Load Management Configuration
 * Secure storage for API keys and configuration
 */

// Gemini API Configuration
define('GEMINI_API_KEY', 'AIzaSyDxvFRiGX6jhR4b1UHpmCJy8IluzMrZlmg');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent');
define('GEMINI_MODEL', 'gemini-pro');

// Peak Hour and Load Management Settings
define('DEFAULT_PEAK_START_HOUR', 18);
define('DEFAULT_PEAK_END_HOUR', 22);
define('DEFAULT_CONSUMPTION_THRESHOLD', 5000); // Watts
define('DEFAULT_REDUCTION_PERCENTAGE', 50);

// Default Tariff Rates (in Rupees per kWh)
define('DEFAULT_NORMAL_RATE', 6.50);
define('DEFAULT_PEAK_RATE', 8.50);
define('DEFAULT_OFF_PEAK_RATE', 4.00);

// Device Priority Levels
$DEVICE_PRIORITY_LEVELS = [
    1 => 'Critical - Do Not Disconnect',
    2 => 'Essential',
    3 => 'Important',
    4 => 'Moderate',
    5 => 'Non-Essential - Can Disconnect'
];

// Device Types
$DEVICE_TYPES = [
    'AC' => ['power_rating' => 2000, 'priority' => 4],
    'Heater' => ['power_rating' => 3000, 'priority' => 4],
    'Refrigerator' => ['power_rating' => 200, 'priority' => 2],
    'Water Pump' => ['power_rating' => 1500, 'priority' => 3],
    'Washing Machine' => ['power_rating' => 1500, 'priority' => 4],
    'Geyser' => ['power_rating' => 3000, 'priority' => 5],
    'Lights' => ['power_rating' => 60, 'priority' => 2],
    'Fan' => ['power_rating' => 75, 'priority' => 3],
    'TV' => ['power_rating' => 150, 'priority' => 4],
    'Microwave' => ['power_rating' => 1400, 'priority' => 4],
    'Other' => ['power_rating' => 500, 'priority' => 5]
];

/**
 * Get Gemini API response for load management recommendations
 */
function getGeminiRecommendations($userData) {
    $apiKey = GEMINI_API_KEY;
    $url = GEMINI_API_URL . "?key=" . $apiKey;
    
    $prompt = buildLoadManagementPrompt($userData);
    
    $payload = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    } else {
        return ['error' => 'Failed to get recommendations from Gemini API'];
    }
}

/**
 * Build prompt for Gemini AI
 */
function buildLoadManagementPrompt($userData) {
    $prompt = "You are an intelligent power management assistant. Analyze the following home energy data and provide smart load management recommendations to help the user save money during peak hours while maintaining comfort.\n\n";
    
    $prompt .= "CURRENT SITUATION:\n";
    $prompt .= "- Current Power Consumption: " . $userData['current_consumption'] . " W\n";
    $prompt .= "- Consumption Threshold: " . $userData['threshold'] . " W\n";
    $prompt .= "- Peak Hour Rate: ₹" . $userData['peak_rate'] . "/kWh\n";
    $prompt .= "- Normal Hour Rate: ₹" . $userData['normal_rate'] . "/kWh\n";
    $prompt .= "- Peak Hours: " . $userData['peak_start_hour'] . ":00 - " . $userData['peak_end_hour'] . ":00\n\n";
    
    $prompt .= "AVAILABLE DEVICES:\n";
    foreach ($userData['devices'] as $device) {
        $prompt .= "- " . $device['device_name'] . " (" . $device['device_type'] . "): ";
        $prompt .= $device['power_rating'] . "W, Priority: " . $device['priority_level'] . "/5, ";
        $prompt .= ($device['is_controllable'] ? "Controllable" : "Fixed") . "\n";
    }
    
    $prompt .= "\nTASK:\n";
    $prompt .= "Based on this data, provide:\n";
    $prompt .= "1. An analysis of which devices are consuming most power\n";
    $prompt .= "2. Specific recommendations to reduce consumption during peak hours\n";
    $prompt .= "3. Estimated monthly savings in Rupees\n";
    $prompt .= "4. A prioritized list of devices to disconnect/reduce (JSON format)\n";
    $prompt .= "5. Tips to maintain comfort while saving money\n\n";
    
    $prompt .= "Format your response as follows:\n";
    $prompt .= "ANALYSIS: [Your analysis]\n";
    $prompt .= "RECOMMENDATIONS: [Your recommendations]\n";
    $prompt .= "ESTIMATED_SAVINGS: [Amount in Rupees]\n";
    $prompt .= "ACTIONS: {\"actions\": [{\"device\": \"device_name\", \"action\": \"reduce|disconnect\", \"reduction\": 50}]}\n";
    $prompt .= "TIPS: [Practical tips]\n";
    
    return $prompt;
}

?>
