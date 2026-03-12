<?php
// Creates or replaces a test user 'testuser' with a known password (default: password123)
require_once 'connect.php';

$username = 'testuser';
$password = isset($_GET['password']) ? $_GET['password'] : 'password123';
$email = 'testuser@example.com';

try {
    // check if user exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($user) {
        $update = $pdo->prepare('UPDATE users SET password = :password, email = :email WHERE id = :id');
        $update->execute([':password' => $hash, ':email' => $email, ':id' => $user['id']]);
        echo "Updated user '{$username}' with new password.\n";
    } else {
        $insert = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (:username, :email, :password)');
        $insert->execute([':username' => $username, ':email' => $email, ':password' => $hash]);
        echo "Created user '{$username}' with password.\n";
    }

    echo "Username: {$username}\n";
    echo "Password: {$password}\n";
    echo "Password hash: " . $hash . "\n";
    echo "\nOpen debug_users.php to verify the record.\n";
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage();
}

?>
