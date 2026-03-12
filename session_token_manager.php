<?php
// session_token_manager.php - Manages persistent session tokens

require_once 'connect.php';

class SessionTokenManager {
    private $conn;
    private $token_expiry_seconds = 3600; // Fixed 1 hour from login

    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }

    /**
     * Generate a unique token and store it in database
     * @param int $user_id
     * @param string $browser_id Unique browser identifier
     * @return array ['token' => string, 'expires_at' => timestamp, 'success' => bool, 'error' => string]
     */
    public function generateToken($user_id, $browser_id) {
        try {
            // Generate secure random token
            $token = bin2hex(random_bytes(32));

            // Calculate fixed expiration time (1 hour from now)
            $created_at = date('Y-m-d H:i:s');
            $expires_at = date('Y-m-d H:i:s', strtotime("+1 hour"));

            // Get client IP and User Agent
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            // Invalidate previous tokens for this browser (single tab per browser policy)
            $this->invalidateOldTokens($user_id, $browser_id);

            // Insert new token
            $stmt = $this->conn->prepare("
                INSERT INTO session_tokens
                (user_id, token, browser_id, ip_address, user_agent, created_at, expires_at, last_activity, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, TRUE)
            ");

            // last_activity set to created_at (not used for expiration, but for tracking)
            $stmt->bind_param("isssssss", $user_id, $token, $browser_id, $ip_address, $user_agent, $created_at, $expires_at, $created_at);

            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'token' => $token,
                    'expires_at' => strtotime($expires_at),
                    'expires_in_seconds' => $this->token_expiry_seconds
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Failed to generate token: ' . $stmt->error
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Token generation error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Validate token and check fixed expiration time
     * @param string $token
     * @param int $user_id Optional - for additional security
     * @return array ['valid' => bool, 'user_id' => int, 'expired' => bool, 'error' => string]
     */
    public function validateToken($token, $user_id = null) {
        try {
            $stmt = $this->conn->prepare("
                SELECT user_id, expires_at
                FROM session_tokens
                WHERE token = ? AND is_active = TRUE
                LIMIT 1
            ");

            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                return [
                    'valid' => false,
                    'error' => 'Invalid token'
                ];
            }

            $row = $result->fetch_assoc();
            $expires_at_time = strtotime($row['expires_at']);
            $current_time = time();

            // Check if token has expired (fixed 1-hour expiration time)
            if ($current_time > $expires_at_time) {
                // Mark as inactive
                $this->invalidateToken($token);
                return [
                    'valid' => false,
                    'expired' => true,
                    'error' => 'Token expired'
                ];
            }

            // Verify user_id if provided
            if ($user_id && (int)$row['user_id'] !== (int)$user_id) {
                return [
                    'valid' => false,
                    'error' => 'Token user mismatch'
                ];
            }

            // Token is valid - calculate time remaining
            $time_remaining = $expires_at_time - $current_time;

            return [
                'valid' => true,
                'user_id' => (int)$row['user_id'],
                'expires_at' => $expires_at_time,
                'expires_in_seconds' => $time_remaining
            ];
        } catch (Exception $e) {
            return [
                'valid' => false,
                'error' => 'Token validation error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Invalidate a specific token
     * @param string $token
     * @return bool
     */
    public function invalidateToken($token) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE session_tokens
                SET is_active = FALSE
                WHERE token = ?
            ");

            $stmt->bind_param("s", $token);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error invalidating token: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Invalidate all tokens for a user
     * @param int $user_id
     * @return bool
     */
    public function invalidateAllUserTokens($user_id) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE session_tokens
                SET is_active = FALSE
                WHERE user_id = ?
            ");

            $stmt->bind_param("i", $user_id);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error invalidating user tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Invalidate previous tokens for browser (single-tab enforcement)
     * @param int $user_id
     * @param string $browser_id
     * @return bool
     */
    public function invalidateOldTokens($user_id, $browser_id) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE session_tokens
                SET is_active = FALSE
                WHERE user_id = ? AND browser_id = ? AND is_active = TRUE
            ");

            $stmt->bind_param("is", $user_id, $browser_id);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error invalidating old tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Invalidate expired tokens (cleanup)
     * @return bool
     */
    public function cleanupExpiredTokens() {
        try {
            // Invalidate tokens that have expired (based on fixed expires_at time)
            $stmt = $this->conn->prepare("
                UPDATE session_tokens
                SET is_active = FALSE
                WHERE expires_at < NOW() AND is_active = TRUE
            ");

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error cleaning up expired tokens: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update last activity timestamp for token
     * @param string $token
     * @return bool
     */
    public function updateLastActivity($token) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE session_tokens
                SET last_activity = NOW()
                WHERE token = ?
            ");

            $stmt->bind_param("s", $token);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error updating last activity: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all active tokens for a user
     * @param int $user_id
     * @return array
     */
    public function getUserTokens($user_id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT browser_id, created_at, expires_at, ip_address
                FROM session_tokens
                WHERE user_id = ? AND is_active = TRUE
                ORDER BY last_activity DESC
            ");

            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error fetching user tokens: " . $e->getMessage());
            return [];
        }
    }
}

// Initialize token manager
$token_manager = new SessionTokenManager($conn);

// Cleanup expired tokens on every request (optional - can be done via cron job)
// Uncomment if needed:
// $token_manager->cleanupExpiredTokens();
?>
