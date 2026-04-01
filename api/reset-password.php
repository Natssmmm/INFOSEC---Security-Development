<?php
    // reset-password.php - Reset password with token
    include("../config/connection.php");
    include("../includes/SecurityHelper.php");

    header('Content-Type: application/json');

    try {
        $token = $_POST["token"] ?? '';
        $newPassword = $_POST["new_password"] ?? '';
        $confirmPassword = $_POST["confirm_password"] ?? '';

        if (empty($token) || empty($newPassword) || empty($confirmPassword)) {
            echo json_encode(["success" => false, "message" => "All fields are required"]);
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            echo json_encode(["success" => false, "message" => "Passwords do not match"]);
            exit;
        }

        if (strlen($newPassword) < 6) {
            echo json_encode(["success" => false, "message" => "Password must be at least 6 characters"]);
            exit;
        }

        $security = new SecurityHelper($connection);
        $result = $security->resetPassword($token, $newPassword);

        echo json_encode($result);
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error resetting password"]);
    }
?>
