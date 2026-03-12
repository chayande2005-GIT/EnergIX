<?php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$api_key = 'ac7e7cc1183fb05ac69789eb5e3c13e8';

// Get user's location
$stmt = $conn->prepare("SELECT current_location FROM users WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $conn->error]);
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !$user['current_location']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Location not set']);
    exit;
}

// Parse location coordinates
$location_parts = explode(',', $user['current_location']);
if (count($location_parts) !== 2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid location format']);
    exit;
}

$latitude = trim($location_parts[0]);
$longitude = trim($location_parts[1]);

// Fetch weather data from OpenWeatherMap API
// Using One Call API 3.0 for comprehensive weather data including alerts
$url = "https://api.openweathermap.org/data/3.0/onecall?lat={$latitude}&lon={$longitude}&appid={$api_key}&units=metric";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For development only

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    // Try fallback API 2.5
    $url_fallback = "https://api.openweathermap.org/data/2.5/weather?lat={$latitude}&lon={$longitude}&appid={$api_key}&units=metric";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url_fallback);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to fetch weather data']);
        exit;
    }
}

$data = json_decode($response, true);

if (!$data) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Invalid API response']);
    exit;
}

// Calculate thunderstorm probability for next hour
// Using cloud coverage, humidity, and visibility as indicators
$thunderstorm_risk = calculateThunderstormRisk($data);

echo json_encode([
    'success' => true,
    'data' => $data,
    'thunderstorm_risk' => $thunderstorm_risk,
    'location' => [
        'latitude' => $latitude,
        'longitude' => $longitude
    ]
]);

function calculateThunderstormRisk($weatherData) {
    // Base risk calculation from current weather conditions
    $risk = 0;
    
    // Check for current precipitation or thunderstorm
    if (isset($weatherData['weather'])) {
        foreach ($weatherData['weather'] as $condition) {
            if ($condition['main'] === 'Thunderstorm') {
                $risk += 80;
            } elseif ($condition['main'] === 'Rain') {
                $risk += 50;
            } elseif ($condition['main'] === 'Clouds' && $condition['main'] === 'Overcast') {
                $risk += 30;
            }
        }
    }
    
    // Factor in humidity (higher humidity = more likely thunderstorms)
    if (isset($weatherData['main']['humidity'])) {
        $humidity = $weatherData['main']['humidity'];
        if ($humidity > 80) {
            $risk += 20;
        } elseif ($humidity > 60) {
            $risk += 10;
        }
    }
    
    // Factor in pressure (low pressure = higher risk)
    if (isset($weatherData['main']['pressure'])) {
        $pressure = $weatherData['main']['pressure'];
        if ($pressure < 990) {
            $risk += 25;
        } elseif ($pressure < 1000) {
            $risk += 15;
        }
    }
    
    // Cap at 100%
    return min($risk, 100);
}
?>
