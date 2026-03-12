<?php
header('Content-Type: application/json');
$raw = file_get_contents('php://input');
$decoded = json_decode($raw, true);
$result = [
  'received_raw' => $raw,
  'decoded' => $decoded,
  'json_last_error' => json_last_error(),
  'json_last_error_msg' => json_last_error_msg()
];
echo json_encode($result, JSON_PRETTY_PRINT);
