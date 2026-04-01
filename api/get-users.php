<?php
    // get-users.php - Protected endpoint requiring admin role
    include("../config/connection.php");
    include("../includes/AuthMiddleware.php");

    header('Content-Type: application/json');

    try {
        // Require admin role to access this endpoint
        $auth = new AuthMiddleware($connection);
        $user = $auth->requireAdmin();

        if (!$user) {
            exit; // Response already sent by middleware
        }

        // Fetch all users
        $query = "SELECT code, first_name, middle_name, last_name, username, email_address, mobile_no, status, role, create_date FROM users";
        $statement = $connection->prepare($query);
        $statement->execute();

        $users = $statement->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "users" => $users,
            "requested_by" => $user['email']
        ]);
    } catch (PDOException $err) {
        echo json_encode(["success" => false, "message" => $err->getMessage()]);
    }
?>
