<?php
/**
 * ⚠️  TESTING ONLY - Delete this file in production
 * 
 * Generate test data for today (February 21, 2026) in data.ndjson
 * 
 * IMPORTANT: In production, ONLY save_ndjson.php should write to data.ndjson
 * This file is for development/testing purposes only.
 * 
 * WARNING: Once deployed to production, this file should be deleted.
 */

// Get today's date
$today = date('Y-m-d');
$ndjson_file = __DIR__ . '/data.ndjson';

// Generate sample readings for today (every 2 minutes across 6 hours)
$lines = [];

// For each hour from 0 to 5 (6 hours of data)
for ($hour = 0; $hour < 6; $hour++) {
    // Generate 30 readings per hour (every 2 minutes)
    for ($minute = 0; $minute < 60; $minute += 2) {
        $timestamp_str = $today . ' ' . str_pad($hour, 2, '0', STR_PAD_LEFT) . ':' . str_pad($minute, 2, '0', STR_PAD_LEFT) . ':00';
        $timestamp = strtotime($timestamp_str);
        
        // Random energy consumption between 0.15 and 0.6 kWh per 2-minute reading
        $energy = round(mt_rand(150, 600) / 1000, 3);
        
        // Random but realistic values
        $voltage = round(230 + mt_rand(-20, 20) / 10, 1);
        $current = round(mt_rand(8, 18) / 100, 3);
        $power = round($voltage * $current, 1);
        $pf = 0.95;
        $freq = 50.0;
        
        $record = [
            'device_id' => 'meter01',
            'timestamp' => $timestamp,
            'voltage' => $voltage,
            'current' => $current,
            'energy' => $energy,
            'pf' => $pf,
            'power' => $power,
            'freq' => $freq
        ];
        
        $lines[] = json_encode($record);
    }
}

// Append to data.ndjson
$content = implode("\n", $lines) . "\n";
file_put_contents($ndjson_file, $content, FILE_APPEND);

echo "✅ Generated " . count($lines) . " test records for today ($today)\n";
echo "Testing Python script...\n";

// Run Python script to verify
$python_script = __DIR__ . '/get_daily_consumption.py';
$python_script_escaped = escapeshellarg($python_script);
$ndjson_escaped = escapeshellarg($ndjson_file);
$command = "python3 {$python_script_escaped} {$ndjson_escaped}";
$output = shell_exec($command);

echo "Python output:\n";
echo $output . "\n";
?>
