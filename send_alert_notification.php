<?php
require_once 'connect.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$alert_type = $_POST['alert_type'] ?? 'thunderstorm';

// Fetch user email and username
$stmt = $conn->prepare("SELECT email, username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$email = $user['email'];
$username = $user['username'];

// Prepare email content based on alert type
$subject = '';
$body = '';

if ($alert_type === 'thunderstorm') {
    $subject = 'Alert! High Thunderstorm Risk - Smart Meter';
    $body = "
        <h2>⚠️ Thunderstorm Alert</h2>
        <p>Hi $username,</p>
        <p>Your Smart Meter has detected <strong>high thunderstorm risk</strong> in the next 1 hour.</p>
        <p style='font-weight: bold; color: #ef4444; font-size: 1.1rem;'>Alert! High thunderstorm in 1 hr! Manage your power supply to keep your appliances safe.</p>
        <p><strong>Recommended Actions:</strong></p>
        <ul>
            <li>Unplug non-essential electrical appliances</li>
            <li>Avoid using electrical devices during the thunderstorm</li>
            <li>Monitor your power supply from the Smart Meter dashboard</li>
            <li>Keep important devices safe from power surges</li>
        </ul>
        <br>
        <p>Stay safe!<br>Energix Team</p>
    ";
}

try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'electrosmart.vsp@gmail.com';
    $mail->Password = 'tqyb uuzn goyh ifqc';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('electrosmart.vsp@gmail.com', 'Energix');
    $mail->addAddress($email, $username);
    $mail->Subject = $subject;
    $mail->isHTML(true);
    $mail->Body = $body;

    if ($mail->send()) {
        echo json_encode(['success' => true, 'message' => 'Alert email sent successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send alert email']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Mailer Error: ' . $e->getMessage()]);
}

exit;
?>
