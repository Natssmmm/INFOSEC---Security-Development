<?php
    // verify-token.php - Verify JWT token
    include("../config/connection.php");
    include("../includes/SecurityHelper.php");

    header('Content-Type: application/json');

    try {
        // Get token from Authorization header
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            echo json_encode(["valid" => false, "message" => "No token provided"]);
            exit;
        }

        $token = $matches[1];
        $security = new SecurityHelper($connection);
        $verification = $security->verifyJWT($token);

        if ($verification['valid']) {
            echo json_encode([
                "valid" => true,
                "user" => $verification['payload']
            ]);
        } else {
            echo json_encode([
                "valid" => false,
                "message" => $verification['error']
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(["valid" => false, "message" => "Token verification failed"]);
    }
?>
