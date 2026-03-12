<?php
session_start();
require_once 'connect.php';
require_once 'session_token_manager.php';

// Invalidate all tokens for user before destroying session
if (isset($_SESSION['user_id'])) {
    $token_manager->invalidateAllUserTokens($_SESSION['user_id']);
}

// Also invalidate specific token if provided
$token = $_POST['token'] ?? $_GET['token'] ?? null;
if ($token) {
    $token_manager->invalidateToken($token);
}

// Destroy PHP session
session_destroy();

// Redirect to index
header('Location: index.php');
exit;
?>