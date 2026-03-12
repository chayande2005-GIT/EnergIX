<?php
session_start();
require_once 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login=required');
    exit;
}

// Handle AJAX request for monthly data (current month or specified month)
if (isset($_GET['get_monthly']) && $_GET['get_monthly'] == '1') {
    header('Content-Type: application/json');
    // ensure python script path
    $python_script = __DIR__ . '/get_daily_consumption.py';
    if (!file_exists($python_script)) {
        echo json_encode(['success' => false, 'message' => 'Data script missing']);
        exit;
    }
    // Optional month param in format YYYY-MM (e.g., 2026-02)
    $monthParam = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
        echo json_encode(['success' => false, 'message' => 'Invalid month parameter']);
        exit;
    }

    list($mYear, $mMonth) = explode('-', $monthParam);
    $mYear = intval($mYear);
    $mMonth = intval($mMonth);

    // Determine start and end dates
    $startDate = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $mYear, $mMonth));
    $today = new DateTime();
    // If requesting current month, end at current hour; otherwise end at last day of month
    if ($mYear === intval($today->format('Y')) && $mMonth === intval($today->format('m'))) {
        $endDate = $today;
    } else {
        $endDate = clone $startDate;
        $endDate->modify('last day of this month');
    }

    // Choose NDJSON file for that month
    $monthName = $startDate->format('F');
    $monthYearFile = $monthName . '_' . $startDate->format('Y');
    $ndjson_for_month = __DIR__ . '/data_' . $monthYearFile . '.ndjson';
    if (!file_exists($ndjson_for_month)) {
        $ndjson_for_month = __DIR__ . '/data.ndjson';
    }

    // iterate day by day and compute totals
    $days = [];
    $dt = clone $startDate;
    while ($dt <= $endDate) {
        $dateStr = $dt->format('Y-m-d');

        // call python script to get hourly data for the date
        $cmd = 'python ' . escapeshellarg($python_script) . ' ' . escapeshellarg($ndjson_for_month) . ' ' . escapeshellarg($dateStr);
        $out = shell_exec($cmd);
        $daily_total = null;
        $hourly = [];
        if ($out !== null && $out !== '') {
            $parsed = json_decode($out, true);
            if (is_array($parsed)) {
                $sum = 0.0;
                $has = false;
                foreach ($parsed as $h => $v) {
                    $hourly[$h] = $v;
                    if ($v !== null) {
                        $has = true;
                        $sum += floatval($v);
                    }
                }
                if ($has) {
                    $daily_total = round($sum, 3);
                } else {
                    $daily_total = null;
                }
            }
        }

        $days[] = ['date' => $dateStr, 'total' => $daily_total, 'hourly' => $hourly];
        $dt->modify('+1 day');
    }

    echo json_encode(['success' => true, 'month' => $monthParam, 'days' => $days]);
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
    session_destroy();
    header('Location: index.php?login=required');
    exit;
}

// Initialize data variables
$hourly_data = [];
$error = null;
$selected_date = date('Y-m-d'); // Default to today
$month = date('F');
$year = date('Y');
$monthYear = date('F_Y');

// Check if date is provided via GET parameter
if (isset($_GET['date']) && !empty($_GET['date'])) {
    $selected_date = $_GET['date'];
    
    // Validate date format
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
        try {
            $dateObj = DateTime::createFromFormat('Y-m-d', $selected_date);
            if ($dateObj) {
                $month = $dateObj->format('F');
                $year = $dateObj->format('Y');
                $monthYear = $dateObj->format('F_Y');
            }
        } catch (Exception $e) {
            $selected_date = date('Y-m-d');
        }
    } else {
        $selected_date = date('Y-m-d');
    }
}

// Determine the correct NDJSON file to use
$monthYear = date('F_Y'); // Current month/year for global date check
$ndjson_file = __DIR__ . '/data_' . $monthYear . '.ndjson';

// Fallback to data.ndjson if month file doesn't exist
if (!file_exists($ndjson_file)) {
    $ndjson_file = __DIR__ . '/data.ndjson';
}

// Get Python script
$python_script = __DIR__ . '/get_daily_consumption.py';

// Check if Python script exists
if (!file_exists($python_script)) {
    $error = "Data processing script not found";
    $hourly_data = [];
} else if (!file_exists($ndjson_file)) {
    // No data file - table will show "Not Connected" for all hours
    $hourly_data = [];
} else {
    // Execute Python script to get hourly consumption
    try {
        $python_script_escaped = escapeshellarg($python_script);
        $ndjson_escaped = escapeshellarg($ndjson_file);
        $date_param = escapeshellarg($selected_date);
        
        $command = "python {$python_script_escaped} {$ndjson_escaped} {$date_param}";
        $output = shell_exec($command);
        
        if ($output !== null && $output !== '') {
            $hourly_data = json_decode($output, true);
            if (!is_array($hourly_data)) {
                $hourly_data = [];
                $error = "Could not parse consumption data";
            }
        } else {
            $hourly_data = [];
        }
    } catch (Exception $e) {
        $error = "Error retrieving data: " . $e->getMessage();
        $hourly_data = [];
    }
}

// Get current date
$current_date = date('l, F d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - Smart Meter</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f7fa 0%, #e1f5ff 100%);
            color: #333;
            line-height: 1.6;
        }

        :root {
            --nav-bg: #1e3a47;
            --nav-contrast: #ffffff;
            --accent: #00bcd4;
            --accent-dark: #00838f;
            --muted: #6b7280;
            --max: 1100px;
            --bg: #f0f7fa;
            --card: #ffffff;
        }

        .container {
            max-width: var(--max);
            margin: 0 auto;
            padding: 2rem 1.25rem;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: var(--nav-bg);
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: var(--muted);
            font-size: 1rem;
        }

        .card {
            background: var(--card);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .card h2 {
            color: var(--nav-bg);
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card h2::before {
            content: '⚡';
            font-size: 1.3rem;
        }

        .error-message {
            background: #fee;
            border-left: 4px solid #f66;
            color: #c33;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .success-message {
            background: #efe;
            border-left: 4px solid #6f6;
            color: #363;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        table thead {
            background: linear-gradient(135deg, var(--nav-bg) 0%, #2a4a56 100%);
            color: var(--nav-contrast);
        }

        table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            border: none;
        }

        table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        table tbody tr {
            transition: background-color 0.2s ease;
        }

        table tbody tr:hover {
            background-color: #f9fafc;
        }

        table tbody tr:last-child td {
            border-bottom: none;
        }

        .energy-value {
            font-weight: 600;
            color: var(--accent-dark);
        }

        .not-connected {
            color: #dc2626;
            font-style: italic;
        }

        .date-info {
            background: #f0f7fa;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--accent);
        }

        .date-info strong {
            color: var(--nav-bg);
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--muted);
        }

        .empty-state svg {
            width: 100px;
            height: 100px;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 1rem;
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: var(--accent-dark);
        }

        .print-btn {
            background: var(--accent);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            margin-top: 1.5rem;
            display: inline-block;
        }

        .print-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 188, 212, 0.3);
        }

        .print-btn:active {
            transform: translateY(0);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--nav-bg);
            margin-bottom: 1rem;
        }

        .modal-body {
            font-size: 0.95rem;
            color: var(--muted);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .modal-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .modal-btn-primary {
            background: var(--accent);
            color: white;
        }

        .modal-btn-primary:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
        }

        .modal-btn-secondary {
            background: #e5e7eb;
            color: var(--nav-bg);
        }

        .modal-btn-secondary:hover {
            background: #d1d5db;
        }

        .close-modal {
            color: var(--muted);
            float: right;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-modal:hover {
            color: var(--nav-bg);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            margin-top: 1rem;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--accent);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 1.8rem;
            }

            table {
                font-size: 0.9rem;
            }

            table th,
            table td {
                padding: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar_registered.php'; ?>

    <div class="container">
        

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1>Energy Billing</h1>
                <p id="dateSubtitle">Today's hourly energy consumption</p>
            </div>
            <div style="display: flex; gap: 1rem; align-items: center;">
                <input type="date" id="datePickerInput" value="<?php echo htmlspecialchars($selected_date); ?>" style="padding: 0.5rem 0.75rem; border: 2px solid var(--accent); border-radius: 6px; font-size: 0.95rem; cursor: pointer; font-family: 'Inter', sans-serif;">
                <button id="refreshBtn" style="background: var(--accent); color: white; border: none; padding: 0.5rem 1rem; border-radius: 50%; width: 50px; height: 50px; cursor: pointer; font-size: 1.2rem; display: flex; align-items: center; justify-content: center; transition: transform 0.8s ease;" title="Refresh data">
                    ↻
                </button>
                <button id="monthlyBtn" style="background: #065f46; color: white; border: none; padding: 0.5rem 0.9rem; border-radius: 6px; cursor: pointer; font-size: 0.95rem;">Monthly Statement</button>
            </div>
        </div>

        <div class="card">
            <h2 id="dailyConsumptionHeading">Daily Consumption - <?php 
                if ($selected_date === date('Y-m-d')) {
                    echo $current_date;
                } else {
                    $dateObj = DateTime::createFromFormat('Y-m-d', $selected_date);
                    echo $dateObj->format('l, F d, Y');
                }
            ?></h2>

            <?php if ($error): ?>
                <div class="error-message">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="date-info">
                <strong>📅 Date:</strong> <?php 
                    if ($selected_date === date('Y-m-d')) {
                        echo $current_date;
                    } else {
                        $dateObj = DateTime::createFromFormat('Y-m-d', $selected_date);
                        echo $dateObj->format('l, F d, Y');
                    }
                ?>
                <br>
                <strong>👤 User:</strong> <?php echo htmlspecialchars($user['username']); ?>
            </div>

            <!-- Table always shows with hourly rows, regardless of data availability -->
            <div class="table-wrapper" id="tableWrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Hours</th>
                            <th>Energy Consumed (kWh)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Generate hourly rows from 00:00 to current hour (in progress)
                        $current_hour = (int)date('H');
                        
                        if (!empty($hourly_data)) {
                            // Display rows from Python script (which already includes all hours)
                            foreach ($hourly_data as $hours => $energy): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($hours); ?></strong></td>
                                    <td>
                                        <?php if ($energy === null): ?>
                                            <span class="not-connected">Not Connected</span>
                                        <?php else: ?>
                                            <span class="energy-value"><?php echo number_format($energy, 3, '.', ''); ?> kWh</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach;
                        } else {
                            // Fallback: Generate rows manually if Python script fails
                            // Note: We use $hour < $current_hour to show hours completed so far
                            // Last row will be (current_hour - 1).00 - current_hour.00 (in progress)
                            for ($hour = 0; $hour < $current_hour; $hour++) {
                                $start = str_pad($hour, 2, '0', STR_PAD_LEFT);
                                $end = str_pad($hour + 1, 2, '0', STR_PAD_LEFT);
                                $hour_label = $start . '.00 - ' . $end . '.00';
                                ?>
                                <tr>
                                    <td><strong><?php echo $hour_label; ?></strong></td>
                                    <td>
                                        <span class="not-connected">Not Connected</span>
                                    </td>
                                </tr>
                                <?php
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Monthly container (hidden until requested) -->
            <div id="monthlyContainer" style="display:none; margin-top:1rem;">
                    <div id="monthlyDays"></div>
                    <div style="margin-top:1rem; display:flex; gap:1rem;">
                        <button id="monthlyDownloadBtn" class="print-btn">⬇️ Download</button>
                        <button id="monthlyEmailBtn" class="print-btn">📧 Send to Email</button>
                    </div>

                    <!-- Monthly consumption summary and calculator -->
                    <div style="margin-top:1rem; display:flex; gap:1rem; align-items:center; flex-wrap:wrap;">
                        <div style="font-weight:600; color:var(--nav-bg);">This month's consumption upto today: <span id="monthlyConsumptionValue" style="color:var(--accent);">0.000</span> kWh</div>
                        <button id="monthlyCalculateBtn" class="print-btn" style="padding:0.45rem 0.9rem;">Calculate</button>
                        <div id="monthlyCostDisplay" style="display:none; margin-left:8px; font-weight:700; color:#4caf50;">₹0.00</div>
                    </div>
            </div>

            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e5e7eb; color: var(--muted); font-size: 0.9rem;">
                <p>💡 <strong>Note:</strong> Energy values are calculated from real-time meter readings. "Not Connected" indicates no data was received for that hour.</p>
            </div>

            <!-- Print Button -->
            <button id="printBtn" class="print-btn">
                📄 Get Statement
            </button>

            <!-- Total Daily Consumption Section -->
            <div id="totalConsumptionSection" style="margin-top: 2rem; padding: 1.5rem; background: linear-gradient(135deg, #e0f7ff 0%, #f0fdff 100%); border-radius: 8px; border-left: 4px solid var(--accent);">
                <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                    <p style="font-size: 1.1rem; color: var(--nav-bg); font-weight: 600; margin: 0;">
                        Today's total consumption: <span id="totalConsumptionValue" style="color: var(--accent); font-size: 1.3rem;">0.000</span> kWh
                    </p>
                    <button id="calculateCostBtn" style="padding: 0.6rem 1.2rem; background: var(--accent); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; font-size: 0.95rem;">
                        Calculate
                    </button>
                </div>
                <div id="costDisplay" style="display: none; margin-top: 1rem; padding: 1rem; background: rgba(255, 255, 255, 0.6); border-radius: 6px; border-left: 3px solid #4caf50;">
                    <p style="font-size: 1rem; color: var(--nav-bg); font-weight: 600; margin: 0;">
                        💰 Total Cost: <span id="totalCostValue" style="color: #4caf50; font-size: 1.2rem; font-weight: 700;">₹0.00</span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- PDF Export Modal -->
    <div id="pdfModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">📋 Export Report</div>
            <div class="modal-body">
                <p>Choose how you would like to receive your energy consumption report:</p>
            </div>
            <div class="modal-buttons">
                <button id="downloadBtn" class="modal-btn modal-btn-primary">⬇️ Download</button>
                <button id="emailBtn" class="modal-btn modal-btn-primary">📧 Send to Email</button>
            </div>
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner"></div>
                <p style="margin-top: 1rem; color: var(--muted);">Processing...</p>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Get elements
        const datePickerInput = document.getElementById('datePickerInput');
        const refreshBtn = document.getElementById('refreshBtn');
        const dateSubtitle = document.getElementById('dateSubtitle');
        const printBtn = document.getElementById('printBtn');
        const pdfModal = document.getElementById('pdfModal');
        const closeModal = document.querySelector('.close-modal');
        const downloadBtn = document.getElementById('downloadBtn');
        const emailBtn = document.getElementById('emailBtn');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const today = new Date().toISOString().split('T')[0];

        // Set initial subtitle based on selected date
        function updateSubtitle(dateStr) {
            if (dateStr === today) {
                dateSubtitle.textContent = "Today's hourly energy consumption";
            } else {
                const dateObj = new Date(dateStr + 'T00:00:00');
                const formattedDate = dateObj.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                dateSubtitle.textContent = `Energy consumption for ${formattedDate}`;
            }
        }
        
        // Update heading with date
        function updateHeading(dateStr) {
            const dailyConsumptionHeading = document.getElementById('dailyConsumptionHeading');
            if (dailyConsumptionHeading) {
                if (dateStr === today) {
                    const todayFormatted = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                    dailyConsumptionHeading.textContent = `Daily Consumption - ${todayFormatted}`;
                } else {
                    const dateObj = new Date(dateStr + 'T00:00:00');
                    const formattedDate = dateObj.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                    dailyConsumptionHeading.textContent = `Daily Consumption - ${formattedDate}`;
                }
            }
        }
        
        // Initialize subtitle on page load
        updateSubtitle(datePickerInput.value);
        
        // Automatically set today's date and load consumption data on page load
        window.addEventListener('load', async function() {
            // Set date picker to today
            datePickerInput.value = today;
            updateSubtitle(today);
            updateHeading(today);
            
            // Automatically fetch and display today's consumption data
            const data = await loadConsumptionData(today);
            if (data && data.success && data.data) {
                updateTable(data.data);
            }
        });

        // Load consumption data for a specific date
        async function loadConsumptionData(dateStr) {
            try {
                const response = await fetch('get_consumption_data.php?date=' + encodeURIComponent(dateStr), {
                    cache: 'no-store'
                });
                
                if (!response.ok) {
                    console.error('Failed to load consumption data:', response.status);
                    return null;
                }
                
                const data = await response.json();
                return data;
            } catch (error) {
                console.error('Error loading consumption data:', error);
                return null;
            }
        }

        // Update table with new data
        function updateTable(hourlyData) {
            if (!hourlyData || Object.keys(hourlyData).length === 0) {
                console.warn('No hourly data to display');
                return;
            }
            
            const tbody = document.querySelector('table tbody');
            if (!tbody) {
                console.error('Table tbody not found');
                return;
            }
            
            // Clear existing rows
            tbody.innerHTML = '';
            
            // Add rows for each hour
            for (const [hourLabel, energyValue] of Object.entries(hourlyData)) {
                const row = document.createElement('tr');
                
                const hourCell = document.createElement('td');
                hourCell.innerHTML = '<strong>' + hourLabel + '</strong>';
                
                const energyCell = document.createElement('td');
                if (energyValue === null) {
                    energyCell.innerHTML = '<span class="not-connected">Not Connected</span>';
                } else {
                    energyCell.innerHTML = '<span class="energy-value">' + parseFloat(energyValue).toFixed(3) + ' kWh</span>';
                }
                
                row.appendChild(hourCell);
                row.appendChild(energyCell);
                tbody.appendChild(row);
            }
            
            // Recalculate total consumption after table update
            calculateTotalConsumption();
        }

        // Calculate total daily consumption
        async function calculateTotalConsumption() {
            const tbody = document.querySelector('table tbody');
            const rows = tbody.querySelectorAll('tr');
            const energyValues = [];
            
            // Extract all energy values from table (skip "Not Connected")
            rows.forEach(row => {
                const energyCell = row.querySelector('td:nth-child(2)');
                if (energyCell) {
                    const text = energyCell.textContent.trim();
                    if (!text.includes('Not Connected')) {
                        const energyMatch = text.match(/[\d.]+/);
                        if (energyMatch) {
                            energyValues.push(parseFloat(energyMatch[0]));
                        }
                    }
                }
            });
            
            const totalConsumptionValue = document.getElementById('totalConsumptionValue');
            const selectedDate = datePickerInput.value;
            
            if (energyValues.length === 0) {
                // All "Not Connected"
                totalConsumptionValue.textContent = '0.000';
            } else if (energyValues.length >= 2) {
                // 2 or more values: last - first
                const firstValue = energyValues[0];
                const lastValue = energyValues[energyValues.length - 1];
                const consumption = (lastValue - firstValue).toFixed(3);
                totalConsumptionValue.textContent = consumption;
            } else if (energyValues.length === 1) {
                // Only 1 value: need to get previous day's last value
                try {
                    // Get previous day's date
                    const currentDate = new Date(selectedDate + 'T00:00:00');
                    const previousDate = new Date(currentDate);
                    previousDate.setDate(previousDate.getDate() - 1);
                    const previousDateStr = previousDate.toISOString().split('T')[0];
                    
                    // Fetch previous day's data
                    const response = await fetch('get_consumption_data.php?date=' + encodeURIComponent(previousDateStr), {
                        cache: 'no-store'
                    });
                    
                    if (response.ok) {
                        const data = await response.json();
                        if (data && data.data) {
                            // Get the last energy value from previous day
                            const previousDayValues = [];
                            for (const [hourLabel, energyValue] of Object.entries(data.data)) {
                                if (energyValue !== null) {
                                    previousDayValues.push(parseFloat(energyValue));
                                }
                            }
                            
                            if (previousDayValues.length > 0) {
                                const previousLastValue = previousDayValues[previousDayValues.length - 1];
                                const todayValue = energyValues[0];
                                const consumption = (todayValue - previousLastValue).toFixed(3);
                                totalConsumptionValue.textContent = consumption;
                            } else {
                                // No data in previous day either
                                totalConsumptionValue.textContent = energyValues[0].toFixed(3);
                            }
                        } else {
                            // Can't fetch previous day, just show current value
                            totalConsumptionValue.textContent = energyValues[0].toFixed(3);
                        }
                    } else {
                        // Error fetching, just show current value
                        totalConsumptionValue.textContent = energyValues[0].toFixed(3);
                    }
                } catch (error) {
                    console.error('Error calculating consumption with previous day:', error);
                    totalConsumptionValue.textContent = energyValues[0].toFixed(3);
                }
            }
        }

        // Handle date picker change
        datePickerInput.addEventListener('change', async function() {
            const selectedDate = this.value;
            if (selectedDate) {
                updateSubtitle(selectedDate);
                updateHeading(selectedDate);
                
                // Load data for the selected date
                refreshBtn.style.transform = 'rotate(360deg)';
                refreshBtn.disabled = true;
                
                const data = await loadConsumptionData(selectedDate);
                
                refreshBtn.style.transform = 'rotate(0deg)';
                refreshBtn.disabled = false;
                
                if (data && data.success && data.data) {
                    updateTable(data.data);
                } else {
                    console.warn('No data returned from server');
                    // Keep existing table as is
                }
            }
        });

        // Refresh button to reload data
        refreshBtn.addEventListener('click', async function() {
            const selectedDate = datePickerInput.value;
            if (selectedDate) {
                updateHeading(selectedDate);
                refreshBtn.style.transform = 'rotate(720deg)';
                refreshBtn.disabled = true;
                
                const data = await loadConsumptionData(selectedDate);
                
                refreshBtn.style.transform = 'rotate(0deg)';
                refreshBtn.disabled = false;
                
                if (data && data.success && data.data) {
                    updateTable(data.data);
                }
            }
        });

        // Print button opens modal
        printBtn.addEventListener('click', function() {
            pdfModal.style.display = 'block';
        });

        // Close modal handlers
        closeModal.addEventListener('click', function() {
            pdfModal.style.display = 'none';
        });

        window.addEventListener('click', function(event) {
            if (event.target === pdfModal) {
                pdfModal.style.display = 'none';
            }
        });

        // Function to generate PDF
        function generatePDF(action) {
            const selectedDate = datePickerInput.value;
            
            // Capture actual table data
            const tbody = document.querySelector('table tbody');
            const rows = tbody.querySelectorAll('tr');
            const hourlyData = {};
            const energyValues = [];
            
            rows.forEach(row => {
                const hourCell = row.querySelector('td:nth-child(1)');
                const energyCell = row.querySelector('td:nth-child(2)');
                
                if (hourCell && energyCell) {
                    const hourLabel = hourCell.textContent.trim();
                    const energyText = energyCell.textContent.trim();
                    
                    let energyValue = null;
                    if (!energyText.includes('Not Connected')) {
                        const energyMatch = energyText.match(/[\d.]+/);
                        if (energyMatch) {
                            energyValue = parseFloat(energyMatch[0]);
                            energyValues.push(energyValue);
                        }
                    }
                    
                    hourlyData[hourLabel] = energyValue;
                }
            });
            
            // Calculate total consumption for PDF
            let totalConsumption = 0;
            if (energyValues.length >= 2) {
                totalConsumption = (energyValues[energyValues.length - 1] - energyValues[0]).toFixed(3);
            } else if (energyValues.length === 1) {
                totalConsumption = energyValues[0].toFixed(3);
            }
            
            // Calculate cost based on tiered pricing
            let cost = 0;
            if (totalConsumption > 0) {
                let pricePerUnit;
                if (totalConsumption >= 0 && totalConsumption <= 75) {
                    pricePerUnit = 3.53;
                } else if (totalConsumption >= 76 && totalConsumption <= 200) {
                    pricePerUnit = 4.27;
                } else if (totalConsumption >= 201 && totalConsumption <= 400) {
                    pricePerUnit = 5.55;
                } else {
                    pricePerUnit = 6.70;
                }
                cost = (totalConsumption * pricePerUnit).toFixed(2);
            }
            
            // include generated timestamp for server-side PDF metadata
            const generatedAt = new Date().toISOString();

            loadingSpinner.style.display = 'block';
            downloadBtn.disabled = true;
            emailBtn.disabled = true;

            // Call server-side PDF generation with actual table data
            fetch('generate_pdf_simple.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    date: selectedDate,
                    action: action,
                    hourlyData: hourlyData,
                    totalConsumption: totalConsumption,
                    cost: cost,
                    generated_at: generatedAt
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                
                if (action === 'download') {
                    // For download, get the PDF as blob
                    return response.blob().then(blob => {
                        // Check if blob is actually a PDF
                        if (blob.type !== 'application/pdf') {
                            // Try to read as JSON for error message
                            return blob.text().then(text => {
                                try {
                                    const error = JSON.parse(text);
                                    throw new Error(error.message || 'Invalid PDF generated');
                                } catch (e) {
                                    throw new Error('Failed to generate PDF: ' + text.substring(0, 200));
                                }
                            });
                        }
                        
                        // Create download link
                        const url = window.URL.createObjectURL(blob);
                        const link = document.createElement('a');
                        link.href = url;
                        
                        // Get filename from date
                        const dateObj = new Date(selectedDate + 'T00:00:00');
                        const day = String(dateObj.getDate()).padStart(2, '0');
                        const month = String(dateObj.getMonth() + 1).padStart(2, '0');
                        const year = String(dateObj.getFullYear()).slice(-2);
                        link.download = `Consumed_${day}_${month}_${year}.pdf`;
                        
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        window.URL.revokeObjectURL(url);
                        
                        // Add notification
                        addNotification('Your statement is ready!', 'success');
                        
                        pdfModal.style.display = 'none';
                    });
                } else if (action === 'email') {
                    // For email, get JSON response
                    return response.json().then(data => {
                        if (data.success) {
                            // Add notification for successful email
                            addNotification('Your statement is ready!', 'success');
                            alert('Report sent successfully to ' + data.email);
                        } else {
                            alert('Error sending report: ' + (data.message || 'Unknown error'));
                        }
                        pdfModal.style.display = 'none';
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error: ' + error.message);
                pdfModal.style.display = 'none';
            })
            .finally(() => {
                downloadBtn.disabled = false;
                emailBtn.disabled = false;
                loadingSpinner.style.display = 'none';
            });
        }

        // Compute latest available monthly consumption (last non-null energy value)
        function computeLatestMonthlyConsumption(days) {
            if (!days || !days.length) return null;
            // iterate days from last to first
            for (let i = days.length - 1; i >= 0; i--) {
                const d = days[i];
                if (!d.hourly) continue;
                // get keys sorted by hour descending
                const keys = Object.keys(d.hourly).sort((a,b)=>{
                    const ah = parseInt(a.split('.')[0]);
                    const bh = parseInt(b.split('.')[0]);
                    return bh - ah;
                });
                for (const k of keys) {
                    const v = d.hourly[k];
                    if (v !== null && v !== undefined && !isNaN(v)) {
                        return parseFloat(v);
                    }
                }
            }
            return null;
        }

        // Notification function
        function addNotification(message, type = 'success') {
            // Create notification object with timestamp
            const notification = {
                id: Date.now(),
                message: message,
                type: type,
                timestamp: new Date().toISOString(),
                read: false
            };

            // Retrieve existing notifications from localStorage
            let notifications = [];
            const storedNotifications = localStorage.getItem('notifications');
            if (storedNotifications) {
                try {
                    notifications = JSON.parse(storedNotifications);
                } catch (e) {
                    notifications = [];
                }
            }

            // Add new notification to the beginning of the array
            notifications.unshift(notification);

            // Keep only last 50 notifications
            notifications = notifications.slice(0, 50);

            // Save to localStorage
            localStorage.setItem('notifications', JSON.stringify(notifications));

            // Send browser notification if permission is granted
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Smart Meter System', {
                    body: message,
                    icon: 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="%2300bcd4"/><text x="50" y="60" text-anchor="middle" fill="white" font-size="40" font-weight="bold">⚡</text></svg>',
                    tag: 'smart-meter-notification',
                    requireInteraction: false
                });
            } else if ('Notification' in window && Notification.permission !== 'denied') {
                // Request permission if not yet granted or denied
                Notification.requestPermission().then(permission => {
                    if (permission === 'granted') {
                        new Notification('Smart Meter System', {
                            body: message,
                            icon: 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="%2300bcd4"/><text x="50" y="60" text-anchor="middle" fill="white" font-size="40" font-weight="bold">⚡</text></svg>',
                            tag: 'smart-meter-notification',
                            requireInteraction: false
                        });
                    }
                });
            }
        }

        // Download button handler
        downloadBtn.addEventListener('click', function() {
            generatePDF('download');
        });

        // Email button handler
        emailBtn.addEventListener('click', function() {
            generatePDF('email');
        });

        // Monthly statement handlers
        const monthlyBtn = document.getElementById('monthlyBtn');
        const monthlyContainer = document.getElementById('monthlyContainer');
        const monthlyTableBody = document.querySelector('#monthlyTable tbody');
        const monthlyDownloadBtn = document.getElementById('monthlyDownloadBtn');
        const monthlyEmailBtn = document.getElementById('monthlyEmailBtn');

        monthlyBtn.addEventListener('click', async function() {
            // Fetch current month data (YYYY-MM)
            const now = new Date();
            const monthParam = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
            monthlyBtn.disabled = true;
            monthlyBtn.textContent = 'Loading...';
            try {
                const res = await fetch('billing.php?get_monthly=1&month=' + encodeURIComponent(monthParam), { cache: 'no-store' });
                const data = await res.json();
                if (data && data.success) {
                    renderMonthlyTable(data.days);
                    monthlyContainer.style.display = 'block';
                    // hide the daily table to emphasize monthly
                    document.getElementById('tableWrapper').style.display = 'none';
                } else {
                    alert('Failed to fetch monthly data: ' + (data.message || 'Unknown'));
                }
            } catch (e) {
                console.error(e);
                alert('Error fetching monthly data');
            } finally {
                monthlyBtn.disabled = false;
                monthlyBtn.textContent = 'Monthly Statement';
            }
        });

        let latestMonthlyDays = null;
        function renderMonthlyTable(days) {
            latestMonthlyDays = days;
            const container = document.getElementById('monthlyDays');
            container.innerHTML = '';
            days.forEach(d => {
                const header = document.createElement('div');
                header.style.marginTop = '12px';
                header.innerHTML = `<h3 style="margin:6px 0">${d.date}</h3>`;
                container.appendChild(header);

                // build table for this date (24 rows)
                const tbl = document.createElement('table');
                tbl.style.marginTop = '6px';
                tbl.innerHTML = `<thead><tr><th>Hours</th><th>Energy Consumed (kWh)</th></tr></thead>`;
                const tb = document.createElement('tbody');

                // ensure we render all 24 hours or up to available hours for current date
                const hoursKeys = d.hourly && Object.keys(d.hourly).length ? Object.keys(d.hourly) : Array.from({length:24}, (_,i)=> (String(i).padStart(2,'0') + '.00 - ' + String(i+1).padStart(2,'0') + '.00'));
                // If python returned keys like '00.00 - 01.00', iterate in sorted hour order
                const sortedKeys = hoursKeys.sort((a,b)=>{
                    const ah = parseInt(a.split('.')[0]);
                    const bh = parseInt(b.split('.')[0]);
                    return ah - bh;
                });

                sortedKeys.forEach(k => {
                    const tr = document.createElement('tr');
                    const td1 = document.createElement('td'); td1.innerHTML = '<strong>' + k + '</strong>';
                    const td2 = document.createElement('td');
                    const val = (d.hourly && (k in d.hourly)) ? d.hourly[k] : null;
                    if (val === null || val === undefined) td2.innerHTML = '<span class="not-connected">Not Connected</span>';
                    else td2.innerHTML = '<span class="energy-value">' + parseFloat(val).toFixed(3) + ' kWh</span>';
                    tr.appendChild(td1); tr.appendChild(td2); tb.appendChild(tr);
                });

                tbl.appendChild(tb);
                container.appendChild(tbl);
            });

            // compute and display latest monthly consumption up-to-today
            const latestVal = computeLatestMonthlyConsumption(days);
            const monthlyValueEl = document.getElementById('monthlyConsumptionValue');
            const monthlyCostDisplay = document.getElementById('monthlyCostDisplay');
            monthlyCostDisplay.style.display = 'none';
            if (latestVal === null) {
                monthlyValueEl.textContent = '0.000';
            } else {
                monthlyValueEl.textContent = parseFloat(latestVal).toFixed(3);
            }
        }

        // Download monthly PDF (send detailed days data)
        monthlyDownloadBtn.addEventListener('click', async function() {
            monthlyDownloadBtn.disabled = true;
            const now = new Date();
            const monthParam = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
            try {
                const generatedAt = new Date().toISOString();
                const consumptionUpToToday = (function(){
                    const v = computeLatestMonthlyConsumption(latestMonthlyDays);
                    return v === null ? 0 : v;
                })();

                const resp = await fetch('generate_monthly_pdf.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ month: monthParam, action: 'download', days: latestMonthlyDays, generated_at: generatedAt, consumption_up_to_today: consumptionUpToToday })
                });
                if (!resp.ok) throw new Error('HTTP ' + resp.status);
                const blob = await resp.blob();
                if (blob.type !== 'application/pdf') {
                    const text = await blob.text();
                    alert('Error generating PDF: ' + text.substring(0, 200));
                } else {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'Monthly_Statement_' + monthParam + '.pdf';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    window.URL.revokeObjectURL(url);
                }
            } catch (e) {
                console.error(e);
                alert('Error downloading monthly PDF');
            } finally { monthlyDownloadBtn.disabled = false; }
        });

        // Email monthly PDF (send detailed days data)
        monthlyEmailBtn.addEventListener('click', async function() {
            monthlyEmailBtn.disabled = true;
            const now = new Date();
            const monthParam = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
            try {
                const generatedAt = new Date().toISOString();
                const consumptionUpToToday = (function(){
                    const v = computeLatestMonthlyConsumption(latestMonthlyDays);
                    return v === null ? 0 : v;
                })();

                const resp = await fetch('generate_monthly_pdf.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ month: monthParam, action: 'email', days: latestMonthlyDays, generated_at: generatedAt, consumption_up_to_today: consumptionUpToToday })
                });
                const data = await resp.json();
                if (data.success) {
                    alert('Monthly statement emailed to ' + data.email);
                } else {
                    alert('Error sending email: ' + (data.message || 'Unknown'));
                }
            } catch (e) {
                console.error(e);
                alert('Error sending monthly PDF');
            } finally { monthlyEmailBtn.disabled = false; }
        });

        // Add hover effects
        refreshBtn.addEventListener('mouseover', function() {
            if (!this.disabled) {
                this.style.transform = 'scale(1.1)';
            }
        });
        
        refreshBtn.addEventListener('mouseout', function() {
            if (!this.disabled) {
                this.style.transform = 'scale(1)';
            }
        });

        // Calculate button functionality with tiered pricing
        const calculateCostBtn = document.getElementById('calculateCostBtn');
        const costDisplay = document.getElementById('costDisplay');
        const totalCostValue = document.getElementById('totalCostValue');

        calculateCostBtn.addEventListener('click', function() {
            const totalConsumptionText = document.getElementById('totalConsumptionValue').textContent.trim();
            const totalConsumption = parseFloat(totalConsumptionText);

            if (isNaN(totalConsumption) || totalConsumption === 0) {
                alert('No consumption data available. Please load data first.');
                return;
            }

            // Tiered pricing logic
            let pricePerUnit;
            if (totalConsumption >= 0 && totalConsumption <= 75) {
                pricePerUnit = 3.53;
            } else if (totalConsumption >= 76 && totalConsumption <= 200) {
                pricePerUnit = 4.27;
            } else if (totalConsumption >= 201 && totalConsumption <= 400) {
                pricePerUnit = 5.55;
            } else {
                // Above 400 kWh
                pricePerUnit = 6.70;
            }

            // Calculate total cost
            const totalCost = (totalConsumption * pricePerUnit).toFixed(2);

            // Display result
            totalCostValue.textContent = '₹' + totalCost;
            costDisplay.style.display = 'block';

            // Store in session storage (cleared on page reload)
            sessionStorage.setItem('calculatedCost', totalCost);
            sessionStorage.setItem('consumptionForCost', totalConsumption);
        });

        // Hover effect for Calculate button
        calculateCostBtn.addEventListener('mouseover', function() {
            this.style.background = 'var(--accent-dark)';
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 12px rgba(0, 188, 212, 0.3)';
        });

        calculateCostBtn.addEventListener('mouseout', function() {
            this.style.background = 'var(--accent)';
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });

        // Clear calculated cost on page unload (navigating away)
        window.addEventListener('beforeunload', function() {
            sessionStorage.removeItem('calculatedCost');
            sessionStorage.removeItem('consumptionForCost');
        });

        // Clear on page load to ensure fresh state
        window.addEventListener('load', function() {
            sessionStorage.removeItem('calculatedCost');
            sessionStorage.removeItem('consumptionForCost');
            costDisplay.style.display = 'none';
        });

        // Monthly calculate button handler
        const monthlyCalculateBtn = document.getElementById('monthlyCalculateBtn');
        monthlyCalculateBtn.addEventListener('click', function() {
            const monthlyValueEl = document.getElementById('monthlyConsumptionValue');
            const monthlyCostEl = document.getElementById('monthlyCostDisplay');
            const valText = monthlyValueEl.textContent.trim();
            const val = parseFloat(valText);
            if (isNaN(val) || val === 0) {
                alert('No monthly consumption data available.');
                return;
            }

            let pricePerUnit;
            if (val >= 0 && val <= 75) {
                pricePerUnit = 3.53;
            } else if (val >= 76 && val <= 200) {
                pricePerUnit = 4.27;
            } else if (val >= 201 && val <= 400) {
                pricePerUnit = 5.55;
            } else {
                pricePerUnit = 6.70;
            }

            const totalCost = (val * pricePerUnit).toFixed(2);
            monthlyCostEl.textContent = '₹' + totalCost;
            monthlyCostEl.style.display = 'block';
        });
    </script>

</body>
</html>
