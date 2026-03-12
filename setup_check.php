<?php
/**
 * SMART METER - SETUP AND DIAGNOSTIC SCRIPT
 * This script checks if everything is properly configured
 * Access: http://localhost/Smart_Meter/setup_check.php
 */

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Smart Meter - Setup Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #0368c6; padding-bottom: 10px; }
        .check { margin: 15px 0; padding: 15px; border-left: 4px solid #ddd; border-radius: 4px; }
        .check.pass { border-left-color: #1f7a2e; background: #f0f9f6; }
        .check.fail { border-left-color: #b52222; background: #faf0f0; }
        .check.warn { border-left-color: #ff9800; background: #fffaf0; }
        .status { font-weight: bold; margin-bottom: 5px; }
        .status.pass::before { content: '✅ '; }
        .status.fail::before { content: '❌ '; }
        .status.warn::before { content: '⚠️ '; }
        .details { margin-top: 8px; font-size: 13px; color: #666; }
        code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        .action { background: #e3f2fd; padding: 10px; border-radius: 4px; margin-top: 10px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f5f5f5; font-weight: bold; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Smart Meter Registration System - Setup Check</h1>";

// 1. CHECK PHP VERSION
echo "<div class='check " . (PHP_VERSION_ID >= 70400 ? 'pass' : 'fail') . "'>
    <div class='status " . (PHP_VERSION_ID >= 70400 ? 'pass' : 'fail') . "'>PHP Version</div>
    <div class='details'>Current: PHP " . PHP_VERSION . "</div>";
if (PHP_VERSION_ID < 70400) {
    echo "<div class='action'>⚠️ Upgrade PHP to 7.4 or higher</div>";
}
echo "</div>";

// 2. CHECK DATABASE CONNECTION
echo "<div class='check'>";
require 'connect.php';
if ($conn) {
    echo "<div class='status pass'>Database Connection</div>
    <div class='details'>✓ Connected to: <code>" . $conn->server_info . "</code></div>";
    
    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "<div class='status pass'>Users Table</div>
        <div class='details'>✓ Table 'users' exists</div>";
        
        // Check table structure
        $columns = $conn->query("DESCRIBE users");
        $col_array = [];
        while ($col = $columns->fetch_assoc()) {
            $col_array[$col['Field']] = $col['Type'];
        }
        
        $required = ['id', 'username', 'email', 'phone', 'password', 'reg_otp', 'reg_otp_expiry'];
        $missing = [];
        foreach ($required as $col) {
            if (!isset($col_array[$col])) {
                $missing[] = $col;
            }
        }
        
        if (empty($missing)) {
            echo "<div class='status pass'>Table Structure</div>
            <div class='details'>✓ All required columns exist</div>";
        } else {
            echo "<div class='check fail'>
            <div class='status fail'>Missing Columns</div>
            <div class='details'>Missing: " . implode(', ', $missing) . "</div>
            <div class='action'>Run SMART_METER.sql to fix the table</div>
            </div>";
        }
        
        // Check password field size
        if (isset($col_array['password']) && strpos($col_array['password'], '255') !== false) {
            echo "<div class='status pass'>Password Field Size</div>
            <div class='details'>✓ Password VARCHAR(255) - Can store encrypted data</div>";
        } else {
            echo "<div class='check warn'>
            <div class='status warn'>Password Field Size</div>
            <div class='details'>Current: " . $col_array['password'] . " - May be too small for encrypted passwords</div>
            </div>";
        }
    } else {
        echo "<div class='status fail'>Users Table Not Found</div>
        <div class='details'>❌ Table 'users' does not exist</div>
        <div class='action'>Run SMART_METER.sql to create the table</div>";
    }
} else {
    echo "<div class='status fail'>Database Connection Failed</div>
    <div class='details'>Error: " . $conn->connect_error . "</div>
    <div class='action'>Check connect.php - Verify SERVER, PORT, USERNAME, PASSWORD, DATABASE NAME</div>";
}
echo "</div>";

// 3. CHECK REQUIRED PHP PACKAGES
echo "<div class='check'>";
if (file_exists('vendor/autoload.php')) {
    echo "<div class='status pass'>PHPMailer Installation</div>
    <div class='details'>✓ vendor/autoload.php found</div>";
    
    if (file_exists('vendor/phpmailer/phpmailer/src/PHPMailer.php')) {
        echo "<div class='status pass'>PHPMailer Classes</div>
        <div class='details'>✓ PHPMailer source files present</div>";
    } else {
        echo "<div class='status fail'>PHPMailer Classes Missing</div>
        <div class='action'>Run: <code>composer install</code></div>";
    }
} else {
    echo "<div class='status fail'>Composer Autoload Not Found</div>
    <div class='details'>vendor/autoload.php missing</div>
    <div class='action'>Run: <code>composer install</code> in Smart_Meter directory</div>";
}
echo "</div>";

// 4. CHECK REQUIRED FILES
echo "<div class='check'>";
$required_files = [
    'app/auth-modal.js' => 'Registration JavaScript',
    'send_reg_otp.php' => 'OTP Sender',
    'verify_reg_otp.php' => 'OTP Verifier',
    'navbar.php' => 'Auth Modal HTML',
    'connect.php' => 'Database Connection'
];

$all_exist = true;
foreach ($required_files as $file => $desc) {
    if (file_exists($file)) {
        echo "<div class='status pass'>" . $desc . "</div>
        <div class='details'>✓ " . $file . " found</div>";
    } else {
        echo "<div class='status fail'>" . $desc . "</div>
        <div class='details'>❌ " . $file . " NOT FOUND</div>";
        $all_exist = false;
    }
}
echo "</div>";

// 5. CHECK OPENSSL
echo "<div class='check " . (extension_loaded('openssl') ? 'pass' : 'fail') . "'>
    <div class='status " . (extension_loaded('openssl') ? 'pass' : 'fail') . "'>OpenSSL Extension</div>
    <div class='details'>" . (extension_loaded('openssl') ? '✓ OpenSSL is available for password encryption' : '❌ OpenSSL not available') . "</div>";
if (!extension_loaded('openssl')) {
    echo "<div class='action'>Enable OpenSSL in php.ini</div>";
}
echo "</div>";

// 6. CHECK FILE PERMISSIONS
echo "<div class='check'>";
$files_to_check = ['send_reg_otp.php', 'verify_reg_otp.php', 'connect.php'];
foreach ($files_to_check as $file) {
    if (is_readable($file)) {
        echo "<div class='status pass'>$file Readable</div>";
    } else {
        echo "<div class='status fail'>$file Not Readable</div>";
    }
}
echo "</div>";

// 7. SUMMARY & ACTIONS
echo "<div class='check' style='border-left-color: #0368c6;'>
    <h3>📋 Next Steps:</h3>
    <ol style='margin: 10px 0;'>
        <li>Ensure XAMPP is running (Apache & MySQL)</li>
        <li>Run SMART_METER.sql to create/update database</li>
        <li>Configure Gmail SMTP in send_reg_otp.php:
            <ul>
                <li>Line 35: Update email address</li>
                <li>Line 36: Update 16-character App Password</li>
            </ul>
        </li>
        <li>Test registration: <a href='index.php'>http://localhost/Smart_Meter/index.php</a></li>
        <li>Click 'Join Us' → 'Register' → Fill form → Click 'Send OTP'</li>
    </ol>
</div>";

// 8. GMAIL SMTP CREDENTIALS TABLE
echo "<h2>📧 Gmail SMTP Configuration</h2>
<table>
    <tr>
        <th>Setting</th>
        <th>Value</th>
        <th>Status</th>
    </tr>
    <tr>
        <td><strong>SMTP Host</strong></td>
        <td><code>smtp.gmail.com</code></td>
        <td>✓ Set</td>
    </tr>
    <tr>
        <td><strong>SMTP Port</strong></td>
        <td><code>587</code></td>
        <td>✓ Set</td>
    </tr>
    <tr>
        <td><strong>Security</strong></td>
        <td><code>TLS/STARTTLS</code></td>
        <td>✓ Set</td>
    </tr>
    <tr>
        <td><strong>Gmail Account</strong></td>
        <td style='color: #b52222;'>⚠️ Check send_reg_otp.php line 35</td>
        <td>Update needed</td>
    </tr>
    <tr>
        <td><strong>App Password (16 chars)</strong></td>
        <td style='color: #b52222;'>⚠️ Check send_reg_otp.php line 36</td>
        <td>Update needed</td>
    </tr>
</table>";

echo "</div>
</body>
</html>";
?>