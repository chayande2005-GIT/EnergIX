# Energy Chat Quick Start - 5 Minutes

## Installation (Copy-Paste)

### 1. Create Database Tables (1 minute)

Login to phpMyAdmin and run this SQL:

```sql
CREATE TABLE IF NOT EXISTS energy_chat_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_message TEXT NOT NULL,
    ai_response LONGTEXT,
    insight_level ENUM('low', 'moderate', 'high') DEFAULT 'moderate',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS energy_chat_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    message_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 2. Update Dashboard (2 minutes)

Open `dashboard.php` and find the closing `</body>` tag.

**Before `</body>`, add:**

```php
<?php include 'energy_chat_widget.php'; ?>
```

**Example location in dashboard.php:**

```php
        </div> <!-- end of modal -->
    </div> <!-- end of main content -->
    <?php include 'energy_chat_widget.php'; ?>  <!-- ADD THIS LINE -->
</body>
</html>
```

### 3. Verify Files (1 minute)

Check these files exist in your Smart_Meter folder:

```
✓ energy_chat_api.php           (Created)
✓ ai_energy_chat.py             (Already exists from Phase 2)
✓ energy_chat_widget.php        (Created)
✓ energy_chat_schema.sql        (Created)
✓ style/energy_chat.css         (Created)
✓ js/energy_chat.js             (Created)
```

### 4. Test (1 minute)

1. Login to dashboard: http://localhost/Smart_Meter/dashboard.php
2. Look for **💬 button** in bottom-right corner
3. Click it and ask: "Why is my energy high?"
4. You should get an AI response powered by Gemini

## What You Just Installed

### 💬 Floating Chat Button
- Appears in bottom-right of all pages a logged-in user visits
- Purple gradient design matching Load Management
- Click to open chat popup

### 📊 Energy Insight Widget  
- Shows on dashboard with current energy summary
- Displays alerts about high consumption
- Suggests saving tips
- Links to "Ask AI" and "Full Report"

### 🤖 AI Chat Interface
- Natural language questions: "Why is my bill high?"
- Real-time Gemini API responses
- Persistent chat history
- Typing indicators and loading states
- Responsive design (mobile-friendly)

### 💾 Cloud Storage
- Stores all chat history in database
- User-isolated (can't see others' chats)
- Searchable and retrievable

## How It Works

1. **You ask:** "Why is my energy bill higher this month?"
2. **Frontend sends:** Question + current energy data to `energy_chat_api.php`
3. **API fetches:** Your consumption data from database
4. **Python script:** Sends data + question to Google Gemini API
5. **Gemini responds:** With detailed analysis in natural language
6. **Response displays:** In chat popup with recommendations
7. **History saves:** Automatically for future reference

## API Endpoints (for developers)

```
GET  /energy_chat_api.php?action=get_energy_summary    → Current consumption
GET  /energy_chat_api.php?action=get_insights           → Widget data
GET  /energy_chat_api.php?action=get_chat_history       → Chat history
POST /energy_chat_api.php?action=chat                   → Send message
GET  /energy_chat_api.php?action=analyze_consumption    → 7-day trend
```

## Example Questions to Ask

1. "Why is my energy higher this week?"
2. "What can I do to reduce my bill?"
3. "Which device uses the most power?"
4. "What are the peak hours?"
5. "When should I use heavy appliances?"
6. "Show me my consumption trend"
7. "How much will I pay this month?"
8. "Why did my usage jump yesterday?"

## Customization

### Change Chat Button Color

Edit `style/energy_chat.css`:

```css
.energy-chat-button {
    background: linear-gradient(135deg, #ff6b6b 0%, #ff0000 100%);
    /* Red colors instead of purple */
}
```

### Change Chat Popup Size

```css
.energy-chat-popup {
    width: 450px;  /* Wider */
    max-height: 700px;  /* Taller */
}
```

### Change Widget Position

Edit `js/energy_chat.js`, in `loadInsightWidget()` function:

```javascript
// Change this:
const dashboardElement = document.querySelector('.stats-container');

// To find a different element (e.g., right sidebar)
const dashboardElement = document.querySelector('.sidebar-right');
```

## Troubleshooting

| Problem | Solution |
|---------|----------|
| No 💬 button | Run SQL schema, refresh page |
| "Unauthorized" error | Verify you're logged in |
| No AI response | Check Python installed: `python --version` |
| Widget not on dashboard | Add include line to dashboard.php |
| Chat not saving | Verify database tables exist |

## Integration with Load Management

Both features now work together:

```
Dashboard
├── ⚡ Load Management (from Phase 2)
│   └── Device management, peak shaving, AI recommendations
│
└── 🔋 Energy Chat (NEW - Phase 3)
    ├── 💬 Chat button & widget
    ├── 📊 Energy insight card
    └── AI-powered Q&A
```

Users can:
1. Get load management recommendations (automatic)
2. Ask detailed questions about their energy (chatbot)
3. Both systems share the same data!

## What's Next?

The system is now ready to:
- ✅ Handle multiple users simultaneously
- ✅ Scale with database (stores all chat history)
- ✅ Integrate with existing Load Management
- ✅ Provide 24/7 AI energy consultation
- ✅ Generate insights from consumption patterns

## Real Example

**Dashboard shows:**
```
┌─ Energy Insights Widget ────────────────┐
│ 📈 Trend: INCREASING                   │
│ Today's Avg: 18.5 kWh                  │
│ Est. Monthly: ₹2,950                   │
│ ⚠️ Alert: High consumption             │
│ [💬 Ask AI] [📈 Full Report]           │
└────────────────────────────────────────┘
```

**User clicks💬 Ask AI, then types:**
```
"Why is my AC using so much power?"
```

**AI responds:**
```
"Your AC is running 8+ hours daily during peak hours (18:00-22:00) 
when rates are highest at ₹8.50/kWh. If you shift heavy usage 
to off-peak hours (22:00-6:00) at ₹4.00/kWh, you could save 
₹300-400 monthly. Try pre-cooling before peak hours."
```

**Chat history grows:**
- User questions are stored
- Recommendations are stored
- Usage patterns are analyzed
- System learns over time

## Files Created in Phase 3

| File | Lines | Purpose |
|------|-------|---------|
| energy_chat_api.php | 400+ | API endpoints |
| ai_energy_chat.py | 240 | (Already created) |
| energy_chat_schema.sql | 50 | Database tables |
| energy_chat.css | 400+ | Styling |
| energy_chat.js | 350+ | Frontend logic |
| energy_chat_widget.php | 10 | Include file |
| ENERGY_CHAT_GUIDE.md | 400+ | Full documentation |
| ENERGY_CHAT_QUICKSTART.md | This file | Quick setup |

**Total:** ~1,850 lines of production code

---

**Setup complete!** 🎉

Your Smart Meter now has AI-powered energy chat. Users can ask questions about their energy and get intelligent responses from Google Gemini.

For detailed documentation: See `ENERGY_CHAT_GUIDE.md`
