<?php
// Run from CLI or via HTTP on the 1st of month to send previous month's reports to users
require_once 'connect.php';
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;

$force = false;
if (php_sapi_name() !== 'cli') {
    // allow manual trigger via ?force=1
    if (isset($_GET['force']) && $_GET['force'] == '1') $force = true;
}

$today = new DateTime();
if ((int)$today->format('d') !== 1 && !$force) {
    echo "Not first of month; aborting. Use ?force=1 to override.\n";
    exit;
}

// previous month
$prev = new DateTime('first day of last month');
$monthParam = $prev->format('Y-m');
$start = DateTime::createFromFormat('Y-m-d', $prev->format('Y-m-01'));
$end = clone $start; $end->modify('last day of this month');

$python = __DIR__ . '/get_daily_consumption.py';
$ndjson = __DIR__ . '/data_' . $start->format('F') . '_' . $start->format('Y') . '.ndjson';
if (!file_exists($ndjson)) $ndjson = __DIR__ . '/data.ndjson';

// fetch all users
$res = $conn->query('SELECT id, username, email FROM users');
if (!$res) { echo "No users found\n"; exit; }

while ($user = $res->fetch_assoc()) {
    $rows = '';
    $dt = clone $start;
    $grand_total = 0.0; $has_any = false;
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
        $rows .= '<tr><td>' . htmlspecialchars($dstr) . '</td><td>' . ($daily_total === null ? 'Not Connected' : number_format($daily_total,3,'.','') . ' kWh') . '</td></tr>';
        $dt->modify('+1 day');
    }

    $total_display = $has_any ? number_format($grand_total,3,'.','') . ' kWh' : '0.000 kWh';
    $html = "<html><head><meta charset='utf-8'><style>body{font-family:Arial,Helvetica,sans-serif}table{width:100%;border-collapse:collapse}th,td{padding:8px;border:1px solid #eee}</style></head><body>";
    $html .= "<h2>Monthly Consumption - " . $start->format('F Y') . "</h2>";
    $html .= "<p><strong>Total for period:</strong> {$total_display}</p>";
    $html .= "<table><thead><tr><th>Date</th><th>Total Consumption (kWh)</th></tr></thead><tbody>" . $rows . "</tbody></table>";
    $html .= "</body></html>";

    // generate PDF using TCPDF to avoid dependency issues in cron
    require_once __DIR__ . '/vendor/tecnickcom/tcpdf/tcpdf.php';
    $pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->SetCreator('Smart Meter System');
    $pdf->SetAuthor($user['username']);
    $pdf->SetTitle('Monthly Consumption');
    $pdf->SetMargins(15,20,15);
    $pdf->SetAutoPageBreak(true,15);
    $pdf->AddPage();
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf_content = $pdf->Output('', 'S');

    // send email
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
        $mail->addAddress($user['email'], $user['username']);
        $mail->isHTML(true);
        $mail->Subject = 'Monthly Consumption Report - ' . $start->format('F Y');
        $mail->Body = '<p>Hi ' . htmlspecialchars($user['username']) . ',</p><p>Please find attached your monthly consumption statement for <strong>' . $start->format('F Y') . '</strong>.</p>';
        $mail->addAttachment($temp, 'Monthly_Statement_' . $monthParam . '.pdf');
        $mail->send();
        unlink($temp);
        echo 'Sent to ' . $user['email'] . "\n";
    } catch (Throwable $e) {
        echo 'Failed for ' . $user['email'] . ': ' . $e->getMessage() . "\n";
    }
}

echo "Done.\n";

?>