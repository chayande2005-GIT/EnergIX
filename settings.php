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

// Check if mPIN is enabled
$is_mpin_enabled = isset($user['is_mpin_enabled']) && $user['is_mpin_enabled'] == 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Smart Meter</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --nav-bg: #1e3a47;
            --nav-contrast: #ffffff;
            --panel-bg: #ffffff;
            --accent: #00bcd4;
            --accent-dark: #00838f;
            --muted: #6b7280;
            --max: 1100px;
            --bg: #f0f7fa;
            --card: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Inter', system-ui, Segoe UI, Roboto, Arial;
            background: var(--bg);
            color: #0f172a;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main {
            flex: 1;
            max-width: var(--max);
            margin: 2rem auto;
            padding: 1rem;
            width: 100%;
        }

        .settings-container {
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        /* Settings Card */
        .settings-card {
            background: var(--card);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(8, 16, 20, 0.06);
            width: 100%;
            max-width: 600px;
        }

        .settings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .settings-header h2 {
            font-size: 1.5rem;
            color: #062a2f;
            margin: 0;
        }

        .settings-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.25rem;
            background: #f9fafb;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            transition: all 0.2s ease;
        }

        .setting-item:hover {
            background: #f3f4f6;
            border-color: var(--accent);
        }

        .setting-label {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .setting-text {
            font-size: 1rem;
            font-weight: 600;
            color: #062a2f;
        }

        .setting-description {
            font-size: 0.85rem;
            color: var(--muted);
        }

        /* Toggle Switch */
        .toggle-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
        }

        .switch {
            position: relative;
            width: 56px;
            height: 32px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e0;
            transition: all 0.3s ease;
            border-radius: 32px;
            border: 2px solid transparent;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 24px;
            width: 24px;
            left: 3px;
            bottom: 2px;
            background-color: white;
            transition: all 0.3s ease;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        input:checked + .slider {
            background: linear-gradient(135deg, var(--accent) 0%, #06b6d4 100%);
            border-color: var(--accent-dark);
        }

        input:checked + .slider:before {
            transform: translateX(24px);
            box-shadow: 0 2px 4px rgba(0, 188, 212, 0.2);
        }

        input:focus + .slider {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .toggle-label {
            font-size: 0.85rem;
            color: var(--muted);
            min-width: 35px;
            text-align: right;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal.open {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: var(--card);
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 450px;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 2px solid #e5e7eb;
            font-size: 1.2rem;
            font-weight: 600;
            color: #062a2f;
        }

        .modal-close {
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

        .modal-close:hover {
            color: var(--accent-dark);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-instruction {
            color: var(--muted);
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #062a2f;
            font-size: 0.95rem;
        }

        .mpin-input,
        .otp-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.2em;
            transition: all 0.2s ease;
            font-family: 'Courier New', monospace;
        }

        .mpin-input:focus,
        .otp-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
        }

        .error-text {
            display: block;
            color: #ef4444;
            font-size: 0.85rem;
            margin-top: 0.25rem;
        }

        .form-hint {
            display: block;
            color: var(--muted);
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .btn {
            width: 100%;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent) 0%, #06b6d4 100%);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--accent-dark) 0%, #0891b2 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 188, 212, 0.3);
        }

        .btn-primary:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .settings-container {
                flex-direction: column;
                align-items: center;
            }

            .settings-card {
                max-width: 100%;
            }
        }

        @media (max-width: 640px) {
            main {
                margin: 1rem auto;
                padding: 0.5rem;
            }

            .settings-card {
                padding: 1.5rem;
                border-radius: 12px;
            }

            .settings-header h2 {
                font-size: 1.2rem;
            }

            .setting-item {
                padding: 1rem;
            }

            .setting-text {
                font-size: 0.95rem;
            }

            .setting-description {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar_registered.php'; ?>

    <main>
        <div class="settings-container">
            <!-- Settings Card -->
            <div class="settings-card">
                <div class="settings-header">
                    <h2>Settings</h2>
                </div>

                <div class="settings-list">
                    <!-- Admin Mode Setting -->
                    <div class="setting-item">
                        <div class="setting-label">
                            <span class="setting-text">Enable admin mode</span>
                            <span class="setting-description">Access advanced features and power supply controls</span>
                        </div>
                        <div class="toggle-switch">
                            <label class="switch">
                                <input type="checkbox" id="adminMode" class="setting-toggle" <?php echo $is_mpin_enabled ? 'checked' : ''; ?>>
                                <span class="slider"></span>
                            </label>
                            <span class="toggle-label" id="adminModeLabel"><?php echo $is_mpin_enabled ? 'On' : 'Off'; ?></span>
                        </div>
                    </div>

                    <!-- Weather Tracking Setting -->
                    <div class="setting-item">
                        <div class="setting-label">
                            <span class="setting-text">Keep weather controller</span>
                            <span class="setting-description">Automatically control power consumption based on weather conditions</span>
                        </div>
                        <div class="toggle-switch">
                            <label class="switch">
                                <input type="checkbox" id="weatherTracking" class="setting-toggle">
                                <span class="slider"></span>
                            </label>
                            <span class="toggle-label" id="weatherTrackingLabel">Off</span>
                        </div>
                    </div>

                    <!-- Motion Detection Setting -->
                    <div class="setting-item">
                        <div class="setting-label">
                            <span class="setting-text">Keep motion detector</span>
                            <span class="setting-description">Enable motion sensors to reduse unnecessary power consumption</span>
                        </div>
                        <div class="toggle-switch">
                            <label class="switch">
                                <input type="checkbox" id="motionDetection" class="setting-toggle">
                                <span class="slider"></span>
                            </label>
                            <span class="toggle-label" id="motionDetectionLabel">Off</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- mPIN Setup Modal -->
    <div class="modal" id="mpinSetupModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Set Admin Mode PIN (mPIN)</span>
                <button class="modal-close" id="closeMpinSetup">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-instruction">Create a 4-digit PIN to secure admin mode access</p>
                <form id="mpinSetupForm">
                    <div class="form-group">
                        <label for="createMpin">Create mPIN</label>
                        <input type="password" id="createMpin" class="mpin-input" placeholder="Enter 4 digits" maxlength="4" inputmode="numeric" required>
                        <small class="error-text" id="createMpinError"></small>
                    </div>
                    <div class="form-group">
                        <label for="confirmMpin">Confirm mPIN</label>
                        <input type="password" id="confirmMpin" class="mpin-input" placeholder="Enter 4 digits" maxlength="4" inputmode="numeric" required>
                        <small class="error-text" id="confirmMpinError"></small>
                    </div>
                    <div class="form-group">
                        <small class="form-hint">PINs must match and contain exactly 4 digits</small>
                    </div>
                    <button type="submit" class="btn btn-primary" id="confirmMpinBtn" disabled>Confirm</button>
                </form>
            </div>
        </div>
    </div>

    <!-- mPIN OTP Modal -->
    <div class="modal" id="mpinOtpModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Verify OTP</span>
                <button class="modal-close" id="closeMpinOtp">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-instruction">Enter the OTP sent to your email</p>
                <form id="mpinOtpForm">
                    <div class="form-group">
                        <label for="mpinOtp">OTP</label>
                        <input type="text" id="mpinOtp" class="otp-input" placeholder="Enter 6-digit OTP" maxlength="6" inputmode="numeric" required>
                        <small class="error-text" id="mpinOtpError"></small>
                    </div>
                    <button type="submit" class="btn btn-primary">Verify & Save mPIN</button>
                </form>
            </div>
        </div>
    </div>

    <!-- mPIN Disable Modal -->
    <div class="modal" id="mpinDisableModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Disable Admin Mode</span>
                <button class="modal-close" id="closeMpinDisable">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-instruction">Enter your mPIN to disable admin mode</p>
                <form id="mpinDisableForm">
                    <div class="form-group">
                        <label for="disableMpin">mPIN</label>
                        <input type="password" id="disableMpin" class="mpin-input" placeholder="Enter your 4-digit mPIN" maxlength="4" inputmode="numeric" required>
                        <small class="error-text" id="disableMpinError"></small>
                    </div>
                    <button type="submit" class="btn btn-primary">Disable Admin Mode</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Weather Tracking mPIN Verification Modal -->
    <div class="modal" id="weatherTrackingMpinModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Verify to Change Weather Controller</span>
                <button class="modal-close" id="closeWeatherTrackingMpin">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-instruction">Enter your 4-digit mPIN to change weather controller settings</p>
                <form id="weatherTrackingMpinForm">
                    <div class="form-group">
                        <label for="weatherTrackingMpin">mPIN</label>
                        <input type="password" id="weatherTrackingMpin" class="mpin-input" placeholder="Enter 4 digits" maxlength="4" inputmode="numeric" required>
                        <small class="error-text" id="weatherTrackingMpinError"></small>
                    </div>
                    <button type="submit" class="btn btn-primary">Verify & Update</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Motion Detection mPIN Verification Modal -->
    <div class="modal" id="motionDetectionMpinModal">
        <div class="modal-content">
            <div class="modal-header">
                <span>Verify to Change Motion Detection</span>
                <button class="modal-close" id="closeMotionDetectionMpin">&times;</button>
            </div>
            <div class="modal-body">
                <p class="modal-instruction">Enter your 4-digit mPIN to change motion detection settings</p>
                <form id="motionDetectionMpinForm">
                    <div class="form-group">
                        <label for="motionDetectionMpin">mPIN</label>
                        <input type="password" id="motionDetectionMpin" class="mpin-input" placeholder="Enter 4 digits" maxlength="4" inputmode="numeric" required>
                        <small class="error-text" id="motionDetectionMpinError"></small>
                    </div>
                    <button type="submit" class="btn btn-primary">Verify & Update</button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Settings keys
        const SETTINGS_KEY = 'smartMeterSettings';

        // Get all toggle switches
        const adminModeToggle = document.getElementById('adminMode');
        const weatherTrackingToggle = document.getElementById('weatherTracking');
        const motionDetectionToggle = document.getElementById('motionDetection');

        const adminModeLabel = document.getElementById('adminModeLabel');
        const weatherTrackingLabel = document.getElementById('weatherTrackingLabel');
        const motionDetectionLabel = document.getElementById('motionDetectionLabel');

        // mPIN Modal elements
        const mpinSetupModal = document.getElementById('mpinSetupModal');
        const mpinOtpModal = document.getElementById('mpinOtpModal');
        const mpinDisableModal = document.getElementById('mpinDisableModal');
        const motionDetectionMpinModal = document.getElementById('motionDetectionMpinModal');
        const weatherTrackingMpinModal = document.getElementById('weatherTrackingMpinModal');

        const createMpinInput = document.getElementById('createMpin');
        const confirmMpinInput = document.getElementById('confirmMpin');
        const confirmMpinBtn = document.getElementById('confirmMpinBtn');
        const mpinSetupForm = document.getElementById('mpinSetupForm');
        const mpinOtpForm = document.getElementById('mpinOtpForm');
        const mpinDisableForm = document.getElementById('mpinDisableForm');

        let pendingMpin = ''; // Store mPIN temporarily for OTP verification
        let pendingMotionDetectionState = null; // Store pending motion detection state during mPIN verification
        let pendingWeatherTrackingState = null; // Store pending weather tracking state during mPIN verification

        // Load settings from localStorage on page load
        function loadSettings() {
                    const savedSettings = JSON.parse(localStorage.getItem(SETTINGS_KEY)) || {};

                    weatherTrackingToggle.checked = savedSettings.weatherTracking || false;

                    // Get persisted PIR (motion) state from server to reflect actual hardware power
                    fetch('get_relay_state.php', { cache: 'no-store' })
                        .then(r => r.json())
                        .then(state => {
                            console.log('[LoadSettings] Relay state from server:', state);
                            
                            // Handle different possible return values from server (string: 'on'/'off' or boolean)
                            let pirEnabled = false;
                            if (state && state.pir !== null && state.pir !== undefined) {
                                if (typeof state.pir === 'string') {
                                    pirEnabled = state.pir.toLowerCase() === 'on';
                                } else if (typeof state.pir === 'boolean') {
                                    pirEnabled = state.pir;
                                } else {
                                    pirEnabled = !!state.pir; // Convert to boolean
                                }
                            }
                            
                            console.log('[LoadSettings] PIR enabled resolved to:', pirEnabled);
                            motionDetectionToggle.checked = pirEnabled;
                            updateLabels();
                        })
                        .catch(err => {
                            console.error('[LoadSettings] Error fetching relay state:', err);
                            // fallback to local storage if server unavailable
                            motionDetectionToggle.checked = savedSettings.motionDetection || false;
                            updateLabels();
                        });
        }

        // Update toggle labels
        function updateLabels() {
            adminModeLabel.textContent = adminModeToggle.checked ? 'On' : 'Off';
            weatherTrackingLabel.textContent = weatherTrackingToggle.checked ? 'On' : 'Off';
            motionDetectionLabel.textContent = motionDetectionToggle.checked ? 'On' : 'Off';
        }

        // Save settings to localStorage
        function saveSettings() {
            const settings = {
                weatherTracking: weatherTrackingToggle.checked,
                motionDetection: motionDetectionToggle.checked
            };

            localStorage.setItem(SETTINGS_KEY, JSON.stringify(settings));
        }

        // Close all modals
        function closeAllModals() {
            mpinSetupModal.classList.remove('open');
            mpinOtpModal.classList.remove('open');
            mpinDisableModal.classList.remove('open');
        }

        // Validate mPIN input (only 4 digits)
        function validateMpinInput(input) {
            input.value = input.value.replace(/\D/g, '').slice(0, 4);
        }

        // Check if mPIN setup fields match
        function checkMpinMatch() {
            const createVal = createMpinInput.value.trim();
            const confirmVal = confirmMpinInput.value.trim();

            const createError = document.getElementById('createMpinError');
            const confirmError = document.getElementById('confirmMpinError');

            createError.textContent = '';
            confirmError.textContent = '';

            if (createVal && confirmVal) {
                if (createVal.length !== 4) {
                    createError.textContent = 'mPIN must be 4 digits';
                    confirmMpinBtn.disabled = true;
                } else if (confirmVal.length !== 4) {
                    confirmError.textContent = 'mPIN must be 4 digits';
                    confirmMpinBtn.disabled = true;
                } else if (createVal !== confirmVal) {
                    confirmError.textContent = 'PINs do not match';
                    confirmMpinBtn.disabled = true;
                } else {
                    confirmMpinBtn.disabled = false;
                }
            } else {
                confirmMpinBtn.disabled = true;
            }
        }

        // Admin mode toggle handler
        adminModeToggle.addEventListener('change', () => {
            if (adminModeToggle.checked) {
                // Enabling admin mode - show mPIN setup modal
                closeAllModals();
                mpinSetupModal.classList.add('open');
                createMpinInput.value = '';
                confirmMpinInput.value = '';
                document.getElementById('createMpinError').textContent = '';
                document.getElementById('confirmMpinError').textContent = '';
                confirmMpinBtn.disabled = true;
                createMpinInput.focus();
            } else {
                // Disabling admin mode - show mPIN disable modal
                closeAllModals();
                mpinDisableModal.classList.add('open');
                document.getElementById('disableMpin').value = '';
                document.getElementById('disableMpinError').textContent = '';
                document.getElementById('disableMpin').focus();
            }
        });

        // mPIN input validation
        createMpinInput.addEventListener('input', () => {
            validateMpinInput(createMpinInput);
            checkMpinMatch();
        });

        confirmMpinInput.addEventListener('input', () => {
            validateMpinInput(confirmMpinInput);
            checkMpinMatch();
        });

        // mPIN Setup Form Submission
        mpinSetupForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const createMpin = createMpinInput.value.trim();
            const confirmMpin = confirmMpinInput.value.trim();

            if (createMpin !== confirmMpin || createMpin.length !== 4) {
                alert('Please ensure both mPINs match and are 4 digits');
                return;
            }

            pendingMpin = createMpin;

            // Send OTP request
            try {
                const response = await fetch('send_mpin_otp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });

                const data = await response.json();

                if (data.success) {
                    mpinSetupModal.classList.remove('open');
                    mpinOtpModal.classList.add('open');
                    document.getElementById('mpinOtp').value = '';
                    document.getElementById('mpinOtpError').textContent = '';
                    document.getElementById('mpinOtp').focus();
                } else {
                    alert('Error: ' + (data.message || 'Failed to send OTP'));
                    adminModeToggle.checked = false;
                    updateLabels();
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error sending OTP: ' + error.message);
                adminModeToggle.checked = false;
                updateLabels();
            }
        });

        // mPIN OTP Form Submission
        mpinOtpForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const otp = document.getElementById('mpinOtp').value.trim();
            const errorElement = document.getElementById('mpinOtpError');

            if (!otp || otp.length !== 6) {
                errorElement.textContent = 'OTP must be 6 digits';
                return;
            }

            try {
                const response = await fetch('verify_mpin_otp.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        otp: otp,
                        mpin: pendingMpin
                    })
                });

                const data = await response.json();

                if (data.success) {
                    alert('Admin mode enabled successfully!');
                    closeAllModals();
                    updateLabels();
                    // Reload to show updated state
                    setTimeout(() => location.reload(), 500);
                } else {
                    errorElement.textContent = data.message || 'Invalid OTP';
                }
            } catch (error) {
                console.error('Error:', error);
                errorElement.textContent = 'Error verifying OTP: ' + error.message;
                adminModeToggle.checked = false;
                updateLabels();
            }
        });

        // mPIN Disable Form Submission
        mpinDisableForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const disableMpin = document.getElementById('disableMpin').value.trim();

            if (!disableMpin || disableMpin.length !== 4) {
                document.getElementById('disableMpinError').textContent = 'Please enter your 4-digit mPIN';
                return;
            }

            try {
                const response = await fetch('disable_mpin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ mpin: disableMpin })
                });

                const data = await response.json();

                if (data.success) {
                    alert('Admin mode disabled successfully!');
                    closeAllModals();
                    adminModeToggle.checked = false;
                    updateLabels();
                    // Reload to show updated state
                    setTimeout(() => location.reload(), 500);
                } else {
                    document.getElementById('disableMpinError').textContent = data.message || 'Invalid mPIN';
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('disableMpinError').textContent = 'Error disabling admin mode';
                adminModeToggle.checked = true;
                updateLabels();
            }
        });

        // Close modals
        document.getElementById('closeMpinSetup').addEventListener('click', () => {
            adminModeToggle.checked = false;
            updateLabels();
            closeAllModals();
        });

        document.getElementById('closeMpinOtp').addEventListener('click', () => {
            adminModeToggle.checked = false;
            updateLabels();
            closeAllModals();
        });

        document.getElementById('closeMpinDisable').addEventListener('click', () => {
            adminModeToggle.checked = true;
            updateLabels();
            closeAllModals();
        });

        // Close modal on background click
        mpinSetupModal.addEventListener('click', (e) => {
            if (e.target === mpinSetupModal) {
                adminModeToggle.checked = false;
                updateLabels();
                closeAllModals();
            }
        });

        mpinOtpModal.addEventListener('click', (e) => {
            if (e.target === mpinOtpModal) {
                adminModeToggle.checked = false;
                updateLabels();
                closeAllModals();
            }
        });

        mpinDisableModal.addEventListener('click', (e) => {
            if (e.target === mpinDisableModal) {
                adminModeToggle.checked = true;
                updateLabels();
                closeAllModals();
            }
        });

        // Regular toggle handlers for other settings
        // Regular toggle handlers for other settings (weatherTracking only)
        // Weather tracking toggle: check admin mode and require mPIN verification
        weatherTrackingToggle.addEventListener('change', async () => {
            const enable = weatherTrackingToggle.checked;
            
            // Check if admin mode is enabled
            const adminEnabled = await checkAdminMode();

            if (!adminEnabled) {
                // Admin mode not enabled - show confirm dialog
                if (confirm('You are not an admin; Please enable admin mode to change weather controller')) {
                    // Revert weather tracking toggle
                    weatherTrackingToggle.checked = !enable;
                    updateLabels();
                    
                    // Open Admin Mode mPIN setup modal
                    closeAllModals();
                    mpinSetupModal.classList.add('open');
                    createMpinInput.value = '';
                    confirmMpinInput.value = '';
                    document.getElementById('createMpinError').textContent = '';
                    document.getElementById('confirmMpinError').textContent = '';
                    confirmMpinBtn.disabled = true;
                    createMpinInput.focus();
                } else {
                    // User cancelled - revert toggle
                    weatherTrackingToggle.checked = !enable;
                    updateLabels();
                }
                return;
            }

            // Admin mode is enabled - show mPIN verification modal
            pendingWeatherTrackingState = enable;
            document.getElementById('weatherTrackingMpin').value = '';
            document.getElementById('weatherTrackingMpinError').textContent = '';
            document.getElementById('weatherTrackingMpinForm').reset();
            weatherTrackingMpinModal.classList.add('open');
            document.getElementById('weatherTrackingMpin').focus();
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

        // Weather tracking mPIN verification form submission
        document.getElementById('weatherTrackingMpinForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const mpin = document.getElementById('weatherTrackingMpin').value.trim();
            const errorElement = document.getElementById('weatherTrackingMpinError');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;

            // Clear any previous error message
            errorElement.textContent = '';

            if (!mpin || mpin.length !== 4) {
                errorElement.textContent = 'Please enter your 4-digit mPIN';
                document.getElementById('weatherTrackingMpin').focus();
                return;
            }

            // Verify mPIN is numeric only
            if (!/^\d{4}$/.test(mpin)) {
                errorElement.textContent = 'mPIN must be exactly 4 digits';
                document.getElementById('weatherTrackingMpin').focus();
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
                console.log('[Weather mPIN Verification] Success:', data.success, 'Response:', data);

                if (data.success === true || (typeof data.success === 'string' && data.success.toLowerCase() === 'true')) {
                    // mPIN verified - proceed with weather tracking change
                    console.log('[Weather mPIN] Verification successful! Updating weather tracking...');
                    
                    // Close modal and reset form
                    weatherTrackingMpinModal.classList.remove('open');
                    document.getElementById('weatherTrackingMpinForm').reset();
                    document.getElementById('weatherTrackingMpin').value = '';
                    errorElement.textContent = '';
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;

                    // Execute weather tracking change with saved state
                    executeWeatherTrackingChange(pendingWeatherTrackingState);
                    pendingWeatherTrackingState = null;
                } else {
                    // mPIN verification failed
                    console.log('[Weather mPIN] Verification failed:', data.message);
                    errorElement.textContent = data.message || 'Incorrect mPIN';
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                    document.getElementById('weatherTrackingMpin').value = '';
                    document.getElementById('weatherTrackingMpin').focus();
                }
            } catch (err) {
                console.error('Error verifying weather tracking mPIN:', err);
                errorElement.textContent = 'Error verifying mPIN. Please try again.';
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
                document.getElementById('weatherTrackingMpin').focus();
            }
        });

        // Clear weather tracking mPIN input and ensure only numeric characters
        document.getElementById('weatherTrackingMpin').addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
        });

        // Execute weather tracking change
        async function executeWeatherTrackingChange(enable) {
            weatherTrackingLabel.textContent = enable ? 'Enabling...' : 'Disabling...';

            try {
                const resp = await fetch('set_relay_command.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ target: 'weather', action: enable ? 'on' : 'off' })
                });

                const data = await resp.json();
                if (!data.success) {
                    alert('❌ Failed to toggle weather controller: ' + (data.message || 'Unknown error'));
                    // revert state
                    weatherTrackingToggle.checked = !enable;
                    updateLabels();
                } else {
                    // Command sent successfully
                    if (enable) {
                        alert('✅ Weather Controller ENABLED\nFrom now, weather conditions will control power consumption and equipment safety.');
                        
                        // Start weather monitoring
                        if (weatherMonitoringInterval) clearInterval(weatherMonitoringInterval);
                        monitorWeatherAndControl();
                        weatherMonitoringInterval = setInterval(monitorWeatherAndControl, 30000);
                        console.log('[Weather Monitoring] Started after enabling weather controller');
                    } else {
                        alert('✅ Weather Controller DISABLED\nFrom now, you can control power consumption yourself.');
                        
                        // Stop weather monitoring and clear alert
                        if (weatherMonitoringInterval) {
                            clearInterval(weatherMonitoringInterval);
                            weatherMonitoringInterval = null;
                        }
                        if (isUnderWeatherAlert) {
                            isUnderWeatherAlert = false;
                            motionDetectionToggle.disabled = false;
                            updateMotionDetectionLabel();
                        }
                        console.log('[Weather Monitoring] Stopped after disabling weather controller');
                    }
                    updateLabels();
                    // persist preference locally too
                    saveSettings();
                }
            } catch (err) {
                console.error('Error executing weather tracking change:', err);
                alert('❌ Error: Unable to update weather controller. Please try again.');
                // revert state
                weatherTrackingToggle.checked = !enable;
                updateLabels();
            }
        }

        // Motion detection mPIN verification form submission
        document.getElementById('motionDetectionMpinForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const mpin = document.getElementById('motionDetectionMpin').value.trim();
            const errorElement = document.getElementById('motionDetectionMpinError');
            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;

            // Clear any previous error message
            errorElement.textContent = '';

            if (!mpin || mpin.length !== 4) {
                errorElement.textContent = 'Please enter your 4-digit mPIN';
                document.getElementById('motionDetectionMpin').focus();
                return;
            }

            // Verify mPIN is numeric only
            if (!/^\d{4}$/.test(mpin)) {
                errorElement.textContent = 'mPIN must be exactly 4 digits';
                document.getElementById('motionDetectionMpin').focus();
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
                console.log('[Motion mPIN Verification] Success:', data.success, 'Response:', data);

                if (data.success === true || (typeof data.success === 'string' && data.success.toLowerCase() === 'true')) {
                    // mPIN verified - proceed with motion detection change
                    console.log('[Motion mPIN] Verification successful! Updating motion detection...');
                    
                    // Close modal and reset form
                    motionDetectionMpinModal.classList.remove('open');
                    document.getElementById('motionDetectionMpinForm').reset();
                    document.getElementById('motionDetectionMpin').value = '';
                    errorElement.textContent = '';
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;

                    // Execute motion detection change with saved state
                    await executeMotionDetectionChange(pendingMotionDetectionState);
                    pendingMotionDetectionState = null;
                } else {
                    // mPIN verification failed
                    console.log('[Motion mPIN] Verification failed:', data.message);
                    errorElement.textContent = data.message || 'Incorrect mPIN';
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                    document.getElementById('motionDetectionMpin').value = '';
                    document.getElementById('motionDetectionMpin').focus();
                }
            } catch (err) {
                console.error('Error verifying motion detection mPIN:', err);
                errorElement.textContent = 'Error verifying mPIN. Please try again.';
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
                document.getElementById('motionDetectionMpin').focus();
            }
        });

        // Clear motion detection mPIN input and ensure only numeric characters
        document.getElementById('motionDetectionMpin').addEventListener('input', (e) => {
            e.target.value = e.target.value.replace(/\D/g, '').slice(0, 4);
        });

        // Execute motion detection change
        async function executeMotionDetectionChange(enable) {
            motionDetectionLabel.textContent = enable ? 'Enabling...' : 'Disabling...';

            try {
                const resp = await fetch('set_relay_command.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ target: 'pir', action: enable ? 'on' : 'off' })
                });

                const data = await resp.json();
                if (!data.success) {
                    alert('❌ Failed to toggle motion detection: ' + (data.message || 'Unknown error'));
                    // revert state
                    motionDetectionToggle.checked = !enable;
                    updateLabels();
                } else {
                    // Command sent successfully
                    if (enable) {
                        alert('✅ Motion detection ENABLED\nFrom now, Motion detector will control power consumption.');
                    } else {
                        alert('✅ Motion detection DISABLED\nFrom now, you can control power consumption yourself.');
                    }
                    updateLabels();
                    // persist preference locally too
                    saveSettings();
                }
            } catch (err) {
                console.error('Error setting PIR relay:', err);
                alert('❌ Error communicating with server: ' + err.message);
                motionDetectionToggle.checked = !enable;
                updateLabels();
            }
        }

        // Motion detection toggle: check admin mode and require mPIN verification
        motionDetectionToggle.addEventListener('change', async () => {
            const enable = motionDetectionToggle.checked;
            
            // Check if admin mode is enabled
            const adminEnabled = await checkAdminMode();

            if (!adminEnabled) {
                // Admin mode not enabled - show confirm dialog
                if (confirm('You are not an admin; Please enable admin mode to change motion detection')) {
                    // Revert motion detection toggle
                    motionDetectionToggle.checked = !enable;
                    updateLabels();
                    
                    // Open Admin Mode mPIN setup modal
                    closeAllModals();
                    mpinSetupModal.classList.add('open');
                    createMpinInput.value = '';
                    confirmMpinInput.value = '';
                    document.getElementById('createMpinError').textContent = '';
                    document.getElementById('confirmMpinError').textContent = '';
                    confirmMpinBtn.disabled = true;
                    createMpinInput.focus();
                } else {
                    // User cancelled - revert toggle
                    motionDetectionToggle.checked = !enable;
                    updateLabels();
                }
                return;
            }

            // Admin mode is enabled - show mPIN verification modal
            pendingMotionDetectionState = enable;
            document.getElementById('motionDetectionMpin').value = '';
            document.getElementById('motionDetectionMpinError').textContent = '';
            document.getElementById('motionDetectionMpinForm').reset();
            motionDetectionMpinModal.classList.add('open');
            document.getElementById('motionDetectionMpin').focus();
        });

        // Close motion detection mPIN modal
        document.getElementById('closeMotionDetectionMpin').addEventListener('click', () => {
            motionDetectionToggle.checked = !pendingMotionDetectionState;
            updateLabels();
            motionDetectionMpinModal.classList.remove('open');
            document.getElementById('motionDetectionMpinForm').reset();
            pendingMotionDetectionState = null;
        });

        // Close motion detection mPIN modal on background click
        motionDetectionMpinModal.addEventListener('click', (e) => {
            if (e.target === motionDetectionMpinModal) {
                motionDetectionToggle.checked = !pendingMotionDetectionState;
                updateLabels();
                motionDetectionMpinModal.classList.remove('open');
                document.getElementById('motionDetectionMpinForm').reset();
                pendingMotionDetectionState = null;
            }
        });

        // Close weather tracking mPIN modal
        document.getElementById('closeWeatherTrackingMpin').addEventListener('click', () => {
            weatherTrackingToggle.checked = !pendingWeatherTrackingState;
            updateLabels();
            weatherTrackingMpinModal.classList.remove('open');
            document.getElementById('weatherTrackingMpinForm').reset();
            pendingWeatherTrackingState = null;
        });

        // Close weather tracking mPIN modal on background click
        weatherTrackingMpinModal.addEventListener('click', (e) => {
            if (e.target === weatherTrackingMpinModal) {
                weatherTrackingToggle.checked = !pendingWeatherTrackingState;
                updateLabels();
                weatherTrackingMpinModal.classList.remove('open');
                document.getElementById('weatherTrackingMpinForm').reset();
                pendingWeatherTrackingState = null;
            }
        });

        // Load settings on page load
        loadSettings();

        // Re-sync motion detection state when page becomes visible (useful after hardware reboot)
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                console.log('[Sync] Page became visible, syncing relay state...');
                loadSettings();
            }
        });

        // Weather Monitoring System - Auto-disable motion detection on thunderstorm alert
        let weatherMonitoringInterval = null;
        let currentThunderstormRisk = 0;
        let isUnderWeatherAlert = false;

        async function monitorWeatherAndControl() {
            try {
                // Only monitor if weather controller is enabled
                if (!weatherTrackingToggle.checked) {
                    // Stop monitoring if weather controller is disabled
                    if (isUnderWeatherAlert) {
                        isUnderWeatherAlert = false;
                        // Re-enable motion detection if it was disabled by weather
                        motionDetectionToggle.disabled = false;
                        updateMotionDetectionLabel();
                    }
                    return;
                }

                // Fetch weather data
                const response = await fetch('get_weather.php', { cache: 'no-store' });
                const data = await response.json();

                if (!data.success) {
                    console.warn('[Weather Monitoring] Failed to fetch weather data');
                    return;
                }

                const thunderstormRisk = data.thunderstorm_risk || 0;
                currentThunderstormRisk = thunderstormRisk;

                // Check if thunderstorm risk is 80% or higher
                if (thunderstormRisk >= 80 && !isUnderWeatherAlert) {
                    console.warn(`[Weather Alert] Thunderstorm risk detected: ${thunderstormRisk}% - Auto-disabling motion detection`);
                    isUnderWeatherAlert = true;

                    // Auto-disable motion detection WITHOUT mPIN verification
                    pendingMotionDetectionState = false;
                    motionDetectionToggle.disabled = true;
                    motionDetectionToggle.checked = false;
                    
                    // Show weather alert indicator
                    updateMotionDetectionLabel();
                    
                    // Show alert notification
                    alert(`⚠️ WEATHER ALERT\n\nThunderstorm risk: ${thunderstormRisk}%\n\nMotion detection has been automatically DISABLED to protect equipment during severe weather.`);

                } else if (thunderstormRisk < 80 && isUnderWeatherAlert) {
                    console.log(`[Weather Alert] Thunderstorm risk decreased to ${thunderstormRisk}% - Re-enabling motion detection`);
                    isUnderWeatherAlert = false;

                    // Re-enable motion detection
                    motionDetectionToggle.disabled = false;
                    
                    // Restore label
                    updateMotionDetectionLabel();
                    
                    // Show notification
                    alert(`✅ Weather Condition Improved\n\nThunderstorm risk: ${thunderstormRisk}%\n\nMotion detection is now available for toggling.`);
                }

            } catch (error) {
                console.error('[Weather Monitoring] Error checking weather:', error);
            }
        }

        // Function to update motion detection label with weather status
        function updateMotionDetectionLabel() {
            if (isUnderWeatherAlert) {
                motionDetectionLabel.textContent = 'Weather Alert';
                motionDetectionLabel.style.color = '#ef4444';
                motionDetectionLabel.title = `Disabled by weather alert (${currentThunderstormRisk}% thunderstorm risk)`;
            } else {
                motionDetectionLabel.textContent = motionDetectionToggle.checked ? 'On' : 'Off';
                motionDetectionLabel.style.color = 'var(--muted)';
                motionDetectionLabel.title = '';
            }
        }

        // Start weather monitoring when weather controller is enabled
        weatherTrackingToggle.addEventListener('change', () => {
            if (weatherTrackingToggle.checked) {
                console.log('[Weather Monitoring] Starting continuous weather monitoring...');
                
                // Clear any existing interval
                if (weatherMonitoringInterval) {
                    clearInterval(weatherMonitoringInterval);
                }
                
                // Check weather immediately
                monitorWeatherAndControl();
                
                // Then check every 30 seconds (choose appropriate interval)
                weatherMonitoringInterval = setInterval(monitorWeatherAndControl, 30000);
            } else {
                console.log('[Weather Monitoring] Stopping weather monitoring');
                if (weatherMonitoringInterval) {
                    clearInterval(weatherMonitoringInterval);
                    weatherMonitoringInterval = null;
                }
                
                // Clear weather alert if active
                if (isUnderWeatherAlert) {
                    isUnderWeatherAlert = false;
                    motionDetectionToggle.disabled = false;
                    updateMotionDetectionLabel();
                }
            }
        });

        // Re-sync weather monitoring when page becomes visible (in case settings changed on another tab)
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                // Check if we need to start/stop monitoring based on current state
                const SETTINGS_KEY = 'smartMeterSettings';
                const savedSettings = JSON.parse(localStorage.getItem(SETTINGS_KEY)) || {};
                
                if (savedSettings.weatherTracking && !weatherMonitoringInterval) {
                    console.log('[Weather Monitoring] Resuming monitoring as page became visible');
                    weatherTrackingToggle.checked = true;
                    monitorWeatherAndControl();
                    weatherMonitoringInterval = setInterval(monitorWeatherAndControl, 30000);
                } else if (!savedSettings.weatherTracking && weatherMonitoringInterval) {
                    console.log('[Weather Monitoring] Stopping monitoring as page became visible');
                    clearInterval(weatherMonitoringInterval);
                    weatherMonitoringInterval = null;
                }
            }
        });

        // Prevent mPIN form submission on Enter in input fields (except last submit)
        document.addEventListener('keydown', (e) => {
            if ((e.target === createMpinInput || e.target === confirmMpinInput) && e.key === 'Enter') {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>