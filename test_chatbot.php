<?php
/**
 * Chatbot Test Verification Script
 * Tests all components of the energy chat system
 */

session_start();
require_once 'connect.php';

// Set test user if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'testuser';
}

$results = [];

// Test 1: Check if files exist
$results['files'] = [
    'energy_chat_api.php' => file_exists('energy_chat_api.php'),
    'energy_chat_widget.php' => file_exists('energy_chat_widget.php'),
    'js/energy_chat.js' => file_exists('js/energy_chat.js'),
    'style/energy_chat.css' => file_exists('style/energy_chat.css'),
    'ai_energy_chat.py' => file_exists('ai_energy_chat.py'),
];

// Test 2: Check database tables
$results['database'] = [];
$tables = ['energy_chat_history', 'energy_chat_sessions', 'energy_insights_cache'];

foreach ($tables as $table) {
    $stmt = $conn->prepare("SHOW TABLES LIKE ?");
    $stmt->bind_param("s", $table);
    $stmt->execute();
    $results['database'][$table] = $stmt->get_result()->num_rows > 0;
}

// Test 3: Check Python availability
$python_check = shell_exec('python --version 2>&1');
$results['python'] = [
    'installed' => $python_check !== null && strpos($python_check, 'not found') === false,
    'version' => trim($python_check),
];

// Test 4: Check Gemini API Key
$api_key_py = file_get_contents('ai_energy_chat.py');
$has_api_key = strpos($api_key_py, 'AIzaSy') !== false;
$results['api_key'] = [
    'found_in_code' => $has_api_key,
    'status' => $has_api_key ? '⚠️ HARDCODED (SECURITY RISK)' : '✅ Not found (OK)',
];

// Test 5: Test API endpoint
$curl = curl_init('http://localhost/Smart_Meter/energy_chat_api.php?action=get_energy_summary');
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_TIMEOUT, 5);
$api_response = curl_exec($curl);
$api_http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

$results['api_endpoint'] = [
    'reachable' => $api_http_code !== 0,
    'http_code' => $api_http_code,
    'response_type' => json_decode($api_response) ? 'JSON' : 'ERROR',
];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Chatbot Test Verification</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .test-section { margin: 20px 0; padding: 15px; border-left: 4px solid #00bcd4; background: #f0f8ff; }
        .test-item { margin: 10px 0; display: flex; justify-content: space-between; }
        .status-ok { color: green; font-weight: bold; }
        .status-fail { color: red; font-weight: bold; }
        .status-warn { color: orange; font-weight: bold; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🤖 Chatbot System Test Report</h1>
        <p>User ID: <?php echo $_SESSION['user_id']; ?></p>

        <!-- Files Test -->
        <div class="test-section">
            <h2>📁 Required Files</h2>
            <?php foreach ($results['files'] as $file => $exists): ?>
                <div class="test-item">
                    <span><?php echo $file; ?></span>
                    <span class="<?php echo $exists ? 'status-ok' : 'status-fail'; ?>">
                        <?php echo $exists ? '✅ Found' : '❌ Missing'; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Database Test -->
        <div class="test-section">
            <h2>🗄️ Database Tables</h2>
            <?php foreach ($results['database'] as $table => $exists): ?>
                <div class="test-item">
                    <span><code><?php echo $table; ?></code></span>
                    <span class="<?php echo $exists ? 'status-ok' : 'status-fail'; ?>">
                        <?php echo $exists ? '✅ Exists' : '❌ Missing'; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Python Test -->
        <div class="test-section">
            <h2>🐍 Python Environment</h2>
            <div class="test-item">
                <span>Python Installed</span>
                <span class="<?php echo $results['python']['installed'] ? 'status-ok' : 'status-fail'; ?>">
                    <?php echo $results['python']['installed'] ? '✅ Yes' : '❌ No'; ?>
                </span>
            </div>
            <div class="test-item">
                <span>Version</span>
                <span><code><?php echo $results['python']['version'] ?: 'Not found'; ?></code></span>
            </div>
        </div>

        <!-- API Key Test -->
        <div class="test-section">
            <h2>🔑 API Configuration</h2>
            <div class="test-item">
                <span>Gemini API Key</span>
                <span class="<?php echo $results['api_key']['found_in_code'] ? 'status-warn' : 'status-ok'; ?>">
                    <?php echo $results['api_key']['status']; ?>
                </span>
            </div>
        </div>

        <!-- API Endpoint Test -->
        <div class="test-section">
            <h2>🌐 API Endpoint</h2>
            <div class="test-item">
                <span>energy_chat_api.php Reachable</span>
                <span class="<?php echo $results['api_endpoint']['reachable'] ? 'status-ok' : 'status-fail'; ?>">
                    <?php echo $results['api_endpoint']['reachable'] ? '✅ Yes' : '❌ No'; ?>
                </span>
            </div>
            <div class="test-item">
                <span>HTTP Code</span>
                <span><code><?php echo $results['api_endpoint']['http_code']; ?></code></span>
            </div>
        </div>

        <!-- Summary -->
        <div class="test-section" style="border-left-color: #4CAF50; background: #f0fff0;">
            <h2>✅ Summary</h2>
            <?php
                $all_files_ok = !in_array(false, $results['files']);
                $all_db_ok = !in_array(false, $results['database']);
                $python_ok = $results['python']['installed'];
                $api_ok = $results['api_endpoint']['reachable'];

                if ($all_files_ok && $all_db_ok && $python_ok && $api_ok) {
                    echo '<span class="status-ok">🎉 All systems operational! Chatbot should work.</span>';
                } else {
                    echo '<span class="status-fail">⚠️ Some components are missing or not working.</span>';
                    echo '<br><br><strong>Issues found:</strong><ul>';
                    if (!$all_files_ok) echo '<li>❌ Some files are missing</li>';
                    if (!$all_db_ok) echo '<li>❌ Database tables not found - Run: <code>mysql -u root smart_meter < SMART_METER.sql</code></li>';
                    if (!$python_ok) echo '<li>❌ Python not found - Install Python 3</li>';
                    if (!$api_ok) echo '<li>❌ API endpoint not reachable - Check file permissions</li>';
                    echo '</ul>';
                }
            ?>
        </div>

        <!-- Next Steps -->
        <div class="test-section" style="border-left-color: #2196F3; background: #f0f7ff;">
            <h2>📝 Next Steps</h2>
            <ol>
                <li><strong>Verify the chatbot appears:</strong> Go to dashboard and look for chat icon (💬) in bottom-right</li>
                <li><strong>Test sending a message:</strong> Type "How much energy did I use today?"</li>
                <li><strong>Check browser console:</strong> Press F12, go to Console tab, look for errors</li>
                <li><strong>Check error log:</strong> Look at PHP error logs if chatbot doesn't respond</li>
            </ol>
        </div>
    </div>
</body>
</html>