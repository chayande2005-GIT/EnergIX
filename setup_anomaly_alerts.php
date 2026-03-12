<?php
/**
 * Setup script for Anomaly Detection feature
 * Run this once to create the necessary database tables
 */

require_once 'connect.php';

$tables_sql = [
    // Main anomaly alerts table
    "CREATE TABLE IF NOT EXISTS anomaly_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        alert_date DATE NOT NULL,
        alert_hour INT NOT NULL,
        timestamp BIGINT NOT NULL,
        actual_kwh DECIMAL(10, 6) NOT NULL,
        expected_kwh DECIMAL(10, 6) NOT NULL,
        z_score DECIMAL(8, 4) NOT NULL,
        anomaly_type ENUM('spike', 'drop', 'outlier', 'sustained') NOT NULL,
        severity INT NOT NULL,
        explanation TEXT NOT NULL,
        acknowledged BOOLEAN DEFAULT FALSE,
        acknowledged_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_created (user_id, created_at),
        INDEX idx_alert_date (alert_date),
        INDEX idx_severity (severity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Sustained anomalies table
    "CREATE TABLE IF NOT EXISTS sustained_anomalies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        anomaly_date DATE NOT NULL,
        start_hour INT NOT NULL,
        end_hour INT NOT NULL,
        duration_hours INT NOT NULL,
        severity INT NOT NULL,
        explanation TEXT NOT NULL,
        acknowledged BOOLEAN DEFAULT FALSE,
        acknowledged_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_date (user_id, anomaly_date),
        INDEX idx_severity (severity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Detection log table
    "CREATE TABLE IF NOT EXISTS anomaly_detection_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        run_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        total_anomalies INT DEFAULT 0,
        total_sustained INT DEFAULT 0,
        hours_analyzed INT DEFAULT 72,
        execution_time_seconds INT DEFAULT 0,
        status ENUM('success', 'partial', 'failed') DEFAULT 'success',
        error_message TEXT,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_timestamp (user_id, run_timestamp)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

$success_count = 0;
$error_count = 0;

echo "Setting up Anomaly Detection database tables...\n\n";

foreach ($tables_sql as $sql) {
    try {
        if ($conn->query($sql)) {
            $table_name = preg_match('/TABLE.*?(\w+)\s*\(/', $sql, $matches) ? $matches[1] : 'unknown';
            echo "✓ Table '{$table_name}' is ready\n";
            $success_count++;
        } else {
            throw new Exception($conn->error);
        }
    } catch (Exception $e) {
        // Table might already exist, continue
        if (strpos($e->getMessage(), 'already exists') === false) {
            echo "✗ Error: " . $e->getMessage() . "\n";
            $error_count++;
        } else {
            echo "✓ Table already exists\n";
            $success_count++;
        }
    }
}

echo "\n" . str_repeat('=', 50) . "\n";
echo "Setup Complete!\n";
echo "✓ {$success_count} tables created/verified\n";

if ($error_count > 0) {
    echo "⚠ {$error_count} errors occurred\n";
}

echo "\nNext steps:\n";
echo "1. Ensure scipy and numpy are installed: pip install scipy numpy\n";
echo "2. Go to your dashboard and the 'Energy Anomaly Alerts' section will appear\n";
echo "3. The system will automatically detect anomalies every 30 minutes\n";
echo "4. You can manually refresh anomalies using the refresh button\n";

$conn->close();
?>
