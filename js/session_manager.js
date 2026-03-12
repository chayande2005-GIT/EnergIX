/**
 * session_manager.js - Frontend session persistence and tab synchronization
 * Handles: Token storage, auto-login, tab single-tab enforcement, session expiration
 */

class SessionManager {
    constructor() {
        this.TOKEN_KEY = 'smartmeter_session_token';
        this.BROWSER_ID_KEY = 'smartmeter_browser_id';
        this.EXPIRES_AT_KEY = 'smartmeter_expires_at';
        this.LAST_CHECK_KEY = 'smartmeter_last_check';
        this.SESSION_CHECK_INTERVAL = 60000; // Check every 60 seconds

        // Use BroadcastChannel for real-time cross-tab communication
        try {
            this.broadcastChannel = new BroadcastChannel('smartmeter_session');
            this.broadcastChannel.onmessage = (event) => this.handleBroadcastMessage(event);
        } catch (e) {
            console.warn('BroadcastChannel not supported, using storage events');
            this.broadcastChannel = null;
        }

        this.initializeSessionManagement();
    }

    /**
     * Initialize session management on page load
     */
    initializeSessionManagement() {
        // Listen for storage changes from other tabs
        window.addEventListener('storage', (e) => this.handleStorageChange(e));

        // Check session status on page load
        this.checkAndRestoreSession();

        // Periodic session validation
        setInterval(() => this.validateSession(), this.SESSION_CHECK_INTERVAL);

        // Cleanup expired token data
        this.cleanupExpiredTokenData();
    }

    /**
     * Handle broadcast messages from other tabs
     */
    handleBroadcastMessage(event) {
        const { type, action, token, browser_id } = event.data;

        if (type === 'SESSION_ACTION') {
            if (action === 'LOGIN') {
                // Another tab logged in
                if (token && browser_id) {
                    const currentBrowserId = this.getBrowserId();
                    if (currentBrowserId !== browser_id) {
                        // Different browser ID (same browser, different tab)
                        // Close this tab or log out
                        console.warn('Another tab logged in. Closing this tab.');
                        this.handleConflictingTab(browser_id);
                    }
                }
            } else if (action === 'LOGOUT') {
                // Another tab logged out
                this.clearSessionData();
                this.redirectToLogin();
            }
        }
    }

    /**
     * Handle storage changes from other tabs
     */
    handleStorageChange(e) {
        if (e.key === this.TOKEN_KEY) {
            if (e.newValue && !e.oldValue) {
                // Token was set in another tab (login)
                const newToken = e.newValue;
                const currentBrowserId = this.getBrowserId();

                // If from same browser_id, we're in same browser (different tab)
                if (currentBrowserId === this.getBrowserId()) {
                    console.warn('Another tab logged in from this browser. Enforcing single-tab policy.');
                    this.handleConflictingTab(currentBrowserId);
                }
            } else if (!e.newValue && e.oldValue) {
                // Token was cleared in another tab (logout)
                this.clearSessionData();
            }
        }
    }

    /**
     * Get or create unique browser ID
     */
    getBrowserId() {
        let browserId = localStorage.getItem(this.BROWSER_ID_KEY);
        if (!browserId) {
            browserId = this.generateBrowserId();
            localStorage.setItem(this.BROWSER_ID_KEY, browserId);
        }
        return browserId;
    }

    /**
     * Generate unique browser ID using hardware fingerprinting
     */
    generateBrowserId() {
        const nav = window.navigator;
        const screen_info = window.screen.width + 'x' + window.screen.height + window.screen.colorDepth;
        const timezone = new Date().getTimezoneOffset();
        const fingerprint = screen_info + timezone + nav.language + nav.hardwareConcurrency;

        // Simple hash function
        let hash = 0;
        for (let i = 0; i < fingerprint.length; i++) {
            const char = fingerprint.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash;
        }

        return 'browser_' + Math.abs(hash).toString(36);
    }

    /**
     * Store session token and metadata with fixed expiration time
     */
    storeSessionToken(token, expiresInSeconds, browserId) {
        const now = Date.now();
        const expiresAt = now + (expiresInSeconds * 1000); // Fixed expiration time

        localStorage.setItem(this.TOKEN_KEY, token);
        localStorage.setItem(this.EXPIRES_AT_KEY, expiresAt.toString()); // Fixed expiration time
        localStorage.setItem(this.BROWSER_ID_KEY, browserId);

        // Notify other tabs of login
        this.broadcastSessionAction('LOGIN', { token, browser_id: browserId });
    }

    /**
     * Retrieve session token
     */
    getSessionToken() {
        return localStorage.getItem(this.TOKEN_KEY);
    }

    /**
     * Check if token is expired (based on fixed expiration time)
     */
    isTokenExpired() {
        const expiresAt = localStorage.getItem(this.EXPIRES_AT_KEY);
        if (!expiresAt) return true;

        return Date.now() >= parseInt(expiresAt);
    }

    /**
     * Get time until token expiration (in seconds)
     */
    getTokenTimeRemaining() {
        const expiresAt = localStorage.getItem(this.EXPIRES_AT_KEY);
        if (!expiresAt) return null;

        const remaining = parseInt(expiresAt) - Date.now();
        return remaining > 0 ? Math.floor(remaining / 1000) : 0;
    }

    /**
     * Check and restore session from token
     */
    async checkAndRestoreSession() {
        const token = this.getSessionToken();

        if (!token) {
            return false;
        }

        if (this.isTokenExpired()) {
            this.clearSessionData();
            return false;
        }

        // Validate token with server
        try {
            const response = await fetch('check_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'token=' + encodeURIComponent(token)
            });

            const data = await response.json();

            if (data.logged_in) {
                // Session is valid
                return true;
            } else if (data.expired) {
                // Token expired on server
                this.clearSessionData();
                this.showSessionExpiredNotification();
                return false;
            }
        } catch (error) {
            console.error('Error checking session:', error);
        }

        return false;
    }

    /**
     * Validate session periodically
     */
    async validateSession() {
        const token = this.getSessionToken();
        if (!token) return false;

        if (this.isTokenExpired()) {
            this.clearSessionData();
            return false;
        }

        // Optional: Validate with server periodically
        const lastCheck = localStorage.getItem(this.LAST_CHECK_KEY);
        const now = Date.now();

        if (lastCheck && (now - parseInt(lastCheck)) < 300000) {
            // Last check was less than 5 minutes ago, skip
            return true;
        }

        try {
            const response = await fetch('check_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'token=' + encodeURIComponent(token)
            });

            const data = await response.json();
            localStorage.setItem(this.LAST_CHECK_KEY, now.toString());

            if (!data.logged_in) {
                this.clearSessionData();
                return false;
            }
            return true;
        } catch (error) {
            console.error('Error validating session:', error);
            return true; // Assume valid if can't reach server
        }
    }

    /**
     * Clear all session data
     */
    clearSessionData() {
        localStorage.removeItem(this.TOKEN_KEY);
        localStorage.removeItem(this.EXPIRES_AT_KEY);
        localStorage.removeItem(this.LAST_CHECK_KEY);
        // Keep BROWSER_ID_KEY - it's permanent for this browser
    }

    /**
     * Handle conflicting tab login
     */
    handleConflictingTab(newBrowserId) {
        const message = 'You logged in from another tab in this browser. ' +
                       'Only one login tab is allowed per browser.';

        this.showAlert(message, 'warning');

        // Option: Automatically close this tab or redirect to login
        setTimeout(() => {
            // Redirect to login page instead of closing (better UX)
            window.location.href = 'index.php?session_conflict=true';
        }, 2000);
    }

    /**
     * Broadcast session action to other tabs
     */
    broadcastSessionAction(action, data) {
        const message = {
            type: 'SESSION_ACTION',
            action: action,
            ...data,
            timestamp: Date.now()
        };

        if (this.broadcastChannel) {
            this.broadcastChannel.postMessage(message);
        }
    }

    /**
     * Perform logout - clear token and notify server
     */
    async logout() {
        const token = this.getSessionToken();

        // Notify server to invalidate token
        try {
            await fetch('logout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'token=' + encodeURIComponent(token)
            });
        } catch (error) {
            console.error('Error during logout:', error);
        }

        // Clear local session data
        this.clearSessionData();

        // Broadcast logout to other tabs
        this.broadcastSessionAction('LOGOUT', {});

        // Redirect to login
        this.redirectToLogin();
    }

    /**
     * Redirect to login page
     */
    redirectToLogin() {
        window.location.href = 'index.php?login_required=true';
    }

    /**
     * Show session expired notification
     */
    showSessionExpiredNotification() {
        this.showAlert('Your session has expired. Please login again.', 'error');
        setTimeout(() => {
            this.redirectToLogin();
        }, 3000);
    }

    /**
     * Show alert message
     */
    showAlert(message, type = 'info') {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background-color: ${type === 'error' ? '#f8d7da' : type === 'warning' ? '#fff3cd' : '#d1ecf1'};
            color: ${type === 'error' ? '#721c24' : type === 'warning' ? '#856404' : '#0c5460'};
            border: 1px solid ${type === 'error' ? '#f5c6cb' : type === 'warning' ? '#ffeaa7' : '#bee5eb'};
            border-radius: 4px;
            z-index: 9999;
            max-width: 400px;
        `;
        alertDiv.textContent = message;
        document.body.appendChild(alertDiv);

        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }

    /**
     * Cleanup expired token data from localStorage
     */
    cleanupExpiredTokenData() {
        const expiresAt = localStorage.getItem(this.EXPIRES_AT_KEY);
        if (expiresAt && parseInt(expiresAt) < Date.now()) {
            this.clearSessionData();
        }
    }

    /**
     * Get session info useful for debugging
     */
    getSessionInfo() {
        return {
            hasToken: !!this.getSessionToken(),
            isExpired: this.isTokenExpired(),
            timeRemaining: this.getTokenTimeRemaining(),
            browserId: this.getBrowserId(),
            expirationBasis: 'fixed 1 hour from login'
        };
    }
}

// Initialize session manager when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.sessionManager = new SessionManager();
});
