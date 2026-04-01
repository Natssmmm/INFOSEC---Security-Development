<?php
/**
 * test_security.php
 * Comprehensive test file for all security features
 */

include("config/connection.php");
include("includes/SecurityHelper.php");

echo "<!DOCTYPE html>
<html>
<head>
    <title>Security Features Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; }
        .test-section { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .test-section h2 { color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .test-item { margin: 15px 0; padding: 15px; background: #f9f9f9; border-radius: 5px; }
        .pass { color: #27ae60; font-weight: bold; }
        .fail { color: #e74c3c; font-weight: bold; }
        .info { color: #3498db; }
        pre { background: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .btn { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        .btn:hover { background: #764ba2; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔐 Security Features Test Suite</h1>
        <p>This page tests all implemented security features.</p>
";

$security = new SecurityHelper($connection);
$allTestsPassed = true;

// ============================================
// TEST 1: LOGIN ATTEMPT LIMITER
// ============================================
echo "<div class='test-section'>";
echo "<h2>1. Login Attempt Limiter</h2>";

$testEmail = "test_attempts@example.com";

// Test 1.1: Check account lock status
echo "<div class='test-item'>";
echo "<strong>Test 1.1: Check account lock status</strong><br>";
$lockStatus = $security->isAccountLocked($testEmail);
if (!$lockStatus['locked']) {
    echo "<span class='pass'>✓ PASS:</span> Account is not locked initially<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Account should not be locked initially<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 1.2: Record failed attempts
echo "<div class='test-item'>";
echo "<strong>Test 2.2: Record failed login attempts</strong><br>";
for ($i = 1; $i <= 3; $i++) {
    $result = $security->recordFailedAttempt($testEmail, '127.0.0.1');
    echo "<span class='info'>Attempt $i:</span> " . ($result['locked'] ? 'Account locked' : "Remaining: " . ($result['remaining'] ?? 'N/A')) . "<br>";
}
echo "</div>";

// Test 1.3: Check attempts count
echo "<div class='test-item'>";
echo "<strong>Test 1.3: Check recent attempts count</strong><br>";
$attempts = $security->getRecentAttempts($testEmail);
if ($attempts >= 3) {
    echo "<span class='pass'>✓ PASS:</span> Recorded $attempts failed attempts<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Expected at least 3 attempts, got $attempts<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 1.4: Clear failed attempts
echo "<div class='test-item'>";
echo "<strong>Test 1.4: Clear failed attempts</strong><br>";
$security->clearFailedAttempts($testEmail);
$attemptsAfter = $security->getRecentAttempts($testEmail);
if ($attemptsAfter == 0) {
    echo "<span class='pass'>✓ PASS:</span> Failed attempts cleared successfully<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Failed to clear attempts<br>";
    $allTestsPassed = false;
}
echo "</div>";

echo "</div>";

// ============================================
// TEST 2: JWT AUTHENTICATION
// ============================================
echo "<div class='test-section'>";
echo "<h2>2. JWT Authentication</h2>";

// Create a test user for JWT tests
$testUser = [
    'code' => 999,
    'email_address' => 'jwt_test@example.com',
    'username' => 'jwt_test',
    'role' => 'user'
];

// Test 2.1: Generate JWT token
echo "<div class='test-item'>";
echo "<strong>Test 2.1: Generate JWT token</strong><br>";
$token = $security->generateJWT($testUser);
if (!empty($token) && substr_count($token, '.') == 2) {
    echo "<span class='pass'>✓ PASS:</span> JWT token generated successfully<br>";
    echo "<span class='info'>Token (first 50 chars):</span> " . substr($token, 0, 50) . "...<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Failed to generate valid JWT token<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 2.2: Verify JWT token
echo "<div class='test-item'>";
echo "<strong>Test 2.2: Verify JWT token</strong><br>";
$verification = $security->verifyJWT($token);
if ($verification['valid']) {
    echo "<span class='pass'>✓ PASS:</span> JWT token verified successfully<br>";
    echo "<span class='info'>Payload:</span><br>";
    echo "<pre>" . json_encode($verification['payload'], JSON_PRETTY_PRINT) . "</pre>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> JWT verification failed: " . $verification['error'] . "<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 2.3: Verify invalid token
echo "<div class='test-item'>";
echo "<strong>Test 2.3: Verify invalid token</strong><br>";
$invalidVerification = $security->verifyJWT("invalid.token.here");
if (!$invalidVerification['valid']) {
    echo "<span class='pass'>✓ PASS:</span> Invalid token correctly rejected<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Invalid token should be rejected<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 2.4: Blacklist token
echo "<div class='test-item'>";
echo "<strong>Test 2.4: Blacklist token (logout)</strong><br>";
$security->blacklistToken($token, $testUser['code']);
$blacklistedVerification = $security->verifyJWT($token);
if (!$blacklistedVerification['valid']) {
    echo "<span class='pass'>✓ PASS:</span> Blacklisted token correctly rejected<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Blacklisted token should be rejected<br>";
    $allTestsPassed = false;
}
echo "</div>";

echo "</div>";

// ============================================
// TEST 3: ROLE-BASED ACCESS CONTROL
// ============================================
echo "<div class='test-section'>";
echo "<h2>3. Role-Based Access Control</h2>";

// Test 3.1: Admin role check
echo "<div class='test-item'>";
echo "<strong>Test 3.1: Admin role hierarchy</strong><br>";
$adminHasUserAccess = $security->hasRole('admin', 'user');
$adminHasAdminAccess = $security->hasRole('admin', 'admin');
if ($adminHasUserAccess && $adminHasAdminAccess) {
    echo "<span class='pass'>✓ PASS:</span> Admin has access to both user and admin resources<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Admin role hierarchy incorrect<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 3.2: User role check
echo "<div class='test-item'>";
echo "<strong>Test 3.2: User role hierarchy</strong><br>";
$userHasUserAccess = $security->hasRole('user', 'user');
$userHasAdminAccess = $security->hasRole('user', 'admin');
if ($userHasUserAccess && !$userHasAdminAccess) {
    echo "<span class='pass'>✓ PASS:</span> User has access to user resources but not admin<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> User role hierarchy incorrect<br>";
    $allTestsPassed = false;
}
echo "</div>";

// Test 3.3: Verify access with role
echo "<div class='test-item'>";
echo "<strong>Test 3.3: Verify access with role</strong><br>";
$newToken = $security->generateJWT($testUser);
$accessResult = $security->verifyAccess($newToken, 'user');
if ($accessResult['authorized']) {
    echo "<span class='pass'>✓ PASS:</span> User authorized for user-level access<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> User should be authorized for user-level access<br>";
    $allTestsPassed = false;
}
echo "</div>";

echo "</div>";

// ============================================
// TEST 4: PASSWORD RESET
// ============================================
echo "<div class='test-section'>";
echo "<h2>4. Password Reset Feature</h2>";

// Test 4.1: Generate password reset token
echo "<div class='test-item'>";
echo "<strong>Test 4.1: Generate password reset token</strong><br>";
$resetResult = $security->generatePasswordResetToken('admin@gmail.com');
if ($resetResult['success']) {
    echo "<span class='pass'>✓ PASS:</span> Password reset token generated<br>";
    echo "<span class='info'>Token:</span> " . substr($resetResult['token'], 0, 20) . "...<br>";
    $resetToken = $resetResult['token'];
} else {
    echo "<span class='fail'>✗ FAIL:</span> Failed to generate reset token: " . $resetResult['message'] . "<br>";
    $allTestsPassed = false;
    $resetToken = null;
}
echo "</div>";

// Test 4.2: Verify password reset token
if ($resetToken) {
    echo "<div class='test-item'>";
    echo "<strong>Test 4.2: Verify password reset token</strong><br>";
    $tokenVerification = $security->verifyPasswordResetToken($resetToken);
    if ($tokenVerification['valid']) {
        echo "<span class='pass'>✓ PASS:</span> Reset token verified successfully<br>";
        echo "<span class='info'>User ID:</span> " . $tokenVerification['user_id'] . "<br>";
    } else {
        echo "<span class='fail'>✗ FAIL:</span> Reset token verification failed<br>";
        $allTestsPassed = false;
    }
    echo "</div>";
}

// Test 4.3: Verify invalid reset token
echo "<div class='test-item'>";
echo "<strong>Test 4.3: Verify invalid reset token</strong><br>";
$invalidTokenVerification = $security->verifyPasswordResetToken("invalid_token_here");
if (!$invalidTokenVerification['valid']) {
    echo "<span class='pass'>✓ PASS:</span> Invalid reset token correctly rejected<br>";
} else {
    echo "<span class='fail'>✗ FAIL:</span> Invalid reset token should be rejected<br>";
    $allTestsPassed = false;
}
echo "</div>";

echo "</div>";

// ============================================
// TEST 5: DATABASE TABLES
// ============================================
echo "<div class='test-section'>";
echo "<h2>5. Database Tables Verification</h2>";

$tables = ['login_attempts', 'account_locks', 'token_blacklist', 'password_reset_tokens'];
foreach ($tables as $table) {
    echo "<div class='test-item'>";
    echo "<strong>Check table: $table</strong><br>";
    try {
        $query = "SELECT COUNT(*) as count FROM $table";
        $stmt = $connection->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<span class='pass'>✓ PASS:</span> Table exists with " . $result['count'] . " records<br>";
    } catch (PDOException $e) {
        echo "<span class='fail'>✗ FAIL:</span> Table does not exist or error: " . $e->getMessage() . "<br>";
        $allTestsPassed = false;
    }
    echo "</div>";
}

// Check users table for role column
echo "<div class='test-item'>";
echo "<strong>Check users table for role column</strong><br>";
try {
    $query = "SELECT role FROM users LIMIT 1";
    $stmt = $connection->prepare($query);
    $stmt->execute();
    echo "<span class='pass'>✓ PASS:</span> Role column exists in users table<br>";
} catch (PDOException $e) {
    echo "<span class='fail'>✗ FAIL:</span> Role column missing: " . $e->getMessage() . "<br>";
    $allTestsPassed = false;
}
echo "</div>";

echo "</div>";

// ============================================
// TEST SUMMARY
// ============================================
echo "<div class='test-section'>";
echo "<h2>Test Summary</h2>";

if ($allTestsPassed) {
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; text-align: center;'>";
    echo "<h2 style='color: #155724;'>🎉 All Tests Passed!</h2>";
    echo "<p>All security features are working correctly.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px; text-align: center;'>";
    echo "<h2 style='color: #721c24;'>⚠️ Some Tests Failed</h2>";
    echo "<p>Please review the failed tests above.</p>";
    echo "</div>";
}

echo "</div>";

// ============================================
// API ENDPOINTS TEST
// ============================================
echo "<div class='test-section'>";
echo "<h2>API Endpoints Test</h2>";

echo "<div class='test-item'>";
echo "<strong>Available API Endpoints:</strong><br><br>";
echo "<pre>
1. POST /api/login.php
   - Login with email and password
   - Returns JWT token on success
   - Implements login attempt limiting

2. POST /api/logout.php
   - Requires: Authorization header with Bearer token
   - Blacklists the JWT token

3. GET /api/verify-token.php
   - Requires: Authorization header with Bearer token
   - Verifies JWT token validity

4. POST /api/forgot-password.php
   - Body: email
   - Generates password reset token

5. POST /api/reset-password.php
   - Body: token, new_password, confirm_password
   - Resets password using token

6. GET /api/get-users.php
   - Requires: Authorization header with Bearer token
   - Requires: admin role
   - Returns list of all users

7. POST /api/create-user.php
   - Body: first_name, middle_name, last_name, username, password, email_address, mobile_no, role
   - Creates new user account
</pre>";
echo "</div>";

echo "</div>";

// ============================================
// CLEANUP
// ============================================
echo "<div class='test-section'>";
echo "<h2>Cleanup</h2>";

echo "<div class='test-item'>";
echo "<strong>Clean up test data</strong><br>";
$security->cleanupExpiredTokens();
$security->clearFailedAttempts($testEmail);
echo "<span class='pass'>✓ PASS:</span> Test data cleaned up<br>";
echo "</div>";

echo "</div>";

echo "</div></body></html>";
?>
