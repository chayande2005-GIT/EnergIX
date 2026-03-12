<?php
// Connect using MySQLi (not PDO)
$servername = "127.0.0.1";
$port = 3308;
$username = "root";
$password = "";
$dbname = "smart_meter";

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

mysqli_set_charset($conn, "utf8mb4");
?>