<?php
// get_relay_state.php
// Returns the current relay state (pir: on/off, power: on/off) from relay_state.json
// Used by settings.php to sync UI with actual hardware state

header('Content-Type: application/json');

$relayStateFile = __DIR__ . '/relay_state.json';

if (!file_exists($relayStateFile)) {
    // Default state if file doesn't exist yet
    echo json_encode([
        'pir' => 'on',           // Default: PIR is ON
        'power' => 'on',         // Default: Power is ON
        'timestamp' => time()
    ]);
    exit;
}

try {
    $stateData = json_decode(file_get_contents($relayStateFile), true);
    
    if (!$stateData) {
        // Invalid JSON, return defaults
        echo json_encode([
            'pir' => 'on',
            'power' => 'on',
            'timestamp' => time()
        ]);
        exit;
    }
    
    // Return the state with defaults for missing fields
    echo json_encode([
        'pir' => $stateData['pir'] ?? 'on',
        'power' => $stateData['power'] ?? 'on',
        'timestamp' => $stateData['updated_at'] ?? time()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to read relay state',
        'pir' => 'on',
        'power' => 'on'
    ]);
}
?>
