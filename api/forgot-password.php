<?php
    // forgot-password.php - Request password reset
    include("../config/connection.php");
    include("../includes/SecurityHelper.php");

    header('Content-Type: application/json');

    try {
        $email = $_POST["email"] ?? '';

        if (empty($email)) {
            echo json_encode(["success" => false, "message" => "Email is required"]);
            exit;
        }

        $security = new SecurityHelper($connection);
        $result = $security->generatePasswordResetToken($email);

        if ($result['success']) {
            // In production, you would send this token via email
            // For demo purposes, we'll return it in the response
            echo json_encode([
                "success" => true,
                "message" => "Password reset token generated. Check your email.",
                "token" => $result['token'], // Remove this in production
                "note" => "In production, this token would be sent via email"
            ]);
        } else {
            // Don't reveal if user exists or not for security
            echo json_encode([
                "success" => true,
                "message" => "If an account exists with this email, a reset link has been sent."
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error processing request"]);
    }
?>
