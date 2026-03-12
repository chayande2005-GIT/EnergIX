<?php
session_start();
require_once 'connect.php';

// Only allow logged-in users to send relay commands
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data || !isset($data['target']) || !isset($data['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit;
}

$target = $data['target']; // e.g., 'pir', 'power', or 'weather'
$action = $data['action']; // 'on' or 'off'

$allowed_targets = ['pir', 'power', 'weather'];
if (!in_array($target, $allowed_targets)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid target']);
    exit;
}

if (!in_array($action, ['on','off'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

$command_fn = __DIR__ . '/relay_command.json';
$state_fn = __DIR__ . '/relay_state.json';

$command = "{$target}_" . ($action === 'on' ? 'on' : 'off');

$payload = ['command' => $command, 'ts' => time()];
file_put_contents($command_fn, json_encode($payload));

// Persist desired state
$state = [];
if (file_exists($state_fn)) {
    $state = json_decode(file_get_contents($state_fn), true) ?: [];
}
$state[$target] = $action;
file_put_contents($state_fn, json_encode($state));

echo json_encode(['success' => true, 'command' => $command, 'state' => $state]);
?>
