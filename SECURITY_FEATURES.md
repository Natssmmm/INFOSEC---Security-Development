# 🔐 Secured Development - Advanced Security Features

This document describes the advanced security features implemented in the login system.

## Table of Contents
1. [Login Attempt Limiter](#1-login-attempt-limiter)
2. [JWT Authentication](#2-jwt-authentication)
3. [Role-Based Access Control](#3-role-based-access-control)
4. [Password Reset Feature](#4-password-reset-feature)
5. [Database Schema](#5-database-schema)
6. [API Endpoints](#6-api-endpoints)
7. [Security Best Practices](#7-security-best-practices)

---

## 1. Login Attempt Limiter

### Overview
The login attempt limiter protects against brute force attacks by tracking failed login attempts and temporarily locking accounts after too many failures.

### Features
- **Attempt Tracking**: Records all failed login attempts with timestamps
- **Account Locking**: Locks accounts after 5 failed attempts
- **Configurable Lockout**: 15-minute lockout duration (configurable)
- **IP Tracking**: Records IP addresses of failed attempts
- **Automatic Cleanup**: Clears failed attempts after successful login

### Configuration
In [`includes/SecurityHelper.php`](includes/SecurityHelper.php):
```php
private $maxAttempts = 5;           // Maximum failed attempts before lockout
private $lockoutDuration = 15;      // Lockout duration in minutes
```

### How It Works
1. User attempts to login
2. System checks if account is locked
3. If locked, returns error with remaining lockout time
4. If not locked, verifies credentials
5. On failure, records attempt and checks threshold
6. If threshold reached, locks account
7. On success, clears all failed attempts

### API Response Examples

**Account Locked:**
```json
{
    "success": false,
    "message": "Account locked. Try again in 14 minutes and 30 seconds.",
    "locked": true,
    "remaining_minutes": 14,
    "remaining_seconds": 30
}
```

**Failed Attempt (Not Locked):**
```json
{
    "success": false,
    "message": "Invalid credentials. 3 attempts remaining.",
    "attempts": 2,
    "remaining": 3
}
```

---

## 2. JWT Authentication

### Overview
JSON Web Tokens (JWT) provide stateless authentication, allowing users to authenticate without server-side sessions.

### Features
- **Token Generation**: Creates signed JWT tokens on successful login
- **Token Verification**: Validates token signature and expiration
- **Token Blacklisting**: Supports token revocation for logout
- **Automatic Expiration**: Tokens expire after 1 hour (configurable)
- **Secure Storage**: Tokens stored in browser localStorage

### Configuration
In [`includes/SecurityHelper.php`](includes/SecurityHelper.php):
```php
private $jwtSecret = 'your-secret-key-change-this-in-production';
private $jwtExpiration = 3600;  // Token expiration in seconds (1 hour)
```

### Token Structure
```json
{
    "header": {
        "typ": "JWT",
        "alg": "HS256"
    },
    "payload": {
        "user_id": 1,
        "email": "user@example.com",
        "username": "username",
        "role": "user",
        "iat": 1234567890,
        "exp": 1234571490
    }
}
```

### Usage

**Login and Get Token:**
```javascript
$.ajax({
    url: 'api/login.php',
    type: 'POST',
    data: { email: 'user@example.com', password: 'password123' },
    success: function(response) {
        if (response.success) {
            localStorage.setItem('jwt_token', response.token);
        }
    }
});
```

**Use Token in Requests:**
```javascript
$.ajax({
    url: 'api/protected-endpoint.php',
    type: 'GET',
    headers: {
        'Authorization': 'Bearer ' + localStorage.getItem('jwt_token')
    },
    success: function(response) {
        // Handle response
    }
});
```

**Logout (Blacklist Token):**
```javascript
$.ajax({
    url: 'api/logout.php',
    type: 'POST',
    headers: {
        'Authorization': 'Bearer ' + localStorage.getItem('jwt_token')
    },
    success: function(response) {
        localStorage.removeItem('jwt_token');
    }
});
```

---

## 3. Role-Based Access Control

### Overview
RBAC allows you to restrict access to certain features based on user roles.

### Features
- **Role Hierarchy**: Admin > User
- **Middleware Protection**: Easy-to-use middleware for protecting endpoints
- **Flexible Permissions**: Configure required roles per endpoint
- **Role Badges**: Visual indicators of user roles in UI

### Available Roles
- **Admin**: Full access to all features
- **User**: Standard user access

### Usage

**Protect Endpoint with Role:**
```php
<?php
include("../config/connection.php");
include("../includes/AuthMiddleware.php");

header('Content-Type: application/json');

$auth = new AuthMiddleware($connection);

// Require admin role
$user = $auth->requireAdmin();

if (!$user) {
    exit; // Response already sent by middleware
}

// Your protected code here
echo json_encode(["success" => true, "data" => "Protected data"]);
?>
```

**Available Middleware Methods:**
```php
$auth->requireAuth();           // Require any authenticated user
$auth->requireRole('user');     // Require specific role
$auth->requireAdmin();          // Require admin role
```

### Role Hierarchy
```
Admin (level 2)
  └── Can access: admin resources, user resources
  
User (level 1)
  └── Can access: user resources only
```

---

## 4. Password Reset Feature

### Overview
Secure password reset using time-limited tokens sent via email.

### Features
- **Token Generation**: Creates secure random tokens
- **Time-Limited**: Tokens expire after 1 hour
- **Single Use**: Tokens can only be used once
- **Secure Storage**: Tokens are hashed before storage
- **Invalidation**: Old tokens invalidated when new ones are generated

### Flow
1. User requests password reset
2. System generates secure token
3. Token sent to user's email (simulated in demo)
4. User clicks reset link with token
5. User enters new password
6. System verifies token and updates password
7. Token marked as used

### API Usage

**Request Password Reset:**
```javascript
$.ajax({
    url: 'api/forgot-password.php',
    type: 'POST',
    data: { email: 'user@example.com' },
    success: function(response) {
        // In demo, token is returned
        // In production, token sent via email
        console.log(response.message);
    }
});
```

**Reset Password:**
```javascript
$.ajax({
    url: 'api/reset-password.php',
    type: 'POST',
    data: {
        token: 'reset_token_here',
        new_password: 'newpassword123',
        confirm_password: 'newpassword123'
    },
    success: function(response) {
        if (response.success) {
            // Password reset successful
        }
    }
});
```

---

## 5. Database Schema

### New Tables

**login_attempts**
```sql
CREATE TABLE login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time),
    INDEX idx_ip_time (ip_address, attempt_time)
);
```

**account_locks**
```sql
CREATE TABLE account_locks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(150) NOT NULL UNIQUE,
    locked_until DATETIME NOT NULL,
    lock_reason VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_locked (email, locked_until)
);
```

**token_blacklist**
```sql
CREATE TABLE token_blacklist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token_hash (token_hash),
    INDEX idx_expires (expires_at)
);
```

**password_reset_tokens**
```sql
CREATE TABLE password_reset_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(code) ON DELETE CASCADE
);
```

### Modified Tables

**users** (added role column)
```sql
ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user';
```

---

## 6. API Endpoints

### Authentication Endpoints

| Endpoint | Method | Description | Auth Required |
|----------|--------|-------------|---------------|
| `/api/login.php` | POST | Login with credentials | No |
| `/api/logout.php` | POST | Logout and blacklist token | Yes |
| `/api/verify-token.php` | GET | Verify JWT token | Yes |

### Password Reset Endpoints

| Endpoint | Method | Description | Auth Required |
|----------|--------|-------------|---------------|
| `/api/forgot-password.php` | POST | Request password reset | No |
| `/api/reset-password.php` | POST | Reset password with token | No |

### User Management Endpoints

| Endpoint | Method | Description | Auth Required | Role Required |
|----------|--------|-------------|---------------|---------------|
| `/api/get-users.php` | GET | Get all users | Yes | Admin |
| `/api/create-user.php` | POST | Create new user | No | None |

### Request/Response Examples

**Login Request:**
```bash
POST /api/login.php
Content-Type: application/x-www-form-urlencoded

email=user@example.com&password=password123
```

**Login Response:**
```json
{
    "success": true,
    "user": {
        "code": 1,
        "first_name": "John",
        "last_name": "Doe",
        "email_address": "user@example.com",
        "role": "user"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "message": "Login successful"
}
```

**Protected Endpoint Request:**
```bash
GET /api/get-users.php
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

**Unauthorized Response:**
```json
{
    "success": false,
    "message": "No authentication token provided",
    "error_code": "UNAUTHORIZED"
}
```

**Forbidden Response:**
```json
{
    "success": false,
    "message": "Insufficient permissions. Required role: admin",
    "error_code": "FORBIDDEN"
}
```

---

## 7. Security Best Practices

### Implemented Security Measures

1. **Password Hashing**
   - Uses bcrypt for password hashing
   - Never stores plain text passwords

2. **SQL Injection Prevention**
   - Uses prepared statements throughout
   - Parameterized queries for all database operations

3. **XSS Prevention**
   - JSON responses with proper content type
   - Input validation and sanitization

4. **CSRF Protection**
   - JWT tokens for stateless authentication
   - Tokens stored in localStorage (not cookies)

5. **Rate Limiting**
   - Login attempt limiting prevents brute force
   - Configurable thresholds and lockout durations

6. **Token Security**
   - Tokens are signed with HMAC-SHA256
   - Tokens expire automatically
   - Tokens can be blacklisted on logout

7. **Account Locking**
   - Temporary lockouts after failed attempts
   - Automatic unlock after timeout

### Production Recommendations

1. **Change JWT Secret**
   ```php
   private $jwtSecret = 'your-unique-secure-secret-key-here';
   ```

2. **Use HTTPS**
   - Always use HTTPS in production
   - Never transmit tokens over HTTP

3. **Email Integration**
   - Integrate actual email sending for password resets
   - Don't return tokens in API responses

4. **Token Storage**
   - Consider using httpOnly cookies for tokens
   - Implement token refresh mechanism

5. **Logging**
   - Log all authentication attempts
   - Monitor for suspicious activity

6. **Regular Cleanup**
   - Schedule cleanup of expired tokens
   - Archive old login records

---

## Testing

Run the comprehensive test suite:
```
http://localhost/Infosec/test_security.php
```

This will test:
- Login attempt limiting
- JWT generation and verification
- Role-based access control
- Password reset functionality
- Database table integrity

---

## File Structure

```
Infosec/
├── api/
│   ├── login.php              # Login with attempt limiting
│   ├── logout.php             # Logout and blacklist token
│   ├── verify-token.php       # Verify JWT token
│   ├── forgot-password.php    # Request password reset
│   ├── reset-password.php     # Reset password with token
│   ├── get-users.php          # Protected endpoint (admin only)
│   └── create-user.php        # Create new user
├── includes/
│   ├── SecurityHelper.php     # Security functions class
│   └── AuthMiddleware.php     # Authentication middleware
├── sql/
│   ├── G1.sql                 # Original database schema
│   └── security_tables.sql    # New security tables
├── js/
│   └── script.js              # Frontend with JWT handling
├── style.css                  # Updated styles
├── test_security.php          # Security test suite
└── SECURITY_FEATURES.md       # This documentation
```

---

## Support

For issues or questions about the security features, please refer to the test suite or review the implementation in the respective files.
