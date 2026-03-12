<?php
//session_start();
?>
<header class="site-header">
  <div class="header-inner container">
    <a class="brand" href="dashboard.php">Energix</a>

    <div class="header-actions">
      <!-- Account icon (checks login status) -->
      <a class="icon-btn" href="#" id="accountBtn" aria-label="Account">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
          <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5z" fill="#ffffff"/>
          <path d="M4 20c0-3.3137 2.6863-6 6-6h4c3.3137 0 6 2.6863 6 6v1H4v-1z" fill="#ffffff"/>
        </svg>
      </a>

      <!-- Home icon (redirects to dashboard if logged in else opens login) -->
      <a class="icon-btn" href="#" id="homeBtn" aria-label="Home">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
          <path d="M3 11.5L12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V11.5z" fill="#ffffff"/>
        </svg>
      </a>

      <!-- Notification icon -->
      <button id="notificationBtn" class="icon-btn" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
          <path d="M12 22c1.105 0 2-0.895 2-2h-4c0 1.105 0.895 2 2 2z" fill="#ffffff"/>
          <path d="M18 16v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-0.83-0.67-1.5-1.5-1.5s-1.5 0.67-1.5 1.5v0.68C7.64 5.36 6 7.93 6 11v5l-2 2v1h16v-1l-2-2z" fill="#ffffff"/>
        </svg>
        <span id="notificationBadge" class="notification-badge" style="display: none;">0</span>
      </button>

      <!-- Hamburger button opens side panel -->
      <button id="menuToggle" class="icon-btn" aria-label="Open menu" aria-expanded="false" aria-controls="sidePanel">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
          <rect x="3" y="6" width="18" height="2" rx="1" fill="#ffffff"/>
          <rect x="3" y="11" width="18" height="2" rx="1" fill="#ffffff"/>
          <rect x="3" y="16" width="18" height="2" rx="1" fill="#ffffff"/>
        </svg>
      </button>
    </div>
  </div>
</header>

<!-- Side panel + overlay -->
<aside id="sidePanel" class="side-panel" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
  <div class="side-panel-inner">
    <button id="sideClose" class="side-close" aria-label="Close menu">&times;</button>

    <nav class="side-nav" aria-label="Secondary">
      <ul>
        <li><a href="#" id="billingLink">Billing</a></li>
        <li><a href="analysis.php">Analysis</a></li>
        <li><a href="load_management.php" style="color: #667eea; font-weight: 600;">⚡ Load Management</a></li>
        <li><a href="settings.php">Settings</a></li>
        <li><a href="price.php">Pricing</a></li>
        <li><a href="index.php#about">About</a></li>
        <li><a href="index.php#contact">Contact</a></li>
      </ul>
    </nav>

    <div class="side-footer">
      <a class="logout-btn" href="logout.php">Logout</a>
    </div>
  </div>
</aside>
<div id="sideOverlay" class="side-overlay" tabindex="-1" aria-hidden="true"></div>

<!-- Notification Panel -->
<aside id="notificationPanel" class="notification-panel" role="dialog" aria-modal="true" aria-hidden="true" tabindex="-1">
  <div class="notification-panel-inner">
    <div class="notification-panel-header">
      <h2>Notifications</h2>
      <button id="notificationClose" class="notification-close" aria-label="Close notifications">&times;</button>
    </div>
    <div id="notificationsList" class="notifications-list">
      <!-- Notifications will be rendered here -->
      <div class="empty-notifications" style="text-align: center; padding: 2rem; color: #6b7280;">
        <p style="margin: 0;">No notifications yet</p>
      </div>
    </div>
  </div>
</aside>
<div id="notificationOverlay" class="notification-overlay" tabindex="-1" aria-hidden="true"></div>

<style>
/* Navbar & Professional Color Scheme */
:root{ 
  --nav-bg: #1e3a47; 
  --nav-contrast: #ffffff; 
  --panel-bg: #ffffff; 
  --accent: #00bcd4; 
  --accent-dark: #00838f;
  --muted: #6b7280; 
  --max: 1100px;
  --bg: #f0f7fa;
  --card: #ffffff;
}

.site-header{ 
  background: linear-gradient(135deg, var(--nav-bg) 0%, #2a4a56 100%);
  color: var(--nav-contrast); 
  position: sticky; 
  top: 0; 
  z-index: 1000; 
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  border-bottom: 2px solid var(--accent);
}

.container{ 
  max-width: var(--max); 
  margin: 0 auto; 
  padding: 0 1.25rem; 
}

.header-inner{ 
  display: flex; 
  align-items: center; 
  justify-content: space-between; 
  gap: 1rem; 
  height: 56px;
}

.brand{ 
  color: var(--nav-contrast); 
  text-decoration: none; 
  font-weight: 700; 
  font-size: 1.8rem; 
  display: inline-flex; 
  align-items: center; 
  gap: .5rem;
  letter-spacing: 0.5px;
}

.header-actions{ 
  display: flex; 
  gap: .5rem; 
  align-items: center; 
}

.icon-btn{ 
  display: inline-flex; 
  align-items: center; 
  justify-content: center; 
  width: 40px; 
  height: 40px; 
  border-radius: 8px; 
  background: transparent; 
  border: 0; 
  color: var(--nav-contrast); 
  cursor: pointer; 
  text-decoration: none;
  transition: all 0.2s ease;
  position: relative;
}

.icon-btn:hover{ 
  background: rgba(255, 255, 255, 0.12);
  transform: scale(1.05);
}

.icon-btn:active{
  background: rgba(255, 255, 255, 0.18);
}

/* Notification badge */
.notification-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  background: #ef4444;
  color: white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: 700;
  border: 2px solid var(--nav-bg);
}

/* Side panel */
.side-overlay{ 
  position: fixed; 
  inset: 0; 
  background: rgba(0, 0, 0, 0.5); 
  opacity: 0; 
  pointer-events: none; 
  transition: opacity 0.24s ease; 
  z-index: 999; 
}

.side-panel{ 
  position: fixed; 
  right: -360px; 
  top: 0; 
  height: 100%; 
  width: 320px; 
  max-width: 90vw; 
  background: var(--panel-bg); 
  box-shadow: -8px 0 24px rgba(0, 0, 0, 0.12); 
  transition: right 0.28s cubic-bezier(0.2, 0.9, 0.2, 1); 
  z-index: 1000; 
  display: flex; 
  flex-direction: column;
}

.side-panel-inner{ 
  padding: 1.5rem 1rem; 
  display: flex; 
  flex-direction: column; 
  gap: 1.5rem; 
  height: 100%;
}

.side-close{ 
  align-self: flex-end;
  font-size: 1.5rem; 
  background: transparent; 
  border: 0; 
  cursor: pointer; 
  color: #6b7280;
  padding: 0;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s ease;
}

.side-close:hover{
  color: var(--accent-dark);
}

.side-nav ul{ 
  list-style: none; 
  margin: 0; 
  padding: 0; 
  display: flex; 
  flex-direction: column; 
  gap: 0.5rem;
}

.side-nav a{ 
  display: block; 
  padding: 0.9rem 1rem; 
  border-radius: 8px; 
  text-decoration: none; 
  color: #1f2937; 
  font-weight: 600;
  font-size: 0.95rem;
  transition: all 0.2s ease;
  border-left: 3px solid transparent;
}

.side-nav a:hover{ 
  background: #f0f7fa; 
  color: var(--accent-dark);
  border-left-color: var(--accent);
  padding-left: 1.25rem;
}

.side-footer{ 
  margin-top: auto; 
  display: flex; 
  justify-content: center;
}

.logout-btn{ 
  display: inline-block; 
  padding: 0.7rem 1.5rem; 
  border-radius: 8px; 
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  color: #fff; 
  font-weight: 700; 
  text-decoration: none;
  font-size: 0.95rem;
  transition: all 0.2s ease;
  border: 0;
  cursor: pointer;
}

.logout-btn:hover{ 
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3);
}

/* Notification panel styles */
.notification-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.24s ease;
  z-index: 998;
}

.notification-panel {
  position: fixed;
  right: -360px;
  top: 0;
  height: 100%;
  width: 320px;
  max-width: 90vw;
  background: var(--panel-bg);
  box-shadow: -8px 0 24px rgba(0, 0, 0, 0.12);
  transition: right 0.28s cubic-bezier(0.2, 0.9, 0.2, 1);
  z-index: 999;
  display: flex;
  flex-direction: column;
}

.notification-panel-inner {
  padding: 1.5rem 0;
  display: flex;
  flex-direction: column;
  height: 100%;
}

.notification-panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 1rem 1rem 1rem;
  border-bottom: 2px solid #e5e7eb;
}

.notification-panel-header h2 {
  margin: 0;
  font-size: 1.2rem;
  color: #062a2f;
  font-weight: 700;
}

.notification-close {
  align-self: flex-end;
  font-size: 1.5rem;
  background: transparent;
  border: 0;
  cursor: pointer;
  color: #6b7280;
  padding: 0;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s ease;
}

.notification-close:hover {
  color: var(--accent-dark);
}

.notifications-list {
  flex: 1;
  overflow-y: auto;
  padding: 0;
}

.notification-item {
  padding: 1rem;
  border-bottom: 1px solid #f3f4f6;
  transition: all 0.2s ease;
  cursor: pointer;
  background: #ffffff;
}

.notification-item:hover {
  background: #f9fafb;
}

.notification-item-content {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.notification-item-title {
  font-weight: 600;
  color: #1f2937;
  font-size: 0.95rem;
  margin: 0;
}

.notification-item-message {
  font-size: 0.85rem;
  color: #6b7280;
  margin: 0;
}

.notification-item-time {
  font-size: 0.75rem;
  color: #9ca3af;
  margin: 0;
}

.empty-notifications {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100%;
  min-height: 200px;
  color: #9ca3af;
}

.empty-notifications p {
  margin: 0;
  font-size: 0.95rem;
}

/* open states */
.side-panel.open { right: 0; }
.notification-panel.open { right: 0; }
.side-overlay.open { opacity: 1; pointer-events: auto; }
.notification-overlay.open { opacity: 1; pointer-events: auto; }

/* Responsive */
@media (max-width: 640px){
  .header-inner { height: 52px; }
  .brand { font-size: 1.2rem; }
  .side-panel { width: 280px; }
  .notification-panel { width: 280px; }
}
</style>

<script>
(function(){
  const accountBtn = document.getElementById('accountBtn');
  const homeBtn = document.getElementById('homeBtn');
  const billingLink = document.getElementById('billingLink');
  const menuBtn = document.getElementById('menuToggle');
  const side = document.getElementById('sidePanel');
  const overlay = document.getElementById('sideOverlay');
  const closeBtn = document.getElementById('sideClose');

  // ============================================
  // NOTIFICATION SYSTEM
  // ============================================
  const notificationBtn = document.getElementById('notificationBtn');
  const notificationPanel = document.getElementById('notificationPanel');
  const notificationOverlay = document.getElementById('notificationOverlay');
  const notificationClose = document.getElementById('notificationClose');
  const notificationsList = document.getElementById('notificationsList');
  const notificationBadge = document.getElementById('notificationBadge');

  const NOTIFICATIONS_KEY = 'smartMeterNotifications';
  const NOTIFICATION_EXPIRY = 24 * 60 * 60 * 1000; // 24 hours in milliseconds

  // Initialize notifications on page load
  function initNotifications() {
    loadAndDisplayNotifications();
    checkNotificationPermission();
  }

  // Check and request notification permission
  async function checkNotificationPermission() {
    if (!('Notification' in window)) {
      console.log('Browser does not support notifications');
      return false;
    }

    if (Notification.permission === 'granted') {
      return true;
    }

    if (Notification.permission !== 'denied') {
      // Request permission when user clicks the button
      return false;
    }

    return false;
  }

  // Request notification permission from user
  async function requestNotificationPermission() {
    if (!('Notification' in window)) {
      alert('Your browser does not support notifications');
      return false;
    }

    if (Notification.permission === 'granted') {
      return true;
    }

    if (Notification.permission === 'denied') {
      alert('Notification permission was previously denied. Please enable it in browser settings.');
      return false;
    }

    // Request permission
    try {
      const permission = await Notification.requestPermission();
      return permission === 'granted';
    } catch (error) {
      console.error('Error requesting notification permission:', error);
      return false;
    }
  }

  // Add a new notification
  function addNotification(title, message) {
    const notifications = getNotifications();
    const notification = {
      id: Date.now(),
      title: title,
      message: message,
      timestamp: Date.now(),
      expiresAt: Date.now() + NOTIFICATION_EXPIRY
    };

    notifications.push(notification);
    localStorage.setItem(NOTIFICATIONS_KEY, JSON.stringify(notifications));

    loadAndDisplayNotifications();
    updateBadge();

    return notification;
  }

  // Get all valid notifications (not expired)
  function getNotifications() {
    try {
      const stored = localStorage.getItem(NOTIFICATIONS_KEY);
      const notifications = stored ? JSON.parse(stored) : [];
      const now = Date.now();

      // Filter out expired notifications
      const validNotifications = notifications.filter(n => n.expiresAt > now);

      // Remove expired notifications from storage
      if (validNotifications.length !== notifications.length) {
        localStorage.setItem(NOTIFICATIONS_KEY, JSON.stringify(validNotifications));
      }

      return validNotifications;
    } catch (error) {
      console.error('Error getting notifications:', error);
      return [];
    }
  }

  // Delete a notification
  function deleteNotification(id) {
    const notifications = getNotifications();
    const filtered = notifications.filter(n => n.id !== id);
    localStorage.setItem(NOTIFICATIONS_KEY, JSON.stringify(filtered));
    loadAndDisplayNotifications();
    updateBadge();
  }

  // Format time difference (e.g., "2 hours ago")
  function formatTimeAgo(timestamp) {
    const now = Date.now();
    const diff = now - timestamp;

    const seconds = Math.floor(diff / 1000);
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (seconds < 60) return 'just now';
    if (minutes < 60) return `${minutes}m ago`;
    if (hours < 24) return `${hours}h ago`;
    if (days < 7) return `${days}d ago`;

    // Format as date
    const date = new Date(timestamp);
    return date.toLocaleDateString();
  }

  // Load and display notifications
  function loadAndDisplayNotifications() {
    const notifications = getNotifications();

    if (notifications.length === 0) {
      notificationsList.innerHTML = '<div class="empty-notifications"><p>No notifications yet</p></div>';
      return;
    }

    notificationsList.innerHTML = '';

    // Sort by most recent first
    notifications.sort((a, b) => b.timestamp - a.timestamp);

    notifications.forEach(notif => {
      const item = document.createElement('div');
      item.className = 'notification-item';

      const timeAgo = formatTimeAgo(notif.timestamp);
      const expiresIn = Math.ceil((notif.expiresAt - Date.now()) / (60 * 60 * 1000)); // hours remaining

      item.innerHTML = `
        <div class="notification-item-content">
          <p class="notification-item-title">${escapeHtml(notif.title)}</p>
          <p class="notification-item-message">${escapeHtml(notif.message)}</p>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.5rem;">
            <p class="notification-item-time">${timeAgo}</p>
            <button class="notification-delete-btn" data-id="${notif.id}" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 1.2rem; padding: 0; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;">×</button>
          </div>
          ${expiresIn <= 2 ? `<p style="font-size: 0.75rem; color: #f59e0b; margin: 0.25rem 0 0 0;">Expires in ~${expiresIn}h</p>` : ''}
        </div>
      `;

      // Add delete handler
      const deleteBtn = item.querySelector('.notification-delete-btn');
      deleteBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        deleteNotification(parseInt(deleteBtn.dataset.id));
      });

      notificationsList.appendChild(item);
    });
  }

  // Update notification badge count
  function updateBadge() {
    const count = getNotifications().length;
    const badge = document.getElementById('notificationBadge');

    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : count;
      badge.style.display = 'flex';
    } else {
      badge.style.display = 'none';
    }
  }

  // HTML escape utility
  function escapeHtml(text) {
    const map = {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
  }

  // Open notification panel
  function openNotificationPanel() {
    notificationPanel.classList.add('open');
    notificationOverlay.classList.add('open');
    notificationPanel.setAttribute('aria-hidden', 'false');
    notificationBtn.setAttribute('aria-expanded', 'true');
  }

  // Close notification panel
  function closeNotificationPanel() {
    notificationPanel.classList.remove('open');
    notificationOverlay.classList.remove('open');
    notificationPanel.setAttribute('aria-hidden', 'true');
    notificationBtn.setAttribute('aria-expanded', 'false');
  }

  // Notification button click handler
  notificationBtn.addEventListener('click', async (e) => {
    e.preventDefault();

    // Check if notification panel is already open
    const isOpen = notificationPanel.classList.contains('open');

    if (isOpen) {
      closeNotificationPanel();
    } else {
      // Check permission before opening
      const hasPermission = await checkNotificationPermission();

      if (Notification.permission === 'default') {
        // Ask for permission
        const granted = await requestNotificationPermission();
        if (!granted) {
          alert('Notification permission is required to use this feature.');
          return;
        }
      }

      openNotificationPanel();
    }
  });

  // Close button handler
  notificationClose.addEventListener('click', closeNotificationPanel);

  // Overlay click handler
  notificationOverlay.addEventListener('click', closeNotificationPanel);

  // Prevent closing when clicking inside the panel
  notificationPanel.addEventListener('click', (e) => {
    if (e.target === notificationPanel) {
      closeNotificationPanel();
    }
  });

  // Expose notification functions globally for testing/external use
  window.smartMeterNotifications = {
    add: addNotification,
    get: getNotifications,
    delete: deleteNotification,
    clearAll: () => {
      localStorage.setItem(NOTIFICATIONS_KEY, JSON.stringify([]));
      loadAndDisplayNotifications();
      updateBadge();
    }
  };

  // Account button - check login status
  accountBtn.addEventListener('click', (e) => {
    e.preventDefault();
    
    // Check if user is logged in by fetching session status
    fetch('check_session.php')
      .then(response => response.json())
      .then(data => {
        if (data.logged_in) {
          // User is logged in - redirect to account page
          window.location.href = 'account.php';
        } else {
          // User is not logged in - redirect to index.php with login modal
          window.location.href = 'index.php?login=required';
        }
      })
      .catch(error => {
        console.error('Error checking session:', error);
        // On error, try to go to account anyway (server will redirect if not logged in)
        window.location.href = 'account.php';
      });
  });

  // Home button - go to dashboard if logged in, else open login modal
  if (homeBtn) {
    homeBtn.addEventListener('click', (e) => {
      e.preventDefault();
      fetch('check_session.php')
        .then(response => response.json())
        .then(data => {
          if (data.logged_in) {
            window.location.href = 'dashboard.php';
          } else {
            window.location.href = 'index.php?login=required';
          }
        })
        .catch(error => {
          console.error('Error checking session:', error);
          // Fallback: go to dashboard
          window.location.href = 'dashboard.php';
        });
    });
  }

  // Billing link - trigger data collection and redirect
  billingLink.addEventListener('click', (e) => {
    e.preventDefault();
    
    // Check if user is logged in first
    fetch('check_session.php')
      .then(response => response.json())
      .then(data => {
        if (data.logged_in) {
          // User is logged in - trigger Python data collection
          fetch('trigger_data_collection.php')
            .then(response => response.json())
            .then(result => {
              // Regardless of success/failure, redirect to billing page
              // The page will display whatever data is available
              window.location.href = 'billing.php';
            })
            .catch(error => {
              console.error('Error triggering data collection:', error);
              // On error, still go to billing page
              window.location.href = 'billing.php';
            });
        } else {
          // User is not logged in - redirect to index.php with login modal
          window.location.href = 'index.php?login=required';
        }
      })
      .catch(error => {
        console.error('Error checking session:', error);
        // On error, try to go to billing anyway (server will redirect if not logged in)
        window.location.href = 'billing.php';
      });
  });

  // Menu button functionality
  function openSide(){
    side.classList.add('open');
    overlay.classList.add('open');
    side.setAttribute('aria-hidden','false');
    menuBtn.setAttribute('aria-expanded','true');
    const firstLink = side.querySelector('.side-nav a');
    if(firstLink) firstLink.focus();
  }

  function closeSide(){
    side.classList.remove('open');
    overlay.classList.remove('open');
    side.setAttribute('aria-hidden','true');
    menuBtn.setAttribute('aria-expanded','false');
    menuBtn.focus();
  }

  menuBtn.addEventListener('click', () => {
    const isOpen = side.classList.contains('open');
    if(isOpen) closeSide(); else openSide();
  });

  overlay.addEventListener('click', closeSide);
  closeBtn.addEventListener('click', closeSide);

  document.addEventListener('keydown', (e) => {
    if(e.key === 'Escape' && side.classList.contains('open')) closeSide();
    if(e.key === 'Escape' && notificationPanel.classList.contains('open')) closeNotificationPanel();
  });

  // Initialize notifications when page loads
  initNotifications();
})();
</script>