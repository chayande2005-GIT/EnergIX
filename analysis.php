<?php
session_start();
require_once 'connect.php';

// If requested via AJAX to run today's analysis, try executing the Python script and return JSON.
// If execution fails (permission, missing python, etc.) a PHP fallback will compute the same result.
if (isset($_GET['run_today'])) {
    header('Content-Type: application/json');
    $ts = isset($_GET['ts']) ? intval($_GET['ts']) : time();

    // Try several possible python binaries
    $pyCandidates = ['python', 'python3'];
    $pyOutput = null;
    $pyError = null;
    foreach ($pyCandidates as $py) {
        $cmd = $py . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'analysis.py') . ' ' . escapeshellarg($ts) . ' 2>&1';
        $output = array();
        $retval = 0;
        @exec($cmd, $output, $retval);
        if ($retval === 0 && !empty($output)) {
            $pyOutput = implode("\n", $output);
            break;
        }
        // Keep last error for diagnostics
        $pyError = implode("\n", $output);
    }

    if ($pyOutput !== null) {
        echo $pyOutput;
        exit;
    }

    // Python execution failed — attempt PHP fallback to compute same JSON.
    // RULE-2 Compliant: For each hour, find first and last energy values, calculate consumed energy.
    // Prepare filename and labels (hours from 01:00 to current hour) in 24-hour format
    function php_compute_today($ts) {
        $dt = new DateTime('@' . intval($ts));
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        $year = $dt->format('Y');
        $monthName = $dt->format('F');
        $day = intval($dt->format('j'));
        $hour = intval($dt->format('G'));
        if ($hour === 0) $hour = 24;

        $labels = [];
        $target_hours = [];
        for ($h = 1; $h <= $hour; $h++) {
            // RULE-3: Generate labels in 24-hour format HH:MM
            $labels[] = sprintf('%02d:00', $h);
            $target_hours[] = $h;
        }

        $dir = __DIR__;
        $fname = $dir . DIRECTORY_SEPARATOR . "data_{$monthName}_{$year}.ndjson";
        if (!file_exists($fname)) {
            $fallback = $dir . DIRECTORY_SEPARATOR . 'data.ndjson';
            if (file_exists($fallback)) {
                $fname = $fallback;
            }
        }

        if (!file_exists($fname)) {
            return ['error' => 'NDJSON file not found: expected ' . basename($fname)];
        }

        if (!is_readable($fname)) {
            return ['error' => '[Errno 13] Permission denied reading ' . basename($fname)];
        }

        // Read NDJSON file - PHP fallback implementation of RULE-2
        // For each hour, find FIRST and LAST energy readings, calculate: consumed = last - first
        $lines = [];
        $fh = fopen($fname, 'r');
        if ($fh) {
            while (($line = fgets($fh)) !== false) {
                $line = trim($line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
            fclose($fh);
        } else {
            return ['error' => 'Unable to open NDJSON file for reading'];
        }

        if (empty($lines)) {
            return ['error' => 'No valid NDJSON lines found'];
        }

        // For each target hour, find first and last energy readings
        $data = [];
        foreach ($target_hours as $target_hour) {
            $first_energy = null;
            $last_energy = null;

            // Search forward for FIRST occurrence in this hour
            foreach ($lines as $line) {
                try {
                    $obj = json_decode($line, true);
                    if (!is_array($obj) || !isset($obj['timestamp']) || !isset($obj['energy'])) {
                        continue;
                    }
                    $ts_line = intval($obj['timestamp']);
                    $dt_line = new DateTime('@' . $ts_line);
                    $dt_line->setTimezone(new DateTimeZone(date_default_timezone_get()));
                    $hour_line = intval($dt_line->format('G'));
                    $day_line = intval($dt_line->format('j'));
                    $month_line = intval($dt_line->format('n'));
                    $year_line = intval($dt_line->format('Y'));

                    // Check if this line is in target hour and TODAY
                    if ($hour_line == $target_hour && $day_line == $day && $month_line == intval($dt->format('n')) && $year_line == $year) {
                        $first_energy = floatval($obj['energy']);
                        break;
                    }
                } catch (Exception $e) {
                    continue;
                }
            }

            // Search backward for LAST occurrence in this hour
            for ($i = count($lines) - 1; $i >= 0; $i--) {
                try {
                    $line = $lines[$i];
                    $obj = json_decode($line, true);
                    if (!is_array($obj) || !isset($obj['timestamp']) || !isset($obj['energy'])) {
                        continue;
                    }
                    $ts_line = intval($obj['timestamp']);
                    $dt_line = new DateTime('@' . $ts_line);
                    $dt_line->setTimezone(new DateTimeZone(date_default_timezone_get()));
                    $hour_line = intval($dt_line->format('G'));
                    $day_line = intval($dt_line->format('j'));
                    $month_line = intval($dt_line->format('n'));
                    $year_line = intval($dt_line->format('Y'));

                    // Check if this line is in target hour and TODAY
                    if ($hour_line == $target_hour && $day_line == $day && $month_line == intval($dt->format('n')) && $year_line == $year) {
                        $last_energy = floatval($obj['energy']);
                        break;
                    }
                } catch (Exception $e) {
                    continue;
                }
            }

            // Calculate hourly consumption: last_energy - first_energy
            if ($first_energy !== null && $last_energy !== null) {
                $hourly_consumption = $last_energy - $first_energy;
                // Ensure no negative values
                $hourly_consumption = max(0, $hourly_consumption);
                $data[] = round($hourly_consumption, 6);
            } else {
                // Missing data for this hour
                $data[] = null;
            }
        }

        $valid = array_values(array_filter($data, function($v){ return $v !== null; }));
        if (count($valid) > 0) {
            $maxv = max($valid);
            $y_max = ($maxv > 0) ? $maxv * 2 : 1;
            $avg = array_sum($valid) / count($valid);
            $peak = $maxv;
        } else {
            $y_max = 1; $avg = 0; $peak = 0;
        }

        return [
            'labels' => $labels,
            'data' => $data,
            'yAxisMax' => $y_max,
            'yTicks' => 10,
            'avg' => round($avg, 6),
            'peak' => round($peak, 6),
            'count' => count($valid),
            'totalPeriod' => count($labels) . ' h'
        ];
    }

    $phpResult = php_compute_today($ts);
    echo json_encode($phpResult);
    // Also include last python error in PHP error logs for debugging
    error_log('analysis.php: python exec failed — ' . $pyError);
    exit;
}

// If requested via AJAX to run 24-hour analysis
if (isset($_GET['run_24hours'])) {
    header('Content-Type: application/json');
    $ts = isset($_GET['ts']) ? intval($_GET['ts']) : time();

    // Try several possible python binaries
    $pyCandidates = ['python', 'python3'];
    $pyOutput = null;
    $pyError = null;
    foreach ($pyCandidates as $py) {
        $cmd = $py . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'analysis.py') . ' 24hours ' . escapeshellarg($ts) . ' 2>&1';
        $output = array();
        $retval = 0;
        @exec($cmd, $output, $retval);
        if ($retval === 0 && !empty($output)) {
            $pyOutput = implode("\n", $output);
            break;
        }
        // Keep last error for diagnostics
        $pyError = implode("\n", $output);
    }

    if ($pyOutput !== null) {
        echo $pyOutput;
        exit;
    }

    // Python execution failed — attempt PHP fallback for 24-hour analysis
    function php_compute_24hours($ts) {
        $dt = new DateTime('@' . intval($ts));
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        
        $labels = [];
        $targets = [];
        
        // Generate 24 points going back 24 hours from now
        // Each label is the START time of a 1-hour interval
        // For each label T, Y-value will be: energy(T+1h) - energy(T)
        for ($i = 24; $i >= 1; $i--) {
            $time = strtotime('-' . $i . ' hours', intval($ts));
            $labels[] = date('h:i A', $time);
            $targets[] = $time;
        }
        
        $year = $dt->format('Y');
        $monthName = $dt->format('F');
        
        $dir = __DIR__;
        $fname = $dir . DIRECTORY_SEPARATOR . "data_{$monthName}_{$year}.ndjson";
        if (!file_exists($fname)) {
            $fallback = $dir . DIRECTORY_SEPARATOR . 'data.ndjson';
            if (file_exists($fallback)) {
                $fname = $fallback;
            }
        }

        if (!file_exists($fname)) {
            return ['error' => 'NDJSON file not found: expected ' . basename($fname)];
        }

        if (!is_readable($fname)) {
            return ['error' => '[Errno 13] Permission denied reading ' . basename($fname)];
        }

        $lines = [];
        $fh = fopen($fname, 'r');
        if ($fh) {
            while (($line = fgets($fh)) !== false) {
                $line = trim($line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
            fclose($fh);
        } else {
            return ['error' => 'Unable to open NDJSON file for reading'];
        }

        if (empty($lines)) {
            return ['error' => 'No valid NDJSON lines found'];
        }

        $energies = [];
        $last_search_idx = count($lines) - 1;
        
        // Process each target time from end to beginning
        // Find energy at target_time + 1 hour (end of each interval)
        for ($i = count($targets) - 1; $i >= 0; $i--) {
            $target_time = $targets[$i];
            $target_hour = intval(date('G', $target_time));
            $target_min = intval(date('i', $target_time));
            
            // Search for energy at target_time + 1 hour
            $next_hour = ($target_hour + 1) % 24;
            
            $found_energy = null;
            $found_idx = -1;
            
            // Search backwards from last_search_idx
            for ($j = $last_search_idx; $j >= 0; $j--) {
                $obj = json_decode($lines[$j], true);
                if (!is_array($obj)) continue;
                if (!isset($obj['timestamp']) || !isset($obj['energy'])) continue;
                
                $line_ts = intval($obj['timestamp']);
                $line_dt = new DateTime('@' . $line_ts);
                $line_hour = intval($line_dt->format('G'));
                $line_min = intval($line_dt->format('i'));
                
                if ($line_hour === $next_hour && $line_min === $target_min) {
                    $found_energy = floatval($obj['energy']);
                    $found_idx = $j;
                    break;
                }
            }
            
            if ($found_energy !== null) {
                array_unshift($energies, $found_energy);
                $last_search_idx = $found_idx - 1;
            } else {
                array_unshift($energies, null);
            }
        }
        
        // Search for energy at first target time (start of first interval)
        $first_target = $targets[0];
        $first_hour = intval(date('G', $first_target));
        $first_min = intval(date('i', $first_target));
        
        $energy_prev = null;
        for ($j = $last_search_idx; $j >= 0; $j--) {
            $obj = json_decode($lines[$j], true);
            if (!is_array($obj)) continue;
            if (!isset($obj['timestamp']) || !isset($obj['energy'])) continue;
            
            $line_ts = intval($obj['timestamp']);
            $line_dt = new DateTime('@' . $line_ts);
            $line_hour = intval($line_dt->format('G'));
            $line_min = intval($line_dt->format('i'));
            
            if ($line_hour === $first_hour && $line_min === $first_min) {
                $energy_prev = floatval($obj['energy']);
                break;
            }
        }
        
        // Calculate deltas: each delta = energy(hour_end) - energy(hour_start)
        $data = [];
        for ($i = 0; $i < count($energies); $i++) {
            if ($i === 0) {
                // First point: energy(T+1h) - energy(T)
                if ($energies[0] !== null && $energy_prev !== null) {
                    $data[] = round($energies[0] - $energy_prev, 6);
                } else {
                    $data[] = null;
                }
            } else {
                $cur = $energies[$i];
                $prev = $energies[$i-1];
                if ($cur === null || $prev === null) {
                    $data[] = null;
                } else {
                    $data[] = round($cur - $prev, 6);
                }
            }
        }
        
        $valid = array_values(array_filter($data, function($v){ return $v !== null; }));
        if (count($valid) > 0) {
            $maxv = max($valid);
            $y_max = ($maxv > 0) ? $maxv * 2 : 1;
            $avg = array_sum($valid) / count($valid);
            $peak = $maxv;
        } else {
            $y_max = 1; $avg = 0; $peak = 0;
        }

        return [
            'labels' => $labels,
            'data' => $data,
            'yAxisMax' => $y_max,
            'yTicks' => 10,
            'avg' => round($avg, 6),
            'peak' => round($peak, 6),
            'count' => count($valid),
            'totalPeriod' => count($labels) . ' h'
        ];
    }

    $phpResult = php_compute_24hours($ts);
    echo json_encode($phpResult);
    error_log('analysis.php: python exec failed for 24hours — ' . $pyError);
    exit;
}

// If requested via AJAX to run Yesterday analysis
if (isset($_GET['run_yesterday'])) {
    header('Content-Type: application/json');
    $ts = isset($_GET['ts']) ? intval($_GET['ts']) : time();

    // Try several possible python binaries
    $pyCandidates = ['python', 'python3'];
    $pyOutput = null;
    $pyError = null;
    foreach ($pyCandidates as $py) {
        $cmd = $py . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'analysis.py') . ' yesterday ' . escapeshellarg($ts) . ' 2>&1';
        $output = array();
        $retval = 0;
        @exec($cmd, $output, $retval);
        if ($retval === 0 && !empty($output)) {
            $pyOutput = implode("\n", $output);
            break;
        }
        // Keep last error for diagnostics
        $pyError = implode("\n", $output);
    }

    if ($pyOutput !== null) {
        echo $pyOutput;
        exit;
    }

    // Python execution failed — attempt PHP fallback for Yesterday analysis
    function php_compute_yesterday($ts) {
        $dt = new DateTime('@' . intval($ts));
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        
        // Get yesterday's date
        $dt->sub(new DateInterval('P1D'));
        $year_yesterday = intval($dt->format('Y'));
        $month_yesterday = intval($dt->format('n'));
        $day_yesterday = intval($dt->format('j'));
        
        $labels = [];
        $target_hours = [];
        
        // Generate 24 labels in 24-hour format (01:00 to 24:00)
        for ($h = 1; $h <= 24; $h++) {
            if ($h <= 23) {
                // Hours 01:00 through 23:00 of yesterday
                $labels[] = sprintf('%02d:00', $h);
                $target_hours[] = array('year' => $year_yesterday, 'month' => $month_yesterday, 'day' => $day_yesterday, 'hour' => $h);
            } else {
                // Hour 24 = midnight (00:00) today
                $labels[] = '24:00';
                // Get today's date
                $dt_today = new DateTime('@' . time());
                $dt_today->setTimezone(new DateTimeZone(date_default_timezone_get()));
                $target_hours[] = array('year' => intval($dt_today->format('Y')), 'month' => intval($dt_today->format('n')), 'day' => intval($dt_today->format('j')), 'hour' => 0);
            }
        }
        
        // Determine which month files to read
        $months_to_read = [];
        $dt_check = new DateTime();
        $dt_check->setDate($year_yesterday, $month_yesterday, $day_yesterday);
        $month_name_yesterday = $dt_check->format('F');
        $year_val_yesterday = $dt_check->format('Y');
        
        $dt_check->add(new DateInterval('P1D'));
        $month_name_today = $dt_check->format('F');
        $year_val_today = $dt_check->format('Y');
        
        $months_to_read[] = $month_name_yesterday . '_' . $year_val_yesterday;
        if ($month_name_yesterday !== $month_name_today || $year_val_yesterday !== $year_val_today) {
            $months_to_read[] = $month_name_today . '_' . $year_val_today;
        }
        
        $dir = __DIR__;
        $lines = [];
        foreach ($months_to_read as $month_file) {
            $fname = $dir . DIRECTORY_SEPARATOR . "data_" . $month_file . ".ndjson";
            if (file_exists($fname) && is_readable($fname)) {
                $fh = fopen($fname, 'r');
                if ($fh) {
                    while (($line = fgets($fh)) !== false) {
                        $line = trim($line);
                        if ($line !== '') {
                            $lines[] = $line;
                        }
                    }
                    fclose($fh);
                }
            }
        }
        
        // Fallback to generic data.ndjson if needed
        if (empty($lines)) {
            $fname_fallback = $dir . DIRECTORY_SEPARATOR . 'data.ndjson';
            if (file_exists($fname_fallback) && is_readable($fname_fallback)) {
                $fh = fopen($fname_fallback, 'r');
                if ($fh) {
                    while (($line = fgets($fh)) !== false) {
                        $line = trim($line);
                        if ($line !== '') {
                            $lines[] = $line;
                        }
                    }
                    fclose($fh);
                } else {
                    return ['error' => 'Unable to open NDJSON file'];
                }
            } else {
                return ['error' => 'NDJSON file not found'];
            }
        }
        
        if (empty($lines)) {
            return ['error' => 'No valid NDJSON lines found'];
        }
        
        // For each hour, find energy values and calculate delta
        $data = [];
        for ($i = 0; $i < count($target_hours); $i++) {
            $current_target = $target_hours[$i];
            $yr = $current_target['year'];
            $mn = $current_target['month'];
            $dy = $current_target['day'];
            $hr = $current_target['hour'];
            
            // Find energy at current hour
            $energy_current = null;
            for ($j = count($lines) - 1; $j >= 0; $j--) {
                $obj = json_decode($lines[$j], true);
                if (!is_array($obj)) continue;
                if (!isset($obj['timestamp']) || !isset($obj['energy'])) continue;
                
                $line_ts = intval($obj['timestamp']);
                $line_dt = new DateTime('@' . $line_ts);
                $line_year = intval($line_dt->format('Y'));
                $line_month = intval($line_dt->format('n'));
                $line_day = intval($line_dt->format('j'));
                $line_hour = intval($line_dt->format('G'));
                
                if ($line_year === $yr && $line_month === $mn && $line_day === $dy && $line_hour === $hr) {
                    $energy_current = floatval($obj['energy']);
                    break;
                }
            }
            
            // Find energy at next hour
            $energy_next = null;
            if ($i + 1 < count($target_hours)) {
                $next_target = $target_hours[$i + 1];
                $yr_next = $next_target['year'];
                $mn_next = $next_target['month'];
                $dy_next = $next_target['day'];
                $hr_next = $next_target['hour'];
                
                for ($j = count($lines) - 1; $j >= 0; $j--) {
                    $obj = json_decode($lines[$j], true);
                    if (!is_array($obj)) continue;
                    if (!isset($obj['timestamp']) || !isset($obj['energy'])) continue;
                    
                    $line_ts = intval($obj['timestamp']);
                    $line_dt = new DateTime('@' . $line_ts);
                    $line_year = intval($line_dt->format('Y'));
                    $line_month = intval($line_dt->format('n'));
                    $line_day = intval($line_dt->format('j'));
                    $line_hour = intval($line_dt->format('G'));
                    
                    if ($line_year === $yr_next && $line_month === $mn_next && $line_day === $dy_next && $line_hour === $hr_next) {
                        $energy_next = floatval($obj['energy']);
                        break;
                    }
                }
            }
            
            // Calculate delta
            if ($energy_current !== null && $energy_next !== null) {
                $data[] = round($energy_next - $energy_current, 6);
            } else {
                $data[] = null;
            }
        }
        
        // Calculate statistics
        $valid = array_values(array_filter($data, function($v){ return $v !== null; }));
        if (count($valid) > 0) {
            $maxv = max($valid);
            $y_max = ($maxv > 0) ? $maxv * 2 : 1;
            $avg = array_sum($valid) / count($valid);
            $peak = $maxv;
        } else {
            $y_max = 1; $avg = 0; $peak = 0;
        }
        
        return [
            'labels' => $labels,
            'data' => $data,
            'yAxisMax' => $y_max,
            'yTicks' => 10,
            'avg' => round($avg, 6),
            'peak' => round($peak, 6),
            'count' => count($valid),
            'totalPeriod' => count($labels) . ' h'
        ];
    }

    $phpResult = php_compute_yesterday($ts);
    echo json_encode($phpResult);
    error_log('analysis.php: python exec failed for yesterday — ' . $pyError);
    exit;
}

// If requested via AJAX to run Last Week analysis
if (isset($_GET['run_lastweek'])) {
    header('Content-Type: application/json');
    $ts = isset($_GET['ts']) ? intval($_GET['ts']) : time();

    // Try several possible python binaries
    $pyCandidates = ['python', 'python3'];
    $pyOutput = null;
    $pyError = null;
    foreach ($pyCandidates as $py) {
        $cmd = $py . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'analysis.py') . ' lastweek ' . escapeshellarg($ts) . ' 2>&1';
        $output = array();
        $retval = 0;
        @exec($cmd, $output, $retval);
        if ($retval === 0 && !empty($output)) {
            $pyOutput = implode("\n", $output);
            break;
        }
        $pyError = implode("\n", $output);
    }

    if ($pyOutput !== null) {
        echo $pyOutput;
        exit;
    }

    // Python execution failed — return an error (no PHP fallback implemented)
    echo json_encode(['error' => 'Python analysis unavailable for lastweek', 'details' => $pyError]);
    error_log('analysis.php: python exec failed for lastweek — ' . $pyError);
    exit;
}

// If requested via AJAX to run This Month analysis
if (isset($_GET['run_thismonth'])) {
    header('Content-Type: application/json');
    $ts = isset($_GET['ts']) ? intval($_GET['ts']) : time();

    // Try several possible python binaries
    $pyCandidates = ['python', 'python3'];
    $pyOutput = null;
    $pyError = null;
    foreach ($pyCandidates as $py) {
        $cmd = $py . ' ' . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'analysis.py') . ' thismonth ' . escapeshellarg($ts) . ' 2>&1';
        $output = array();
        $retval = 0;
        @exec($cmd, $output, $retval);
        if ($retval === 0 && !empty($output)) {
            $pyOutput = implode("\n", $output);
            break;
        }
        $pyError = implode("\n", $output);
    }

    if ($pyOutput !== null) {
        echo $pyOutput;
        exit;
    }

    // Python execution failed — return an error (no PHP fallback implemented)
    echo json_encode(['error' => 'Python analysis unavailable for thismonth', 'details' => $pyError]);
    error_log('analysis.php: python exec failed for thismonth — ' . $pyError);
    exit;
}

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
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: index.php?login=required');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Energy Analysis - Smart Meter</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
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
            --max: 1200px;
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
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 2rem;
        }

        .page-header-content {
            flex: 1;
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

        .time-period-selector {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: flex-start;
        }

        .time-period-selector label {
            display: block;
            color: var(--muted);
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .time-period-selector select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--accent);
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            color: var(--nav-bg);
            background-color: var(--card);
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 180px;
        }

        .time-period-selector select:hover {
            border-color: var(--accent-dark);
            box-shadow: 0 2px 8px rgba(0, 131, 143, 0.1);
        }

        .time-period-selector select:focus {
            outline: none;
            border-color: var(--accent-dark);
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
        }

        .time-period-container {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: flex-start;
        }

        .dropdown-wrapper {
            position: relative;
            display: flex;
            align-items: stretch;
            border: 2px solid var(--accent);
            border-radius: 8px;
            overflow: hidden;
            background-color: var(--card);
            transition: all 0.2s ease;
        }

        .dropdown-wrapper:hover {
            border-color: var(--accent-dark);
            box-shadow: 0 2px 8px rgba(0, 131, 143, 0.1);
        }

        .dropdown-display {
            padding: 0.75rem 1rem;
            flex: 1;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            color: var(--nav-bg);
            user-select: none;
            display: flex;
            align-items: center;
            min-width: 160px;
        }

        .dropdown-display:hover {
            background: rgba(0, 188, 212, 0.05);
        }

        .toggle-btn {
            padding: 0.75rem 0.75rem;
            background: transparent;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-left: 1px solid #e5e7eb;
            transition: background 0.2s ease;
        }

        .toggle-btn:hover {
            background: rgba(0, 188, 212, 0.05);
        }

        .toggle-triangle {
            display: inline-block;
            width: 0;
            height: 0;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 8px solid var(--nav-bg);
            transition: transform 0.3s ease;
        }

        .toggle-triangle.expanded {
            transform: rotate(180deg);
        }

        .submenu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--card);
            border: 2px solid var(--accent);
            border-radius: 8px;
            min-width: 200px;
            margin-top: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: none;
            z-index: 1000;
        }

        .submenu.visible {
            display: block;
        }

        .submenu-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            color: var(--nav-bg);
            transition: background 0.2s ease;
            border-bottom: 1px solid #e5e7eb;
            font-family: 'Inter', sans-serif;
        }

        .submenu-item:last-child {
            border-bottom: none;
        }

        .submenu-item:hover {
            background: linear-gradient(135deg, #e0f7ff 0%, #f0fdff 100%);
        }

        .submenu-item.custom-date-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .date-input-container {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--card);
            border: 2px solid var(--accent);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 0.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1001;
        }

        .date-input-container.visible {
            display: block;
        }

        .date-input-container input {
            padding: 0.5rem 0.75rem;
            border: 2px solid var(--accent);
            border-radius: 6px;
            font-size: 0.95rem;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            width: 100%;
            margin-bottom: 0.75rem;
        }

        .date-input-container button {
            width: 100%;
            padding: 0.75rem;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            transition: background 0.2s ease;
        }

        .date-input-container button:hover {
            background: var(--accent-dark);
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
            content: '📊';
            font-size: 1.3rem;
        }

        .chart-container {
            position: relative;
            height: 500px;
            margin-bottom: 2rem;
            padding: 12px;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e5e7eb;
        }

        .stat-card {
            background: linear-gradient(135deg, #e0f7ff 0%, #f0fdff 100%);
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid var(--accent);
            text-align: center;
        }

        .stat-card h3 {
            color: var(--muted);
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: var(--accent-dark);
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--accent);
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

        .info-box {
            background: #f0f7fa;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid var(--accent);
            margin-bottom: 1.5rem;
        }

        .info-box strong {
            color: var(--nav-bg);
        }

        .error-message {
            background: #fee;
            border-left: 4px solid #f66;
            color: #c33;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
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

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .time-period-selector {
                align-items: flex-start;
                width: 100%;
            }

            .dropdown-wrapper {
                width: 100%;
            }

            .submenu {
                right: auto;
                left: 0;
            }

            .date-input-container {
                right: auto;
                left: 0;
            }

            .page-header h1 {
                font-size: 1.8rem;
            }

            .chart-container {
                height: 350px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar_registered.php'; ?>

    <div class="container">
        <br>
        <div class="page-header">
            <div class="page-header-content">
                <h1>Energy Analysis</h1>
                <p>Real-time energy consumption analysis over the last 60 minutes</p>
            </div>
            <div class="time-period-container" id="timePeriodContainer">
                <label style="color: var(--muted); font-size: 0.9rem; font-weight: 600; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; display: block;">Time Period</label>
                <div class="time-period-selector" id="timePeriodSelector">
                    <div class="dropdown-wrapper">
                        <div class="dropdown-display" id="dropdownDisplay">Last Hour</div>
                        <button id="toggleSubmenuBtn" class="toggle-btn" title="Expand options">
                            <span class="toggle-triangle"></span>
                        </button>
                    </div>
                </div>
                <div id="mainSubmenu" class="submenu">
                    <div class="submenu-item" data-value="1hour">Last Hour</div>
                    <div class="submenu-item" data-value="24hours">Last 24 Hours</div>
                    <div class="submenu-item" data-value="7days">This Week</div>
                    <div class="submenu-item" data-value="1month">This Month</div>
                    <div class="submenu-item" data-value="1year">This Year</div>
                    <div class="submenu-item" style="border-bottom: 1px solid #e5e7eb; margin-bottom: 0.5rem;"></div>
                    <div class="submenu-item" data-value="today">Today</div>
                    <div class="submenu-item" data-value="yesterday">Yesterday</div>
                    <div class="submenu-item custom-date-option" data-value="custom">📅 Custom Date</div>
                </div>
                <div id="customDateInput" class="date-input-container">
                    <input type="date" id="customDatePicker" />
                    <button id="applyCustomDate">Apply Date</button>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 id="chartTitle">Consumption Trend (Last 60 Minutes)</h2>

            <div class="info-box">
                <strong>📅 Current Time:</strong> <span id="currentTimeDisplay"></span>
                <br>
                <strong>👤 User:</strong> <?php echo htmlspecialchars($user['username']); ?>
            </div>

            <div id="loadingSpinner" class="loading-spinner">
                <div class="spinner"></div>
                <p>Loading analysis data...</p>
            </div>

            <div id="chartContent" style="display: none;">
                <div class="chart-container">
                    <canvas id="analysisChart"></canvas>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Average Consumption</h3>
                        <p id="avgConsumption">0.000 kWh</p>
                    </div>
                    <div class="stat-card">
                        <h3>Peak Consumption</h3>
                        <p id="peakConsumption">0.000 kWh</p>
                    </div>
                    <div class="stat-card">
                        <h3>Data Points</h3>
                        <p id="dataPointCount">0</p>
                    </div>
                    <div class="stat-card">
                        <h3>Total Period</h3>
                        <p id="totalPeriod">60 min</p>
                    </div>
                </div>
            </div>

            <div id="errorMessage" class="error-message" style="display: none;"></div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Time period selector logic
        const dropdownDisplay = document.getElementById('dropdownDisplay');
        const toggleSubmenuBtn = document.getElementById('toggleSubmenuBtn');
        const toggleTriangle = document.querySelector('.toggle-triangle');
        const mainSubmenu = document.getElementById('mainSubmenu');
        const submenuItems = document.querySelectorAll('#mainSubmenu .submenu-item');
        const customDateInput = document.getElementById('customDateInput');
        const customDatePicker = document.getElementById('customDatePicker');
        const applyCustomDateBtn = document.getElementById('applyCustomDate');
        const timePeriodContainer = document.getElementById('timePeriodContainer');

        // Store the label mapping
        const labelMap = {
            '1hour': 'Last Hour',
            '24hours': 'Last 24 Hours',
            '7days': 'Last Week',
            '1month': 'This Month',
            '1year': 'This Year',
            'today': 'Today',
            'yesterday': 'Yesterday',
            'custom': 'Custom Date'
        };

        // Set today's date as default in custom date picker
        customDatePicker.value = new Date().toISOString().split('T')[0];

        // Toggle submenu when triangle icon is clicked
        toggleSubmenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            mainSubmenu.classList.toggle('visible');
            toggleTriangle.classList.toggle('expanded');
            customDateInput.classList.remove('visible');
        });

        // Handle submenu item clicks
        submenuItems.forEach(item => {
            // Skip empty divider items
            if (!item.dataset.value) return;

            item.addEventListener('click', function(e) {
                e.stopPropagation();
                const value = this.dataset.value;
                console.log('Submenu option selected:', value);

                if (value === 'custom') {
                    // Show custom date picker
                    customDateInput.classList.add('visible');
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                } else if (value === 'today') {
                    // Select Today and trigger server-side Python analysis
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    runTodayAnalysis();
                } else if (value === '24hours') {
                    // Select Last 24 Hours and trigger server-side analysis
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    run24HoursAnalysis();
                } else if (value === 'yesterday') {
                    // Select Yesterday and trigger server-side analysis
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    runYesterdayAnalysis();
                } else if (value === '7days') {
                    // Select Last Week and trigger server-side analysis
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    runLastWeekAnalysis();
                } else if (value === '1month') {
                    // Select This Month and trigger server-side analysis
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    runThisMonthAnalysis();
                } else {
                    // Select the option and close the dropdown
                    dropdownDisplay.textContent = labelMap[value];
                    mainSubmenu.classList.remove('visible');
                    toggleTriangle.classList.remove('expanded');
                    customDateInput.classList.remove('visible');
                    console.log('Selected:', value);
                    // TODO: Implement other ranges
                    // loadAnalysisData(value);
                }
            });
        });

        // Handle custom date application
        applyCustomDateBtn.addEventListener('click', function() {
            const selectedDate = customDatePicker.value;
            if (selectedDate) {
                const dateObj = new Date(selectedDate);
                const formattedDate = dateObj.toLocaleDateString('en-US', { 
                    month: 'short', 
                    day: 'numeric', 
                    year: 'numeric' 
                });
                dropdownDisplay.textContent = formattedDate;
                console.log('Custom date selected:', selectedDate);
                customDateInput.classList.remove('visible');
                mainSubmenu.classList.remove('visible');
                toggleTriangle.classList.remove('expanded');
                // TODO: Implement custom date loading
                // loadAnalysisData('custom', selectedDate);
            }
        });

        // When user picks a date from the native picker, apply it immediately
        customDatePicker.addEventListener('change', function() {
            applyCustomDateBtn.click();
        });

        // Close menus when clicking outside (consider the whole container)
        document.addEventListener('click', function(event) {
            if (!timePeriodContainer.contains(event.target)) {
                mainSubmenu.classList.remove('visible');
                customDateInput.classList.remove('visible');
                toggleTriangle.classList.remove('expanded');
            }
        });

        // Initialize current time display
        function updateCurrentTimeDisplay() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('currentTimeDisplay').textContent = now.toLocaleDateString('en-US', options);
        }

        updateCurrentTimeDisplay();
        setInterval(updateCurrentTimeDisplay, 1000);

        // Format time as HH:MM
        function formatTime(date) {
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            return `${hours}:${minutes}`;
        }

        // Build 30-point timeline for last 60 minutes (2-minute intervals)
        function buildTimeline() {
            const now = new Date();
            const timelineMs = [];
            const timelineLabels = [];

            // Generate 30 points: from (now - 60 minutes) to now, 2-minute intervals
            for (let i = 29; i >= 0; i--) {
                const pointTime = new Date(now.getTime() - (i * 2 * 60 * 1000));
                timelineMs.push(pointTime.getTime());
                timelineLabels.push(formatTime(pointTime));
            }

            return { labels: timelineLabels, timestamps: timelineMs };
        }

        // Fetch and read NDJSON file
        async function fetchNdjsonLines() {
            const now = new Date();
            const month = now.toLocaleDateString('en-US', { month: 'long' });
            const year = now.getFullYear();
            const ndjsonPath = `data_${month}_${year}.ndjson`;
            
            try {
                const response = await fetch(ndjsonPath);
                if (!response.ok) {
                    // Try fallback to data.ndjson
                    const fallbackResponse = await fetch('data.ndjson');
                    if (!fallbackResponse.ok) {
                        throw new Error('NDJSON file not found');
                    }
                    return await fallbackResponse.text();
                }
                return await response.text();
            } catch (error) {
                console.error('Error fetching NDJSON:', error);
                return null;
            }
        }

        // Parse NDJSON line
        function parseNdjsonLine(line) {
            if (!line.trim()) return null;
            try {
                return JSON.parse(line);
            } catch (e) {
                return null;
            }
        }

        // Find best matching line in NDJSON by timestamp (search backwards from end)
        function findBestMatchByTimestamp(lines, targetMs, tolerance = 120000) {
            // Search from the end backwards for better performance and accuracy
            for (let i = lines.length - 1; i >= 0; i--) {
                const line = parseNdjsonLine(lines[i]);
                if (!line || !line.timestamp) continue;

                // NDJSON timestamps are in SECONDS, convert to milliseconds
                const lineTs = line.timestamp * 1000;
                const diff = Math.abs(lineTs - targetMs);
                
                console.log(`Checking line ${i}: timestamp=${line.timestamp}s (${lineTs}ms), target=${targetMs}ms, diff=${diff}ms`);
                
                if (diff <= tolerance) {
                    console.log(`  ✓ MATCH FOUND!`);
                    return i;
                }
            }
            return -1;
        }

        // Main analysis function
        async function loadAnalysisData() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';

                // Build timeline
                const timeline = buildTimeline();

                // Fetch NDJSON data
                const ndjsonText = await fetchNdjsonLines();
                if (!ndjsonText) {
                    throw new Error('Could not load NDJSON data');
                }

                const ndjsonLines = ndjsonText.split('\n').filter(line => line.trim());
                if (ndjsonLines.length === 0) {
                    throw new Error('No data found in NDJSON file');
                }

                console.log('NDJSON lines loaded:', ndjsonLines.length);

                // Process each timeline point and calculate energy deltas
                const chartData = [];
                const energyValues = []; // Store matched energy values for each timeline point

                // First pass: match all timeline points to NDJSON lines and get their energy values
                for (let pointIndex = 0; pointIndex < timeline.timestamps.length; pointIndex++) {
                    const targetMs = timeline.timestamps[pointIndex];
                    const currentIndex = findBestMatchByTimestamp(ndjsonLines, targetMs, 120000);

                    if (currentIndex >= 0) {
                        const line = parseNdjsonLine(ndjsonLines[currentIndex]);
                        if (line && line.energy !== undefined) {
                            energyValues[pointIndex] = line.energy;
                            console.log(`Point ${pointIndex}: Found energy = ${line.energy} kWh at index ${currentIndex}`);
                        } else {
                            energyValues[pointIndex] = null;
                            console.log(`Point ${pointIndex}: Line parsed but missing energy field`);
                        }
                    } else {
                        energyValues[pointIndex] = null;
                        console.log(`Point ${pointIndex}: No matching NDJSON line found`);
                    }
                }

                // Second pass: calculate deltas between consecutive points
                for (let pointIndex = 0; pointIndex < timeline.timestamps.length; pointIndex++) {
                    if (pointIndex === 0) {
                        // First point - no previous point to calculate delta from
                        chartData.push(null);
                    } else {
                        if (energyValues[pointIndex] !== null && energyValues[pointIndex - 1] !== null) {
                            // Both current and previous points have data
                            const delta = energyValues[pointIndex] - energyValues[pointIndex - 1];
                            chartData.push(delta);
                            console.log(`Point ${pointIndex}: Delta = ${delta.toFixed(3)} kWh`);
                        } else {
                            // Either current or previous point missing - no delta
                            chartData.push(null);
                            console.log(`Point ${pointIndex}: Skipped - missing data`);
                        }
                    }
                }

                // Filter out null values and calculate statistics
                const validData = chartData.filter(v => v !== null && v !== undefined && !isNaN(v));

                console.log('Valid data points:', validData.length, validData);

                if (validData.length === 0) {
                    throw new Error('No valid consumption data found for the timeline. Please check the NDJSON file format and content.');
                }

                const maxValue = Math.max(...validData);
                const minValue = Math.min(...validData);
                const avgValue = validData.reduce((a, b) => a + b, 0) / validData.length;
                const yAxisMax = maxValue * 2;

                console.log('Statistics - Min:', minValue, 'Max:', maxValue, 'Avg:', avgValue, 'Y-Axis Max:', yAxisMax);

                // Update statistics
                document.getElementById('avgConsumption').textContent = avgValue.toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = maxValue.toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = validData.length;

                // Create Chart.js graph (store in global for later replacement)
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');

                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { /* ignore */ }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: timeline.labels,
                        datasets: [{
                            label: 'Energy Consumption (kWh)',
                            data: chartData,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: false,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: ctx => ctx.p0 === null || ctx.p1 === null ? 'rgba(0, 0, 0, 0)' : '#00bcd4',
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    font: {
                                        family: "'Inter', sans-serif",
                                        size: 13,
                                        weight: '600'
                                    },
                                    color: '#1e3a47',
                                    padding: 15,
                                    usePointStyle: true,
                                    pointStyle: 'circle'
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(30, 58, 71, 0.9)',
                                padding: 12,
                                cornerRadius: 6,
                                titleFont: {
                                    family: "'Inter', sans-serif",
                                    size: 13,
                                    weight: '600'
                                },
                                bodyFont: {
                                    family: "'Inter', sans-serif",
                                    size: 12
                                },
                                callbacks: {
                                    label: function(context) {
                                        if (context.parsed.y === null) {
                                            return 'No data available';
                                        }
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                display: true,
                                title: {
                                    display: true,
                                    text: 'Time (HH:MM)',
                                    font: {
                                        family: "'Inter', sans-serif",
                                        size: 13,
                                        weight: '600'
                                    },
                                    color: '#1e3a47'
                                },
                                ticks: {
                                    font: {
                                        family: "'Inter', sans-serif",
                                        size: 11
                                    },
                                    color: '#6b7280',
                                    maxRotation: 45,
                                    minRotation: 0
                                },
                                grid: {
                                    color: 'rgba(107, 114, 128, 0.1)',
                                    drawBorder: false
                                }
                            },
                            y: {
                                display: true,
                                beginAtZero: true,
                                max: yAxisMax,
                                title: {
                                    display: true,
                                    text: 'Energy Consumed (kWh)',
                                    font: {
                                        family: "'Inter', sans-serif",
                                        size: 13,
                                        weight: '600'
                                    },
                                    color: '#1e3a47'
                                },
                                ticks: {
                                    font: {
                                        family: "'Inter', sans-serif",
                                        size: 11
                                    },
                                    color: '#6b7280',
                                    callback: function(value) {
                                        return value.toFixed(3);
                                    }
                                },
                                grid: {
                                    color: 'rgba(107, 114, 128, 0.1)',
                                    drawBorder: false
                                }
                            }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (error) {
                console.error('Error loading analysis data:', error);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + error.message;
            }
        }

        // Load data when page loads
        // Run the normal analysis on load
        window.addEventListener('load', loadAnalysisData);

        // Run server-side Python analysis for 'Today' and redraw chart
        async function runTodayAnalysis() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');
            const chartTitle = document.getElementById('chartTitle');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';
                chartTitle.textContent = 'Consumption Trend - Today';

                const now = new Date();
                const lastHour = now.getHours();
                const lastHourDt = new Date(now.getFullYear(), now.getMonth(), now.getDate(), lastHour, 0, 0);
                const ts = Math.floor(lastHourDt.getTime() / 1000);

                const resp = await fetch(`analysis.php?run_today=1&ts=${ts}`);
                const json = await resp.json();
                if (json.error) throw new Error(json.error);

                // Update stats
                document.getElementById('avgConsumption').textContent = parseFloat(json.avg).toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = parseFloat(json.peak).toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = json.count;
                document.getElementById('totalPeriod').textContent = json.totalPeriod || `${json.labels.length} h`;

                // Draw chart with returned labels/data
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');
                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: json.labels,
                        datasets: [{
                            label: 'Hourly Energy Consumption (kWh)',
                            data: json.data,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: true,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: ctx => ctx.p0 === null || ctx.p1 === null ? 'rgba(0, 188, 212, 0.3)' : '#00bcd4',
                                borderDash: ctx => (ctx.p0 === null || ctx.p1 === null) ? [5, 5] : [],
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: true, position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.parsed.y === null) return 'No data available';
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                display: true,
                                title: {
                                    display: true,
                                    text: 'Hour (24-hour format)',
                                    font: { size: 12, weight: 'bold' }
                                }
                            },
                            y: {
                                display: true,
                                beginAtZero: true,
                                max: json.yAxisMax,
                                title: {
                                    display: true,
                                    text: 'Energy Consumed (kWh)',
                                    font: { size: 12, weight: 'bold' }
                                },
                                ticks: { count: json.yTicks }
                            }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (err) {
                console.error('Error running Today analysis:', err);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + err.message;
            }
        }

        async function run24HoursAnalysis() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');
            const chartTitle = document.getElementById('chartTitle');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';
                chartTitle.textContent = 'Consumption Trend - Last 24 Hours';

                const now = new Date();
                const ts = Math.floor(now.getTime() / 1000);

                const resp = await fetch(`analysis.php?run_24hours=1&ts=${ts}`);
                const json = await resp.json();
                if (json.error) throw new Error(json.error);

                // Update stats
                document.getElementById('avgConsumption').textContent = parseFloat(json.avg).toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = parseFloat(json.peak).toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = json.count;
                document.getElementById('totalPeriod').textContent = json.totalPeriod || `${json.labels.length} h`;

                // Draw chart with returned labels/data
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');
                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: json.labels,
                        datasets: [{
                            label: 'Energy Consumption (kWh)',
                            data: json.data,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: true,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: '#00bcd4',
                                borderDash: ctx => (ctx.p0 === null || ctx.p1 === null) ? [5, 5] : [],
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: true, position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.parsed.y === null) return 'No data available';
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { display: true, title: { display: true, text: 'Time (HH:MM:SS)' } },
                            y: { display: true, beginAtZero: true, max: json.yAxisMax }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (err) {
                console.error('Error running 24-hour analysis:', err);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + err.message;
            }
        }

        async function runYesterdayAnalysis() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');
            const chartTitle = document.getElementById('chartTitle');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';
                chartTitle.textContent = 'Consumption Trend - Yesterday';

                const now = new Date();
                const ts = Math.floor(now.getTime() / 1000);

                const resp = await fetch(`analysis.php?run_yesterday=1&ts=${ts}`);
                const json = await resp.json();
                if (json.error) throw new Error(json.error);

                // Update stats
                document.getElementById('avgConsumption').textContent = parseFloat(json.avg).toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = parseFloat(json.peak).toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = json.count;
                document.getElementById('totalPeriod').textContent = json.totalPeriod || `${json.labels.length} h`;

                // Draw chart with returned labels/data
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');
                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: json.labels,
                        datasets: [{
                            label: 'Energy Consumption (kWh)',
                            data: json.data,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: false,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: ctx => ctx.p0 === null || ctx.p1 === null ? 'rgba(0, 0, 0, 0)' : '#00bcd4',
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: true, position: 'top' },
                            tooltip: {
                                enabled: true,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#ffffff',
                                bodyColor: '#ffffff',
                                borderColor: '#00bcd4',
                                borderWidth: 1,
                                padding: 12,
                                displayColors: false,
                                callbacks: {
                                    title: function(context) {
                                        if (context.length > 0) {
                                            return 'Hour: ' + context[0].label;
                                        }
                                        return '';
                                    },
                                    label: function(context) {
                                        if (context.parsed.y === null) return 'No data available';
                                        return 'Consumed Energy: ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                display: true,
                                title: {
                                    display: true,
                                    text: 'Hour',
                                    font: { size: 13, weight: 'bold' },
                                    color: '#333'
                                },
                                grid: {
                                    display: true,
                                    drawBorder: true,
                                    color: 'rgba(0, 0, 0, 0.05)'
                                }
                            },
                            y: {
                                display: true,
                                beginAtZero: true,
                                max: json.yAxisMax,
                                ticks: {
                                    stepSize: json.yAxisMax / 10,
                                    callback: function(value) {
                                        return value.toFixed(3) + ' kWh';
                                    }
                                },
                                title: {
                                    display: true,
                                    text: 'Energy Consumed (kWh)',
                                    font: { size: 13, weight: 'bold' },
                                    color: '#333'
                                },
                                grid: {
                                    display: true,
                                    drawBorder: true,
                                    color: 'rgba(0, 0, 0, 0.05)'
                                }
                            }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (err) {
                console.error('Error running Yesterday analysis:', err);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + err.message;
            }
        }

        async function runLastWeekAnalysis() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');
            const chartTitle = document.getElementById('chartTitle');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';
                chartTitle.textContent = 'Consumption Trend - Last Week';

                const now = new Date();
                const ts = Math.floor(now.getTime() / 1000);

                const resp = await fetch(`analysis.php?run_lastweek=1&ts=${ts}`);
                const json = await resp.json();
                if (json.error) throw new Error(json.error);

                // Update stats
                document.getElementById('avgConsumption').textContent = parseFloat(json.avg).toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = parseFloat(json.peak).toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = json.count;
                document.getElementById('totalPeriod').textContent = json.totalPeriod || `${json.labels.length} days`;

                // Draw chart with returned labels/data
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');
                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: json.labels,
                        datasets: [{
                            label: 'Energy Consumption (kWh)',
                            data: json.data,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: false,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 6,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 8,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: ctx => ctx.p0 === null || ctx.p1 === null ? 'rgba(0, 0, 0, 0)' : '#00bcd4',
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: true, position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.parsed.y === null) return 'No data available';
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { display: true, title: { display: true, text: 'Day of Week' } },
                            y: { display: true, beginAtZero: true, max: json.yAxisMax }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (err) {
                console.error('Error running Last Week analysis:', err);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + err.message;
            }
        }

        async function runThisMonthAnalysis() {
            const loadingSpinner = document.getElementById('loadingSpinner');
            const chartContent = document.getElementById('chartContent');
            const errorMessage = document.getElementById('errorMessage');
            const chartTitle = document.getElementById('chartTitle');

            try {
                loadingSpinner.style.display = 'block';
                chartContent.style.display = 'none';
                errorMessage.style.display = 'none';
                chartTitle.textContent = 'Consumption Trend - This Month';

                const now = new Date();
                const ts = Math.floor(now.getTime() / 1000);

                const resp = await fetch(`analysis.php?run_thismonth=1&ts=${ts}`);
                const json = await resp.json();
                if (json.error) throw new Error(json.error);

                // Update stats
                document.getElementById('avgConsumption').textContent = parseFloat(json.avg).toFixed(3) + ' kWh';
                document.getElementById('peakConsumption').textContent = parseFloat(json.peak).toFixed(3) + ' kWh';
                document.getElementById('dataPointCount').textContent = json.count;
                document.getElementById('totalPeriod').textContent = json.totalPeriod || `${json.labels.length} days`;

                // Draw chart with returned labels/data
                if (!window.analysisChart) window.analysisChart = null;
                const ctx = document.getElementById('analysisChart').getContext('2d');
                if (window.analysisChart) {
                    try { window.analysisChart.destroy(); } catch (e) { }
                }

                window.analysisChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: json.labels,
                        datasets: [{
                            label: 'Daily Energy Consumption (kWh)',
                            data: json.data,
                            borderColor: '#00bcd4',
                            backgroundColor: 'rgba(0, 188, 212, 0.1)',
                            borderWidth: 2.5,
                            spanGaps: true,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointBackgroundColor: '#00bcd4',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#00838f',
                            pointHoverBorderWidth: 2,
                            segment: {
                                borderColor: '#00bcd4',
                                borderDash: ctx => (ctx.p0 === null || ctx.p1 === null) ? [5, 5] : [],
                            }
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: true, position: 'top' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (context.parsed.y === null) return 'No data available';
                                        return context.dataset.label + ': ' + context.parsed.y.toFixed(3) + ' kWh';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { display: true, title: { display: true, text: 'Date (DD-MM)' } },
                            y: { display: true, beginAtZero: true, max: json.yAxisMax }
                        }
                    }
                });

                loadingSpinner.style.display = 'none';
                chartContent.style.display = 'block';

            } catch (err) {
                console.error('Error running This Month analysis:', err);
                loadingSpinner.style.display = 'none';
                errorMessage.style.display = 'block';
                errorMessage.textContent = '⚠️ Error: ' + err.message;
            }
        }
    </script>

</body>
</html>
