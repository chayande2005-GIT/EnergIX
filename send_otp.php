<?php
require_once 'connect.php';
require_once 'encryption_config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (isset($_POST['send_otp'])) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    // Generate OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    try {
        // Encrypt password using OpenSSL
        $encryptedPassword = encryptPassword($password);

        // Insert into pending_registration
        $insertStmt = $conn->prepare("INSERT INTO pending_registration (username, email, phone, password, reg_otp, reg_otp_expiry) VALUES (?, ?, ?, ?, ?, ?)");
        $username = $name;
        $insertStmt->bind_param("ssssss", $username, $email, $phone, $encryptedPassword, $otp, $expiry);
        
        if (!$insertStmt->execute()) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
            $insertStmt->close();
            exit;
        }
        $insertStmt->close();

        // Send email via PHPMailer
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'electrosmart.vsp@gmail.com';
        $mail->Password = 'tqyb uuzn goyh ifqc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('electrosmart.vsp@gmail.com', 'Energix');
        $mail->addAddress($email, $name);
        $mail->Subject = 'OTP Verification - Energix';
        $mail->isHTML(true);
        $mail->Body = "
            <h2>Welcome to Energix!</h2>
            <p>Hi $name,</p>
            <p>Your OTP for registration is: <strong>$otp</strong></p>
            <p>This OTP will expire in 10 minutes.</p>
            <p>Please do not share this OTP with anyone.</p>
            <br>
            <p>Best regards,<br>Energix Team</p>
        ";

        if ($mail->send()) {
            echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send otp']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>