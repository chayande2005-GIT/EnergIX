<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Not logged in - redirect to index.php with login modal
    header('Location: index.php?login=required');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data using MySQLi
$stmt = $conn->prepare("SELECT id, username, email, is_mpin_enabled FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    // User not found - clear session and redirect
    session_destroy();
    header('Location: index.php?login=required');
    exit;
}

$stmt->close();


// Function to check if Socket.IO server is running on port 5000
function isServerRunning($host = '127.0.0.1', $port = 5000, $timeout = 1) {
    $connection = @fsockopen($host, $port, $errno, $errstr, $timeout);
    if ($connection) {
        fclose($connection);
        return true;
    }
    return false;
}

$serverRunning = isServerRunning();

// If server is not running, show blocking overlay immediately
if (!$serverRunning) {
    http_response_code(503);
    // Don't exit yet, render the page with overlay
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Smart Meter — Dashboard</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

  <!-- Socket.IO client (CDN) -->
  <script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>

  <!-- Leaflet Map (for location selection) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

  <style>
  :root{
    --bg:#f6fbfc; --card:#ffffff; --muted:#6b7280; --accent:#0b94a8;
    --danger:#ef6b6b; --success:#34c759; --container:1200px;
  }
  html,body{height:100%;margin:0;font-family:Inter,system-ui,Segoe UI,Roboto,Arial;background:var(--bg);color:#0f172a;}
  .site-wrap{max-width:var(--container);margin:1.25rem auto;padding:1rem;}
  /* make chart column wider (landscape) and left column slightly narrower */
  .grid{display:grid;grid-template-columns:1fr 2.6fr;gap:2rem;align-items:start;}
  .left-col{display:grid;gap:1.5rem;}
  .card{background:var(--card);border-radius:12px;padding:1.6rem;box-shadow:0 8px 30px rgba(8,16,20,.06);}
  .card h2{margin:0 0 .9rem;font-size:1.05rem;font-weight:700;color:#062a2f;}
  .metrics{display:flex;gap:1rem;align-items:stretch;}
  .metric{flex:1;background:#f1fbfc;border-radius:10px;padding:1rem;display:flex;flex-direction:column;align-items:center;justify-content:center;}
  .metric .label{font-size:.85rem;color:var(--muted);font-weight:600;}
  .metric .value{font-size:1.7rem;font-weight:800;color:var(--accent);margin-top:.35rem;}
  .quick-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;}
  .total-val{font-weight:800;font-size:1.8rem;color:#0b5560;}
  .control-btn{padding:.6rem 1rem;border-radius:8px;border:0;color:#fff;font-weight:700;cursor:pointer;min-width:110px;}
  .control-btn.off{background:var(--danger);}
  .control-btn.on{background:var(--success);}
  /* Chart column (landscape proportions) */
  .chart-card{display:flex;flex-direction:column;gap:1rem;min-height:100%;}
  .chart-wrapper{position:relative;width:100%;height:360px;border-radius:10px;overflow:hidden;} /* reduced height for landscape */
  canvas{display:block;width:100% !important;height:100% !important;background:linear-gradient(180deg,#ffffff,#f7ffff);}
  footer{margin:2rem 0 1rem;color:var(--muted);text-align:center;}

  /* Responsive: stack and increase chart height on narrow screens */
  @media (max-width:1100px){ .grid{grid-template-columns:1fr;} .chart-wrapper{height:420px;} }
  @media (max-width:720px){ .metrics{flex-direction:column;} .chart-wrapper{height:360px;} }

  /* Overlay styles */
  .server-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.6s ease-out;
  }
  .server-overlay.fade-out {
    opacity: 0;
    pointer-events: none;
  }
  .site-wrap {
    transition: filter 0.6s ease-out;
  }
  .blur-content {
    filter: blur(5px);
    pointer-events: none;
  }
  .server-overlay button {
    padding: 1rem 2rem;
    background: var(--accent);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.2rem;
    font-weight: 700;
    cursor: pointer;
    opacity: 1;
    box-shadow: 0 4px 12px rgba(0,0,0,0.5);
    transition: transform 0.2s ease;
  }
  .server-overlay button:hover {
    transform: scale(1.05);
  }
  .server-overlay button:disabled {
    opacity: 0.7;
    cursor: not-allowed;
  }

  /* Weather Widget Styles */
  .weather-toggle-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
  }

  .weather-toggle-btn {
    padding: 0.6rem 1.2rem;
    border-radius: 8px;
    border: 2px solid var(--accent);
    background: white;
    color: var(--accent);
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .weather-toggle-btn.disabled {
    background: var(--accent);
    color: white;
  }

  .weather-toggle-btn.disabled:hover {
    background: #0a7a8e;
    border-color: #0a7a8e;
  }

  .weather-widget {
    display: none;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 1.5rem;
    color: white;
    box-shadow: 0 8px 30px rgba(11, 148, 168, 0.2);
    margin-top: 1rem;
  }

  .weather-widget.active {
    display: block;
    animation: slideIn 0.3s ease;
  }

  @keyframes slideIn {
    from {
      opacity: 0;
      transform: translateY(-10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .weather-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
  }

  .weather-header h3 {
    margin: 0;
    font-size: 1.3rem;
  }

  .weather-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
  }

  .weather-item {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
  }

  .weather-item .label {
    font-size: 0.8rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
  }

  .weather-item .value {
    font-size: 1.5rem;
    font-weight: 700;
  }

  .weather-description {
    text-align: center;
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
    text-transform: capitalize;
  }

  /* Risk Status Bar */
  .risk-status-container {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    padding: 1rem;
  }

  .risk-label {
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    font-weight: 600;
  }

  .risk-bar {
    width: 100%;
    height: 8px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 0.5rem;
  }

  .risk-fill {
    height: 100%;
    background: linear-gradient(90deg, #34c759, #ffc107, #ef6b6b);
    width: 0%;
    transition: width 0.5s ease;
  }

  .risk-text {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 700;
    font-size: 0.95rem;
  }

  .risk-value {
    background: rgba(255, 255, 255, 0.2);
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.9rem;
  }

  .risk-status-fine {
    color: #34c759;
  }

  .risk-status-moderate {
    color: #ffc107;
  }

  .risk-status-alert {
    color: #ef6b6b;
  }

  /* Location Modal */
  .location-modal {
    display: none;
    position: fixed;
    z-index: 3000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
  }

  .location-modal.active {
    display: flex;
  }

  .location-modal-content {
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    width: 90%;
    max-width: 500px;
    padding: 2rem;
    animation: slideUp 0.3s ease;
  }

  @keyframes slideUp {
    from {
      transform: translateY(20px);
      opacity: 0;
    }
    to {
      transform: translateY(0);
      opacity: 1;
    }
  }

  .location-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e5e7eb;
  }

  .location-modal-header h2 {
    margin: 0;
    font-size: 1.3rem;
    color: #062a2f;
  }

  .close-location-modal {
    background: none;
    border: none;
    font-size: 1.8rem;
    cursor: pointer;
    color: #6b7280;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s ease;
  }

  .close-location-modal:hover {
    color: #062a2f;
  }

  .location-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .location-option-btn {
    padding: 1.2rem;
    border: 2px solid #e5e7eb;
    background: white;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    color: #062a2f;
    transition: all 0.2s ease;
    font-size: 0.95rem;
  }

  .location-option-btn:hover {
    border-color: var(--accent);
    background: #f0fdff;
    color: var(--accent);
  }

  /* Device Location Confirmation */
  .confirmation-modal {
    display: none;
    position: fixed;
    z-index: 3100;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
  }

  .confirmation-modal.active {
    display: flex;
  }

  .confirmation-modal-content {
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    width: 90%;
    max-width: 400px;
    padding: 2rem;
    text-align: center;
    animation: slideUp 0.3s ease;
  }

  .confirmation-modal-content h3 {
    margin: 0 0 1rem;
    color: #062a2f;
    font-size: 1.2rem;
  }

  .confirmation-modal-content p {
    color: #6b7280;
    margin-bottom: 1.5rem;
    line-height: 1.6;
  }

  .confirmation-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
  }

  .confirmation-btn {
    padding: 0.75rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .btn-yes {
    background: var(--success);
    color: white;
  }

  .btn-yes:hover {
    opacity: 0.9;
  }

  .btn-no {
    background: var(--danger);
    color: white;
  }

  .btn-no:hover {
    opacity: 0.9;
  }

  /* Map Modal */
  .map-modal {
    display: none;
    position: fixed;
    z-index: 3000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
  }

  .map-modal.active {
    display: flex;
  }

  .map-modal-content {
    background: white;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    width: 95%;
    max-width: 800px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    animation: slideUp 0.3s ease;
  }

  .map-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 2px solid #e5e7eb;
  }

  .map-modal-header h2 {
    margin: 0;
    font-size: 1.3rem;
    color: #062a2f;
  }

  #mapContainer {
    flex: 1;
    min-height: 500px;
    border-radius: 0 0 16px 16px;
  }

  .map-controls {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    padding: 1.5rem;
    border-top: 2px solid #e5e7eb;
  }

  .map-btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  .map-btn-save {
    background: var(--success);
    color: white;
  }

  .map-btn-save:hover {
    opacity: 0.9;
  }

  .map-btn-cancel {
    background: var(--muted);
    color: white;
  }

  .map-btn-cancel:hover {
    opacity: 0.9;
  }

  /* Loading indicator */
  .loading-spinner-small {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
  }

  /* Anomaly Alert Styles */
  .anomaly-alert-item {
    padding: 1.2rem;
    border-left: 4px solid #ef6b6b;
    background: #fef2f2;
    border-radius: 8px;
    margin-bottom: 0.8rem;
    transition: all 0.3s ease;
  }

  .anomaly-alert-item.severity-high {
    border-left-color: #dc2626;
    background: #fee2e2;
  }

  .anomaly-alert-item.severity-medium {
    border-left-color: #f59e0b;
    background: #fef3c7;
  }

  .anomaly-alert-item.severity-low {
    border-left-color: #fbbf24;
    background: #fef9e7;
  }

  .anomaly-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.6rem;
  }

  .anomaly-type {
    display: inline-block;
    padding: 0.3rem 0.8rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    background: rgba(0, 0, 0, 0.1);
    color: #0f172a;
  }

  .anomaly-severity {
    font-size: 0.85rem;
    font-weight: 600;
    background: rgba(0, 0, 0, 0.1);
    padding: 0.2rem 0.6rem;
    border-radius: 4px;
  }

  .anomaly-time {
    font-size: 0.9rem;
    color: #6b7280;
    margin-bottom: 0.4rem;
  }

  .anomaly-values {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.8rem;
    margin: 0.8rem 0;
    padding: 0.8rem;
    background: rgba(255, 255, 255, 0.6);
    border-radius: 6px;
    font-size: 0.85rem;
  }

  .anomaly-value {
    display: flex;
    flex-direction: column;
  }

  .anomaly-value-label {
    color: #6b7280;
    font-weight: 500;
    margin-bottom: 0.2rem;
  }

  .anomaly-value-data {
    font-weight: 600;
    color: #0f172a;
    font-size: 1rem;
  }

  .anomaly-explanation {
    font-size: 0.9rem;
    color: #374151;
    font-style: italic;
    margin-top: 0.6rem;
    padding-top: 0.6rem;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
  }

  .anomaly-dismiss {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    font-size: 1.2rem;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s ease;
  }

  .anomaly-dismiss:hover {
    color: #0f172a;
  }

  @keyframes spin {
    to { transform: rotate(360deg); }
  }

  </style>

</head>
<body>
  <?php include 'navbar_registered.php'; ?>

  <div class="site-wrap <?php if (!$serverRunning) echo 'blur-content'; ?>">
    <div class="grid">
      <div class="left-col">
        <section class="card">
          <h2>Energy Dashboard</h2>
          <div class="metrics">
            <div class="metric">
              <div class="label">Voltage(V)</div>
              <div id="voltageValue" class="value">0.0</div>
            </div>
            <div class="metric">
              <div class="label">Current(A)</div>
              <div id="currentValue" class="value">0.00</div>
            </div>
            <div class="metric">
              <div class="label">Power(W)</div>
              <div id="powerValue" class="value">0</div>
            </div>
          </div>
        </section>

        <section class="card">
          <h2>Total Energy & Quick Actions</h2>
          <div class="quick-row" style="margin-top:.6rem;">
            <div>
              <div style="color:var(--muted);font-size:.95rem;font-weight:600;">Total Energy (kWh)</div>
              <div id="totalEnergyTable" class="total-val" style="margin-top:.4rem;">0.00</div>
            </div>
            <div style="text-align:right;">
              <div style="color:var(--muted);font-size:.95rem;margin-bottom:.45rem;font-weight:600;">Control Power</div>
              <button id="controlPowerBtn" class="control-btn off">OFF</button>
            </div>
          </div>
        </section>
      </div>

      <aside class="chart-card card">
        <h2>Live Voltage (V)</h2>
        <div class="chart-wrapper">
          <canvas id="usageChart"></canvas>
        </div>
      </aside>
    </div>

    <!-- Weather Widget Section -->
    <div class="card" style="margin-top: 2rem;">
      <div class="weather-toggle-container">
        <h2>Weather Status</h2>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
          <button id="weatherToggleBtn" class="weather-toggle-btn">Show</button>
          <button id="editLocationBtn" style="background: none; border: none; font-size: 1.3rem; cursor: pointer; padding: 0.5rem; color: var(--accent); transition: all 0.3s ease; display: flex; align-items: center; justify-content: center;" title="Edit location">✎</button>
        </div>
      </div>

      <div id="weatherWidget" class="weather-widget">
        <div class="weather-header">
          <h3 id="weatherLocation">Weather</h3>
          <div id="weatherIcon" style="font-size: 2.5rem;">☀️</div>
        </div>

        <div class="weather-info">
          <div class="weather-item">
            <div class="label">Temperature</div>
            <div class="value" id="weatherTemp">--°C</div>
          </div>
          <div class="weather-item">
            <div class="label">Humidity</div>
            <div class="value" id="weatherHumidity">--%</div>
          </div>
          <div class="weather-item">
            <div class="label">Pressure</div>
            <div class="value" id="weatherPressure">-- hPa</div>
          </div>
          <div class="weather-item">
            <div class="label">Wind Speed</div>
            <div class="value" id="weatherWindSpeed">-- m/s</div>
          </div>
        </div>

        <div class="weather-description" id="weatherDescription">--</div>

        <!-- Risk Status Bar -->
        <div class="risk-status-container">
          <div class="risk-label">⚡ Thunderstorm Risk (Next 1 Hour)</div>
          <div class="risk-bar">
            <div id="riskFill" class="risk-fill" style="width: 0%;"></div>
          </div>
          <div class="risk-text">
            <span>Risk Level</span>
            <div>
              <span class="risk-value" id="riskPercentage">0%</span>
              <span id="riskStatus" class="risk-status-fine" style="margin-left: 0.5rem; font-size: 1rem;">Fine</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Anomaly Alert Section (AI-Powered Energy Anomaly Detection) -->
    <div class="card" style="margin-top: 2rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h2>🔍 Energy Anomaly Alerts</h2>
        <button id="refreshAnomaliesBtn" style="background: none; border: none; font-size: 1.3rem; cursor: pointer; padding: 0.5rem; color: var(--accent); transition: all 0.3s ease; display: flex; align-items: center; justify-content: center;" title="Refresh anomalies">🔄</button>
      </div>
      
      <div id="anomaliesContainer" style="display: none;">
        <div id="anomalyAlertsList" style="display: grid; gap: 1rem;">
          <!-- Anomalies will be populated here -->
        </div>
      </div>
      
      <div id="anomaliesLoading" style="text-align: center; padding: 2rem; color: var(--muted);">
        <div style="font-size: 0.9rem; margin-bottom: 1rem;">Analyzing energy patterns...</div>
        <div style="display: inline-block; width: 20px; height: 20px; border: 2px solid rgba(11, 148, 168, 0.3); border-top-color: var(--accent); border-radius: 50%; animation: spin 1s linear infinite;"></div>
      </div>
      
      <div id="anomaliesEmpty" style="display: none; text-align: center; padding: 2rem; color: var(--muted);">
        <div style="font-size: 1.2rem; margin-bottom: 0.5rem;">✅ No anomalies detected</div>
        <div style="font-size: 0.9rem;">Your energy consumption is normal.</div>
      </div>
      
      <div id="anomaliesError" style="display: none; padding: 1rem; background: #fee2e2; border-radius: 8px; color: #991b1b; border: 1px solid #fca5a5;">
        <div style="font-weight: 600; margin-bottom: 0.5rem;">⚠️ Detection Unavailable</div>
        <div id="anomaliesErrorMessage" style="font-size: 0.9rem;">Unable to analyze energy patterns. Please try again later.</div>
      </div>
    </div>

  </div>
  <!-- <?php include 'energy_chat_widget.php'; ?> -->

  <!-- Location Management Modal -->
  <div id="locationModal" class="location-modal">
    <div class="location-modal-content">
      <div class="location-modal-header">
        <h2>Set Meter Location</h2>
        <button id="closeLocationModal" class="close-location-modal">&times;</button>
      </div>
      <p style="color: #6b7280; margin-bottom: 1.5rem; text-align: center;">Choose how you want to set your meter's location:</p>
      <div class="location-options">
        <button id="deviceLocationBtn" class="location-option-btn">📍 Get Device Location</button>
        <button id="mapLocationBtn" class="location-option-btn">🗺️ Open Map</button>
      </div>
    </div>
  </div>

  <!-- Device Location Confirmation Modal -->
  <div id="confirmationModal" class="confirmation-modal">
    <div class="confirmation-modal-content">
      <h3>📍 Device Location</h3>
      <p>Is your Meter installed near you?</p>
      <p style="font-size: 0.9rem; opacity: 0.8; margin-bottom: 1rem;">(If your meter is at a different location, please use the map option)</p>
      <div class="confirmation-buttons">
        <button id="confirmYesBtn" class="confirmation-btn btn-yes">Yes</button>
        <button id="confirmNoBtn" class="confirmation-btn btn-no">No, Cancel</button>
      </div>
    </div>
  </div>

  <!-- Map Location Modal -->
  <div id="mapModal" class="map-modal">
    <div class="map-modal-content">
      <div class="map-modal-header">
        <h2>📍 Select Meter Location</h2>
        <button id="closeMapModal" class="close-location-modal">&times;</button>
      </div>
      <div style="position: relative;">
        <div class="map-search-wrapper" style="position:absolute;z-index:5010;left:16px;right:16px;top:12px;display:flex;justify-content:center;pointer-events:none;">
          <div style="width:100%;max-width:640px;pointer-events:auto;">
            <input id="mapSearchInput" type="text" placeholder="Search address or place (press Enter)" style="width:100%;padding:0.6rem 0.8rem;border-radius:8px;border:1px solid #cbd5e1;box-shadow:0 4px 12px rgba(2,6,23,0.08);font-size:0.95rem;outline:none;">
            <div id="mapSearchSuggestions" style="background:white;border-radius:8px;border:1px solid #e6eef0;margin-top:6px;max-height:260px;overflow:auto;display:none;"></div>
          </div>
        </div>
        <div id="mapContainer"></div>
      </div>
      <div class="map-controls">
        <button id="mapCancelBtn" class="map-btn map-btn-cancel">Cancel</button>
        <button id="mapSaveBtn" class="map-btn map-btn-save">Save Location</button>
      </div>
    </div>
  </div>

  <div id="serverOverlay" class="server-overlay" style="display: none;">
    <button id="refreshBtn">Refresh</button>
  </div>

  <!-- Admin mPIN Verification Modal -->
  <div id="adminMpinModal" style="display: none; position: fixed; z-index: 3000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); width: 90%; max-width: 450px; padding: 0; animation: slideUp 0.3s ease;">
      <div style="display: flex; justify-content: space-between; align-items: center; padding: 1.5rem; border-bottom: 2px solid #e5e7eb; font-size: 1.2rem; font-weight: 600; color: #062a2f;">
        <span>Admin Mode Verification</span>
        <button id="closeAdminMpinModal" type="button" style="background: none; border: none; font-size: 1.8rem; cursor: pointer; color: #6b7280; padding: 0; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; transition: color 0.2s ease;">&times;</button>
      </div>
      <div style="padding: 1.5rem;">
        <p style="color: #6b7280; margin-bottom: 1.5rem; font-size: 0.95rem;">Enter your 4-digit mPIN to control power supply</p>
        <form id="adminMpinForm" style="width: 100%; box-sizing: border-box;">
          <div style="margin-bottom: 1.25rem; box-sizing: border-box;">
            <label for="adminMpinInput" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #062a2f; font-size: 0.95rem;">mPIN</label>
            <input type="password" id="adminMpinInput" inputmode="numeric" style="width: 100%; box-sizing: border-box; padding: 0.75rem 1rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 1rem; font-weight: 600; letter-spacing: 0.2em; transition: all 0.2s ease; font-family: 'Courier New', monospace;" placeholder="Enter 4 digits" maxlength="4" required>
            <span id="adminMpinError" style="display: block; color: #ef4444; font-size: 0.85rem; margin-top: 0.25rem; min-height: 1.2rem;"></span>
          </div>
          <button type="submit" style="width: 100%; box-sizing: border-box; padding: 0.75rem 1.5rem; border-radius: 8px; border: none; background: linear-gradient(135deg, #00bcd4 0%, #06b6d4 100%); color: white; font-weight: 600; cursor: pointer; transition: all 0.2s ease; font-size: 0.95rem;">Verify & Control Power</button>
        </form>
      </div>
    </div>
  </div>

  <style>
    @keyframes slideUp {
      from {
        transform: translateY(20px);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }
  </style>

<script>
  // Check server status immediately on page load
  // Check if monitor_ndjson.py is running
  async function checkMonitorStatus() {
    try {
      const response = await fetch('check_python_status.php', { cache: 'no-store' });
      if (!response.ok) return false;
      const data = await response.json();
      console.log('[Monitor Status]', data);
      return data.running === true;
    } catch (e) {
      console.error('[Monitor Check Error]', e);
      return false;
    }
  }

  // Initialize overlay on page load
  document.addEventListener('DOMContentLoaded', async function() {
    const monitorRunning = await checkMonitorStatus();
    const overlay = document.getElementById('serverOverlay');
    const siteWrap = document.querySelector('.site-wrap');
    
    if (!monitorRunning) {
      // Monitor not running - show overlay and blur content
      overlay.style.display = 'flex';
      siteWrap.classList.add('blur-content');
    } else {
      // Monitor is running - proceed with dashboard
      initializeDashboard();
    }
  });

  // Refresh button click handler
  document.getElementById('refreshBtn').addEventListener('click', async () => {
    const btn = document.getElementById('refreshBtn');
    const overlay = document.getElementById('serverOverlay');
    const siteWrap = document.querySelector('.site-wrap');
    
    btn.disabled = true;
    btn.textContent = 'Starting...';

    try {
      const response = await fetch('start_server.php');
      if (!response.ok) throw new Error('Failed to start server');

      // Poll for monitor readiness
      let checkInterval = null;
      let timeoutId = null;
      
      checkInterval = setInterval(async () => {
        try {
          const monitorRunning = await checkMonitorStatus();
          if (monitorRunning) {
            // Clear the interval immediately
            if (checkInterval) {
              clearInterval(checkInterval);
              checkInterval = null;
            }
            // Clear the timeout
            if (timeoutId) {
              clearTimeout(timeoutId);
            }
            
            console.log('[SUCCESS] Monitor is running!');
            
            // Add fade-out animation
            overlay.classList.add('fade-out');
            siteWrap.classList.remove('blur-content');
            
            // Wait for animation to complete before initializing dashboard
            setTimeout(() => {
              overlay.style.display = 'none';
              initializeDashboard();
            }, 600);
          }
        } catch (e) {
          console.error('[Poll Error]', e);
          // Continue polling
        }
      }, 1000);
      
      // Add timeout to prevent infinite polling (30 seconds max)
      timeoutId = setTimeout(() => {
        if (checkInterval) {
          clearInterval(checkInterval);
          checkInterval = null;
        }
        btn.disabled = false;
        btn.textContent = 'Retry';
        alert('Monitor startup timeout. Please try again.');
      }, 30000);
      
    } catch (e) {
      btn.disabled = false;
      btn.textContent = 'Retry';
      alert('Failed to start monitor. Please try again.');
    }
  });

  // Dashboard initialization (only runs if server is running)
  function initializeDashboard() {
  /* ---------- Utilities: labels & chart init ---------- */
  function get15SecondLabels(){
    const labels = [];
    const now = new Date();
    for(let i=14;i>=0;i--){
      const d = new Date(now.getTime() - i*4*1000);
      const h = d.getHours();
      const m = d.getMinutes();
      const s = d.getSeconds();
      const ampm = h >= 12 ? 'PM' : 'AM';
      const displayH = h % 12 || 12;
      const timeStr = `${String(displayH).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')} ${ampm}`;
      labels.push(timeStr);
    }
    return labels;
  }

  /* Keep references to chart and DOM elements in outer scope */
  let usageChart = null;
  let lastVoltageChartUpdate = 0;
  let currentVoltage = 0;

  /* Apply incoming data (expects object with voltage, current, power (W), total_kwh) */
  function applyData(payload){
    // Normalize various possible field names
    const voltage = Number(payload.voltage ?? payload.v ?? 0);
    const current = Number(payload.current ?? payload.i ?? 0);
    const power = Number(payload.pzem_power ?? payload.power ?? payload.p ?? 0); // Watts
    const total_kwh = Number(payload.total_kwh ?? payload.total ?? payload.energy ?? payload.kwh ?? 0);
    const timestamp = payload.timestamp ? new Date(payload.timestamp) : new Date();

    // Always update current voltage
    currentVoltage = voltage;

    // Check if 4+ seconds have passed for voltage chart update
    const now = Date.now();
    if (now - lastVoltageChartUpdate >= 4000) {
      pushVoltagePoint(currentVoltage);
      lastVoltageChartUpdate = now;
    }

    const controlBtn = document.getElementById('controlPowerBtn');
    if (controlBtn) {
      const isOn = Number(payload.power ?? 0) > 0;
      controlBtn.textContent = isOn ? 'ON' : 'OFF';
      controlBtn.classList.toggle('on', isOn);
      controlBtn.classList.toggle('off', !isOn);
    }

    // Update DOM elements (they're guaranteed to exist when this runs)
    const voltageEl = document.getElementById('voltageValue');
    const currentEl = document.getElementById('currentValue');
    const powerEl = document.getElementById('powerValue');
    const totalEl = document.getElementById('totalEnergyTable');

    if (voltageEl) voltageEl.textContent = voltage.toFixed(1);
    if (currentEl) currentEl.textContent = current.toFixed(2);
    if (powerEl) powerEl.textContent = Math.round(power).toString();
    if (totalEl) totalEl.textContent = Number(total_kwh || 0).toFixed(2);
  }

  /* push new voltage point every 4 seconds, keep last 15 points */
  function pushVoltagePoint(voltageValue){
    const now = new Date();
    const h = now.getHours();
    const m = now.getMinutes();
    const s = now.getSeconds();
    const ampm = h >= 12 ? 'PM' : 'AM';
    const displayH = h % 12 || 12;
    const timeStr = `${String(displayH).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')} ${ampm}`;
    
    const labels = usageChart.data.labels;
    const data = usageChart.data.datasets[0].data;

    labels.push(timeStr);
    data.push(Number(voltageValue));
    
    // Keep only last 15 points
    while(labels.length > 15){ 
      labels.shift(); 
      data.shift(); 
    }
    usageChart.update();
  }

  /* Fetch live data from backend or fallback to simulated data */
  async function fetchLive(){
    try{
      const res = await fetch('update_data.php', { cache: 'no-store' });
      if(!res.ok) throw new Error('no server');
      const j = await res.json();
      // expected format: { voltage, current, power, total_kwh, timestamp }
      applyData(j);
    } catch(e){
      // No random data; just log the failure
      console.warn('[POLLING FAILED] Could not fetch update_data.php:', e);
    }
  }

  /* Control power toggle (uses control_power.php) */
  function initControlButton(){
    const controlBtn = document.getElementById('controlPowerBtn');
    const adminMpinModal = document.getElementById('adminMpinModal');
    const adminMpinForm = document.getElementById('adminMpinForm');
    const adminMpinInput = document.getElementById('adminMpinInput');
    const adminMpinError = document.getElementById('adminMpinError');
    const closeAdminMpinModal = document.getElementById('closeAdminMpinModal');

    let pendingPowerState = null; // Store pending power state during mPIN verification

    // Close admin mPIN modal
    closeAdminMpinModal.addEventListener('click', () => {
      adminMpinModal.style.display = 'none';
      adminMpinForm.reset();
      adminMpinInput.value = '';
      adminMpinError.textContent = '';
      pendingPowerState = null;
    });

    // Click outside modal to close
    adminMpinModal.addEventListener('click', (e) => {
      if (e.target === adminMpinModal) {
        adminMpinModal.style.display = 'none';
        adminMpinForm.reset();
        adminMpinInput.value = '';
        adminMpinError.textContent = '';
        pendingPowerState = null;
      }
    });

    // mPIN verification form submission
    adminMpinForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const mpin = adminMpinInput.value.trim();
      const submitBtn = adminMpinForm.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      
      // Clear any previous error message
      adminMpinError.textContent = '';
      
      if (!mpin || mpin.length !== 4) {
        adminMpinError.textContent = 'Please enter your 4-digit mPIN';
        adminMpinInput.focus();
        return;
      }

      // Verify mPIN is numeric only
      if (!/^\d{4}$/.test(mpin)) {
        adminMpinError.textContent = 'mPIN must be exactly 4 digits';
        adminMpinInput.focus();
        return;
      }

      // Disable submit button while verifying
      submitBtn.disabled = true;
      submitBtn.textContent = 'Verifying...';

      try {
        const resp = await fetch('verify_admin_mpin.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ mpin: mpin })
        });

        const data = await resp.json();
        console.log('[mPIN Verification] Success:', data.success, 'Response:', data);

        if (data.success === true || (typeof data.success === 'string' && data.success.toLowerCase() === 'true')) {
          // mPIN verified - proceed with power control
          console.log('[mPIN] Verification successful! Executing power control...');
          const existingPowerState = pendingPowerState;
          
          // Close modal and reset form
          adminMpinModal.style.display = 'none';
          adminMpinForm.reset();
          adminMpinInput.value = '';
          adminMpinError.textContent = '';
          submitBtn.textContent = originalText;
          submitBtn.disabled = false;
          pendingPowerState = null;
          
          // Execute power control with saved state
          executePowerControl(existingPowerState);
        } else {
          // mPIN verification failed
          console.log('[mPIN] Verification failed:', data.message);
          adminMpinError.textContent = data.message || 'Incorrect mPIN';
          submitBtn.textContent = originalText;
          submitBtn.disabled = false;
          adminMpinInput.value = '';
          adminMpinInput.focus();
        }
      } catch (err) {
        console.error('Error verifying mPIN:', err);
        adminMpinError.textContent = 'Error verifying mPIN. Please try again.';
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
        adminMpinInput.focus();
      }
    });

    // Clear input and ensure only numeric characters
    adminMpinInput.addEventListener('input', (e) => {
      e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
    });

    // Check if admin mode is enabled
    async function checkAdminMode() {
      try {
        const resp = await fetch('check_admin_mode.php', { cache: 'no-store' });
        const data = await resp.json();
        return data.admin_enabled === true;
      } catch (err) {
        console.error('Error checking admin mode:', err);
        return false;
      }
    }

    // Execute power control command
    async function executePowerControl(newState) {
      controlBtn.disabled = true;
      controlBtn.style.opacity = '0.5';

      try {
        const response = await fetch('control_power.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ state: newState })
        });

        if (!response.ok) {
          const errorData = await response.json();
          console.error('[POWER CONTROL ERROR]', errorData);
          alert('Failed to control power: ' + (errorData.message || 'Unknown error'));
          controlBtn.disabled = false;
          controlBtn.style.opacity = '1';
          return;
        }

        const data = await response.json();
        console.log('[POWER CONTROL SUCCESS]', data);

        // Update button state based on response
        controlBtn.classList.toggle('on', newState === 'on');
        controlBtn.classList.toggle('off', newState === 'off');
        controlBtn.textContent = newState === 'on' ? 'ON' : 'OFF';
        controlBtn.disabled = false;
        controlBtn.style.opacity = '1';
      } catch (e) {
        console.error('[POWER CONTROL EXCEPTION]', e);
        alert('Error: ' + e.message);
        controlBtn.disabled = false;
        controlBtn.style.opacity = '1';
      }
    }

    // Control button click handler
    controlBtn.addEventListener('click', async () => {
      // Check if motion detection is enabled in settings (from localStorage)
      const SETTINGS_KEY = 'smartMeterSettings';
      const savedSettings = JSON.parse(localStorage.getItem(SETTINGS_KEY)) || {};
      const motionDetectionEnabled = savedSettings.motionDetection || false;

      // If motion detection is enabled, show warning and prevent control
      if (motionDetectionEnabled) {
        alert('You cannot control power supply while Motion detector is working');
        return;
      }

      // Motion detection is disabled, now check if admin mode is enabled
      const adminEnabled = await checkAdminMode();

      if (!adminEnabled) {
        // Admin mode not enabled
        if (confirm('You are not an admin; Please enable admin mode to control consumption')) {
          window.location.href = 'settings.php';
        }
        return;
      }

      // Admin mode is enabled - show mPIN verification modal
      const isOn = controlBtn.classList.contains('on');
      pendingPowerState = isOn ? 'off' : 'on';
      
      // Reset form completely before showing
      adminMpinInput.value = '';
      adminMpinError.textContent = '';
      adminMpinForm.reset();
      
      adminMpinModal.style.display = 'flex';
      adminMpinInput.focus();
    });

    // Initial state: assume off
    controlBtn.classList.add('off');
    controlBtn.textContent = 'OFF';
  }

  /* ---------- Socket.IO integration ---------- */
  function connectSocketWithFallback() {
    // If io is not available, just return
    if (typeof io === 'undefined') {
      console.warn('Socket.IO client not loaded.');
      document.body.style.borderTop = '3px solid #ef4444'; // red
      return;
    }

    const socket = io('http://localhost:5000', {
      reconnection: true,
      reconnectionDelay: 1000,
      reconnectionDelayMax: 5000,
      reconnectionAttempts: 10,
      transports: ['websocket','polling']
    });

    socket.on('connect', function() {
      console.log('[SUCCESS] Connected to real-time server', socket.id);
      document.body.style.borderTop = '3px solid #10b981'; // green
    });

    // primary event expected from server
    socket.on('data_update', function(data) {
      console.log('[DATA] Received (data_update):', data);
      // Normalize server payload to applyData's expected fields
      const payload = {
        voltage: Number(data.voltage ?? data.v ?? 0),
        current: Number(data.current ?? data.i ?? 0),
        power: Number(data.power ?? data.p ?? 0),
        pzem_power: Number(data.pzem_power ?? 0),
        total_kwh: Number(data.total_kwh ?? data.total ?? data.energy ?? data.kwh ?? 0),
        timestamp: data.timestamp ?? Date.now()
      };
      applyData(payload);
    });

    // Also accept a fallback 'update' event name if server uses that
    socket.on('update', function(data) {
      console.log('[DATA] Received (update):', data);
      const payload = {
        voltage: Number(data.voltage ?? data.v ?? 0),
        current: Number(data.current ?? data.i ?? 0),
        power: Number(data.power ?? data.p ?? 0),
        pzem_power: Number(data.pzem_power ?? 0),
        total_kwh: Number(data.total_kwh ?? data.total ?? data.energy ?? data.kwh ?? 0),
        timestamp: data.timestamp ?? Date.now()
      };
      applyData(payload);
    });

    socket.on('disconnect', function() {
      console.warn('[DISCONNECTED] Lost connection to server');
      document.body.style.borderTop = '3px solid #ef4444'; // red
    });

    socket.on('error', function(error) {
      console.error('[SOCKET ERROR]', error);
    });

    return socket;
  }

    // Chart init (after DOM ready)
    const labels15 = get15SecondLabels();
    const initialData = Array(15).fill(0);

    const ctx = document.getElementById('usageChart').getContext('2d');
    usageChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels15.slice(),
        datasets: [{
          label: 'Voltage (V)',
          data: initialData.slice(),
          borderColor: 'rgba(11,148,168,1)',
          backgroundColor: 'rgba(11,148,168,0.10)',
          pointRadius: 4,
          pointBackgroundColor: 'rgba(11,148,168,1)',
          fill: true,
          tension: 0.3,
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            display: true,
            ticks: { color: '#334155', maxRotation: 0, minRotation: 0 },
            grid: { display: false }
          },
          y: {
            display: true,
            min: 0,
            max: 500,
            title: { display: true, text: 'Voltage (V)', color: '#334155', font: { weight:600 } },
            ticks: { color: '#334155', stepSize: 50 },
            grid: { color: 'rgba(15,47,60,0.06)' }
          }
        },
        plugins: {
          legend: { display: false },
          tooltip: { mode: 'index', intersect: false }
        },
        interaction: { mode: 'index', intersect: false }
      }
    });

    // initialize control button behavior
    initControlButton();

    // Polling interval variable
    let pollingInterval = null;

    // Function to start polling
    function startPolling() {
      if (!pollingInterval) {
        fetchLive(); // Initial fetch
        pollingInterval = setInterval(fetchLive, 4000);
      }
    }

    // Function to stop polling
    function stopPolling() {
      if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
      }
    }

    // Try socket connection
    const socket = connectSocketWithFallback();

    // Manage polling based on socket status
    if (socket) {
      socket.on('connect', function() {
        console.log('[SUCCESS] Connected to real-time server', socket.id);
        document.body.style.borderTop = '3px solid #10b981'; // green
        stopPolling(); // Stop polling when real-time is active
      });

      socket.on('disconnect', function() {
        console.warn('[DISCONNECTED] Lost connection to server');
        document.body.style.borderTop = '3px solid #ef4444'; // red
        startPolling(); // Start polling as fallback
      });
    } else {
      // If no socket, start polling immediately
      startPolling();
    }

    // Also fetch latest data via REST endpoint on socket server as initial fallback (optional)
    fetch('http://localhost:5000/api/latest')
      .then(r => {
        if (!r.ok) throw new Error('no fallback API');
        return r.json();
      })
      .then(data => {
        console.log('[INITIAL] Data from socket API:', data);
        // Normalize and apply
        applyData({
          voltage: Number(data.voltage ?? data.v ?? 0),
          current: Number(data.current ?? data.i ?? 0),
          power: Number(data.power ?? data.p ?? 0),
          total_kwh: Number(data.total_kwh ?? data.total ?? data.energy ?? data.kwh ?? 0),
          timestamp: data.timestamp ?? Date.now()
        });
      })
      .catch(e => {
        console.warn('[INITIAL FAILED] Could not fetch /api/latest:', e);
        // If fallback API fails, let the existing fetchLive fallback fill demo values
      });

    // Existing polling fallback - keep this so dashboard works even without socket
    fetchLive();
    setInterval(fetchLive, 4000);
  }

  // ============================================
  // WEATHER WIDGET FUNCTIONALITY
  // ============================================

  const weatherToggleBtn = document.getElementById('weatherToggleBtn');
  const weatherWidget = document.getElementById('weatherWidget');
  const locationModal = document.getElementById('locationModal');
  const confirmationModal = document.getElementById('confirmationModal');
  const mapModal = document.getElementById('mapModal');

  let mapInstance = null;
  let selectedMarker = null;
  let weatherRefreshInterval = null;

  // Initialize weather toggle button
  async function initWeatherToggle() {
    // Check if user already has a location saved
    const hasLocation = await checkUserLocation();
    
    if (hasLocation) {
      enableWeatherWidget();
    } else {
      disableWeatherWidget();
    }

    weatherToggleBtn.addEventListener('click', async function() {
      if (weatherWidget.classList.contains('active')) {
        disableWeatherWidget();
      } else {
        // Check if location is stored before enabling weather widget
        const hasLocation = await checkUserLocation();
        if (hasLocation) {
          // Location exists - show weather widget directly with stored location
          enableWeatherWidget();
        } else {
          // No location stored - show location selection modal
          locationModal.classList.add('active');
        }
      }
    });

    // Edit location button click handler
    const editLocationBtn = document.getElementById('editLocationBtn');
    editLocationBtn.addEventListener('click', () => {
      locationModal.classList.add('active');
    });

    // Add hover effect to edit button
    editLocationBtn.addEventListener('mouseover', function() {
      this.style.transform = 'scale(1.2)';
    });

    editLocationBtn.addEventListener('mouseout', function() {
      this.style.transform = 'scale(1)';
    });
  }

  async function checkUserLocation() {
    try {
      const response = await fetch('manage_location.php?action=get_location');
      const data = await response.json();
      return data.success && data.location !== null;
    } catch (error) {
      console.error('Error checking location:', error);
      return false;
    }
  }

  function enableWeatherWidget() {
    weatherWidget.classList.add('active');
    weatherToggleBtn.classList.add('disabled');
    weatherToggleBtn.textContent = 'Hide';
    
    // Start fetching weather data
    fetchWeatherData();
    
    // Refresh every 10 minutes
    if (weatherRefreshInterval) clearInterval(weatherRefreshInterval);
    weatherRefreshInterval = setInterval(fetchWeatherData, 600000);
  }

  function disableWeatherWidget() {
    weatherWidget.classList.remove('active');
    weatherToggleBtn.classList.remove('disabled');
    weatherToggleBtn.textContent = 'Show';
    
    if (weatherRefreshInterval) {
      clearInterval(weatherRefreshInterval);
      weatherRefreshInterval = null;
    }
  }

  async function fetchWeatherData() {
    try {
      const response = await fetch('get_weather.php');
      const data = await response.json();
      
      if (data.success) {
        updateWeatherDisplay(data.data, data.thunderstorm_risk);
      } else {
        console.error('Weather API error:', data.error);
      }
    } catch (error) {
      console.error('Error fetching weather:', error);
    }
  }

  function updateWeatherDisplay(weatherData, thunderstormRisk) {
    // Update temperature
    const temp = weatherData.main?.temp ?? '--';
    document.getElementById('weatherTemp').textContent = Math.round(temp) + '°C';

    // Update humidity
    const humidity = weatherData.main?.humidity ?? '--';
    document.getElementById('weatherHumidity').textContent = humidity + '%';

    // Update pressure
    const pressure = weatherData.main?.pressure ?? '--';
    document.getElementById('weatherPressure').textContent = pressure + ' hPa';

    // Update wind speed
    const windSpeed = weatherData.wind?.speed ?? '--';
    document.getElementById('weatherWindSpeed').textContent = windSpeed + ' m/s';

    // Update description and icon
    const description = weatherData.weather?.[0]?.description ?? 'N/A';
    const main = weatherData.weather?.[0]?.main ?? '';
    document.getElementById('weatherDescription').textContent = description;
    document.getElementById('weatherIcon').textContent = getWeatherIcon(main);

    // Update location
    const locationName = weatherData.name ?? 'Current Location';
    document.getElementById('weatherLocation').textContent = locationName;

    // Update risk calculation
    updateRiskStatus(thunderstormRisk);
  }

  function getWeatherIcon(weatherMain) {
    const icons = {
      'Thunderstorm': '⛈️',
      'Drizzle': '🌦️',
      'Rain': '🌧️',
      'Snow': '❄️',
      'Mist': '🌫️',
      'Smoke': '💨',
      'Haze': '🌫️',
      'Dust': '🌪️',
      'Fog': '🌫️',
      'Sand': '🌪️',
      'Ash': '🌪️',
      'Squall': '💨',
      'Tornado': '🌪️',
      'Clear': '☀️',
      'Clouds': '☁️'
    };
    return icons[weatherMain] || '🌡️';
  }

  // Track previous risk status to avoid duplicate alerts
  let previousRiskStatus = 'fine';

  function updateRiskStatus(riskPercentage) {
    const riskFill = document.getElementById('riskFill');
    const riskValue = document.getElementById('riskPercentage');
    const riskStatus = document.getElementById('riskStatus');

    // Update bar fill
    riskFill.style.width = riskPercentage + '%';
    riskValue.textContent = riskPercentage + '%';

    // Update status text and color
    riskStatus.classList.remove('risk-status-fine', 'risk-status-moderate', 'risk-status-alert');
    
    let currentStatus = 'fine';
    
    if (riskPercentage <= 50) {
      riskStatus.textContent = 'Fine';
      riskStatus.classList.add('risk-status-fine');
      currentStatus = 'fine';
    } else if (riskPercentage <= 80) {
      riskStatus.textContent = 'Moderate';
      riskStatus.classList.add('risk-status-moderate');
      currentStatus = 'moderate';
    } else {
      riskStatus.textContent = 'Alert';
      riskStatus.classList.add('risk-status-alert');
      currentStatus = 'alert';
    }

    // Send alert notification when transitioning to Alert status
    if (currentStatus === 'alert' && previousRiskStatus !== 'alert') {
      sendThunderstormAlert(riskPercentage);
    }

    previousRiskStatus = currentStatus;
  }

  // Send thunderstorm alert via email and browser notification
  async function sendThunderstormAlert(riskPercentage) {
    const alertMessage = 'Alert! High thunderstorm in 1 hr! Manage your power supply to keep your appliances safe.';
    
    // Add to notification panel using the global notification system
    if (window.smartMeterNotifications) {
      window.smartMeterNotifications.add(
        '⚠️ Thunderstorm Alert',
        alertMessage
      );
    }

    // Send browser notification if permission is granted
    if ('Notification' in window && Notification.permission === 'granted') {
      try {
        new Notification('⚠️ Thunderstorm Alert - Smart Meter', {
          body: alertMessage,
          icon: '⚡',
          tag: 'thunderstorm-alert',
          requireInteraction: true
        });
      } catch (err) {
        console.error('Failed to send browser notification:', err);
      }
    }

    // Send email alert to user
    try {
      const formData = new FormData();
      formData.append('alert_type', 'thunderstorm');

      const response = await fetch('send_alert_notification.php', {
        method: 'POST',
        body: formData
      });

      const data = await response.json();
      if (data.success) {
        console.log('Alert email sent successfully');
      } else {
        console.warn('Failed to send alert email:', data.message);
      }
    } catch (error) {
      console.error('Error sending alert email:', error);
    }
  }

  // ============================================
  // LOCATION MANAGEMENT
  // ============================================

  const closeLocationModalBtn = document.getElementById('closeLocationModal');
  const deviceLocationBtn = document.getElementById('deviceLocationBtn');
  const mapLocationBtn = document.getElementById('mapLocationBtn');
  const closeMapModalBtn = document.getElementById('closeMapModal');
  const mapSaveBtn = document.getElementById('mapSaveBtn');
  const mapCancelBtn = document.getElementById('mapCancelBtn');
  const confirmYesBtn = document.getElementById('confirmYesBtn');
  const confirmNoBtn = document.getElementById('confirmNoBtn');

  // Close location modal
  closeLocationModalBtn.addEventListener('click', () => {
    locationModal.classList.remove('active');
  });

  locationModal.addEventListener('click', (e) => {
    if (e.target === locationModal) {
      locationModal.classList.remove('active');
    }
  });

  // Device location option
  deviceLocationBtn.addEventListener('click', () => {
    locationModal.classList.remove('active');
    confirmationModal.classList.add('active');
  });

  // Map location option
  mapLocationBtn.addEventListener('click', () => {
    locationModal.classList.remove('active');
    mapModal.classList.add('active');
    setTimeout(initializeMap, 100);
  });

  // Close map modal
  closeMapModalBtn.addEventListener('click', () => {
    mapModal.classList.remove('active');
    if (mapInstance) {
      mapInstance.remove();
      mapInstance = null;
    }
  });

  mapModal.addEventListener('click', (e) => {
    if (e.target === mapModal) {
      mapModal.classList.remove('active');
      if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
      }
    }
  });

  mapCancelBtn.addEventListener('click', () => {
    mapModal.classList.remove('active');
    if (mapInstance) {
      mapInstance.remove();
      mapInstance = null;
    }
  });

  // Confirmation modal handlers
  confirmYesBtn.addEventListener('click', () => {
    confirmationModal.classList.remove('active');
    requestDeviceLocation();
  });

  confirmNoBtn.addEventListener('click', () => {
    confirmationModal.classList.remove('active');
  });

  function requestDeviceLocation() {
    if (!navigator.geolocation) {
      alert('Geolocation is not supported by your browser. Please use the map option instead.');
      return;
    }

    // Show loading state
    weatherToggleBtn.disabled = true;
    weatherToggleBtn.textContent = 'Getting location...';

    navigator.geolocation.getCurrentPosition(
      async (position) => {
        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;

        try {
          const response = await fetch('manage_location.php?action=save_device_location', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ latitude, longitude })
          });

          const data = await response.json();

          if (data.success) {
            console.log('Location saved:', data.location);
            // Immediately Show widget and fetch weather for updated location
            weatherWidget.classList.add('active');
            weatherToggleBtn.classList.add('disabled');
            weatherToggleBtn.textContent = 'Hide';
            if (weatherRefreshInterval) clearInterval(weatherRefreshInterval);
            weatherRefreshInterval = setInterval(fetchWeatherData, 600000);
            // Fetch weather data immediately for the new location
            await fetchWeatherData();
            alert('Location saved successfully!');
          } else {
            alert('Failed to save location: ' + data.error);
            weatherToggleBtn.disabled = false;
            weatherToggleBtn.textContent = 'Show';
          }
        } catch (error) {
          console.error('Error saving location:', error);
          alert('Error saving location. Please try again.');
          weatherToggleBtn.disabled = false;
          weatherToggleBtn.textContent = 'Show';
        }
      },
      (error) => {
        console.error('Geolocation error:', error);
        let errorMsg = 'Unable to get your location. ';
        
        if (error.code === error.PERMISSION_DENIED) {
          errorMsg += 'Please enable location permissions in your browser settings.';
        } else if (error.code === error.POSITION_UNAVAILABLE) {
          errorMsg += 'Location information is unavailable.';
        } else if (error.code === error.TIMEOUT) {
          errorMsg += 'The request timed out. Please try again.';
        }
        
        alert(errorMsg + ' You can use the map option to manually set your location.');
        weatherToggleBtn.disabled = false;
        weatherToggleBtn.textContent = 'Show';
      },
      {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 0
      }
    );
  }

  function initializeMap() {
    if (mapInstance) {
      mapInstance.remove();
    }

    // Default center (world center)
    const defaultLat = 20;
    const defaultLng = 0;

    mapInstance = L.map('mapContainer').setView([defaultLat, defaultLng], 2);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(mapInstance);

    // Optional: Leaflet Control Geocoder (keeps original control available)
    if (typeof L.Control.Geocoder !== 'undefined') {
      try {
        const geocoder = L.Control.geocoder({ collapsed: true, position: 'topleft', defaultMarkGeocode: false, geocoder: L.Control.Geocoder.nominatim() });
        geocoder.addTo(mapInstance);
        geocoder.on('markgeocode', function(e) {
          const center = e.geocode && e.geocode.center ? e.geocode.center : null;
          if (center) {
            const lat = center.lat;
            const lng = center.lng;
            if (selectedMarker) mapInstance.removeLayer(selectedMarker);
            selectedMarker = L.marker([lat, lng], { draggable: false }).addTo(mapInstance);
            selectedMarker.latitude = lat;
            selectedMarker.longitude = lng;
            mapInstance.setView([lat, lng], 14);
          }
        });
      } catch (err) {
        console.warn('Geocoder control init failed', err);
      }
    }

    // --- Autocomplete search using Nominatim ---
    const searchInput = document.getElementById('mapSearchInput');
    const suggestionsBox = document.getElementById('mapSearchSuggestions');
    let debounceTimer = null;

    function clearSuggestions() {
      suggestionsBox.innerHTML = '';
      suggestionsBox.style.display = 'none';
    }

    function renderSuggestions(list) {
      suggestionsBox.innerHTML = '';
      if (!list || !list.length) { clearSuggestions(); return; }
      list.forEach(item => {
        const el = document.createElement('div');
        el.className = 'map-suggestion-item';
        el.style.padding = '0.6rem 0.8rem';
        el.style.borderBottom = '1px solid #eef6f7';
        el.style.cursor = 'pointer';
        el.style.fontSize = '0.95rem';
        el.textContent = item.display_name;
        el.dataset.lat = item.lat;
        el.dataset.lon = item.lon;
        el.addEventListener('click', function() {
          const lat = parseFloat(this.dataset.lat);
          const lon = parseFloat(this.dataset.lon);
          if (selectedMarker) mapInstance.removeLayer(selectedMarker);
          selectedMarker = L.marker([lat, lon], { draggable: false }).addTo(mapInstance);
          selectedMarker.latitude = lat;
          selectedMarker.longitude = lon;
          // Zoom in to searched location
          mapInstance.setView([lat, lon], 14);
          clearSuggestions();
        });
        suggestionsBox.appendChild(el);
      });
      suggestionsBox.style.display = 'block';
    }

    async function queryNominatim(q) {
      if (!q || q.trim().length < 2) { clearSuggestions(); return; }
      const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&limit=6&q=' + encodeURIComponent(q.trim());
      try {
        const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!resp.ok) { clearSuggestions(); return; }
        const results = await resp.json();
        renderSuggestions(results);
      } catch (err) {
        console.error('Nominatim search error', err);
        clearSuggestions();
      }
    }

    searchInput.addEventListener('input', function(e) {
      const v = e.target.value;
      if (debounceTimer) clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => queryNominatim(v), 300);
    });

    // Allow pressing Enter to pick the first suggestion
    searchInput.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        const first = suggestionsBox.querySelector('.map-suggestion-item');
        if (first) first.click();
      }
      if (e.key === 'Escape') {
        clearSuggestions();
      }
    });

    // Click outside suggestions to close
    document.addEventListener('click', function(ev) {
      if (!suggestionsBox.contains(ev.target) && ev.target !== searchInput) {
        clearSuggestions();
      }
    });

    // Add click handler to map for placing marker
    mapInstance.on('click', function(e) {
      const lat = e.latlng.lat;
      const lng = e.latlng.lng;
      
      // Remove existing marker
      if (selectedMarker) {
        mapInstance.removeLayer(selectedMarker);
      }

      // Add new marker
      selectedMarker = L.marker([lat, lng], {
        draggable: false
      }).addTo(mapInstance);

      // Store coordinates in marker
      selectedMarker.latitude = lat;
      selectedMarker.longitude = lng;
    });

    // Fit world view with zoom level
    mapInstance.fitWorld();
  }

  mapSaveBtn.addEventListener('click', async () => {
    if (!selectedMarker) {
      alert('Please click on the map to select a location.');
      return;
    }

    mapSaveBtn.disabled = true;
    mapSaveBtn.textContent = 'Saving...';

    try {
      const response = await fetch('manage_location.php?action=save_map_location', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          latitude: selectedMarker.latitude,
          longitude: selectedMarker.longitude
        })
      });

      const data = await response.json();

      if (data.success) {
        console.log('Location saved:', data.location);
        mapModal.classList.remove('active');
        if (mapInstance) {
          mapInstance.remove();
          mapInstance = null;
          selectedMarker = null;
        }
        // Immediately Show widget and fetch weather for updated location
        weatherWidget.classList.add('active');
        weatherToggleBtn.classList.add('disabled');
        weatherToggleBtn.textContent = 'Hide';
        if (weatherRefreshInterval) clearInterval(weatherRefreshInterval);
        weatherRefreshInterval = setInterval(fetchWeatherData, 600000);
        // Fetch weather data immediately for the new location
        await fetchWeatherData();
        alert('Location saved successfully!');
      } else {
        alert('Failed to save location: ' + data.error);
      }
    } catch (error) {
      console.error('Error saving location:', error);
      alert('Error saving location. Please try again.');
    } finally {
      mapSaveBtn.disabled = false;
      mapSaveBtn.textContent = 'Save Location';
    }
  });

  // Initialize weather toggle on page load
  document.addEventListener('DOMContentLoaded', function() {
    initWeatherToggle();
    
    // Start weather monitoring for power control if weather controller is enabled in localStorage
    const SETTINGS_KEY = 'smartMeterSettings';
    const savedSettings = JSON.parse(localStorage.getItem(SETTINGS_KEY)) || {};
    if (savedSettings.weatherTracking) {
      startPowerWeatherMonitoring();
    }
  });

  // ============================================
  // WEATHER-BASED POWER CONTROL
  // ============================================

  let powerWeatherMonitoringInterval = null;
  let currentPowerThunderstormRisk = 0;
  let isUnderPowerWeatherAlert = false;

  async function monitorWeatherAndControlPower() {
    try {
      // Get current weather tracking status from localStorage
      const SETTINGS_KEY = 'smartMeterSettings';
      const savedSettings = JSON.parse(localStorage.getItem(SETTINGS_KEY)) || {};
      
      // Only monitor if weather controller is enabled
      if (!savedSettings.weatherTracking) {
        // Stop monitoring if weather controller is disabled
        if (isUnderPowerWeatherAlert) {
          isUnderPowerWeatherAlert = false;
          // Re-enable power control button if it was disabled by weather
          const controlBtn = document.getElementById('controlPowerBtn');
          if (controlBtn) {
            controlBtn.disabled = false;
            controlBtn.style.opacity = '1';
            updatePowerControlLabel();
          }
        }
        return;
      }

      // Fetch weather data
      const response = await fetch('get_weather.php', { cache: 'no-store' });
      const data = await response.json();

      if (!data.success) {
        console.warn('[Power Weather Monitoring] Failed to fetch weather data');
        return;
      }

      const thunderstormRisk = data.thunderstorm_risk || 0;
      currentPowerThunderstormRisk = thunderstormRisk;
      const controlBtn = document.getElementById('controlPowerBtn');

      // Check if thunderstorm risk is 80% or higher
      if (thunderstormRisk >= 80 && !isUnderPowerWeatherAlert) {
        console.warn(`[Power Weather Alert] Thunderstorm risk detected: ${thunderstormRisk}% - Auto-turning off power`);
        isUnderPowerWeatherAlert = true;

        // Auto-turn off power WITHOUT mPIN verification
        if (controlBtn) {
          controlBtn.disabled = true;
          controlBtn.style.opacity = '0.5';
          controlBtn.classList.remove('on');
          controlBtn.classList.add('off');
          controlBtn.textContent = 'OFF (Weather Alert)';
          
          // Also execute the actual power off command
          await fetch('control_power.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ state: 'off' })
          }).catch(e => console.error('[Weather Control] Power off error:', e));
        }
        
        // Show alert notification
        alert(`⚠️ SEVERE WEATHER ALERT\n\nThunderstorm risk: ${thunderstormRisk}%\n\nPower supply has been automatically turned OFF to protect equipment during severe weather.\n\nControl is locked until weather improves.`);

      } else if (thunderstormRisk < 80 && isUnderPowerWeatherAlert) {
        console.log(`[Power Weather Alert] Thunderstorm risk decreased to ${thunderstormRisk}% - Re-enabling power control`);
        isUnderPowerWeatherAlert = false;

        // Re-enable power control button
        if (controlBtn) {
          controlBtn.disabled = false;
          controlBtn.style.opacity = '1';
          updatePowerControlLabel();
        }
        
        // Show notification
        alert(`✅ Severe Weather Has Passed\n\nThunderstorm risk: ${thunderstormRisk}%\n\nPower control is now available. Equipment remains safe.`);
      }

    } catch (error) {
      console.error('[Power Weather Monitoring] Error checking weather:', error);
    }
  }

  function updatePowerControlLabel() {
    const controlBtn = document.getElementById('controlPowerBtn');
    if (!controlBtn) return;

    if (isUnderPowerWeatherAlert) {
      controlBtn.textContent = 'OFF (Weather Alert)';
      controlBtn.title = `Disabled by weather alert (${currentPowerThunderstormRisk}% thunderstorm risk)`;
    } else {
      controlBtn.textContent = controlBtn.classList.contains('on') ? 'ON' : 'OFF';
      controlBtn.title = '';
    }
  }

  function startPowerWeatherMonitoring() {
    console.log('[Power Weather Monitoring] Starting continuous power weather monitoring...');
    
    // Clear any existing interval
    if (powerWeatherMonitoringInterval) {
      clearInterval(powerWeatherMonitoringInterval);
    }
    
    // Check weather immediately
    monitorWeatherAndControlPower();
    
    // Then check every 30 seconds
    powerWeatherMonitoringInterval = setInterval(monitorWeatherAndControlPower, 30000);
  }

  function stopPowerWeatherMonitoring() {
    console.log('[Power Weather Monitoring] Stopping power weather monitoring');
    if (powerWeatherMonitoringInterval) {
      clearInterval(powerWeatherMonitoringInterval);
      powerWeatherMonitoringInterval = null;
    }
    
    // Clear weather alert if active
    if (isUnderPowerWeatherAlert) {
      isUnderPowerWeatherAlert = false;
      const controlBtn = document.getElementById('controlPowerBtn');
      if (controlBtn) {
        controlBtn.disabled = false;
        controlBtn.style.opacity = '1';
        updatePowerControlLabel();
      }
    }
  }

  // Re-sync power weather monitoring when localStorage changes (settings page toggles weather controller)
  window.addEventListener('storage', (e) => {
    if (e.key === 'smartMeterSettings') {
      const settings = JSON.parse(e.newValue || '{}');
      if (settings.weatherTracking && !powerWeatherMonitoringInterval) {
        startPowerWeatherMonitoring();
      } else if (!settings.weatherTracking && powerWeatherMonitoringInterval) {
        stopPowerWeatherMonitoring();
      }
    }
  });

  // ============================================
  // ANOMALY DETECTION & ALERTS
  // ============================================

  /**
   * Fetch and display anomalies detected by AI
   */
  async function loadAnomalies() {
    const container = document.getElementById('anomaliesContainer');
    const loading = document.getElementById('anomaliesLoading');
    const empty = document.getElementById('anomaliesEmpty');
    const error = document.getElementById('anomaliesError');
    const alertsList = document.getElementById('anomalyAlertsList');

    // Show loading, hide others
    loading.style.display = 'block';
    container.style.display = 'none';
    empty.style.display = 'none';
    error.style.display = 'none';

    try {
      const response = await fetch('api_get_anomalies.php?hours=72', {
        cache: 'no-store'
      });

      if (!response.ok) {
        throw new Error('Failed to fetch anomalies');
      }

      const data = await response.json();

      if (data.status !== 'success') {
        throw new Error(data.message || 'API error');
      }

      // Hide loading
      loading.style.display = 'none';

      if (!data.anomalies || data.anomalies.length === 0) {
        // Show empty state
        empty.style.display = 'block';
        container.style.display = 'none';
        return;
      }

      // Display anomalies
      alertsList.innerHTML = '';
      data.anomalies.forEach((anomaly, index) => {
        const anomalyEl = createAnomalyElement(anomaly, index);
        alertsList.appendChild(anomalyEl);
      });

      container.style.display = 'block';
      empty.style.display = 'none';

    } catch (err) {
      console.error('Anomaly detection error:', err);
      loading.style.display = 'none';
      error.style.display = 'block';
      document.getElementById('anomaliesErrorMessage').textContent = err.message || 'Unable to load anomalies';
    }
  }

  /**
   * Create HTML element for a single anomaly alert
   */
  function createAnomalyElement(anomaly, index) {
    const div = document.createElement('div');
    const severityClass = anomaly.severity >= 8 ? 'severity-high' : 
                          anomaly.severity >= 5 ? 'severity-medium' : 'severity-low';
    
    // Calculate deviation percentage
    const deviation = ((anomaly.actual_kwh - anomaly.expected_kwh) / anomaly.expected_kwh * 100).toFixed(0);
    const deviationStr = Math.abs(deviation) > 0 ? `${Math.abs(deviation)}% ${deviation > 0 ? '↑' : '↓'}` : '0%';

    const timeStr = new Date(anomaly.timestamp * 1000).toLocaleString('en-US', {
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: true
    });

    div.className = `anomaly-alert-item ${severityClass}`;
    div.innerHTML = `
      <div class="anomaly-header">
        <div>
          <span class="anomaly-type">${anomaly.anomaly_type}</span>
          <span class="anomaly-severity" style="margin-left: 0.5rem;">Severity: ${anomaly.severity}/10</span>
        </div>
        <button class="anomaly-dismiss" onclick="dismissAnomaly(${anomaly.id}, this)" title="Dismiss">×</button>
      </div>
      <div class="anomaly-time">${timeStr}</div>
      <div class="anomaly-values">
        <div class="anomaly-value">
          <div class="anomaly-value-label">Actual Usage</div>
          <div class="anomaly-value-data">${anomaly.actual_kwh.toFixed(3)} kWh</div>
        </div>
        <div class="anomaly-value">
          <div class="anomaly-value-label">Expected</div>
          <div class="anomaly-value-data">${anomaly.expected_kwh.toFixed(3)} kWh</div>
        </div>
        <div class="anomaly-value">
          <div class="anomaly-value-label">Deviation</div>
          <div class="anomaly-value-data">${deviationStr}</div>
        </div>
        <div class="anomaly-value">
          <div class="anomaly-value-label">Z-Score</div>
          <div class="anomaly-value-data">${Math.abs(anomaly.z_score).toFixed(2)}</div>
        </div>
      </div>
      <div class="anomaly-explanation">
        💡 ${anomaly.explanation}
      </div>
    `;

    return div;
  }

  /**
   * Dismiss an anomaly alert
   */
  async function dismissAnomaly(anomalyId, element) {
    try {
      const response = await fetch('api_acknowledge_anomaly.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ anomaly_id: anomalyId })
      });

      if (response.ok) {
        // Remove element with animation
        element.closest('.anomaly-alert-item').style.animation = 'fadeOut 0.3s ease forwards';
        setTimeout(() => {
          element.closest('.anomaly-alert-item').remove();
          
          // If no more anomalies, show empty state
          const alertsList = document.getElementById('anomalyAlertsList');
          if (alertsList.children.length === 0) {
            document.getElementById('anomaliesContainer').style.display = 'none';
            document.getElementById('anomaliesEmpty').style.display = 'block';
          }
        }, 300);
      }
    } catch (err) {
      console.error('Error dismissing anomaly:', err);
    }
  }

  // Initialize anomaly detection on dashboard load
  document.addEventListener('DOMContentLoaded', function() {
    loadAnomalies();
  });

  // Refresh anomalies button
  document.getElementById('refreshAnomaliesBtn')?.addEventListener('click', loadAnomalies);

  // Periodically refresh anomalies every 30 minutes
  setInterval(loadAnomalies, 1800000);

  // Add fadeOut animation
  const style = document.createElement('style');
  style.textContent = `
    @keyframes fadeOut {
      from { opacity: 1; }
      to { opacity: 0; }
    }
  `;
  document.head.appendChild(style);
</script>

<?php include 'footer.php'; ?>
<?php include 'energy_chat_widget.php'; ?>
</body>
</html>