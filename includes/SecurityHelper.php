<?php
/**
 * SecurityHelper.php
 * Handles security features including login attempt limiting, JWT, and password reset
 */

class SecurityHelper {
    private $connection;
    private $maxAttempts = 5;
    private $lockoutDuration = 15; // minutes
    private $jwtSecret = 'your-secret-key-change-this-in-production';
    private $jwtExpiration = 3600; // 1 hour in seconds

    public function __construct($connection) {
        $this->connection = $connection;
    }

    // ============================================
    // LOGIN ATTEMPT LIMITER FUNCTIONS
    // ============================================

    /**
     * Check if account is locked
     */
    public function isAccountLocked($email) {
        try {
            $query = "SELECT locked_until FROM account_locks WHERE email = ? AND locked_until > NOW()";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email]);
            $lock = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($lock) {
                $lockedUntil = new DateTime($lock['locked_until']);
                $now = new DateTime();
                $remaining = $lockedUntil->diff($now);
                return [
                    'locked' => true,
                    'remaining_minutes' => $remaining->i,
                    'remaining_seconds' => $remaining->s
                ];
            }

            return ['locked' => false];
        } catch (PDOException $e) {
            return ['locked' => false];
        }
    }

    /**
     * Record a failed login attempt
     */
    public function recordFailedAttempt($email, $ipAddress) {
        try {
            // Insert failed attempt record
            $query = "INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email, $ipAddress]);

            // Check if account should be locked
            $attempts = $this->getRecentAttempts($email);
            
            if ($attempts >= $this->maxAttempts) {
                $this->lockAccount($email);
                return [
                    'locked' => true,
                    'attempts' => $attempts,
                    'message' => "Account locked due to too many failed attempts. Try again in {$this->lockoutDuration} minutes."
                ];
            }

            $remaining = $this->maxAttempts - $attempts;
            return [
                'locked' => false,
                'attempts' => $attempts,
                'remaining' => $remaining,
                'message' => "Invalid credentials. {$remaining} attempts remaining."
            ];
        } catch (PDOException $e) {
            return ['locked' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get recent failed attempts count
     */
    public function getRecentAttempts($email) {
        try {
            $query = "SELECT COUNT(*) as attempt_count FROM login_attempts 
                      WHERE email = AND attempt_time > DATE_SUB(NOW(), INTERVAL ? MINUTE)";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email, $this->lockoutDuration]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['attempt_count'];
        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * Lock an account
     */
    private function lockAccount($email) {
        try {
            $lockedUntil = date('Y-m-d H:i:s', time() + ($this->lockoutDuration * 60));
            
            $query = "INSERT INTO account_locks (email, locked_until, lock_reason) 
                      VALUES (?, ?, 'Too many failed login attempts')
                      ON DUPLICATE KEY UPDATE locked_until = ?, lock_reason = 'Too many failed login attempts'";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email, $lockedUntil, $lockedUntil]);
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Clear failed attempts after successful login
     */
    public function clearFailedAttempts($email) {
        try {
            $query = "DELETE FROM login_attempts WHERE email = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email]);

            $query = "DELETE FROM account_locks WHERE email = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email]);

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // ============================================
    // JWT AUTHENTICATION FUNCTIONS
    // ============================================

    /**
     * Generate JWT token
     */
    public function generateJWT($user) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        
        $payload = json_encode([
            'user_id' => $user['code'],
            'email' => $user['email_address'],
            'username' => $user['username'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + $this->jwtExpiration
        ]);

        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $this->jwtSecret, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }

    /**
     * Verify JWT token
     */
    public function verifyJWT($token) {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return ['valid' => false, 'error' => 'Invalid token format'];
            }

            [$base64Header, $base64Payload, $base64Signature] = $parts;

            // Verify signature
            $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Signature));
            $expectedSignature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $this->jwtSecret, true);

            if (!hash_equals($signature, $expectedSignature)) {
                return ['valid' => false, 'error' => 'Invalid signature'];
            }

            // Decode payload
            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64Payload)), true);

            // Check expiration
            if ($payload['exp'] < time()) {
                return ['valid' => false, 'error' => 'Token expired'];
            }

            // Check if token is blacklisted
            if ($this->isTokenBlacklisted($token)) {
                return ['valid' => false, 'error' => 'Token revoked'];
            }

            return ['valid' => true, 'payload' => $payload];
        } catch (Exception $e) {
            return ['valid' => false, 'error' => 'Token verification failed'];
        }
    }

    /**
     * Blacklist a token (for logout)
     */
    public function blacklistToken($token, $userId) {
        try {
            $tokenHash = hash('sha256', $token);
            $payload = $this->verifyJWT($token);
            
            if ($payload['valid']) {
                $expiresAt = date('Y-m-d H:i:s', $payload['payload']['exp']);
                
                $query = "INSERT INTO token_blacklist (token_hash, user_id, expires_at) VALUES (?, ?, ?)";
                $stmt = $this->connection->prepare($query);
                $stmt->execute([$tokenHash, $userId, $expiresAt]);
            }
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Check if token is blacklisted
     */
    private function isTokenBlacklisted($token) {
        try {
            $tokenHash = hash('sha256', $token);
            $query = "SELECT COUNT(*) as count FROM token_blacklist WHERE token_hash = ? AND expires_at > NOW()";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$tokenHash]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Clean up expired tokens
     */
    public function cleanupExpiredTokens() {
        try {
            $query = "DELETE FROM token_blacklist WHERE expires_at <= NOW()";
            $stmt = $this->connection->prepare($query);
            $stmt->execute();
            
            $query = "DELETE FROM password_reset_tokens WHERE expires_at <= NOW() OR used = 1";
            $stmt = $this->connection->prepare($query);
            $stmt->execute();
            
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // ============================================
    // PASSWORD RESET FUNCTIONS
    // ============================================

    /**
     * Generate password reset token
     */
    public function generatePasswordResetToken($email) {
        try {
            // Check if user exists
            $query = "SELECT code FROM users WHERE email_address = ? AND status = 'A'";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            // Generate secure token
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiration

            // Invalidate any existing tokens for this user
            $query = "UPDATE password_reset_tokens SET used = 1 WHERE user_id = ? AND used = 0";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$user['code']]);

            // Store new token
            $query = "INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$user['code'], $tokenHash, $expiresAt]);

            return [
                'success' => true,
                'token' => $token,
                'message' => 'Password reset token generated'
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error generating reset token'];
        }
    }

    /**
     * Verify password reset token
     */
    public function verifyPasswordResetToken($token) {
        try {
            $tokenHash = hash('sha256', $token);
            
            $query = "SELECT prt.*, u.email_address FROM password_reset_tokens prt 
                      JOIN users u ON prt.user_id = u.code 
                      WHERE prt.token = ? AND prt.used = 0 AND prt.expires_at > NOW()";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$tokenHash]);
            $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tokenData) {
                return ['valid' => false, 'message' => 'Invalid or expired token'];
            }

            return [
                'valid' => true,
                'user_id' => $tokenData['user_id'],
                'email' => $tokenData['email_address']
            ];
        } catch (PDOException $e) {
            return ['valid' => false, 'message' => 'Error verifying token'];
        }
    }

    /**
     * Reset password using token
     */
    public function resetPassword($token, $newPassword) {
        try {
            $verification = $this->verifyPasswordResetToken($token);
            
            if (!$verification['valid']) {
                return ['success' => false, 'message' => $verification['message']];
            }

            // Hash new password
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            // Update password
            $query = "UPDATE users SET password = ? WHERE code = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$hashedPassword, $verification['user_id']]);

            // Mark token as used
            $tokenHash = hash('sha256', $token);
            $query = "UPDATE password_reset_tokens SET used = 1 WHERE token = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$tokenHash]);

            // Clear any account locks
            $query = "DELETE FROM account_locks WHERE email = ?";
            $stmt = $this->connection->prepare($query);
            $stmt->execute([$verification['email']]);

            return ['success' => true, 'message' => 'Password reset successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error resetting password'];
        }
    }

    // ============================================
    // ROLE-BASED ACCESS CONTROL FUNCTIONS
    // ============================================

    /**
     * Check if user has required role
     */
    public function hasRole($userRole, $requiredRole) {
        $roleHierarchy = [
            'admin' => 2,
            'user' => 1
        ];

        return ($roleHierarchy[$userRole] ?? 0) >= ($roleHierarchy[$requiredRole] ?? 0);
    }

    /**
     * Verify JWT and check role
     */
    public function verifyAccess($token, $requiredRole = 'user') {
        $verification = $this->verifyJWT($token);
        
        if (!$verification['valid']) {
            return ['authorized' => false, 'error' => $verification['error']];
        }

        if (!$this->hasRole($verification['payload']['role'], $requiredRole)) {
            return ['authorized' => false, 'error' => 'Insufficient permissions'];
        }

        return ['authorized' => true, 'user' => $verification['payload']];
    }
}
?>
