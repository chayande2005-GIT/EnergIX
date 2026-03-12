<?php
/**
 * Advanced Chatbot Debug Script
 * Diagnoses 500 API errors in chatbot
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;  // Test user
}

require_once 'connect.php';

echo "<pre style='background: #1e1e1e; color: #0f0; padding: 20px; font-family: monospace; border-radius: 5px; overflow-x: auto;'>";
echo "=== CHATBOT API DEBUG REPORT ===\n\n";

// Test 1: Python availability
echo "TEST 1: Python Environment\n";
echo str_repeat("-", 50) . "\n";
$python_version = shell_exec('python --version 2>&1');
$python3_version = shell_exec('python3 --version 2>&1');
echo "Python 2: " . ($python_version ? trim($python_version) : "NOT FOUND") . "\n";
echo "Python 3: " . ($python3_version ? trim($python3_version) : "NOT FOUND") . "\n\n";

// Test 2: Script file
echo "TEST 2: Python Script File\n";
echo str_repeat("-", 50) . "\n";
$script_path = __DIR__ . '/ai_energy_chat.py';
echo "Script path: $script_path\n";
echo "File exists: " . (file_exists($script_path) ? "YES ✓" : "NO ✗") . "\n";
if (file_exists($script_path)) {
    echo "File size: " . filesize($script_path) . " bytes\n";
    echo "File readable: " . (is_readable($script_path) ? "YES ✓" : "NO ✗") . "\n";
}
echo "\n";

// Test 3: Python script syntax check
echo "TEST 3: Python Script Syntax\n";
echo str_repeat("-", 50) . "\n";
if (file_exists($script_path)) {
    $syntax_check = shell_exec('python -m py_compile "' . $script_path . '" 2>&1');
    if ($syntax_check) {
        echo "Syntax Error: \n$syntax_check\n";
    } else {
        echo "Syntax: OK ✓\n";
    }
} else {
    echo "Script not found, cannot check syntax\n";
}
echo "\n";

// Test 4: API Key check
echo "TEST 4: API Key Configuration\n";
echo str_repeat("-", 50) . "\n";
$api_key_check = file_get_contents($script_path);
if (strpos($api_key_check, 'AIzaSy') !== false) {
    echo "API Key Status: HARDCODED IN SOURCE ⚠\n";
} elseif (getenv('GEMINI_API_KEY')) {
    echo "API Key Status: ENVIRONMENT VARIABLE ✓\n";
    echo "Key (first 20 chars): " . substr(getenv('GEMINI_API_KEY'), 0, 20) . "...\n";
} else {
    echo "API Key Status: NOT FOUND ✗\n";
}
echo "\n";

// Test 5: Test Python execution directly
echo "TEST 5: Direct Python Script Test\n";
echo str_repeat("-", 50) . "\n";
$test_data = json_encode([
    'daily_consumption' => 45.5,
    'daily_average' => 38.2,
    'highest_hour' => 22,
    'highest_consumption' => 8.5
]);
$test_message = "Why is my consumption high?";

$python_cmd = 'python "' . $script_path . '" ' .
              escapeshellarg($test_data) . ' ' .
              escapeshellarg($test_message) . ' 2>&1';

echo "Command: " . htmlspecialchars($python_cmd) . "\n\n";
echo "Output:\n";
$python_output = shell_exec($python_cmd);
if ($python_output) {
    echo $python_output . "\n";
} else {
    echo "NO OUTPUT (Command may have failed silently)\n";
}
echo "\n";

// Test 6: Database connectivity
echo "TEST 6: Database Connectivity\n";
echo str_repeat("-", 50) . "\n";
if ($conn) {
    $test_query = $conn->query("SELECT 1 as test");
    echo "Connection: OK ✓\n";

    // Check if chat history table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'energy_chat_history'");
    echo "energy_chat_history table: " . ($table_check->num_rows > 0 ? "EXISTS ✓" : "NOT FOUND ✗") . "\n";
} else {
    echo "Connection: FAILED ✗\n";
    echo "Error: " . $conn->connect_error . "\n";
}
echo "\n";

// Test 7: API endpoint response
echo "TEST 7: API Endpoint Test\n";
echo str_repeat("-", 50) . "\n";
$ch = curl_init('http://localhost/Smart_Meter/energy_chat_api.php?action=get_energy_summary');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $http_code\n";
if ($curl_error) {
    echo "cURL Error: $curl_error\n";
} else {
    echo "Response (first 500 chars):\n";
    echo substr($response, 0, 500) . "\n";
}
echo "\n";

// Test 8: Check error logs
echo "TEST 8: PHP Error Logs\n";
echo str_repeat("-", 50) . "\n";
$error_log_path = ini_get('error_log');
if (file_exists($error_log_path)) {
    echo "Error log: $error_log_path\n";
    echo "Last 20 lines:\n";
    $lines = file($error_log_path);
    $last_lines = array_slice($lines, -20);
    foreach ($last_lines as $line) {
        echo trim($line) . "\n";
    }
} else {
    echo "No error log file configured\n";
}
echo "\n";

// Test 9: Requirements check
echo "TEST 9: Python Requirements\n";
echo str_repeat("-", 50) . "\n";
$requirements = ['requests', 'google-generativeai', 'json'];
foreach ($requirements as $req) {
    if ($req === 'json') {
        echo "json (built-in): OK ✓\n";
    } else {
        $pip_check = shell_exec('pip list 2>&1 | grep ' . strtolower($req));
        echo ucfirst($req) . ": " . ($pip_check ? "INSTALLED ✓" : "NOT FOUND ✗") . "\n";
    }
}
echo "\n";

// Test 10: Suggestions
echo "TEST 10: Recommended Actions\n";
echo str_repeat("-", 50) . "\n";
echo "Based on test results, check:\n";
echo "1. Is Python installed? (Should show above)\n";
echo "2. Is ai_energy_chat.py readable? (Check file permissions)\n";
echo "3. Are Python packages installed? (pip install google-generativeai requests)\n";
echo "4. Check PHP error logs for details\n";
echo "5. Try running Python script directly from command line\n";
echo "6. Verify Gemini API key is valid\n";
echo "\n";

echo "=== END DEBUG REPORT ===\n";
echo "</pre>";

// Also test the actual chat API call
echo "<hr>";
echo "<h2>LIVE CHAT TEST</h2>";
echo "<p>Sending test message to API...</p>";
echo "<pre>";

ob_start();
$_GET['action'] = 'chat';
$_POST['message'] = 'Test message from debug script';

// Simulate the API call
require_once 'energy_chat_api.php';
$output = ob_get_clean();

echo htmlspecialchars($output);
echo "</pre>";
?>
