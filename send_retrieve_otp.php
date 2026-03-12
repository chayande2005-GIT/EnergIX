<?php
require_once 'connect.php';
require_once 'encryption_config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (isset($_POST['send_retrieve_otp'])) {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';

    if (empty($email) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    // Generate OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    try {
        // Get user details
        $stmt = $conn->prepare("SELECT username FROM users WHERE email = ? AND phone = ?");
        $stmt->bind_param("ss", $email, $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }

        $username = $user['username'];

        // Delete any previous pending login attempts for this email
        $delStmt = $conn->prepare("DELETE FROM pending_login WHERE email = ?");
        $delStmt->bind_param("s", $email);
        $delStmt->execute();
        $delStmt->close();

        // Insert into pending_login
        $insertStmt = $conn->prepare("INSERT INTO pending_login (username, email, password, login_otp, login_otp_expiry) VALUES (?, ?, ?, ?, ?)");
        $dummyPassword = ''; // We don't need to store password for reset
        $insertStmt->bind_param("sssss", $username, $email, $dummyPassword, $otp, $expiry);
        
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
        $mail->addAddress($email, $username);
        $mail->Subject = 'Password Reset OTP - Energix';
        $mail->isHTML(true);
        $mail->Body = "
            <h2>Energix - Password Reset</h2>
            <p>Hi $username,</p>
            <p>Your OTP for password reset is: <strong>$otp</strong></p>
            <p>This OTP will expire in 10 minutes.</p>
            <p>Please do not share this OTP with anyone.</p>
            <br>
            <p>Best regards,<br>Energix Team</p>
        ";

        if ($mail->send()) {
            echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send email']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Mailer Error: ' . $mail->ErrorInfo]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
exit;
?>