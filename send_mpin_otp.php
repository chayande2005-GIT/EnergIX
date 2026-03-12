<?php
session_start();
require_once 'connect.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user email
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Generate 6-digit OTP
$otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

// Store OTP in session with expiry (5 minutes)
$_SESSION['mpin_otp'] = $otp;
$_SESSION['mpin_otp_time'] = time();
$_SESSION['mpin_otp_user'] = $user_id;

// Send OTP via email
try {
    $mail = new PHPMailer(true);
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'electrosmart.vsp@gmail.com';
    $mail->Password = 'tqyb uuzn goyh ifqc';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Recipients
    $mail->setFrom('electrosmart.vsp@gmail.com', 'Energix');
    $mail->addAddress($user['email']);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Energix - Admin Mode OTP';
    $mail->Body = "
        <h2>Admin Mode Verification</h2>
        <p>You have requested to enable admin mode on your Smart Meter account.</p>
        <p>Your OTP is:</p>
        <h1 style='color: #00bcd4; font-size: 2em; letter-spacing: 0.2em;'>$otp</h1>
        <p>This OTP is valid for 5 minutes.</p>
        <p>If you did not request this, please ignore this email.</p>
    ";

    $mail->send();

    echo json_encode(['success' => true, 'message' => 'OTP sent to your email']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Failed to send OTP: ' . $mail->ErrorInfo]);
}
?>
