CREATE DATABASE SMART_METER;
USE SMART_METER;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255),
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(10),
    gender VARCHAR(12),
    state varchar(50),
    city VARCHAR(50),
    dist VARCHAR(50),
    pin VARCHAR(7),
    password VARCHAR(255) NOT NULL,
    mpin VARCHAR(255) DEFAULT NULL,
    is_mpin_enabled BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
DROP TABLE users;
-- Add current_location column to users table
ALTER TABLE users ADD COLUMN current_location VARCHAR(500) DEFAULT NULL COMMENT 'Stores latitude,longitude format';

-- Create index for faster queries
CREATE INDEX idx_user_location ON users(id, current_location);




create table pending_registration (
	id INT AUTO_INCREMENT PRIMARY KEY,
    username varchar(255),
    email VARCHAR(100),
    phone numeric(30),
    gender VARCHAR(12),
    state varchar(50),
    city VARCHAR(50),
    dist VARCHAR(50),
    pin numeric(7),
    password VARCHAR(255) not null,
    reg_otp VARCHAR(10),
    reg_otp_expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
DROP TABLE pending_registration;

CREATE TABLE pending_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255),
    email VARCHAR(100),
    password VARCHAR(255) NOT NULL,
    login_otp VARCHAR(10),
    login_otp_expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);




CREATE TABLE IF NOT EXISTS anomaly_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    alert_date DATE NOT NULL,
    alert_hour INT NOT NULL,
    check (alert_hour between 0 and 23),
    timestamp BIGINT NOT NULL,
    actual_kwh DECIMAL(10, 6) NOT NULL,
    expected_kwh DECIMAL(10, 6) NOT NULL,
    z_score DECIMAL(8, 4) NOT NULL,
    anomaly_type ENUM('spike', 'drop', 'outlier', 'sustained') NOT NULL,
    severity INT NOT NULL,
    check (severity between 1 and 10),
    explanation TEXT NOT NULL,
    acknowledged BOOLEAN DEFAULT FALSE,
    acknowledged_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_created (user_id, created_at),
    INDEX idx_alert_date (alert_date),
    INDEX idx_severity (severity)
);

CREATE TABLE IF NOT EXISTS sustained_anomalies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    anomaly_date DATE NOT NULL,
    start_hour INT NOT NULL,
    check (start_hour between 0 and 23),
    end_hour INT NOT NULL,
    check (end_hour between 0 and 23),
    duration_hours INT NOT NULL,
    severity INT NOT NULL,
    check (severity between 0 and 10),
    explanation TEXT NOT NULL,
    acknowledged BOOLEAN DEFAULT FALSE,
    acknowledged_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, anomaly_date),
    INDEX idx_severity (severity)
);

-- Table for tracking anomaly detection execution history
CREATE TABLE IF NOT EXISTS anomaly_detection_log (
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
);



-- Smart Load Management / Peak Shaving Database Schema
USE smart_meter;

-- Table to store device/load information
CREATE TABLE IF NOT EXISTS devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    device_name VARCHAR(255) NOT NULL,
    device_type VARCHAR(100) NOT NULL COMMENT 'e.g., AC, Heater, Refrigerator, Water Pump',
    power_rating DECIMAL(10, 2) NOT NULL COMMENT 'in Watts',
    priority_level INT DEFAULT 5 COMMENT '1=Critical, 5=Non-essential',
    is_controllable BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_device (user_id, device_name)
);

-- Table to store peak hour configurations
CREATE TABLE IF NOT EXISTS peak_hour_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    peak_start_hour INT DEFAULT 18 COMMENT '0-23 hours',
    peak_end_hour INT DEFAULT 22 COMMENT '0-23 hours',
    consumption_threshold DECIMAL(10, 2) DEFAULT 5000 COMMENT 'in Watts',
    enable_auto_shaving BOOLEAN DEFAULT TRUE,
    enable_notifications BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table to store automated load shaving decisions
CREATE TABLE IF NOT EXISTS load_shaving_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    device_id INT NOT NULL,
    shaving_action VARCHAR(50) DEFAULT 'reduce' COMMENT 'reduce, disconnect, schedule',
    reduction_percentage INT DEFAULT 50 COMMENT '0-100',
    start_time DATETIME,
    end_time DATETIME,
    ai_recommendation TEXT,
    created_by VARCHAR(20) DEFAULT 'auto' COMMENT 'auto or manual',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
);

-- Table to store AI recommendations from Gemini
CREATE TABLE IF NOT EXISTS ai_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recommendation_text LONGTEXT NOT NULL,
    current_consumption DECIMAL(10, 2),
    threshold DECIMAL(10, 2),
    confidence_score DECIMAL(3, 2),
    suggested_actions JSON,
    estimated_savings DECIMAL(10, 2) COMMENT 'in Rupees',
    is_accepted BOOLEAN DEFAULT FALSE,
    processed_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table to track load management history
CREATE TABLE IF NOT EXISTS load_management_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    device_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL COMMENT 'shave, restore, reduce',
    action_value DECIMAL(10, 2),
    previous_power DECIMAL(10, 2),
    new_power DECIMAL(10, 2),
    ai_triggered BOOLEAN DEFAULT FALSE,
    money_saved DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE,
    INDEX idx_user_time (user_id, created_at),
    INDEX idx_device_time (device_id, created_at)
);

-- Table to store electricity tariff information
CREATE TABLE IF NOT EXISTS tariff_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    normal_rate DECIMAL(10, 4) DEFAULT 6.50 COMMENT 'per kWh',
    peak_rate DECIMAL(10, 4) DEFAULT 8.50 COMMENT 'per kWh during peak hours',
    off_peak_rate DECIMAL(10, 4) DEFAULT 4.00 COMMENT 'per kWh during off-peak',
    peak_start_hour INT DEFAULT 18,
    peak_end_hour INT DEFAULT 22,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for faster queries
CREATE INDEX idx_devices_user ON devices(user_id);
CREATE INDEX idx_peak_config_user ON peak_hour_config(user_id);
CREATE INDEX idx_shaving_user_time ON load_shaving_schedule(user_id, start_time);
CREATE INDEX idx_recommendations_user ON ai_recommendations(user_id, created_at);
CREATE INDEX idx_tariff_user ON tariff_config(user_id);



-- Energy Chat History Table
-- Stores conversation history between users and AI energy assistant

CREATE TABLE IF NOT EXISTS energy_chat_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_message TEXT NOT NULL,
    ai_response LONGTEXT,
    insight_level ENUM('low', 'moderate', 'high') DEFAULT 'moderate',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Energy Insights Cache Table
-- Stores pre-calculated insights to reduce API calls

CREATE TABLE IF NOT EXISTS energy_insights_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    insight_type VARCHAR(50) NOT NULL,
    insight_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_type (user_id, insight_type),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- Chat Session Metadata Table
-- Tracks active chat sessions for real-time features

CREATE TABLE IF NOT EXISTS energy_chat_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    message_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_session_token (session_token),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create session_tokens table for persistent session management
CREATE TABLE IF NOT EXISTS session_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    browser_id VARCHAR(255) NOT NULL COMMENT 'Unique identifier for browser',
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL COMMENT '1 hour from login',
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_tokens (user_id),
    INDEX idx_token (token),
    INDEX idx_expires_at (expires_at),
    INDEX idx_browser_user (user_id, browser_id),
    CONSTRAINT unique_active_token_per_browser UNIQUE (user_id, browser_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

drop table session_tokens;

