# Smart Load Management / Peak Shaving System
## Implementation Guide & Setup Instructions

---

## 📋 Overview

The **Smart Load Management / Peak Shaving** system is a powerful AI-driven solution that uses **Google Gemini API** to intelligently manage your home's electrical loads during peak hours, helping you:

✅ **Save Money** - Avoid expensive peak-hour electricity surcharges  
✅ **Optimize Consumption** - AI recommends which devices to reduce/disconnect  
✅ **Maintain Comfort** - Prioritizes essential devices, suggests alternatives  
✅ **Track Savings** - Monitor monthly savings and consumption patterns  

---

## 🚀 Installation & Setup

### Step 1: Database Initialization

Run the SQL migration to create all required tables:

```bash
mysql -u root -h 127.0.0.1 -P 3308 smart_meter < load_management_schema.sql
```

**Tables Created:**
- `devices` - Store your home devices
- `peak_hour_config` - Configure peak hours & thresholds
- `load_shaving_schedule` - Track scheduled load reductions
- `ai_recommendations` - Store AI suggestions from Gemini
- `load_management_history` - Audit trail of all actions
- `tariff_config` - Electricity rate settings

### Step 2: Python Dependencies

Install required Python packages:

```bash
pip install requests
```

The system uses:
- **requests** - For Gemini API calls
- **json** - Built-in JSON parsing

### Step 3: Verify Gemini API Key

The API key is already configured in `load_management_config.php`:

```php
define('GEMINI_API_KEY', 'AIzaSyDxvFRiGX6jhR4b1UHpmCJy8IluzMrZlmg');
```

---

## 📁 Project Structure

```
├── load_management.php              # Main UI/Dashboard
├── manage_load.php                  # API Endpoints
├── ai_load_management.py            # Gemini AI Integration
├── load_management_config.php       # Configuration & Constants
├── load_management_schema.sql       # Database Schema
├── navbar_registered.php            # Updated Navigation (includes link)
└── style/
    └── (CSS handled inline in load_management.php)
```

---

## 🎯 Features Implemented

### 1. Device Management
- ✅ Add/Edit/Delete home devices
- ✅ Set device power ratings (Watts)
- ✅ Priority levels (1=Critical, 5=Non-Essential)
- ✅ Controllability settings
- ✅ Device type categorization

```php
Device Types Supported:
- Air Conditioner (2000W, Priority 4)
- Heater (3000W, Priority 4)
- Refrigerator (200W, Priority 2)
- Water Pump (1500W, Priority 3)
- Washing Machine (1500W, Priority 4)
- Water Heater/Geyser (3000W, Priority 5)
- Lights (60W, Priority 2)
- Fan (75W, Priority 3)
- TV (150W, Priority 4)
- Microwave (1400W, Priority 4)
- Other Custom Devices
```

### 2. Peak Hour Configuration
- ✅ Custom peak hour ranges (e.g., 18:00-22:00)
- ✅ Consumption threshold alerts (e.g., 5000W)
- ✅ Auto load shaving enable/disable
- ✅ Notification preferences
- ✅ Real-time peak hour status indicator

### 3. Electricity Tariff Management
- ✅ Normal hour rates (₹/kWh)
- ✅ Peak hour rates (₹/kWh) 
- ✅ Off-peak rates (₹/kWh)
- ✅ Customizable based on your provider

**Default Rates:**
```
Normal Rate:    ₹6.50/kWh
Peak Rate:      ₹8.50/kWh
Off-Peak Rate:  ₹4.00/kWh
```

### 4. AI-Powered Recommendations (Gemini API)

The system analyzes:
- Current power consumption
- Device priorities & power ratings
- Peak hour rates vs normal rates
- Consumption thresholds

**Gemini provides:**
- ✅ Breakdown of which devices consume most power
- ✅ Prioritized list of devices to reduce/disconnect
- ✅ Estimated monthly savings (₹)
- ✅ Practical energy-saving tips
- ✅ Implementation steps

### 5. Automated Load Shaving
- ✅ Manually apply or auto-trigger load reductions
- ✅ Reduce device power (0-100%)
- ✅ Schedule load reductions
- ✅ Track all actions with timestamps
- ✅ Calculate money saved per action

### 6. Dashboard & Statistics
- ✅ Monthly savings widget
- ✅ Device count overview
- ✅ Peak hour status indicator
- ✅ Recent actions history
- ✅ Real-time peak hour alerts

### 7. History & Analytics
- ✅ Complete audit trail (last 30 days)
- ✅ Per-device action history
- ✅ Calculate daily/weekly/monthly savings
- ✅ Filter by date and device
- ✅ Exportable reports

---

## 🌐 API Endpoints

All endpoints are in `manage_load.php`:

### Device Management
```
GET  /manage_load.php?action=get_devices
POST /manage_load.php?action=add_device
POST /manage_load.php?action=update_device
POST /manage_load.php?action=delete_device
```

### Peak Hour Configuration
```
GET  /manage_load.php?action=get_peak_config
POST /manage_load.php?action=update_peak_config
```

### Tariff Settings
```
GET  /manage_load.php?action=get_tariff
POST /manage_load.php?action=set_tariff
```

### AI Recommendations
```
POST /manage_load.php?action=get_ai_recommendations
```

### Load Shaving & History
```
POST /manage_load.php?action=apply_shaving
GET  /manage_load.php?action=get_history?days=30
GET  /manage_load.php?action=get_savings
```

### Dashboard
```
GET /manage_load.php?action=get_dashboard_data
```

---

## 💻 Usage Guide

### Accessing Load Management

1. **Login to your dashboard**
2. **Click "⚡ Load Management"** in the sidebar navigation
3. **You'll see the Smart Load Management dashboard**

### Adding a Device

1. Click **"+ Add Device"** button
2. Fill in:
   - Device Name (e.g., "Air Conditioner")
   - Device Type (from dropdown)
   - Power Rating in Watts
   - Priority Level (1-5)
   - Check if device is controllable
3. Click **"Add Device"**

### Configuring Peak Hours

1. Set **Peak Start Hour** (0-23)
2. Set **Peak End Hour** (0-23)
3. Set **Consumption Threshold** (watts)
4. Toggle **Auto Load Shaving**
5. Toggle **Enable Notifications**
6. Click **"Save Configuration"**

**Example for India (BESCOM):**
```
Peak Hours: 18:00 - 22:00 (Evening)
Threshold: 5000W
Auto Shaving: Enabled
Notifications: Enabled
```

### Getting AI Recommendations

1. Click **"🧠 AI Suggestions"** button
2. System will analyze your devices and consumption
3. Gemini API will provide:
   - Analysis of power consumption patterns
   - Specific device recommendations
   - **Estimated monthly savings (₹)**
   - Practical tips to maintain comfort
   - Step-by-step implementation guide

### Applying Load Shaving

**Manual Method:**
1. Click on a device in the list
2. Click **"Reduce"** or **"Disconnect"**
3. Choose reduction percentage

**Auto Method:**
1. Enable "Auto Load Shaving" in configuration
2. System automatically applies when threshold is exceeded
3. Review actions in "Recent Load Management Actions"

---

## 💰 How Savings Are Calculated

### Example Scenario

**Home Setup:**
- AC: 2000W (Priority 4 - Non-essential)
- Geyser: 3000W (Priority 5 - Non-essential)
- Refrigerator: 200W (Priority 2 - Essential)
- Other loads: 500W

**Electricity Rates:**
- Normal: ₹6.50/kWh
- Peak: ₹8.50/kWh
- Difference: ₹2.00/kWh

**AI Recommendation (During Peak Hours):**
- Reduce AC by 50% (1000W saved)
- Turn off Geyser (3000W saved)
- Keep Refrigerator running

**Peak Hours:** 18:00-22:00 (4 hours)

**Calculation:**
```
Total Power Saved: 4000W = 4kW
Energy Saved per Day: 4kW × 4 hours = 16 kWh
Energy Saved per Month: 16 kWh × 30 days = 480 kWh
Cost Difference (Peak vs Normal): ₹2.00/kWh
Monthly Savings: 480 kWh × ₹2.00 = ₹960
```

---

## 📊 Dashboard Widgets

### 1. Monthly Savings Card
Shows total money saved in the current month through load management

### 2. Devices Connected Card
Total number of devices registered in the system

### 3. Peak Hours Card
Displays configured peak hour range (e.g., 18:00-22:00)

### 4. Current Status Card
Real-time indicator:
- 🟢 **OFF-PEAK** - Normal rates apply
- 🟡 **PEAK HOUR** - Premium rates, consider shaving

### 5. Your Devices Section
- List of all registered devices
- Power ratings and priority levels
- Edit/Delete buttons for each device

### 6. Peak Hour Configuration
- Set custom peak hours
- Configure consumption threshold
- Toggle auto shaving
- Toggle notifications

### 7. AI Recommendations Section
- Triggered on-demand or auto-scheduled
- Shows Gemini analysis
- Lists devices to reduce/disconnect
- Displays estimated monthly savings
- Provides practical tips

### 8. Recent Actions History
- Last 7 days of load management actions
- Timestamp for each action
- Device name and action type
- Power reduction values

---

## 🔌 Integration with Gemini API

### How It Works

1. **User clicks "AI Suggestions"**
2. System gathers:
   - All registered devices (names, power, priority)
   - Current consumption data
   - Peak hour configuration
   - Electricity rates
3. **Python script (`ai_load_management.py`) builds prompt**
4. **Sends to Gemini API** via HTTPS
5. **Gemini analyzes** and returns recommendations
6. **Results stored** in `ai_recommendations` table
7. **UI displays** formatted recommendations

### Prompt Structure

```text
You are an expert energy management AI...

CURRENT SITUATION:
- Current Consumption: 4500W
- Threshold: 5000W
- Peak Rate: ₹8.50/kWh
- Peak Hours: 18:00-22:00

AVAILABLE DEVICES:
- AC Unit: 2000W, Priority 4, Controllable
- Geyser: 3000W, Priority 5, Controllable
- Refrigerator: 200W, Priority 2, Fixed
...

TASK:
Analyze and provide recommendations in JSON format including:
1. Power consumption analysis
2. Prioritized device list for shaving
3. Estimated monthly savings
4. Practical tips
```

### Response Format

```json
{
  "analysis": "Your AC and Geyser are the major consumers...",
  "priority_shaving_list": [
    {
      "device_name": "Geyser",
      "device_type": "Water Heater",
      "action": "disconnect",
      "reduction_percentage": 100,
      "reason": "Non-essential, can be scheduled off-peak"
    },
    {
      "device_name": "AC Unit",
      "device_type": "AC",
      "action": "reduce",
      "reduction_percentage": 50,
      "reason": "Set to eco mode or increase temperature"
    }
  ],
  "estimated_monthly_savings": 960,
  "tips": [
    "Use AC in eco mode during peak hours",
    "Schedule water heating for off-peak times",
    "Turn off lights when not in use"
  ]
}
```

---

## 🔐 Security Notes

✅ **API Key Security:** Stored in `load_management_config.php` (server-side only)  
✅ **Session Validation:** All endpoints check `$_SESSION['user_id']`  
✅ **Data Isolation:** Users only see their own devices and recommendations  
✅ **HTTPS:** Gemini API uses secure HTTPS connections  

---

## 📱 Responsive Design

The load management system is fully responsive:
- ✅ Desktop (1400px+) - Two-column layout
- ✅ Tablet (1024px) - Single column
- ✅ Mobile (768px) - Optimized touch interface

---

## 🐛 Troubleshooting

### Issue: "API request failed"
**Solution:** 
- Check Gemini API key is valid
- Verify internet connectivity
- Check if Python has `requests` module installed

### Issue: "No devices added"
**Solution:**
- Click "+ Add Device" to register devices
- You must add devices before getting recommendations

### Issue: Savings not calculated
**Solution:**
- Set electricity rates in Settings modal
- Configure peak hours correctly
- Ensure devices have power ratings set

### Issue: Peak hour status not updating
**Solution:**
- Clear browser cache
- Refresh the page (F5)
- Check system time is correct

---

## 📈 Best Practices

### For Maximum Savings:
1. **Add all your home devices** (even if not controllable)
2. **Set accurate power ratings** (check device documentation)
3. **Prioritize devices correctly** (essential vs non-essential)
4. **Use AI recommendations** regularly (run weekly)
5. **Schedule geysers/heaters** to charge during off-peak

### Device Priority Guidelines:
```
Priority 1 (Critical):
- Refrigerator, Medical devices, Security systems

Priority 2 (Essential):
- Lights, Essential fans, Water pumps

Priority 3 (Important):
- Water pump, Essential cooling/heating

Priority 4 (Moderate):
- AC, TV, Washing machine

Priority 5 (Non-Essential):
- Geyser, Extra lights, Non-essential heating
```

### Tariff Settings:
- Contact your electricity provider for accurate rates
- Update monthly if rates change
- Use default rates as placeholder

---

## 📞 Support

For issues or questions:
1. Check this documentation
2. Review the troubleshooting section
3. Contact your electricity provider for tariff details
4. Check Gemini API status: https://cloud.google.com/status

---

## 📄 Database Schema Summary

### devices
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- device_name VARCHAR(255)
- device_type VARCHAR(100)
- power_rating DECIMAL(10,2)
- priority_level INT
- is_controllable BOOLEAN
- created_at TIMESTAMP
```

### peak_hour_config
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY, UNIQUE)
- peak_start_hour INT
- peak_end_hour INT
- consumption_threshold DECIMAL(10,2)
- enable_auto_shaving BOOLEAN
- enable_notifications BOOLEAN
- created_at TIMESTAMP
```

### tariff_config
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY, UNIQUE)
- normal_rate DECIMAL(10,4)
- peak_rate DECIMAL(10,4)
- off_peak_rate DECIMAL(10,4)
- updated_at TIMESTAMP
```

### ai_recommendations
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- recommendation_text LONGTEXT
- current_consumption DECIMAL(10,2)
- threshold DECIMAL(10,2)
- confidence_score DECIMAL(3,2)
- suggested_actions JSON
- estimated_savings DECIMAL(10,2)
- is_accepted BOOLEAN
- created_at TIMESTAMP
```

### load_management_history
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- device_id (FOREIGN KEY)
- action_type VARCHAR(50)
- action_value DECIMAL(10,2)
- previous_power DECIMAL(10,2)
- new_power DECIMAL(10,2)
- ai_triggered BOOLEAN
- money_saved DECIMAL(10,2)
- created_at TIMESTAMP
```

---

**Version:** 1.0  
**Last Updated:** February 26, 2026  
**Status:** ✅ Production Ready
