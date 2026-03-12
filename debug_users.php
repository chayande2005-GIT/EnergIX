<?php
// Debug page to list users in the local database
// Access control: only allowed from localhost or with a short ?token= query
$allowed_token = 'dev-debug-token';

if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']) && (!isset($_GET['token']) || $_GET['token'] !== $allowed_token)) {
    http_response_code(403);
    echo "Access denied. This debug page is only available from localhost or with the correct token.";
    exit;
}

require_once 'connect.php';

try {
    $stmt = $pdo->query('SELECT id, username, email, password, created_at FROM users ORDER BY id DESC');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo 'Database error: ' . htmlspecialchars($e->getMessage());
    exit;
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Debug: Users</title>
    <style>table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:8px}th{background:#f4f4f4}</style>
</head>
<body>
<h1>Users (debug)</h1>
<p>This page is for local debugging only. If you see data here, the DB connection works.</p>
<table>
    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Password hash</th><th>Created at</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?php echo htmlspecialchars($u['id']); ?></td>
            <td><?php echo htmlspecialchars($u['username']); ?></td>
            <td><?php echo htmlspecialchars($u['email']); ?></td>
            <td><code><?php echo htmlspecialchars($u['password']); ?></code></td>
            <td><?php echo htmlspecialchars($u['created_at']); ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
