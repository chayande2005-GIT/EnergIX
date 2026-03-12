# Persistent Session Implementation Guide

## Overview

This implementation enables:
- ✅ **Session Persistence** - User stays logged in when browser closes
- ✅ **Fixed 1-Hour Expiration** - Session expires exactly 1 hour after login
- ✅ **Immediate Logout** - Session expires immediately when user logs out
- ✅ **Single-Tab Policy** - Only one logged-in tab allowed per browser
- ✅ **Tab Synchronization** - Logout synced across all tabs
- ✅ **Auto-Login** - User auto-logs in if browser reopened within 1 hour
- ✅ **Independent Sessions** - Different browsers have different sessions

---

## Installation Steps

### Step 1: Create Session Tokens Table

Execute the SQL migration to create the `session_tokens` table:

```sql
-- Run this SQL in your MySQL database
CREATE TABLE IF NOT EXISTS session_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    browser_id VARCHAR(255) NOT NULL COMMENT 'Unique identifier for browser',
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL COMMENT '1 hour from login',
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_tokens (user_id),
    INDEX idx_token (token),
    INDEX idx_expires_at (expires_at),
    INDEX idx_browser_user (user_id, browser_id),
    CONSTRAINT unique_active_token_per_browser UNIQUE (user_id, browser_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Alternative:** Use the provided migration file:
```bash
mysql -u [username] -p [database_name] < migrations/001_create_session_tokens.sql
```

---

### Step 2: Verify New Files Are Created

Ensure these files exist in your project:

- **Backend:**
  - ✅ `session_token_manager.php` - Token management class
  - ✅ `migrations/001_create_session_tokens.sql` - Database schema

- **Frontend:**
  - ✅ `js/session_manager.js` - Frontend session handling

---

### Step 3: Verify Updated Files

These files were updated with new functionality:

- **Backend:**
  - ✅ `verify_login_otp.php` - Now generates persistent tokens
  - ✅ `check_session.php` - Now validates tokens on page load
  - ✅ `logout.php` - Now invalidates all tokens

- **Frontend:**
  - ✅ `navbar.php` - Includes session_manager.js and passes browser_id

---

## How It Works

### User Login Flow

```
1. User logs in with email/password
2. OTP verification screen appears
3. User enters OTP
4. Backend (verify_login_otp.php):
   - Creates persistent session token
   - Sets expiration = NOW + 1 HOUR (fixed time)
   - Returns token to frontend
5. Frontend (navbar.php + session_manager.js):
   - Stores token in localStorage
   - Stores expiration timestamp
   - Broadcasts login to other tabs via BroadcastChannel
6. User redirected to dashboard
```

### Fixed 1-Hour Expiration

```
TIMER STARTS at login:
  Time: 0:00 - User logs in
  - Token created with expires_at = NOW + 1 hour
  - Token stored in localStorage

AFTER 45 MINUTES:
  - Session still valid
  - Token NOT extended
  - Existing expiration time remains the same

AFTER 1 HOUR (EXACTLY):
  - Token expires (fixed time reached)
  - Session automatically invalid
  - User automatically logged out

RESULT:
  → Session ALWAYS expires after exactly 1 hour from login
  → Regardless of user activity
  → Cannot be extended by using the app
```

### Browser Close & Reopen

```
SCENARIO 1 - Reopen Within 1 Hour:
  1. Time: 0:30 - User closes browser
  2. localStorage persists token + expiration time
  3. Time: 0:45 - User reopens browser
  4. Frontend checks: "Is now (0:45) < expiration (1:00)?"
  5. YES → User is auto-logged in to dashboard ✅

SCENARIO 2 - Reopen After 1 Hour:
  1. Time: 0:30 - User closes browser
  2. localStorage persists token + expiration time
  3. Time: 1:15 - User reopens browser (after 1 hour)
  4. Frontend checks: "Is now (1:15) < expiration (1:00)?"
  5. NO → Session expired → User redirected to login ❌
  6. User MUST login again
```

### Immediate Logout

```
1. User clicks "Logout" button
2. Frontend calls logout.php immediately
3. Backend (logout.php):
   - Invalidates token in database
   - Destroys PHP session
4. Frontend clears localStorage
5. Broadcasts LOGOUT event to other tabs
6. All tabs redirect to login page
7. Session is GONE → User NOT auto-logged in even if reopened
```

### Single-Tab Enforcement

```
1. User logged in on Tab A
2. User opens same app in Tab B
3. Frontend detects new login from Browser ID
4. Shows warning: "You logged in from another tab"
5. Closes Tab B and redirects to login (or closes tab)
6. Only Tab A remains logged in
```

### Different Browsers, Different Sessions

```
CHROME:
  - Login at 2:00 PM
  - Token expires at 3:00 PM

FIREFOX (Same Computer):
  - Login at 2:15 PM
  - Token expires at 3:15 PM
  - Completely independent from Chrome

EDGE:
  - Can login at SAME TIME as Chrome
  - Has its own separate token/session
  - Sessions don't interfere with each other
```

---

## Configuration

### Change Token Expiration Duration

**Backend (PHP):** To change from 1 hour to something else, edit `session_token_manager.php`:

```php
// Line 8 - change the seconds value (currently 3600 = 1 hour)
private $token_expiry_seconds = 3600;  // Change to desired seconds
// Examples:
// 900 = 15 minutes
// 1800 = 30 minutes
// 3600 = 1 hour (default)
// 7200 = 2 hours
// 86400 = 24 hours
```

**Update in 2 Places:**
1. `session_token_manager.php` - Backend token generation
2. Frontend automatically uses the `expires_in_seconds` returned from backend

### Important Note

The frontend stores the **fixed expiration timestamp** from the backend, so you only need to change the backend value. The frontend will automatically use whatever expiration time the backend provides.

---

## Features Explained

### BroadcastChannel API

- Real-time communication between tabs in the same browser
- Allows instant logout across all tabs
- Fallback to storage events if not supported

### localStorage vs sessionStorage

- **Chosen: localStorage** - Persists even when browser closes
- Survives browser restarts (within token expiration)
- Automatically cleared after token expires

### Browser ID

- Unique fingerprint per browser based on:
  - Screen resolution + color depth
  - Timezone offset
  - Language preference
  - Hardware concurrency
- Used to enforce single-tab policy

### Token Expiration

- Tokens expire 1 hour after generation
- Expired tokens are marked inactive in database
- Cleanup of expired tokens can be automated via cron job

---

## Database Cleanup (Optional but Recommended)

To clean up expired tokens periodically, create a cron job:

```php
<?php
// cleanup_tokens.php
require_once 'connect.php';
require_once 'session_token_manager.php';

$token_manager = new SessionTokenManager($conn);
$token_manager->cleanupExpiredTokens();

echo "Token cleanup completed";
?>
```

Run via cron (daily):
```bash
0 0 * * * php /path/to/cleanup_tokens.php
```

---

## Security Considerations

✅ **What's Secure:**
- Tokens are 64-character random hex strings
- Tokens stored in MySQL (not exposed to users)
- Tokens validated on every session check
- HTTPS recommended (not enforced here)

⚠️ **What You Should Consider:**
1. **HTTPS Only** - Deploy on HTTPS in production
2. **Secure Cookies** - Add HttpOnly, Secure, SameSite flags if needed
3. **Token Refresh** - Consider implementing token refresh mechanism
4. **Device Fingerprinting** - Browser ID is basic; consider stronger fingerprinting
5. **Rate Limiting** - Add rate limiting on login endpoints
6. **IP Whitelist** - Optional: Store and validate IP addresses

---

## Browser Compatibility

| Feature | Chrome | Firefox | Safari | Edge |
|---------|--------|---------|--------|------|
| localStorage | ✅ | ✅ | ✅ | ✅ |
| BroadcastChannel | ✅ | ✅ | ⚠️ Limited | ✅ |
| Storage Events | ✅ | ✅ | ✅ | ✅ |

*BroadcastChannel fallback to storage events for older browsers*

---

## Testing Checklist

- [ ] **Test 1: Normal Login**
  - [ ] Login with credentials
  - [ ] Verify token stored in localStorage
  - [ ] Verify redirected to dashboard

- [ ] **Test 2: Browser Close & Reopen (Within 1 Hour)**
  - [ ] Login at time 0:00
  - [ ] Close browser at 0:30
  - [ ] Reopen browser at 0:45 (within 1 hour)
  - [ ] Verify automatically logged in to dashboard ✅

- [ ] **Test 3: Browser Reopen After 1 Hour**
  - [ ] Login at time 0:00
  - [ ] Close browser at 0:30
  - [ ] Wait (or skip forward time) until AFTER 1:00 (1 hour passed)
  - [ ] Reopen browser and try to access dashboard
  - [ ] Verify redirected to login (session expired) ❌
  - [ ] Must login again to access

- [ ] **Test 4: Fixed 1-Hour Expiration**
  - [ ] Login and keep browser open
  - [ ] After 45 minutes: Page still works (session valid) ✅
  - [ ] After 1 hour: Refresh page → Redirected to login ❌
  - [ ] Verify session expires at exactly 1 hour (not extended)

- [ ] **Test 5: Immediate Logout**
  - [ ] Login and open in 2+ tabs
  - [ ] Logout from Tab 1
  - [ ] Verify Tab 1 redirected to login
  - [ ] Verify Tab 2 ALSO redirected to login (broadcast works)
  - [ ] Verify localStorage cleared
  - [ ] Try to manually access dashboard → Redirected to login

- [ ] **Test 6: Single-Tab Enforcement**
  - [ ] Login on Tab A
  - [ ] Open app in Tab B
  - [ ] Verify Tab B shows conflict warning
  - [ ] Verify Tab B redirected to login
  - [ ] Verify only Tab A remains logged in

- [ ] **Test 7: Different Browsers**
  - [ ] Login in Chrome at time X
  - [ ] Login in Firefox at time X+5min
  - [ ] Both sessions have different tokens
  - [ ] Chrome expires at X+1 hour
  - [ ] Firefox expires at X+1 hour+5 minutes
  - [ ] Sessions don't interfere
  - [ ] Can be logged in on both simultaneously ✅

---

## Troubleshooting

### "Session expired" message immediately after login

**Cause:** Database time mismatch
**Solution:** Ensure server time is synchronized with NTP

### Logout doesn't sync across tabs

**Cause:** BroadcastChannel not supported in your browser
**Solution:** Update browser, or rely on storage events fallback

### Multiple tabs can stay logged in

**Cause:** Browser ID generation inconsistent
**Solution:** Check if localStorage is working properly

### Token not generated during login

**Cause:** Database table not created
**Solution:** Run the SQL migration from Step 1

---

## Advanced: How Fixed 1-Hour Expiration Works

### Fixed Expiration Logic

**Backend - Token Generation:**
```php
$generated_at = NOW
$expires_at = NOW + 3600 seconds (1 hour)
// This timestamp is FIXED and never changes
```

**Backend - Token Validation:**
```php
if (CURRENT_TIME > expires_at) {
    // Token is expired → Mark as inactive
    return ['valid' => false, 'expired' => true]
} else {
    // Token is still valid → Return remaining time
    return ['valid' => true, 'expires_in' => expires_at - CURRENT_TIME]
}
```

**Frontend - Fixed Expiration Tracking:**
```javascript
login_time = NOW (ms)
expiration_time = login_time + (3600 * 1000)  // Fixed timestamp
// Token is valid until this exact moment in time
```

### Why Not Activity-Based?

| Aspect | Fixed 1-Hour | Activity-Based |
|--------|-------------|-----------------|
| **Complexity** | Simple ✅ | Complex |
| **Predictability** | Always 1 hour from login ✅ | Extends on activity |
| **Security** | Forced re-auth every hour | Session can last forever if active |
| **UX** | User knows when to expect logout ✅ | Surprise logouts if inactive |
| **Implementation** | No activity tracking | Requires activity monitoring |

### Timeline Example

```
14:00 - User logs in
         expires_at = 15:00

14:30 - User using app continuously
         Token still valid (expires at 15:00)
         Expiration NOT extended

14:59 - User still active
         Token still valid (expires in 1 minute)
         Can still work

15:00 - EXACTLY at expiration
         Token is now INVALID
         User automatically logged out

15:01 - If user tries to access dashboard
         Token validation fails
         Redirected to login page
```

---

## Support

For issues or questions:
1. Check browser console for errors (F12)
2. Verify database table was created successfully
3. Check error logs: `php error_log`
4. Verify file permissions: `chmod 644` for PHP files

---

Last Updated: 2026-02-28
Version: 1.0
