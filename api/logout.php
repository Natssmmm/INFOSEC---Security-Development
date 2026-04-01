<?php
    // logout.php - Logout and blacklist JWT token
    include("../config/connection.php");
    include("../includes/SecurityHelper.php");

    header('Content-Type: application/json');

    try {
        // Get token from Authorization header
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            echo json_encode(["success" => false, "message" => "No token provided"]);
            exit;
        }

        $token = $matches[1];
        $security = new SecurityHelper($connection);

        // Verify token first
        $verification = $security->verifyJWT($token);

        if (!$verification['valid']) {
            echo json_encode(["success" => false, "message" => "Invalid token"]);
            exit;
        }

        // Blacklist the token
        $security->blacklistToken($token, $verification['payload']['user_id']);

        echo json_encode([
            "success" => true,
            "message" => "Logged out successfully"
        ]);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Logout failed"]);
    }
?>
