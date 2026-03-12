# 🌤️ Weather Widget - Quick Start Guide

## What is the Weather Widget?

The Weather Widget displays real-time weather information for your smart meter's location and calculates the thunderstorm risk for the next hour.

## How to Enable Weather

### Step 1️⃣: Open Your Dashboard
Log in to your Smart Meter dashboard and look for the **"Weather Status"** section.

### Step 2️⃣: Click "Enable Weather"
You'll see a blue button labeled **"Enable Weather"** on the right side of the Weather Status card.

### Step 3️⃣: Choose How to Set Location

#### Option A: 📍 Get Device Location (Recommended)
1. Click **"Get Device Location"**
2. Your browser will ask permission to access your location
3. Click **"Allow"** to share your location
4. You'll be asked: **"Is your Meter installed near you?"**
   - **Yes** → Your location is saved and weather appears
   - **No** → Action is cancelled, try the map option instead

#### Option B: 🗺️ Open Map
1. Click **"Open Map"**
2. An interactive world map appears
3. Find your location by:
   - Scrolling and zooming the map
   - Using map zoom buttons
4. Click on the exact location where your meter is installed
5. A red pin will appear on your selected location
6. Click the blue **"Save Location"** button
7. Weather widget will appear with real-time data

## Understanding the Weather Display

### Temperature, Humidity, Pressure & Wind
Shows real-time values directly from the weather service:
- **Temperature**: In Celsius (°C)
- **Humidity**: Percentage of moisture in air (%)
- **Pressure**: Atmospheric pressure (hPa)
- **Wind Speed**: Speed in meters per second (m/s)

### Weather Description
Text description of current conditions (e.g., "Scattered clouds", "Heavy rain")

### Weather Icon
Emoji icon showing the weather type:
- ☀️ Clear/Sunny
- ☁️ Cloudy
- 🌧️ Rainy
- ⛈️ Thunderstorm
- ❄️ Snowy
- 🌫️ Foggy

## Thunderstorm Risk Status

### What is it?
The risk status calculates the probability of thunderstorm occurring within the next 1 hour based on current weather conditions.

### Risk Levels

#### 🟢 Fine (0-50%)
- **Color**: Green
- **Meaning**: Safe conditions, minimal thunderstorm risk
- **Action**: No special precautions needed

#### 🟡 Moderate (51-80%)
- **Color**: Orange  
- **Meaning**: Possible thunderstorms, be cautious
- **Action**: Monitor weather, prepare for rain

#### 🔴 Alert (81-100%)
- **Color**: Red
- **Meaning**: High thunderstorm probability expected
- **Action**: Take shelter, unplug sensitive equipment if outdoors

### How is it Calculated?
The risk percentage is based on:
1. **Current weather type** (Thunderstorm, Rain, Clouds)
2. **Humidity level** (Higher humidity = higher risk)
3. **Atmospheric pressure** (Lower pressure = higher risk)

## Using the Widget

### Viewing Weather
- Weather widget displays automatically after location is set
- Data updates automatically every 10 minutes
- All data is real-time from weather services

### Disabling Weather
Click the **"Disable Weather"** button to hide the widget
- Your location remains saved for next time
- Widget will reappear immediately when re-enabled
- No need to set location again

### Updating Location
1. Click "Disable Weather"
2. Click "Enable Weather"
3. The location selection modal appears again
4. You can choose a different location

## Troubleshooting

### "Permission Denied" Error
- **Problem**: Browser denied location permission
- **Solution**: 
  1. Check your browser's permission settings
  2. Allow location access for this website
  3. Refresh the page and try again
  4. Or use the "Open Map" option instead

### Weather Not Showing
- **Problem**: Location not set or API error
- **Solution**:
  1. Make sure you completed location setup
  2. Check your internet connection
  3. Try refreshing the page
  4. Clear browser cache if still having issues

### Map Not Loading
- **Problem**: Map appears blank or frozen
- **Solution**:
  1. Wait a few seconds for map to load
  2. Check internet connection speed
  3. Try refreshing the page
  4. Use "Get Device Location" option instead

### Location Not Saving
- **Problem**: "Save Location" button doesn't work
- **Solution**:
  1. Make sure you clicked on the map to place pin
  2. Check your internet connection
  3. Try again or use device location option
  4. Contact support if problem persists

## Tips & Tricks

### 🎯 Getting Accurate Location
- **Device Location**: Most accurate if meter is near your phone/device
- **Map**: Zoom in (click + button) for precise placement
- **Trick**: Open map in full-screen mode for easier selection

### ⚡ Preparing for Thunderstorms
When status shows **"Alert"**:
- Unplug sensitive electrical equipment
- Close windows/doors
- Move away from metallic objects outdoors
- Move meter connection cable to safety

### 📱 Mobile Usage
- Works on all modern phones and tablets
- Geolocation works on mobile for quick setup
- Map works great on mobile for precise location selection
- Responsive design adapts to any screen size

### 🔄 Keeping Data Fresh
- Widget automatically refreshes every 10 minutes
- For immediate update, refresh your browser
- Weather data is always current when widget is visible

## Privacy & Security

### Your Location Data
- ✅ Your location is stored in your account
- ✅ Only used for weather fetching
- ✅ Not shared with anyone
- ✅ Can be changed anytime

### Browser Permissions
- Location permission is requested by your browser
- You can deny permission and use map option instead
- Permission can be changed in browser settings anytime

### Data Storage
- Location saved securely in database
- Weather data not stored (real-time only)
- All API calls encrypted over HTTPS

## Frequently Asked Questions

**Q: Why does weather show different data?**
A: Weather services update their data regularly, usually every 30 minutes to 1 hour.

**Q: Can I use for multiple meter locations?**
A: Currently set for one location. Update location anytime to track different meters.

**Q: What if my meter moves?**
A: Simply enable weather widget again and set new location through Enable button.

**Q: Does it work offline?**
A: No, weather widget requires internet connection to fetch data.

**Q: Why is temperature different from local weather app?**
A: Different weather services may use different nearby stations. Small differences are normal.

**Q: Can I choose metric or Fahrenheit?**
A: Currently shows Celsius (metric). More options coming in future updates.

**Q: How accurate is the risk calculation?**
A: Uses multiple weather factors for good accuracy, but weather is unpredictable. Always use common sense.

## Need Help?

- 📧 **Email Support**: support@smartmeter.local
- 📞 **Phone Support**: Available during business hours
- 💬 **Live Chat**: Check website for availability
- 📖 **Detailed Docs**: See WEATHER_WIDGET_README.md

---

**Version**: 1.0
**Last Updated**: February 2026
**Status**: Fully Functional ✅
