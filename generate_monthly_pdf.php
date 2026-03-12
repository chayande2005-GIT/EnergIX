<?php
session_start();
require_once 'connect.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Only allow POST JSON
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['month']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing month or action']);
    exit;
}

$monthParam = $input['month']; // YYYY-MM
$action = $input['action'];

if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid month']);
    exit;
}

// Determine period
list($y, $m) = explode('-', $monthParam);
$start = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $y, $m));
$end = clone $start;
$now = new DateTime();
if ($start->format('Y-m') === $now->format('Y-m')) {
    $end = $now;
} else {
    $end->modify('last day of this month');
}

// Determine NDJSON file for that month
$monthName = $start->format('F');
$monthYearFile = $monthName . '_' . $start->format('Y');
$ndjson = __DIR__ . '/data_' . $monthYearFile . '.ndjson';
if (!file_exists($ndjson)) $ndjson = __DIR__ . '/data.ndjson';

$python = __DIR__ . '/get_daily_consumption.py';
if (!file_exists($python)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Data script missing']);
    exit;
}

$html = "<html><head><meta charset='utf-8'><style>body{font-family:Arial,Helvetica,sans-serif}table{width:100%;border-collapse:collapse;margin-bottom:12px}th,td{padding:8px;border:1px solid #eee}.header{background:#00bcd4;color:#fff;padding:10px 15px;border-radius:6px;margin-bottom:15px} .not-connected{color:#c00;font-style:italic}.date-section{margin-bottom:18px}</style></head><body>";
$dateDisplay = $start->format('F Y');
$html .= "<div class='header'><h2>Monthly Consumption - {$dateDisplay}</h2></div>";

// If client provided detailed days payload, use it to render per-day hourly tables
$grand_total = 0.0; $has_any = false;
if (isset($input['days']) && is_array($input['days'])) {
    $days = $input['days'];
    foreach ($days as $d) {
        $dstr = htmlspecialchars($d['date'] ?? '');
        $html .= "<div class='date-section'><h3>" . $dstr . "</h3>";
        $html .= "<table><thead><tr><th>Hours</th><th>Energy Consumed (kWh)</th></tr></thead><tbody>";
        $daily_sum = 0.0; $daily_has = false;
        if (isset($d['hourly']) && is_array($d['hourly'])) {
            // sort keys by hour
            $keys = array_keys($d['hourly']);
            usort($keys, function($a,$b){ return intval(substr($a,0,2)) - intval(substr($b,0,2)); });
            foreach ($keys as $k) {
                $val = $d['hourly'][$k];
                $html .= '<tr><td><strong>' . htmlspecialchars($k) . '</strong></td><td>' . ($val === null ? '<span class="not-connected">Not Connected</span>' : number_format(floatval($val),3,'.','') . ' kWh') . '</td></tr>';
                if ($val !== null) { $daily_has = true; $daily_sum += floatval($val); }
            }
        }
        $html .= '</tbody></table>';
        if ($daily_has) { $grand_total += round($daily_sum,3); $has_any = true; }
        $html .= '</div>';
    }
    // compute totals and cost at the end
    $total_value = $has_any ? round($grand_total,3) : 0.0;
    $total_display = number_format($total_value,3,'.','') . ' kWh';
    // choose rate based on total (non-progressive)
    if ($total_value <= 75) {
        $rate = 3.53;
    } else if ($total_value <= 200) {
        $rate = 4.27;
    } else if ($total_value <= 400) {
        $rate = 5.55;
    } else {
        $rate = 6.70;
    }
    $cost = number_format($total_value * $rate, 2, '.', '');
    $generated_at = date('Y-m-d H:i:s');
    $html .= "<p style='margin-top:12px;font-size:14px;'><strong>Total for period:</strong> {$total_display}</p>";
    $html .= "<p style='margin-top:4px;font-size:14px;'><strong>Cost (@ ₹{$rate}/kWh):</strong> ₹{$cost}</p>";
    $html .= "<p style='margin-top:20px;font-size:12px;color:#666'>Generated: " . $generated_at . "</p></body></html>";
} else {
    // fallback: compute per-day totals by calling python (old behaviour)
    $rows = '';
    $dt = clone $start;
    $grand_total = 0.0;
    $has_any = false;
    while ($dt <= $end) {
        $dstr = $dt->format('Y-m-d');
        $cmd = 'python ' . escapeshellarg($python) . ' ' . escapeshellarg($ndjson) . ' ' . escapeshellarg($dstr);
        $out = shell_exec($cmd);
        $daily_total = null;
        if ($out) {
            $parsed = json_decode($out, true);
            if (is_array($parsed)) {
                $sum = 0.0; $has = false;
                foreach ($parsed as $v) { if ($v !== null) { $has = true; $sum += floatval($v); } }
                if ($has) { $daily_total = round($sum,3); $grand_total += $daily_total; $has_any = true; }
            }
        }
        $rows .= '<tr><td>' . htmlspecialchars($dstr) . '</td><td>' . ($daily_total === null ? '<span class="not-connected">Not Connected</span>' : number_format($daily_total,3,'.','') . ' kWh') . '</td></tr>';
        $dt->modify('+1 day');
    }

    $total_value = $has_any ? round($grand_total,3) : 0.0;
    $total_display = number_format($total_value,3,'.','') . ' kWh';
    // choose rate
    if ($total_value <= 75) { $rate = 3.53; }
    else if ($total_value <= 200) { $rate = 4.27; }
    else if ($total_value <= 400) { $rate = 5.55; }
    else { $rate = 6.70; }
    $cost = number_format($total_value * $rate, 2, '.', '');
    $html .= "<table><thead><tr><th>Date</th><th>Total Consumption (kWh)</th></tr></thead><tbody>" . $rows . "</tbody></table>";
    $html .= "<p style='margin-top:12px;font-size:14px;'><strong>Total for period:</strong> {$total_display}</p>";
    $html .= "<p style='margin-top:4px;font-size:14px;'><strong>Cost (@ ₹{$rate}/kWh):</strong> ₹{$cost}</p>";
    $html .= "<p style='margin-top:20px;font-size:12px;color:#666'>Generated: " . date('Y-m-d H:i:s') . "</p></body></html>";
}

// Create PDF (mPDF preferred)
$pdf_content = null;
if (class_exists('Mpdf\\Mpdf')) {
    try {
        $mpdf = new \Mpdf\Mpdf(['mode'=>'utf-8','format'=>'A4']);
        $mpdf->WriteHTML($html);
        $pdf_content = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
    } catch (Throwable $e) {
        $pdf_content = null;
    }
}

if ($pdf_content === null) {
    // Fallback to TCPDF
    ob_start();
    require_once __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';
    $pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->SetCreator('Smart Meter System');
    $pdf->SetAuthor('Smart Meter');
    $pdf->SetTitle('Monthly Consumption');
    $pdf->SetMargins(15,20,15);
    $pdf->SetAutoPageBreak(true,15);
    $pdf->AddPage();
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf_content = $pdf->Output('', 'S');
}

if ($action === 'download') {
    // Return PDF blob
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename=Monthly_Statement_' . $monthParam . '.pdf');
    echo $pdf_content;
    exit;
} else if ($action === 'email') {
    // Send PDF to logged-in user's email
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success'=>false,'message'=>'Not logged in']); exit;
    }
    $uid = $_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT username,email FROM users WHERE id = ?');
    $stmt->bind_param('i',$uid); $stmt->execute(); $res = $stmt->get_result(); $u = $res->fetch_assoc(); $stmt->close();
    if (!$u) { echo json_encode(['success'=>false,'message'=>'User not found']); exit; }

    try {
        $mail = new PHPMailer(true);
        $temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('monthly_', true) . '.pdf';
        file_put_contents($temp, $pdf_content);

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'electrosmart.vsp@gmail.com';
        $mail->Password = 'tqyb uuzn goyh ifqc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('electrosmart.vsp@gmail.com', 'Smart Meter System');
        $mail->addAddress($u['email'], $u['username']);
        $mail->isHTML(true);
        $mail->Subject = 'Monthly Consumption Report - ' . $start->format('F Y');
        $mail->Body = '<p>Hi ' . htmlspecialchars($u['username']) . ',</p><p>Please find attached your monthly consumption statement for <strong>' . $start->format('F Y') . '</strong>.</p><p>Regards,<br/>Smart Meter System</p>';
        $mail->addAttachment($temp, 'Monthly_Statement_' . $monthParam . '.pdf');
        $mail->send();
        unlink($temp);
        echo json_encode(['success'=>true,'email'=>$u['email']]);
        exit;
    } catch (Throwable $e) {
        error_log('Monthly email error: ' . $e->getMessage());
        echo json_encode(['success'=>false,'message'=>'Email send failed']);
        exit;
    }
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);

?>