# Weather Widget Implementation Guide

## Overview
The Weather Widget provides real-time weather updates and thunderstorm risk assessment for your smart meter location. It integrates seamlessly with the dashboard and uses OpenWeatherMap API.

## Features

### 1. **Location Management**
Users can set their meter's location in two ways:

#### Option A: Device Location
- Click "Get Device Location" to use your device's GPS
- Confirm if meter is installed near your device
- Location is automatically saved to database

#### Option B: Map Selection
- Opens interactive map (OpenStreetMap + Leaflet)
- Click anywhere on map to place location marker
- Search and zoom to specific areas
- Click "Save Location" to confirm

### 2. **Weather Display Widget**
Shows real-time weather data:
- **Temperature**: Current temperature in Celsius
- **Humidity**: Current humidity percentage
- **Pressure**: Atmospheric pressure in hPa
- **Wind Speed**: Wind speed in m/s
- **Weather Icon**: Visual representation of current conditions
- **Description**: Text description of weather

### 3. **Thunderstorm Risk Calculation**
Calculates probability of thunderstorm in next 1 hour based on:
- Current weather conditions (Thunderstorm, Rain, Clouds)
- Humidity levels (higher = more risk)
- Atmospheric pressure (low pressure = higher risk)

**Risk Status Levels:**
- 🟢 **Fine** (0-50%): Safe conditions
- 🟡 **Moderate** (51-80%): Be cautious
- 🔴 **Alert** (81-100%): High thunderstorm risk

### 4. **Enable/Disable Toggle**
- Button allows users to toggle weather widget on/off
- First enable requires setting location
- Widget refreshes every 10 minutes when active
- All data is stored in `current_location` column of users table

## Technical Implementation

### Database Schema
```sql
ALTER TABLE users ADD COLUMN current_location VARCHAR(500) DEFAULT NULL;
-- Stores coordinates in format: "latitude,longitude"
```

### API Endpoints

#### 1. Location Management (`manage_location.php`)
- **Action: `save_device_location`**
  - Method: POST
  - Body: `{ latitude: number, longitude: number }`
  - Saves user's device location to database

- **Action: `save_map_location`**
  - Method: POST
  - Body: `{ latitude: number, longitude: number }`
  - Saves selected map location to database

- **Action: `get_location`**
  - Method: GET
  - Returns: User's currently saved location

#### 2. Weather Data (`get_weather.php`)
- Fetches weather data from OpenWeatherMap API
- Calculates thunderstorm risk percentage
- Returns: Full weather object + risk percentage + location coordinates
- Uses user's saved `current_location` from database

### JavaScript Functions

#### Location Management
- `checkUserLocation()`: Verifies if user has location saved
- `enableWeatherWidget()`: Shows widget and starts updates
- `disableWeatherWidget()`: Hides widget and stops updates
- `requestDeviceLocation()`: Requests GPS coordinates
- `initializeMap()`: Creates interactive Leaflet map

#### Weather Display
- `fetchWeatherData()`: Calls weather API endpoint
- `updateWeatherDisplay()`: Updates DOM with weather data
- `getWeatherIcon()`: Returns emoji icon for weather condition
- `updateRiskStatus()`: Updates risk bar and status text

### External Libraries
- **Leaflet 1.9.4**: Interactive mapping
- **OpenStreetMap**: Map tiles
- **OpenWeatherMap API**: Weather data

## API Configuration

**API Key:** `ac7e7cc1183fb05ac69789eb5e3c13e8`
**API Name:** Energix
**Service:** OpenWeatherMap

## User Workflow

1. **Enable Weather Widget**
   - Click "Enable Weather" button on dashboard

2. **Choose Location Method**
   - Device Location: Quick option using device GPS
   - Map: Manual selection on interactive map

3. **Confirm Location**
   - For device location: Confirm meter location near device
   - For map: Click location on map, click Save

4. **View Weather**
   - Weather widget appears with real-time data
   - Risk status bar shows thunderstorm probability
   - Updates automatically every 10 minutes

5. **Disable Widget**
   - Click "Disable Weather" to hide widget
   - Location data persists for next time

## Storage
- **Location Data**: Stored in `users.current_location` (format: "lat,lng")
- **Weather Status**: Not stored (real-time only)
- **Preferences**: Weather enable/disable state stored in localStorage per user session

## Error Handling
- Permission denied: Shows helpful message and map option
- API failures: Graceful fallback with error messages
- Invalid coordinates: Validation on both client and server
- Network errors: Proper error messages to user

## Browser Requirements
- Modern browser with:
  - Geolocation API support (for device location)
  - Fetch API support
  - LocalStorage support
  - ES6+ JavaScript support

## Files Modified/Created
1. `dashboard.php` - HTML structure, styles, and JavaScript
2. `manage_location.php` - Location CRUD operations
3. `get_weather.php` - Weather API integration
4. `add_current_location.sql` - Database migration
5. `migrate_db.php` - DB migration helper

## Future Enhancements
- Multi-language support for weather descriptions
- Historical weather data tracking
- Weather alerts/notifications
- Custom risk threshold settings
- Weather forecast (7-day preview)
- Export weather reports
