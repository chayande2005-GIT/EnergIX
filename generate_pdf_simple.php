<?php
session_start();
require_once 'connect.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Set JSON header for error responses
header('Content-Type: application/json');

// Disable output buffering
ob_start();

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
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
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['date']) || !isset($input['action'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing date or action']);
        exit;
    }

    $selected_date = $input['date'];
    $action = $input['action'];
    $hourly_data = isset($input['hourlyData']) ? $input['hourlyData'] : [];
    $total_consumption = isset($input['totalConsumption']) ? $input['totalConsumption'] : 0;
    $total_cost = isset($input['cost']) ? $input['cost'] : 0;

    // Generate filename
    $date_obj = DateTime::createFromFormat('Y-m-d', $selected_date);
    $day = $date_obj->format('d');
    $month = $date_obj->format('m');
    $year = $date_obj->format('y');
    $filename = "Consumed_{$day}_{$month}_{$year}.pdf";
    $formatted_date = $date_obj->format('l, F d, Y');

    // Generate HTML content for PDF
    $html_content = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #1e3a47; text-align: center; border-bottom: 2px solid #00bcd4; padding-bottom: 10px; }
            .info-box { background: #f0f7fa; padding: 15px; margin: 20px 0; border-left: 4px solid #00bcd4; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            thead { background: #1e3a47; color: white; }
            th { padding: 12px; text-align: left; border: 1px solid #1e3a47; font-weight: bold; }
            td { padding: 10px 12px; border: 1px solid #e5e7eb; }
            tbody tr:nth-child(even) { background: #f9fafc; }
            .not-connected { color: #dc2626; font-style: italic; }
            .energy-value { color: #008390; font-weight: 600; }
            .footer { font-size: 12px; color: #6b7280; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; }
        </style>
    </head>
    <body>
        <h1>Energy Consumption Report</h1>
        
        <div class='info-box'>
            <p><strong>📅 Date:</strong> {$formatted_date}</p>
            <p><strong>👤 User:</strong> " . htmlspecialchars($user['username']) . "</p>
            <p><strong>⏰ Generated:</strong> " . date('Y-m-d H:i:s') . "</p>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Hours</th>
                    <th>Energy Consumed (kWh)</th>
                </tr>
            </thead>
            <tbody>";
    
    if (!empty($hourly_data)) {
        $row_count = 0;
        foreach ($hourly_data as $hours => $energy) {
            $bg_class = ($row_count % 2 == 0) ? 'even' : 'odd';
            
            if ($energy === null) {
                $energy_text = '<span class=\"not-connected\">Not Connected</span>';
            } else {
                $energy_text = '<span class=\"energy-value\">' . number_format($energy, 3, '.', '') . ' kWh</span>';
            }
            
            $html_content .= "
                <tr>
                    <td>" . htmlspecialchars($hours) . "</td>
                    <td>{$energy_text}</td>
                </tr>";
            $row_count++;
        }
    }
    
    $html_content .= "
            </tbody>
        </table>
        
        <div class='info-box' style='margin-top: 30px; background: #e0f7ff; border-left: 4px solid #00bcd4;'>
            <p style='font-size: 16px; font-weight: bold; color: #1e3a47; margin: 10px 0;'>
                📊 Today's total consumption: <span style='color: #00bcd4;'>" . number_format($total_consumption, 3, '.', '') . " kWh</span>
            </p>
            <p style='font-size: 16px; font-weight: bold; color: #1e3a47; margin: 10px 0;'>
                💰 Total Cost: <span style='color: #4caf50;'>₹" . number_format($total_cost, 2, '.', '') . "</span>
            </p>
        </div>
        
        <div class='footer'>
            <p>💡 <strong>Note:</strong> Energy values are calculated from real-time meter readings. \"Not Connected\" indicates no data was received for that hour.</p>
            <p style='text-align: center; margin-top: 20px;'>Smart Meter System © 2026. All rights reserved.</p>
        </div>
    </body>
    </html>";

    // Use mPDF library if available, otherwise generate simple PDF
    if (class_exists('Mpdf\Mpdf')) {
        // Try mPDF if available
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 15
        ]);
        $mpdf->WriteHTML($html_content);
        $pdf_content = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    } else {
        // Fallback: Use TCPDF
        ob_end_clean();
        require_once __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Smart Meter System');
        $pdf->SetAuthor($user['username']);
        $pdf->SetTitle('Energy Consumption Report');
        $pdf->SetDefaultMonospacedFont('courier');
        $pdf->SetMargins(15, 20, 15);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        
        // Add header
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetTextColor(30, 58, 71);
        $pdf->Cell(0, 10, 'Energy Consumption Report', 0, 1, 'C');
        
        // Separator line
        $pdf->SetDrawColor(0, 188, 212);
        $pdf->Line(15, $pdf->GetY() + 2, 195, $pdf->GetY() + 2);
        $pdf->Ln(5);
        
        // Info box
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(30, 58, 71);
        $pdf->SetFillColor(240, 247, 250);
        $pdf->Cell(0, 7, "Date: {$formatted_date}", 0, 1, 'L', true);
        $pdf->Cell(0, 7, "User: " . htmlspecialchars($user['username']), 0, 1, 'L', true);
        $pdf->Cell(0, 7, "Generated: " . date('Y-m-d H:i:s'), 0, 1, 'L', true);
        $pdf->Ln(5);
        
        // Table
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(30, 58, 71);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(30, 58, 71);
        $pdf->Cell(80, 10, 'Hours', 1, 0, 'C', true);
        $pdf->Cell(0, 10, 'Energy Consumed (kWh)', 1, 1, 'C', true);
        
        // Table data
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetTextColor(0, 0, 0);
        $row_count = 0;
        
        if (!empty($hourly_data)) {
            foreach ($hourly_data as $hours => $energy) {
                $pdf->SetFillColor(($row_count % 2 == 0) ? 249 : 255, ($row_count % 2 == 0) ? 250 : 255, ($row_count % 2 == 0) ? 252 : 255);
                $pdf->SetDrawColor(229, 231, 235);
                
                $energy_text = ($energy === null) ? 'Not Connected' : number_format($energy, 3, '.', '');
                $pdf->SetTextColor(($energy === null) ? 220 : 0, ($energy === null) ? 38 : 131, ($energy === null) ? 38 : 143);
                
                $pdf->Cell(80, 8, $hours, 1, 0, 'L', true);
                $pdf->Cell(0, 8, $energy_text, 1, 1, 'L', true);
                $row_count++;
            }
        }
        
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->MultiCell(0, 5, 'Note: Energy values are calculated from real-time meter readings. "Not Connected" indicates no data was received for that hour.', 0, 'L');
        
        // Add total consumption and cost section
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(30, 58, 71);
        $pdf->SetFillColor(224, 247, 255);
        $pdf->SetDrawColor(0, 188, 212);
        $pdf->Cell(0, 10, "Today's total consumption: " . number_format($total_consumption, 3, '.', '') . " kWh", 1, 1, 'L', true);
        $pdf->SetFillColor(212, 245, 213);
        $pdf->SetDrawColor(76, 175, 80);
        $pdf->Cell(0, 10, "Total Cost: Rs." . number_format($total_cost, 2, '.', ''), 1, 1, 'L', true);
        
        $pdf_content = $pdf->Output('', 'S');
    }

    if ($action === 'download') {
        // Clear any buffered output
        ob_end_clean();
        
        // Send PDF for download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename=' . basename($filename));
        header('Content-Length: ' . strlen($pdf_content));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $pdf_content;
        exit;
    } else if ($action === 'email') {
        // Send via email
        $mail = new PHPMailer(true);
        
        // Save PDF to temp file
        $temp_dir = sys_get_temp_dir();
        $temp_file = $temp_dir . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.pdf';
        file_put_contents($temp_file, $pdf_content);
        
        // Configure SMTP
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'electrosmart.vsp@gmail.com';
        $mail->Password = 'tqyb uuzn goyh ifqc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        $mail->setFrom('electrosmart.vsp@gmail.com', 'Energix');
        $mail->addAddress($user['email'], $user['username']);
        $mail->isHTML(true);
        $mail->Subject = 'Energy Consumption Report - ' . $formatted_date;
        $mail->Body = "<h2>Energy Consumption Report</h2>
            <p>Hi " . htmlspecialchars($user['username']) . ",</p>
            <p>Your energy consumption report for <strong>{$formatted_date}</strong> is ready.</p>
            <p>Please find the detailed PDF report attached. The report includes hourly energy consumption data, generation date, and your user information.</p>
            <p>Best regards,<br>Smart Meter System</p>";
        $mail->addAttachment($temp_file, $filename);
        
        if (!$mail->send()) {
            throw new Exception('Email send failed: ' . $mail->ErrorInfo);
        }
        
        // Clean up
        unlink($temp_file);
        
        // Return success JSON
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'email' => $user['email']
        ]);
    }

} catch (Throwable $e) {
    ob_end_clean();
    error_log('PDF Generation Error: ' . $e->getMessage());
    
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
