<?php
/**
 * BILLING SYSTEM TEST CHECKLIST
 * Run this to verify the billing system is working correctly
 */

session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login=required');
    exit;
}

$tests = [];
$baseDir = __DIR__;

// Test 1: Check if Python script exists
$pythonScript = $baseDir . '/get_daily_consumption.py';
$tests['Python script exists'] = [
    'path' => $pythonScript,
    'result' => file_exists($pythonScript),
    'expected' => true
];

// Test 2: Check if get_consumption_data.php exists
$apiFile = $baseDir . '/get_consumption_data.php';
$tests['API endpoint exists'] = [
    'path' => $apiFile,
    'result' => file_exists($apiFile),
    'expected' => true
];

// Test 3: Check for NDJSON files
$currentMonth = date('F_Y');
$monthFile = $baseDir . '/data_' . $currentMonth . '.ndjson';
$fallbackFile = $baseDir . '/data.ndjson';
$tests['NDJSON file found'] = [
    'files' => [$monthFile, $fallbackFile],
    'result' => file_exists($monthFile) || file_exists($fallbackFile),
    'expected' => true,
    'note' => 'Month file: ' . basename($monthFile) . ' or Fallback: ' . basename($fallbackFile)
];

// Test 4: Check if data file is readable
if (file_exists($monthFile)) {
    $readable = is_readable($monthFile);
} elseif (file_exists($fallbackFile)) {
    $readable = is_readable($fallbackFile);
} else {
    $readable = false;
}
$tests['NDJSON file is readable'] = [
    'result' => $readable,
    'expected' => true
];

// Test 5: Check if NDJSON file has data
$hasData = false;
if ($readable) {
    $lines = file($monthFile ?? $fallbackFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $hasData = !empty($lines);
}
$tests['NDJSON file has data'] = [
    'result' => $hasData,
    'expected' => true,
    'count' => $hasData ? count($lines ?? []) : 0
];

// Test 6: Try to execute Python script
$testDate = date('Y-m-d');
$pythonFile = $monthFile ?? $fallbackFile;
if (file_exists($pythonFile)) {
    $escaped = escapeshellarg($pythonScript);
    $escaped_file = escapeshellarg($pythonFile);
    $escaped_date = escapeshellarg($testDate);
    $command = "python {$escaped} {$escaped_file} {$escaped_date} 2>&1";
    $output = shell_exec($command);
    
    $tests['Python script executes'] = [
        'result' => $output !== null && $output !== '',
        'expected' => true,
        'output_length' => strlen($output ?? '')
    ];
    
    if ($output) {
        $decoded = json_decode($output, true);
        $tests['Python script returns valid JSON'] = [
            'result' => is_array($decoded),
            'expected' => true,
            'data_keys' => is_array($decoded) ? count($decoded) : 0
        ];
    }
}

// Test 7: Check database connection
$tests['Database connected'] = [
    'result' => ($conn !== null && !$conn->connect_error),
    'expected' => true
];

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing System Test</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f7fa;
            color: #333;
            padding: 2rem;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            color: #1e3a47;
            margin-bottom: 2rem;
        }
        .test-item {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid #ddd;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .test-item.pass {
            border-left-color: #10b981;
            background: #f0fdf4;
        }
        .test-item.fail {
            border-left-color: #ef4444;
            background: #fef2f2;
        }
        .test-item h3 {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .test-item .status {
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        .test-item.pass .status {
            background: #d1fae5;
            color: #065f46;
        }
        .test-item.fail .status {
            background: #fee2e2;
            color: #991b1b;
        }
        .test-item p {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }
        .summary {
            background: #f3f4f6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #00bcd4;
        }
        .summary h2 {
            color: #1e3a47;
            margin-bottom: 1rem;
        }
        .score {
            font-size: 2rem;
            font-weight: 700;
            color: #00bcd4;
        }
        .back-link {
            display: inline-block;
            margin-top: 2rem;
            padding: 0.75rem 1.5rem;
            background: #00bcd4;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.3s ease;
        }
        .back-link:hover {
            background: #0097a7;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Billing System Test Results</h1>
        
        <?php
        $passed = 0;
        $total = count($tests);
        
        foreach ($tests as $name => $test) {
            $isPassed = $test['result'] === $test['expected'];
            if ($isPassed) $passed++;
            $className = $isPassed ? 'pass' : 'fail';
            $statusText = $isPassed ? '✓ PASS' : '✗ FAIL';
            ?>
            <div class="test-item <?php echo $className; ?>">
                <h3>
                    <?php echo $name; ?>
                    <span class="status"><?php echo $statusText; ?></span>
                </h3>
                <?php if (isset($test['path'])): ?>
                    <p><strong>Path:</strong> <?php echo htmlspecialchars($test['path']); ?></p>
                <?php endif; ?>
                <?php if (isset($test['files'])): ?>
                    <p><strong>Files checked:</strong></p>
                    <ul style="margin-left: 1.5rem; font-size: 0.9rem;">
                        <?php foreach ($test['files'] as $file): ?>
                            <li><?php echo htmlspecialchars($file); ?> (<?php echo file_exists($file) ? '✓ exists' : '✗ missing'; ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (isset($test['note'])): ?>
                    <p><strong>Note:</strong> <?php echo $test['note']; ?></p>
                <?php endif; ?>
                <?php if (isset($test['count'])): ?>
                    <p><strong>Line count:</strong> <?php echo $test['count']; ?></p>
                <?php endif; ?>
                <?php if (isset($test['output_length'])): ?>
                    <p><strong>Output size:</strong> <?php echo $test['output_length']; ?> bytes</p>
                <?php endif; ?>
                <?php if (isset($test['data_keys'])): ?>
                    <p><strong>Data keys returned:</strong> <?php echo $test['data_keys']; ?> hours</p>
                <?php endif; ?>
            </div>
            <?php
        }
        ?>
        
        <div class="summary">
            <h2>Summary</h2>
            <p><span class="score"><?php echo $passed; ?>/<?php echo $total; ?></span> tests passed</p>
            <?php if ($passed === $total): ?>
                <p style="color: #10b981; font-weight: 600;">✓ All systems operational! Billing page is ready.</p>
            <?php else: ?>
                <p style="color: #ef4444; font-weight: 600;">✗ Some tests failed. Please check the errors above.</p>
            <?php endif; ?>
        </div>
        
        <a href="billing.php" class="back-link">← Back to Billing</a>
    </div>
</body>
</html>
