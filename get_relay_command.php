<?php
// get_relay_command.php
// Returns pending relay command and clears it

$command_fn = __DIR__ . '/relay_command.json';
if (!file_exists($command_fn)) {
    echo json_encode(['command' => null]);
    exit;
}

$data = json_decode(file_get_contents($command_fn), true);
if (!$data || !isset($data['command'])) {
    echo json_encode(['command' => null]);
    exit;
}

// Return and delete the file
echo json_encode($data);
unlink($command_fn);
?>