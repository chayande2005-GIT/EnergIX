<?php
session_start();
require_once 'connect.php';
require_once 'load_management_config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login=required');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Initialize if not exists
$stmt = $conn->prepare("SELECT id FROM peak_hour_config WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $stmt = $conn->prepare("INSERT INTO peak_hour_config (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $stmt = $conn->prepare("INSERT INTO tariff_config (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Smart Load Management - Peak Shaving</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 1rem;
            color: #1a1a1a;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header h1 {
            font-size: 2rem;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #667eea;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.8rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-card.highlight {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.6;
            margin-top: 1rem;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 1.8rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            font-size: 1.4rem;
            color: #667eea;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .device-list {
            list-style: none;
        }

        .device-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.2rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
        }

        .device-item:hover {
            background: #f0f1f3;
            transform: translateX(5px);
        }

        .device-info h3 {
            color: #1a1a1a;
            margin-bottom: 0.3rem;
        }

        .device-info p {
            font-size: 0.85rem;
            color: #666;
            margin: 0.2rem 0;
        }

        .device-actions {
            display: flex;
            gap: 0.5rem;
        }

        .device-actions button {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            borderradius: 15px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #667eea;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #ccc;
        }

        .modal-close:hover {
            color: #666;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1a1a1a;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .peak-hour-status {
            padding: 1.2rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        .peak-hour-status.active {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        .peak-hour-status.inactive {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .config-input-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .recommendation-item {
            background: #f8f9fa;
            padding: 1.2rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid #667eea;
        }

        .recommendation-action {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            background: #667eea;
            color: white;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        .savings-badge {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.5rem 0;
        }

        .loading {
            text-align: center;
            padding: 2rem;
            color: #666;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #7f1d1d;
            border-left: 4px solid #ef4444;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        @media (max-width: 1024px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
            }

            .header h1 {
                justify-content: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .config-input-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php include 'navbar_registered.php'; ?>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-flash"></i>
                Smart Load Management
            </h1>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="openAddDeviceModal()">
                    <i class="fas fa-plus"></i> Add Device
                </button>
                <button class="btn btn-secondary" onclick="openSettingsModal()">
                    <i class="fas fa-cog"></i> Settings
                </button>
                <button class="btn btn-primary" onclick="getAIRecommendations()">
                    <i class="fas fa-brain"></i> AI Suggestions
                </button>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Monthly Savings</div>
                <div class="stat-value" id="monthly-savings">₹0</div>
                <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Devices Connected</div>
                <div class="stat-value" id="device-count">0</div>
                <div class="stat-icon"><i class="fas fa-plug"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Peak Hours</div>
                <div class="stat-value" id="peak-hours">18:00-22:00</div>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-label">Current Status</div>
                <div class="stat-value" id="peak-status">OFF-PEAK</div>
                <div class="stat-icon"><i class="fas fa-signal"></i></div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-grid">
            <!-- Devices Section -->
            <div class="card">
                <h2>
                    <i class="fas fa-tv"></i>
                    Your Devices
                </h2>
                <ul class="device-list" id="device-list">
                    <li class="device-item">
                        <div class="device-info">
                            <h3>No devices added</h3>
                            <p>Add devices to get started</p>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Peak Hour Configuration -->
            <div class="card">
                <h2>
                    <i class="fas fa-sliders-h"></i>
                    Peak Hour Configuration
                </h2>

                <div id="peak-status-display"></div>

                <div class="form-group">
                    <label>Peak Start Hour (0-23)</label>
                    <input type="number" min="0" max="23" id="peak-start" value="18">
                </div>

                <div class="form-group">
                    <label>Peak End Hour (0-23)</label>
                    <input type="number" min="0" max="23" id="peak-end" value="22">
                </div>

                <div class="form-group">
                    <label>Consumption Threshold (Watts)</label>
                    <input type="number" min="1000" step="100" id="threshold" value="5000">
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" id="auto-shaving" checked> Enable Auto Load Shaving
                    </label>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" id="auto-notifications" checked> Enable Notifications
                    </label>
                </div>

                <button class="btn btn-primary" onclick="savePeakConfig()" style="width: 100%;">
                    <i class="fas fa-save"></i> Save Configuration
                </button>
            </div>
        </div>

        <!-- Recommendations Section -->
        <div class="card" id="recommendations-section" style="display: none;">
            <h2>
                <i class="fas fa-lightbulb"></i>
                AI Recommendations
            </h2>
            <div id="recommendations-content"></div>
        </div>

        <!-- Recent History -->
        <div class="card">
            <h2>
                <i class="fas fa-history"></i>
                Recent Load Management Actions
            </h2>
            <div id="history-list"></div>
        </div>
    </div>

    <!-- Modal: Add Device -->
    <div class="modal" id="add-device-modal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Add New Device</span>
                <button class="modal-close" onclick="closeModal('add-device-modal')">×</button>
            </div>

            <div class="form-group">
                <label>Device Name</label>
                <input type="text" id="device-name" placeholder="e.g., Air Conditioner">
            </div>

            <div class="form-group">
                <label>Device Type</label>
                <select id="device-type">
                    <option value="">Select Type...</option>
                    <option value="AC">Air Conditioner</option>
                    <option value="Heater">Heater</option>
                    <option value="Refrigerator">Refrigerator</option>
                    <option value="Water Pump">Water Pump</option>
                    <option value="Washing Machine">Washing Machine</option>
                    <option value="Geyser">Water Heater (Geyser)</option>
                    <option value="Lights">Lights</option>
                    <option value="Fan">Fan</option>
                    <option value="TV">TV</option>
                    <option value="Microwave">Microwave</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Power Rating (Watts)</label>
                <input type="number" id="power-rating" placeholder="e.g., 2000" min="1" step="100">
            </div>

            <div class="form-group">
                <label>Priority Level (1=Critical, 5=Non-Essential)</label>
                <select id="priority-level">
                    <option value="1">1 - Critical (Do Not Disconnect)</option>
                    <option value="2">2 - Essential</option>
                    <option value="3">3 - Important</option>
                    <option value="4" selected>4 - Moderate</option>
                    <option value="5">5 - Non-Essential</option>
                </select>
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" id="is-controllable" checked> Device is Controllable (can be reduced/disconnected)
                </label>
            </div>

            <button class="btn btn-primary" onclick="addDevice()" style="width: 100%; margin-top: 1rem;">
                <i class="fas fa-plus"></i> Add Device
            </button>
        </div>
    </div>

    <!-- Modal: Settings -->
    <div class="modal" id="settings-modal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Electricity Tariff Settings</span>
                <button class="modal-close" onclick="closeModal('settings-modal')">×</button>
            </div>

            <div class="form-group">
                <label>Normal Rate (₹/kWh)</label>
                <input type="number" id="normal-rate" value="6.50" min="0" step="0.1">
            </div>

            <div class="form-group">
                <label>Peak Hour Rate (₹/kWh)</label>
                <input type="number" id="peak-rate" value="8.50" min="0" step="0.1">
            </div>

            <div class="form-group">
                <label>Off-Peak Rate (₹/kWh)</label>
                <input type="number" id="offpeak-rate" value="4.00" min="0" step="0.1">
            </div>

            <button class="btn btn-primary" onclick="saveTariff()" style="width: 100%; margin-top: 1rem;">
                <i class="fas fa-save"></i> Save Tariff
            </button>
        </div>
    </div>

    <script>
        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            loadDashboardData();
            loadDevices();
            loadHistory();
            updatePeakHourStatus();
            setInterval(updatePeakHourStatus, 60000); // Update every minute
        });

        function openAddDeviceModal() {
            document.getElementById('add-device-modal').classList.add('active');
        }

        function openSettingsModal() {
            document.getElementById('settings-modal').classList.add('active');
            loadTariffConfig();
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function addDevice() {
            const data = {
                device_name: document.getElementById('device-name').value,
                device_type: document.getElementById('device-type').value,
                power_rating: document.getElementById('power-rating').value,
                priority_level: document.getElementById('priority-level').value,
                is_controllable: document.getElementById('is-controllable').checked ? 1 : 0
            };

            if (!data.device_name || !data.device_type || !data.power_rating) {
                alert('Please fill all required fields');
                return;
            }

            fetch('manage_load.php?action=add_device', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    showAlert('Device added successfully!', 'success');
                    loadDevices();
                    document.getElementById('device-name').value = '';
                    document.getElementById('device-type').value = '';
                    document.getElementById('power-rating').value = '';
                    closeModal('add-device-modal');
                } else {
                    showAlert('Error adding device', 'error');
                }
            })
            .catch(e => showAlert('Error: ' + e, 'error'));
        }

        function loadDevices() {
            fetch('manage_load.php?action=get_devices')
                .then(r => r.json())
                .then(data => {
                    const list = document.getElementById('device-list');
                    if (data.devices && data.devices.length > 0) {
                        list.innerHTML = data.devices.map(device => `
                            <li class="device-item">
                                <div class="device-info">
                                    <h3>${device.device_name}</h3>
                                    <p><strong>${device.device_type}</strong> • ${device.power_rating}W</p>
                                    <p>Priority: Level ${device.priority_level}/5 ${device.is_controllable ? '(Controllable)' : '(Fixed)'}</p>
                                </div>
                                <div class="device-actions">
                                    <button class="btn btn-secondary" onclick="editDevice(${device.id})">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteDevice(${device.id})">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </li>
                        `).join('');
                    } else {
                        list.innerHTML = '<li class="device-item"><div class="device-info"><h3>No devices added</h3><p>Add devices to get started</p></div></li>';
                    }

                    document.getElementById('device-count').textContent = data.devices ? data.devices.length : 0;
                });
        }

        function deleteDevice(deviceId) {
            if (!confirm('Are you sure you want to delete this device?')) return;

            fetch('manage_load.php?action=delete_device', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ device_id: deviceId })
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    showAlert('Device deleted', 'success');
                    loadDevices();
                } else {
                    showAlert('Error deleting device', 'error');
                }
            });
        }

        function savePeakConfig() {
            const data = {
                peak_start_hour: document.getElementById('peak-start').value,
                peak_end_hour: document.getElementById('peak-end').value,
                consumption_threshold: document.getElementById('threshold').value,
                enable_auto_shaving: document.getElementById('auto-shaving').checked ? 1 : 0,
                enable_notifications: document.getElementById('auto-notifications').checked ? 1 : 0
            };

            fetch('manage_load.php?action=update_peak_config', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    showAlert('Configuration saved!', 'success');
                    updatePeakHourStatus();
                    loadDashboardData();
                } else {
                    showAlert('Error saving configuration', 'error');
                }
            });
        }

        function saveTariff() {
            const data = {
                normal_rate: document.getElementById('normal-rate').value,
                peak_rate: document.getElementById('peak-rate').value,
                off_peak_rate: document.getElementById('offpeak-rate').value
            };

            fetch('manage_load.php?action=set_tariff', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(result => {
                if (result.success) {
                    showAlert('Tariff rates updated!', 'success');
                    closeModal('settings-modal');
                } else {
                    showAlert('Error updating tariff', 'error');
                }
            });
        }

        function loadTariffConfig() {
            fetch('manage_load.php?action=get_tariff')
                .then(r => r.json())
                .then(data => {
                    if (!data.error) {
                        document.getElementById('normal-rate').value = data.normal_rate || 6.50;
                        document.getElementById('peak-rate').value = data.peak_rate || 8.50;
                        document.getElementById('offpeak-rate').value = data.off_peak_rate || 4.00;
                    }
                });
        }

        function getAIRecommendations() {
            const section = document.getElementById('recommendations-section');
            const content = document.getElementById('recommendations-content');

            content.innerHTML = '<div class="loading"><div class="spinner"></div><p>Analyzing your consumption pattern and generating AI recommendations...</p></div>';
            section.style.display = 'block';

            fetch('manage_load.php?action=get_ai_recommendations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' }
            })
            .then(r => r.json())
            .then(result => {
                if (!result.error) {
                    const html = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Estimated Monthly Savings: ₹${(result.estimated_savings || 0).toFixed(2)}</strong>
                                <p>${result.analysis || ''}</p>
                            </div>
                        </div>
                    `;

                    if (result.priority_shaving_list && result.priority_shaving_list.length > 0) {
                        html += '<h3 style="margin-top: 1.5rem; margin-bottom: 1rem;">Recommended Actions:</h3>';
                        html += result.priority_shaving_list.map((item, idx) => `
                            <div class="recommendation-item">
                                <strong>${idx + 1}. ${item.device_name || item.device}</strong>
                                <p style="margin: 0.5rem 0; color: #666;">${item.reason || ''}</p>
                                <span class="recommendation-action">${item.action} ${item.reduction_percentage || 0}%</span>
                            </div>
                        `).join('');
                    }

                    if (result.tips && result.tips.length > 0) {
                        html += '<h3 style="margin-top: 1.5rem;">Practical Tips:</h3><ul style="margin-left: 1.5rem;">';
                        result.tips.forEach(tip => {
                            html += `<li style="margin: 0.5rem 0;">${tip}</li>`;
                        });
                        html += '</ul>';
                    }

                    content.innerHTML = html;
                } else {
                    let errorHTML = '<div class="alert alert-error"><i class="fas fa-times-circle"></i><div><strong>Error:</strong> ' + result.error + '</div>';
                    
                    if (result.message) {
                        errorHTML += '<p style="margin-top: 0.5rem;">' + result.message + '</p>';
                    }
                    
                    if (result.tips && result.tips.length > 0) {
                        errorHTML += '<h4 style="margin-top: 1rem;">Suggestions:</h4><ul style="margin-left: 1.5rem;">';
                        result.tips.forEach(tip => {
                            errorHTML += `<li style="margin: 0.3rem 0; font-size: 0.9rem;">${tip}</li>`;
                        });
                        errorHTML += '</ul>';
                    }
                    
                    errorHTML += '</div></div>';
                    content.innerHTML = errorHTML;
                }
            })
            .catch(e => {
                content.innerHTML = '<div class="alert alert-error"><i class="fas fa-times-circle"></i><div><strong>Error:</strong> ' + e + '<br><small style="margin-top: 0.5rem; display: block;">Please try again or contact support if the issue persists.</small></div></div>';
            });
        }

        function loadDashboardData() {
            fetch('manage_load.php?action=get_dashboard_data')
                .then(r => r.json())
                .then(data => {
                    if (data.peak_config) {
                        document.getElementById('peak-start').value = data.peak_config.peak_start_hour;
                        document.getElementById('peak-end').value = data.peak_config.peak_end_hour;
                        document.getElementById('threshold').value = data.peak_config.consumption_threshold;
                        document.getElementById('auto-shaving').checked = data.peak_config.enable_auto_shaving;
                        document.getElementById('auto-notifications').checked = data.peak_config.enable_notifications;
                        document.getElementById('peak-hours').textContent = `${String(data.peak_config.peak_start_hour).padStart(2, '0')}:00 - ${String(data.peak_config.peak_end_hour).padStart(2, '0')}:00`;
                    }

                    document.getElementById('monthly-savings').textContent = '₹' + (data.monthly_savings || 0).toFixed(2);
                    document.getElementById('device-count').textContent = data.device_count || 0;
                });
        }

        function loadHistory() {
            fetch('manage_load.php?action=get_history&days=7')
                .then(r => r.json())
                .then(data => {
                    const list = document.getElementById('history-list');
                    if (data.history && data.history.length > 0) {
                        list.innerHTML = data.history.slice(0, 5).map(item => `
                            <div style="padding: 1rem; background: #f8f9fa; border-radius: 8px; margin-bottom: 0.8rem;">
                                <strong>${item.device_name}</strong>
                                <p style="margin: 0.3rem 0; font-size: 0.9rem; color: #666;">Action: ${item.action_type} | Reduction: ${item.action_value}W</p>
                                <p style="margin: 0; font-size: 0.85rem; color: #999;">${new Date(item.created_at).toLocaleString()}</p>
                            </div>
                        `).join('');
                    } else {
                        list.innerHTML = '<p style="color: #999;">No recent actions</p>';
                    }
                });
        }

        function updatePeakHourStatus() {
            fetch('manage_load.php?action=get_peak_config')
                .then(r => r.json())
                .then(config => {
                    const now = new Date().getHours();
                    const isPeak = now >= config.peak_start_hour && now < config.peak_end_hour;
                    const statusEl = document.getElementById('peak-status');
                    const displayEl = document.getElementById('peak-status-display');

                    statusEl.textContent = isPeak ? 'PEAK HOUR' : 'OFF-PEAK';
                    statusEl.parentElement.className = isPeak ? 'stat-card highlight' : 'stat-card';

                    const html = `<div class="peak-hour-status ${isPeak ? 'active' : 'inactive'}">
                        <i class="fas ${isPeak ? 'fa-warning' : 'fa-check-circle'}"></i>
                        ${isPeak ? 'PEAK HOUR - Premium Rates Apply' : 'OFF-PEAK - Normal Rates'}
                    </div>`;
                    displayEl.innerHTML = html;
                });
        }

        function showAlert(msg, type) {
            const alertClass = `alert alert-${type}`;
            const icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-times-circle';
            const alert = document.createElement('div');
            alert.className = alertClass;
            alert.innerHTML = `<i class="${icon}"></i><div>${msg}</div>`;

            const container = document.body;
            container.insertBefore(alert, container.firstChild);

            setTimeout(() => alert.remove(), 4000);
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(e) {
            ['add-device-modal', 'settings-modal'].forEach(id => {
                const modal = document.getElementById(id);
                if (e.target === modal) modal.classList.remove('active');
            });
        });
    </script>
</body>
</html>
