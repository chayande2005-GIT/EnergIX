# Smart Load Management - API Documentation

## Base URL
```
http://localhost/Smart_Meter/manage_load.php
```

## Authentication
All requests require active session with `$_SESSION['user_id']` set.

---

## Endpoints

### 1. Initialize Load Management
**Setup** the system for a user (called automatically on first visit)

**Request:**
```
GET /manage_load.php?action=init_setup
```

**Response:**
```json
{
  "success": true,
  "message": "Load management initialized"
}
```

---

### 2. Device Management

#### 2.1 Get All Devices
```
GET /manage_load.php?action=get_devices
```

**Response:**
```json
{
  "devices": [
    {
      "id": 1,
      "user_id": 5,
      "device_name": "Air Conditioner",
      "device_type": "AC",
      "power_rating": "2000.00",
      "priority_level": 4,
      "is_controllable": 1,
      "created_at": "2026-02-26 10:30:00"
    },
    {
      "id": 2,
      "user_id": 5,
      "device_name": "Water Heater",
      "device_type": "Geyser",
      "power_rating": "3000.00",
      "priority_level": 5,
      "is_controllable": 1,
      "created_at": "2026-02-26 10:32:00"
    }
  ]
}
```

---

#### 2.2 Add Device
```
POST /manage_load.php?action=add_device
Content-Type: application/json

{
  "device_name": "Air Conditioner",
  "device_type": "AC",
  "power_rating": 2000,
  "priority_level": 4,
  "is_controllable": 1
}
```

**Response (Success):**
```json
{
  "success": true,
  "device_id": 15
}
```

**Response (Error):**
```json
{
  "error": "Invalid input"
}
```

**Parameters:**
| Field | Type | Required | Range | Default |
|-------|------|----------|-------|---------|
| device_name | String | Yes | 1-255 chars | - |
| device_type | String | Yes | See list below | - |
| power_rating | Float | Yes | > 0 | - |
| priority_level | Integer | No | 1-5 | 5 |
| is_controllable | Boolean | No | 0-1 | 1 |

**Device Types:**
```
AC, Heater, Refrigerator, Water Pump, Washing Machine,
Geyser, Lights, Fan, TV, Microwave, Other
```

---

#### 2.3 Update Device
```
POST /manage_load.php?action=update_device
Content-Type: application/json

{
  "device_id": 15,
  "priority_level": 3,
  "is_controllable": 1
}
```

**Response:**
```json
{
  "success": true
}
```

---

#### 2.4 Delete Device
```
POST /manage_load.php?action=delete_device
Content-Type: application/json

{
  "device_id": 15
}
```

**Response:**
```json
{
  "success": true
}
```

---

### 3. Peak Hour Configuration

#### 3.1 Get Peak Configuration
```
GET /manage_load.php?action=get_peak_config
```

**Response:**
```json
{
  "id": 1,
  "user_id": 5,
  "peak_start_hour": 18,
  "peak_end_hour": 22,
  "consumption_threshold": "5000.00",
  "enable_auto_shaving": 1,
  "enable_notifications": 1,
  "created_at": "2026-02-26 10:00:00"
}
```

---

#### 3.2 Update Peak Configuration
```
POST /manage_load.php?action=update_peak_config
Content-Type: application/json

{
  "peak_start_hour": 18,
  "peak_end_hour": 22,
  "consumption_threshold": 5000,
  "enable_auto_shaving": 1,
  "enable_notifications": 1
}
```

**Response:**
```json
{
  "success": true
}
```

**Parameters:**
| Field | Type | Range | Default |
|-------|------|-------|---------|
| peak_start_hour | Integer | 0-23 | 18 |
| peak_end_hour | Integer | 0-23 | 22 |
| consumption_threshold | Float | > 0 | 5000 |
| enable_auto_shaving | Boolean | 0-1 | 1 |
| enable_notifications | Boolean | 0-1 | 1 |

---

### 4. Tariff Configuration

#### 4.1 Get Tariff Config
```
GET /manage_load.php?action=get_tariff
```

**Response:**
```json
{
  "id": 1,
  "user_id": 5,
  "normal_rate": "6.50",
  "peak_rate": "8.50",
  "off_peak_rate": "4.00",
  "peak_start_hour": 18,
  "peak_end_hour": 22,
  "updated_at": "2026-02-26 10:00:00"
}
```

---

#### 4.2 Set Tariff Config
```
POST /manage_load.php?action=set_tariff
Content-Type: application/json

{
  "normal_rate": 6.50,
  "peak_rate": 8.50,
  "off_peak_rate": 4.00
}
```

**Response:**
```json
{
  "success": true
}
```

**Parameters:**
| Field | Type | Default |
|-------|------|---------|
| normal_rate | Float | 6.50 |
| peak_rate | Float | 8.50 |
| off_peak_rate | Float | 4.00 |

---

### 5. AI Recommendations (Gemini API)

#### 5.1 Get AI Recommendations
Analyzes devices and consumption, returns AI-powered recommendations from Gemini

```
POST /manage_load.php?action=get_ai_recommendations
Content-Type: application/json

{
  "current_consumption": 4500
}
```

**Response (Success):**
```json
{
  "raw_response": "Full Gemini response text...",
  "analysis": "Your AC and Geyser consume 70% of peak energy...",
  "priority_shaving_list": [
    {
      "device_name": "Geyser",
      "device_type": "Water Heater",
      "action": "disconnect",
      "reduction_percentage": 100,
      "reason": "Can be scheduled off-peak"
    },
    {
      "device_name": "AC Unit",
      "device_type": "AC",
      "action": "reduce",
      "reduction_percentage": 50,
      "reason": "Use eco mode or increase temperature"
    }
  ],
  "estimated_monthly_savings": 960.00,
  "confidence_score": 0.85,
  "tips": [
    "Heat water during 11 PM - 6 AM",
    "Use AC eco mode during peak hours",
    "Use ceiling fan as supplement"
  ],
  "implementation_steps": [
    "Schedule water heater for off-peak times",
    "Switch AC to eco mode at 6 PM",
    "Use fans during peak hours"
  ]
}
```

**Response (Error):**
```json
{
  "error": "Failed to get recommendations",
  "details": {
    "error": "API request failed"
  }
}
```

---

### 6. Load Shaving

#### 6.1 Apply Load Shaving
Manually reduce or disconnect a device

```
POST /manage_load.php?action=apply_shaving
Content-Type: application/json

{
  "device_id": 5,
  "action": "reduce",
  "reduction_percentage": 50,
  "ai_triggered": 0
}
```

**Response:**
```json
{
  "success": true,
  "power_reduction": 1000
}
```

**Parameters:**
| Field | Type | Required | Values |
|-------|------|----------|--------|
| device_id | Integer | Yes | - |
| action | String | No | reduce, disconnect, schedule |
| reduction_percentage | Integer | No | 0-100 |
| ai_triggered | Boolean | No | 0-1 |

---

### 7. History & Analytics

#### 7.1 Get Load Management History
```
GET /manage_load.php?action=get_history&days=30
```

**Response:**
```json
{
  "history": [
    {
      "id": 42,
      "user_id": 5,
      "device_id": 5,
      "device_name": "Air Conditioner",
      "device_type": "AC",
      "action_type": "reduce",
      "action_value": "1000.00",
      "previous_power": "2000.00",
      "new_power": "1000.00",
      "ai_triggered": 0,
      "money_saved": "13.33",
      "created_at": "2026-02-26 18:05:00"
    },
    {
      "id": 41,
      "user_id": 5,
      "device_id": 6,
      "device_name": "Water Heater",
      "device_type": "Geyser",
      "action_type": "disconnect",
      "action_value": "3000.00",
      "previous_power": "3000.00",
      "new_power": "0.00",
      "ai_triggered": 1,
      "money_saved": "40.00",
      "created_at": "2026-02-26 18:00:00"
    }
  ]
}
```

**Parameters:**
| Field | Type | Default |
|-------|------|---------|
| days | Integer | 30 |

---

#### 7.2 Get Monthly Savings
```
GET /manage_load.php?action=get_savings
```

**Response:**
```json
{
  "daily_savings": [
    {
      "total_savings": "53.33",
      "total_actions": 2,
      "avg_reduction": "2000.00",
      "date": "2026-02-26"
    },
    {
      "total_savings": "68.00",
      "total_actions": 3,
      "avg_reduction": "2666.67",
      "date": "2026-02-25"
    }
  ],
  "total_monthly_savings": 960.00
}
```

---

### 8. Dashboard Data

#### 8.1 Get Dashboard Overview
```
GET /manage_load.php?action=get_dashboard_data
```

**Response:**
```json
{
  "device_count": 8,
  "peak_config": {
    "id": 1,
    "user_id": 5,
    "peak_start_hour": 18,
    "peak_end_hour": 22,
    "consumption_threshold": "5000.00",
    "enable_auto_shaving": 1,
    "enable_notifications": 1,
    "created_at": "2026-02-26 10:00:00"
  },
  "latest_recommendation": {
    "id": 3,
    "user_id": 5,
    "recommendation_text": "{...}",
    "current_consumption": "4500.00",
    "threshold": "5000.00",
    "confidence_score": "0.85",
    "suggested_actions": "[...]",
    "estimated_savings": "960.00",
    "is_accepted": 0,
    "created_at": "2026-02-26 18:00:00"
  },
  "monthly_savings": 960.00,
  "is_peak_hour": true
}
```

---

## Error Responses

### 401 Unauthorized
```json
{
  "error": "Unauthorized"
}
```
**Cause:** User not logged in

### 400 Bad Request
```json
{
  "error": "Invalid action"
}
```
**Cause:** Invalid action parameter or missing required fields

### 403 Forbidden
```json
{
  "error": "Device not found"
}
```
**Cause:** Device doesn't belong to user or doesn't exist

### 500 Internal Server Error
```json
{
  "error": "Failed to get recommendations",
  "details": {...}
}
```
**Cause:** Gemini API error or server-side issue

---

## Rate Limits

- **Gemini API calls:** Max 60 per minute (Google's limit)
- **Device operations:** No limit
- **History queries:** No limit

---

## Example Request Flow

### Complete Setup Example

**1. Initialize:**
```bash
curl -X GET "http://localhost/Smart_Meter/manage_load.php?action=init_setup"
```

**2. Add Device:**
```bash
curl -X POST "http://localhost/Smart_Meter/manage_load.php?action=add_device" \
  -H "Content-Type: application/json" \
  -d '{
    "device_name": "AC Unit",
    "device_type": "AC",
    "power_rating": 2000,
    "priority_level": 4,
    "is_controllable": 1
  }'
```

**3. Configure Peak Hours:**
```bash
curl -X POST "http://localhost/Smart_Meter/manage_load.php?action=update_peak_config" \
  -H "Content-Type: application/json" \
  -d '{
    "peak_start_hour": 18,
    "peak_end_hour": 22,
    "consumption_threshold": 5000,
    "enable_auto_shaving": 1
  }'
```

**4. Set Tariff:**
```bash
curl -X POST "http://localhost/Smart_Meter/manage_load.php?action=set_tariff" \
  -H "Content-Type: application/json" \
  -d '{
    "normal_rate": 6.50,
    "peak_rate": 8.50,
    "off_peak_rate": 4.00
  }'
```

**5. Get Recommendations:**
```bash
curl -X POST "http://localhost/Smart_Meter/manage_load.php?action=get_ai_recommendations" \
  -H "Content-Type: application/json" \
  -d '{
    "current_consumption": 4500
  }'
```

**6. Apply Shaving:**
```bash
curl -X POST "http://localhost/Smart_Meter/manage_load.php?action=apply_shaving" \
  -H "Content-Type: application/json" \
  -d '{
    "device_id": 1,
    "action": "reduce",
    "reduction_percentage": 50,
    "ai_triggered": 1
  }'
```

---

## Request/Response Headers

**All requests should include:**
```
Content-Type: application/json
```

**All responses include:**
```
Content-Type: application/json
```

---

## Data Types

| Type | Format | Example |
|------|--------|---------|
| Integer | Whole number | 42 |
| Float | Decimal | 1500.50 |
| Boolean | 0 or 1 | 1 |
| String | Text | "AC Unit" |
| Timestamp | YYYY-MM-DD HH:MM:SS | 2026-02-26 18:30:00 |

---

## Performance Notes

- Device operations: < 100ms
- History queries: < 200ms
- Gemini API calls: 3-10 seconds
- Dashboard data: < 300ms

---

**Version:** 1.0  
**Last Updated:** February 26, 2026
