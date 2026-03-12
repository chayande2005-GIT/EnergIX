<?php
session_start();
require_once 'connect.php';
require_once 'vendor/autoload.php';

// Explicitly include TCPDF
require_once __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Disable error display and log errors instead
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }

    $user_id = $_SESSION['user_id'];

    // Fetch user data
    $stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['date']) || !isset($input['action'])) {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing date or action']);
        exit;
    }

    $selected_date = $input['date'];
    $action = $input['action']; // 'download' or 'email'

    // Get hourly consumption data from Python script
    $ndjson_file = __DIR__ . '/data.ndjson';
    $python_script = __DIR__ . '/get_daily_consumption.py';

    $hourly_data = [];
    
    if (file_exists($python_script) && file_exists($ndjson_file)) {
        $python_script_escaped = escapeshellarg($python_script);
        $ndjson_escaped = escapeshellarg($ndjson_file);
        $date_param = escapeshellarg($selected_date);
        $command = "python {$python_script_escaped} {$ndjson_escaped} {$date_param}";
        $output = shell_exec($command);
        
        if ($output) {
            $hourly_data = json_decode($output, true);
            if (!is_array($hourly_data)) {
                $hourly_data = [];
            }
        }
    }

    // Generate filename
    $date_obj = DateTime::createFromFormat('Y-m-d', $selected_date);
    $day = $date_obj->format('d');
    $month = $date_obj->format('m');
    $year = $date_obj->format('y');
    $filename = "Consumed_{$day}_{$month}_{$year}.pdf";

    // Format date for display
    $formatted_date = $date_obj->format('l, F d, Y');

    // Create PDF object using TCPDF with string parameters instead of constants
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

    // Set document properties
    $pdf->SetCreator('Smart Meter System');
    $pdf->SetAuthor($user['username']);
    $pdf->SetTitle('Energy Consumption Report');
    $pdf->SetDefaultMonospacedFont('courier');

    // Set margins
    $pdf->SetMargins(15, 35, 15);
    $pdf->SetAutoPageBreak(true, 15);

    // Custom Header
    $pdf->SetHeaderData('', '', 'Energy Consumption Report', '', array(0, 188, 212), array(30, 58, 71));
    $pdf->setHeaderFont(array('helvetica', 'B', 15));

    // Custom Footer
    $pdf->setFooterFont(array('helvetica', 'I', 8));

    // Add a page
    $pdf->AddPage();

    // Add info box
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetFillColor(240, 247, 250); // Light blue background
    $pdf->SetDrawColor(0, 188, 212); // Cyan border
    $pdf->SetLineWidth(0.5);

    // Info box with spacing
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetTextColor(30, 58, 71);
    $pdf->Cell(0, 8, 'Report Information', 0, 1, 'L', false);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->Cell(0, 6, "Date: {$formatted_date}", 0, 1, 'L');
    $pdf->Cell(0, 6, "User: " . htmlspecialchars($user['username']), 0, 1, 'L');
    $pdf->Cell(0, 6, "Generated: " . date('Y-m-d H:i:s'), 0, 1, 'L');

    $pdf->Ln(5);

    // Add table header
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(30, 58, 71); // Dark blue header
    $pdf->SetTextColor(255, 255, 255); // White text
    $pdf->SetDrawColor(30, 58, 71);
    $pdf->SetLineWidth(0.4);

    // Table header row
    $pdf->Cell(80, 10, 'Hours', 1, 0, 'C', true);
    $pdf->Cell(0, 10, 'Energy Consumed (kWh)', 1, 1, 'C', true);

    // Add table data
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(0, 0, 0); // Black text

    $row_count = 0;
    if (!empty($hourly_data)) {
        foreach ($hourly_data as $hours => $energy) {
            // Alternate row colors
            if ($row_count % 2 == 0) {
                $pdf->SetFillColor(249, 250, 252); // Light gray
            } else {
                $pdf->SetFillColor(255, 255, 255); // White
            }

            $pdf->SetDrawColor(229, 231, 235);
            $pdf->SetLineWidth(0.3);

            $energy_text = ($energy === null) ? 'Not Connected' : number_format($energy, 3, '.', '');
            if ($energy === null) {
                $pdf->SetTextColor(220, 38, 38); // Red for not connected
            } else {
                $pdf->SetTextColor(0, 131, 143); // Cyan for values
            }

            $pdf->Cell(80, 8, htmlspecialchars($hours), 1, 0, 'L', true);
            $pdf->Cell(0, 8, $energy_text, 1, 1, 'L', true);
            $row_count++;
        }
    }

    $pdf->Ln(5);

    // Add note
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->SetTextColor(107, 114, 128);
    $pdf->MultiCell(0, 5, 'Note: Energy values are calculated from real-time meter readings. "Not Connected" indicates no data was received for that hour.', 0, 'L');

    // Generate PDF content
    $pdf_content = $pdf->Output('', 'S'); // Output as string

    if ($action === 'download') {
        // Return PDF for download
        http_response_code(200);
        
        // Set headers for file download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf_content));
        
        // Output PDF
        echo $pdf_content;
        exit;
    } else if ($action === 'email') {
        // Save PDF temporarily and send via email
        $temp_dir = sys_get_temp_dir();
        $temp_file = $temp_dir . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.pdf';
        
        if (!file_put_contents($temp_file, $pdf_content)) {
            throw new Exception('Failed to create temporary PDF file');
        }

        // Send email using Google SMTP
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
        $mail->setFrom('electrosmart.vsp@gmail.com', 'Smart Meter System');
        $mail->addAddress($user['email'], $user['username']);
        
        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Energy Consumption Report - ' . $formatted_date;
        $mail->Body = "
            <h2>Energy Consumption Report</h2>
            <p>Hi " . htmlspecialchars($user['username']) . ",</p>
            <p>Your energy consumption report for <strong>{$formatted_date}</strong> is ready.</p>
            <p>Please find the detailed PDF report attached to this email. The report includes:</p>
            <ul>
                <li>Hourly energy consumption data</li>
                <li>Generation date and time</li>
                <li>Your user information</li>
            </ul>
            <p>If you have any questions or need further assistance, please contact us.</p>
            <br>
            <p>Best regards,<br>Smart Meter System</p>
            <p style='font-size: 0.9em; color: #666;'>© 2026 Smart Meter System. All rights reserved.</p>
        ";
        $mail->AltBody = "Energy Consumption Report for {$formatted_date} - Please see attachment.";
        
        // Attach PDF
        $mail->addAttachment($temp_file, $filename);
        
        // Send email
        if (!$mail->send()) {
            throw new Exception('Failed to send email: ' . $mail->ErrorInfo);
        }

        // Clean up temporary file
        if (file_exists($temp_file)) {
            unlink($temp_file);
        }

        header('Content-Type: application/json');
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Report sent successfully',
            'email' => $user['email']
        ]);
    } else {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Throwable $e) {
    error_log('Generate PDF Report Error: ' . $e->getMessage());
    
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error generating PDF: ' . $e->getMessage()
    ]);
}
?>
