# Smart Load Management - Quick Start Guide

## 🚀 Get Started in 5 Minutes

### Step 1: Initialize Database (2 min)
```bash
mysql -u root -h 127.0.0.1 -P 3308 smart_meter < load_management_schema.sql
```

### Step 2: Ensure Python Dependencies (1 min)
```bash
pip install requests
```

### Step 3: Navigate to Load Management
1. Login to dashboard
2. Click **"⚡ Load Management"** in sidebar
3. You're all set!

---

## ⚡ First-Time Setup

### 1. Add Your Devices
```
Click: "+ Add Device"

Example Device 1:
- Name: Air Conditioner
- Type: AC
- Power: 2000W
- Priority: 4 (Moderate)
- Controllable: ✓

Example Device 2:
- Name: Water Heater
- Type: Geyser
- Power: 3000W
- Priority: 5 (Non-Essential)
- Controllable: ✓

Repeat for all major appliances
```

### 2. Configure Peak Hours
```
Settings section:
- Peak Start: 18 (6 PM)
- Peak End: 22 (10 PM)
- Threshold: 5000W
- Auto Shaving: ✓ Enable
- Notifications: ✓ Enable
```

### 3. Set Electricity Rates
```
Click: Settings (gear icon)

Enter your rates (or use defaults):
- Normal: ₹6.50/kWh
- Peak: ₹8.50/kWh
- Off-Peak: ₹4.00/kWh
```

### 4. Get AI Recommendations
```
Click: "🧠 AI Suggestions"

It will show:
✅ Power consumption analysis
✅ Devices to reduce/disconnect
✅ Estimated monthly savings (₹)
✅ Practical tips
✅ Implementation steps
```

---

## 💡 Example Workflow

### Scenario: Peak Hours (6 PM - 10 PM)

**Status:** 🟡 PEAK HOUR - Premium rates apply

**System automatically (if enabled):**
1. Analyzes current consumption
2. Compares against threshold (5000W)
3. If over threshold:
   - Reduces AC by 50%
   - Turns off water heater
   - Keeps refrigerator running

**You save:** ~₹20-30 per peak hour period

**Monthly savings:** ~₹600-900

---

## 📊 Dashboard Overview

```
┌─────────────────────────────────────┐
│  Monthly Savings: ₹960   │ Devices: 8    │
│  Peak Hours: 18:00-22:00 │ Status: ON    │
└─────────────────────────────────────┘

Your Devices                Peak Hour Config
┌──────────────────┐       ┌────────────────┐
│ AC Unit (2000W)  │       │ Peak Start: 18 │
│ Edit | Delete    │       │ Peak End: 22   │
│                  │       │ Threshold: 5000W
│ Geyser (3000W)   │       │ Auto: ON ✓     │
│ Edit | Delete    │       │ Alerts: ON ✓   │
│                  │       │ [Save Config]  │
│ Fridge (200W)    │       │                │
│ Edit | Delete    │       │                │
└──────────────────┘       └────────────────┘

Recent Actions
├─ Reduced AC by 50% (5 mins ago)
├─ Disabled Geyser (2 hours ago)
└─ Restored AC (1 hour ago)
```

---

## 🤖 Understanding AI Recommendations

### What Gemini Analyzes:
- ✅ Your device power ratings
- ✅ Device priorities (critical vs non-essential)
- ✅ Current consumption pattern
- ✅ Peak hour rates vs normal rates
- ✅ Time of day and peak window

### What You Get Back:
```
ANALYSIS:
  "Your AC and Geyser consume 70% of peak-hour energy.
   By reducing both during 6-10 PM, you can save ₹960/month
   while maintaining comfort via alternative methods."

ACTIONS (Prioritized):
  1. Disable Geyser (3000W) - Reason: Schedule off-peak
  2. Reduce AC 50% (1000W) - Reason: Use eco mode
  3. Keep Refrigerator - Reason: Essential 24/7

MONTHLY SAVINGS: ₹960

TIPS:
  • Heat water during 11 PM - 6 AM
  • Use AC eco mode or increase temp by 2°C
  • Use ceiling fan as supplement
```

---

## 💰 How Much Can You Save?

### Monthly Savings Formula:
```
Power Saved (kW) × Peak Hours/Day × 30 Days × Rate Difference (₹/kWh)
```

### Example Calculations:

**Scenario 1: Minimal Shaving**
```
Devices reduced: Geyser only (3kW)
Peak hours: 4 hours (6-10 PM)
Savings: 3 × 4 × 30 × ₹2 = ₹720/month
```

**Scenario 2: Moderate Shaving**
```
Devices: Geyser (3kW) + AC 50% (1kW)
Peak hours: 4 hours
Savings: 4 × 4 × 30 × ₹2 = ₹960/month
```

**Scenario 3: Aggressive Shaving**
```
Devices: Geyser (3kW) + AC 75% (1.5kW) + Water Pump off (1.5kW)
Peak hours: 4 hours
Savings: 6 × 4 × 30 × ₹2 = ₹1440/month
```

---

## 🔄 Load Shaving Actions

### Available Actions:
```
1. REDUCE - Lower power to percentage (e.g., AC to 50%)
2. DISCONNECT - Turn off completely (e.g., Geyser)
3. SCHEDULE - Turn on/off at specific times
```

### Applying Manually:
```
Device: Air Conditioner
Current: 2000W
Action: Reduce
Percentage: 50%
New Power: 1000W
Saves: ₹1.33/hour during peak
```

### Automatic Shaving:
```
When consumption > threshold (5000W):
✓ System checks device priorities
✓ Reduces non-essential loads first
✓ Maintains essential devices (Fridge, Lights)
✓ Logs action in history
✓ Updates monthly savings
```

---

## 📱 Mobile Usage

Load Management is fully responsive:

```
Landscape (Desktop):
[Devices] [Configuration]

Portrait (Mobile):
[Devices]
[Configuration]
```

All buttons and forms work on:
✅ Desktop (1400px+)
✅ Tablets (1000px)
✅ Mobile (320px+)

---

## ⚙️ Settings Reference

### Peak Hour Configuration
| Setting | Default | Range | Impact |
|---------|---------|-------|--------|
| Peak Start | 18 (6 PM) | 0-23 | When premium rates apply |
| Peak End | 22 (10 PM) | 0-23 | End of premium period |
| Threshold | 5000W | 1000-∞ | Auto-shaving trigger |
| Auto Shaving | ON | ON/OFF | Auto reduction |
| Notifications | ON | ON/OFF | Alert generation |

### Tariff Rates (India Example)
| Period | Rate | Notes |
|--------|------|-------|
| Normal | ₹6.50/kWh | Most hours |
| Peak | ₹8.50/kWh | 6 PM - 10 PM |
| Off-Peak | ₹4.00/kWh | 11 PM - 6 AM |

---

## 🎯 Optimization Tips

### For Maximum Savings:
1. **Schedule heating loads off-peak**
   - Geyser: 11 PM - 6 AM
   - Water pump: 5 AM - 7 AM

2. **Use alternatives during peak**
   - AC → Fans + open windows
   - Light → Natural daylight + LED bulbs
   - Heating → Thermal storage

3. **Run AI suggestions weekly**
   - Consumption patterns change
   - Get updated recommendations

4. **Monitor peak hour status**
   - Watch the dashboard
   - Adjust manually if needed
   - Test different reduction levels

5. **Set accurate device specs**
   - Check power ratings
   - Update device priorities
   - Mark non-controllable items

---

## 🆘 Quick Troubleshooting

| Problem | Solution |
|---------|----------|
| No devices showing | Click "+ Add Device" and add appliances |
| AI suggestions slow | Wait 30 seconds, check internet |
| Savings not updating | Set tariff rates in Settings |
| Peak status wrong | Check system time and config |
| API error | Verify internet, check API key |

---

## 📞 Quick Links

📖 **Full Documentation:** See `LOAD_MANAGEMENT_GUIDE.md`  
🌐 **Gemini API Status:** https://cloud.google.com/status  
💳 **Your Electricity Provider:** Get accurate rates  
⚙️ **System Settings:** Click gear icon in header  

---

## ✅ Verification Checklist

Before using the system, ensure:

- [ ] Database tables created (`load_management_schema.sql` imported)
- [ ] Python `requests` module installed
- [ ] At least 2-3 devices added
- [ ] Peak hours configured correctly
- [ ] Electricity rates entered
- [ ] Internet connection available
- [ ] Gemini API reachable

---

**Ready to start saving?** 🚀

Click **"⚡ Load Management"** in your dashboard and begin!

---

**Version:** 1.0 | **Updated:** February 26, 2026 | **Status:** Ready to Use ✅
