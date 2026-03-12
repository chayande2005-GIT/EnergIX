<?php
session_start();
require_once 'connect.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Set content type to JSON first, before any output
header('Content-Type: application/json');

// Disable error display and log errors instead
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }

    $user_id = $_SESSION['user_id'];

    // Fetch user data (email)
    $stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user || !$user['email']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User email not found']);
        exit;
    }

    // Get JSON data from request
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['pdf_base64']) || !isset($input['filename'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing PDF data']);
        exit;
    }

    // Decode base64 PDF data
    $pdf_data = @base64_decode($input['pdf_base64'], true);
    if ($pdf_data === false) {
        throw new Exception('Invalid base64 data');
    }
    
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $input['filename']);
    
    // Create temporary file
    $temp_dir = sys_get_temp_dir();
    $temp_file = $temp_dir . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.pdf';
    
    if (!file_put_contents($temp_file, $pdf_data)) {
        throw new Exception('Failed to create temporary PDF file');
    }

    // Get email content
    $selected_date = isset($input['selected_date']) ? $input['selected_date'] : date('Y-m-d');
    $date_obj = DateTime::createFromFormat('Y-m-d', $selected_date);
    $formatted_date = $date_obj ? $date_obj->format('l, F d, Y') : $selected_date;
    
    // Build email parameters
    $to = $user['email'];
    $subject = 'Energy Consumption Report - ' . $formatted_date;
    $username = htmlspecialchars($user['username']);
    
    // Email body (HTML version for better formatting)
    $html_body = "
        <h2>Energy Consumption Report</h2>
        <p>Hi {$username},</p>
        <p>Your energy consumption report for <strong>{$formatted_date}</strong> is ready.</p>
        <p>Please find the detailed PDF report attached to this email. The report includes:</p>
        <ul>
            <li>Hourly energy consumption data</li>
            <li>Generation date and time</li>
            <li>Your user information</li>
        </ul>
        <p>If you have any questions or need further assistance, please contact us.</p>
        <br>
        <p>Best regards,<br>Energix</p>
        <p style='font-size: 0.9em; color: #666;'>© 2026 Smart Meter System. All rights reserved.</p>
    ";
    
    // Use Google SMTP server to send email via PHPMailer
    $mail = new PHPMailer(true);
    
    // Configure SMTP
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'electrosmart.vsp@gmail.com';
    $mail->Password = 'tqyb uuzn goyh ifqc';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    // Set sender and recipient
    $mail->setFrom('electrosmart.vsp@gmail.com', 'Energix');
    $mail->addAddress($to, $username);
    
    // Set email content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $html_body;
    $mail->AltBody = "Energy Consumption Report for {$formatted_date} - Please see attachment.";
    
    // Attach PDF
    $mail->addAttachment($temp_file, $filename);
    
    // Send email
    if ($mail->send()) {
        // Clean up temporary file
        if (file_exists($temp_file)) {
            unlink($temp_file);
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Report sent successfully',
            'email' => $user['email']
        ]);
    } else {
        throw new Exception('Failed to send email: ' . $mail->ErrorInfo);
    }
    
} catch (Throwable $e) {
    // Clean up temporary file if it exists
    if (isset($temp_file) && file_exists($temp_file)) {
        @unlink($temp_file);
    }
    
    // Log the error
    error_log('Send Report Email Error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error sending email: ' . $e->getMessage()
    ]);
}
?>
