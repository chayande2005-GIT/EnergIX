<?php
/**
 * Chatbot Quick-Fix Utility
 * Identifies and fixes common issues
 */

echo "<h1>🔧 Chatbot Quick Fix Utility</h1>";

$issues = [];
$fixes = [];

// Check 1: Python version
echo "<h2>Checking Python Installation...</h2>";
$py2 = shell_exec('python --version 2>&1');
$py3 = shell_exec('python3 --version 2>&1');

if (!$py2 && !$py3) {
    $issues[] = "❌ Python is NOT installed on this system";
} else {
    if ($py2) echo "<p>✅ Python 2: " . trim($py2) . "</p>";
    if ($py3) echo "<p>✅ Python 3: " . trim($py3) . "</p>";
}

// Check 2: Required Python packages
echo "<h2>Checking Python Packages...</h2>";
$packages = ['google-generativeai', 'requests'];
$pip_cmd = shell_exec('pip --version 2>&1');

if (strpos($pip_cmd, 'pip') === false) {
    $issues[] = "❌ pip is not available";
} else {
    echo "<p>✅ pip found: " . trim($pip_cmd) . "</p>";

    foreach ($packages as $pkg) {
        $check = shell_exec('pip list 2>&1 | grep ' . strtolower($pkg));
        if ($check) {
            echo "<p>✅ $pkg: INSTALLED</p>";
        } else {
            $issues[] = "❌ $pkg is NOT installed";
            $fixes[] = "Run: <code>pip install $pkg</code>";
        }
    }
}

// Check 3: Script file
echo "<h2>Checking Script Files...</h2>";
$script = __DIR__ . '/ai_energy_chat.py';
if (file_exists($script)) {
    echo "<p>✅ ai_energy_chat.py exists</p>";
    if (is_readable($script)) {
        echo "<p>✅ ai_energy_chat.py is readable</p>";
    } else {
        $issues[] = "❌ ai_energy_chat.py is NOT readable (permission issue)";
    }
} else {
    $issues[] = "❌ ai_energy_chat.py not found";
}

// Check 4: Test Python script directly
echo "<h2>Testing Python Script Execution...</h2>";
if (file_exists($script)) {
    $test_json = json_encode(['daily_consumption' => 45.5, 'daily_average' => 38.2]);
    $test_msg = "Test message";

    // Try python first
    $cmd = 'python "' . $script . '" ' . escapeshellarg($test_json) . ' ' . escapeshellarg($test_msg) . ' 2>&1';
    $output = shell_exec($cmd);

    if ($output && !strpos($output, 'not found')) {
        echo "<p>✅ Python script executes successfully</p>";
        echo "<p><small>Output (first 200 chars): " . htmlspecialchars(substr($output, 0, 200)) . "</small></p>";
    } else {
        // Try python3
        $cmd = 'python3 "' . $script . '" ' . escapeshellarg($test_json) . ' ' . escapeshellarg($test_msg) . ' 2>&1';
        $output = shell_exec($cmd);

        if ($output && !strpos($output, 'not found')) {
            echo "<p>⚠️  Python command not found, but python3 works</p>";
            $fixes[] = "Update energy_chat_api.php to use <strong>python3</strong> instead of python";
        } else {
            $issues[] = "❌ Python script execution failed: " . htmlspecialchars(substr($output, 0, 200));
        }
    }
}

// Check 5: Database
echo "<h2>Checking Database...</h2>";
require_once 'connect.php';
if ($conn) {
    echo "<p>✅ Database connected</p>";

    $result = $conn->query("SHOW TABLES LIKE 'energy_chat_history'");
    if ($result && $result->num_rows > 0) {
        echo "<p>✅ Chat history table exists</p>";
    } else {
        $issues[] = "❌ energy_chat_history table not found";
        $fixes[] = "Run SQL migration: <code>mysql smart_meter < SMART_METER.sql</code>";
    }
} else {
    $issues[] = "❌ Database connection failed";
}

// Summary
echo "<h2>Summary</h2>";
if (empty($issues)) {
    echo "<p style='color: green; font-size: 18px;'>✅ All checks passed! Chatbot should work.</p>";
} else {
    echo "<p style='color: red; font-size: 18px;'>⚠️ Issues found:</p>";
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ul>";
}

if (!empty($fixes)) {
    echo "<h3>Recommended Actions:</h3>";
    echo "<ol>";
    foreach ($fixes as $fix) {
        echo "<li>$fix</li>";
    }
    echo "</ol>";
}
?>
<style>
    body { font-family: Arial; margin: 20px; }
    h1, h2 { color: #333; }
    code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    ul, ol { line-height: 1.8; }
</style>
