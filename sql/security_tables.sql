-- ============================================================================
-- Security Tables for Enhanced Login System
-- Infosec Project - Password Hashing and User Management
-- ============================================================================
--
-- Description:
--   This SQL script creates additional security tables for the enhanced login
--   system. These tables work alongside the existing users, login_records, and
--   registration_records tables to provide comprehensive security features
--   including brute force protection, account locking, JWT token management,
--   and secure password reset functionality.
--
-- Tables Created:
--   1. login_attempts       - Tracks failed login attempts for rate limiting
--   2. account_locks        - Manages locked accounts due to failed attempts
--   3. token_blacklist      - Stores invalidated JWT tokens for secure logout
--   4. password_reset_tokens - Manages secure password reset tokens
--
-- Additional Operations:
--   - Adds 'role' column to users table (admin/user roles)
--   - Updates existing admin user with admin role
--
-- Prerequisites:
--   - MySQL database named 'G1' must exist
--   - Base tables from sql/G1.sql must be created first:
--     * users table
--     * login_records table
--     * registration_records table
--
-- Usage:
--   Run this script after creating the base tables:
--   mysql -u root -p G1 < sql/security_tables.sql
--
-- ============================================================================
-- TECHNOLOGY STACK INTEGRATION
-- ============================================================================
--
-- SQL (Database Layer):
--   - These tables store all security-related data
--   - Indexed for optimal query performance
--   - Foreign key relationships ensure data integrity
--   - Works with MySQL/MariaDB in XAMPP environment
--
-- PHP (Backend API Layer):
--   - config/connection.php - Database connection using PDO
--   - includes/SecurityHelper.php - Manages login_attempts, account_locks,
--     token_blacklist, and password_reset_tokens tables
--   - includes/AuthMiddleware.php - Validates JWT tokens against token_blacklist
--   - api/login.php - Records failed attempts, checks account locks
--   - api/logout.php - Adds tokens to token_blacklist
--   - api/forgot-password.php - Creates password_reset_tokens
--   - api/reset-password.php - Validates and uses password_reset_tokens
--   - api/create-user.php - Creates users with hashed passwords
--   - api/get-users.php - Retrieves user data with role information
--
-- Python (Backend Processing Layer):
--   - password_hasher.py - Password hashing and verification using bcrypt
--   - db_connection.py - MySQL connection management
--   - login_records.py - Processes login_records table data
--   - register_records.py - Processes registration_records table data
--   - login_register_records.py - Combined login/registration record queries
--
-- HTML (Frontend Structure):
--   - index.php - Main login/signup page structure
--   - users-management-page.php - Admin user management interface
--   - Forms for login, registration, and password reset
--   - Displays security status and user information
--
-- CSS (Frontend Styling):
--   - style.css - Main application styling
--   - assets/styles/main.css - Additional styles
--   - Responsive design for login/signup forms
--   - Visual feedback for security states (locked accounts, errors)
--
-- JavaScript (Frontend Interactivity):
--   - js/script.js - Login/signup form handling, AJAX calls to PHP APIs
--   - js/users.js - User management page functionality
--   - jQuery 3.7.1 for DOM manipulation and AJAX
--   - Real-time form validation and error display
--   - Token storage and management in browser
--
-- ============================================================================
-- DATA FLOW EXAMPLES
-- ============================================================================
--
-- Login Flow (HTML/CSS/JS -> PHP -> SQL):
--   1. User submits login form (index.php + js/script.js)
--   2. JS sends AJAX POST to api/login.php
--   3. PHP checks account_locks table for locked status
--   4. PHP verifies password using password_verify()
--   5. On failure: PHP inserts into login_attempts table
--   6. On multiple failures: PHP inserts into account_locks table
--   7. On success: PHP generates JWT token and returns to JS
--   8. JS stores token and redirects to users-management-page.php
--
-- Logout Flow (JS -> PHP -> SQL):
--   1. User clicks logout button (js/script.js)
--   2. JS sends AJAX POST to api/logout.php with token
--   3. PHP hashes token and inserts into token_blacklist table
--   4. JS removes token from localStorage and redirects
--
-- Password Reset Flow (HTML/JS -> PHP -> SQL):
--   1. User requests reset (index.php + js/script.js)
--   2. JS sends AJAX POST to api/forgot-password.php
--   3. PHP generates token and inserts into password_reset_tokens table
--   4. User clicks reset link and submits new password
--   5. JS sends AJAX POST to api/reset-password.php
--   6. PHP validates token from password_reset_tokens table
--   7. PHP marks token as used and updates password in users table
--
-- User Management Flow (HTML/JS -> PHP -> SQL):
--   1. Admin accesses users-management-page.php
--   2. JS loads jQuery and js/users.js
--   3. JS sends AJAX GET to api/get-users.php
--   4. PHP queries users table with role column
--   5. PHP returns user data to JS
--   6. JS renders user table with HTML and applies CSS styling
--
-- ============================================================================
-- SECURITY FEATURES IMPLEMENTED
-- ============================================================================
--
--   - Brute Force Protection: Tracks failed login attempts per email/IP
--   - Account Locking: Automatically locks accounts after multiple failures
--   - JWT Token Management: Blacklists tokens on logout for security
--   - Password Reset Security: Time-limited, single-use reset tokens
--   - Role-Based Access Control: Admin and user role separation
--   - Indexed Queries: Optimized lookups for security operations
--   - Password Hashing: bcrypt with automatic salting (PHP/Python)
--   - SQL Injection Prevention: Prepared statements in all PHP queries
--   - XSS Prevention: Output escaping in HTML/JS
--
-- ============================================================================
-- DEPENDENCIES
-- ============================================================================
--
-- SQL:
--   - Requires users table with 'code' primary key
--   - MySQL/MariaDB database engine
--   - InnoDB for foreign key support
--
-- PHP:
--   - PDO MySQL extension
--   - password_hash() and password_verify() functions (PHP 5.5+)
--   - SecurityHelper class for security table operations
--   - AuthMiddleware class for token validation
--
-- Python:
--   - bcrypt library for password hashing
--   - mysql-connector-python for database access
--   - Python 3.x
--
-- JavaScript:
--   - jQuery 3.7.1 for AJAX and DOM manipulation
--   - Browser localStorage for token storage
--
-- HTML/CSS:
--   - Modern browser with ES6 support
--   - Responsive CSS for mobile compatibility
--
-- ============================================================================
-- MAINTENANCE
-- ============================================================================
--
--   - Expired tokens should be periodically cleaned up
--   - Account locks automatically expire based on locked_until timestamp
--   - Login attempts can be purged after analysis
--   - Monitor login_attempts table for attack patterns
--   - Review account_locks for false positives
--
-- Author: Infosec Project Team
-- Last Updated: 2026-03-31
-- ============================================================================

-- Table to track failed login attempts
-- Used for brute force protection and rate limiting
-- Tracks both email-based and IP-based attempts for comprehensive protection
-- PHP: SecurityHelper::recordLoginAttempt(), SecurityHelper::isAccountLocked()
-- JS: Called via api/login.php on failed login attempts
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempt_time),
    INDEX idx_ip_time (ip_address, attempt_time)
);

-- Table to track locked accounts
-- Accounts are locked after exceeding failed login attempt threshold
-- Lock duration is configurable in SecurityHelper class
-- PHP: SecurityHelper::lockAccount(), SecurityHelper::isAccountLocked()
-- JS: Displays lock message via api/login.php response
CREATE TABLE IF NOT EXISTS account_locks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(150) NOT NULL UNIQUE,
    locked_until DATETIME NOT NULL,
    lock_reason VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_locked (email, locked_until)
);

-- Table for JWT token blacklist (for logout)
-- Invalidated tokens are stored here to prevent reuse
-- Tokens are automatically expired based on their original expiration time
-- PHP: SecurityHelper::blacklistToken(), AuthMiddleware::validateToken()
-- JS: Sends token to api/logout.php for blacklisting
CREATE TABLE IF NOT EXISTS token_blacklist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token_hash (token_hash),
    INDEX idx_expires (expires_at)
);

-- Table for password reset tokens
-- Stores secure, time-limited tokens for password reset functionality
-- Tokens are single-use and expire after a configurable period
-- PHP: SecurityHelper::createPasswordResetToken(), SecurityHelper::validatePasswordResetToken()
-- JS: Sends reset request via api/forgot-password.php and api/reset-password.php
CREATE TABLE IF NOT EXISTS password_reset_tokens (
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

-- Add role column to users table if not exists
-- Implements role-based access control (RBAC)
-- Default role is 'user', admin users can be promoted
-- PHP: api/get-users.php queries role, api/create-user.php sets role
-- JS: users-management-page.php displays role, js/users.js manages role display
ALTER TABLE users ADD COLUMN IF NOT EXISTS role ENUM('admin', 'user') DEFAULT 'user' AFTER status;

-- Update existing admin user to have admin role
-- Ensures the default admin account has proper privileges
-- PHP: Checked in AuthMiddleware for admin-only endpoints
-- JS: Admin users see additional management controls
UPDATE users SET role = 'admin' WHERE username = 'admin';
