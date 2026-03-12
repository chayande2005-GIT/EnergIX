<?php
// start_server.php
// Starts the monitor_ndjson.py script in the background

$command = 'cd /d c:\xampp\htdocs\Smart_Meter && start /B python monitor_ndjson.py >nul 2>&1';
exec($command);

echo json_encode(['status' => 'started']);
?>