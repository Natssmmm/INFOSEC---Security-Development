<?php
    // create-user.php - Create new user with role
    include("../config/connection.php");

    header('Content-Type: application/json');

    try {
        $first_name = $_POST["first_name"];
        $middle_name = $_POST["middle_name"];
        $last_name = $_POST["last_name"];
        $username = $_POST["username"];
        $password = $_POST["password"];
        $email_address = $_POST["email_address"];
        $mobile_no = $_POST["mobile_no"];
        $role = $_POST["role"] ?? 'user'; // Default to 'user' role

        if (empty($first_name) || empty($last_name) || empty($username) || empty($password) || empty($email_address)) {
            echo json_encode(["success" => false, "message" => "Required fields are missing"]);
            exit;
        }

        // Validate role
        if (!in_array($role, ['admin', 'user'])) {
            $role = 'user';
        }

        // Check if email already exists
        $check_query = "SELECT COUNT(*) as count FROM users WHERE email_address = ?";
        $check_statement = $connection->prepare($check_query);
        $check_statement->execute([$email_address]);
        $result = $check_statement->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            echo json_encode(["success" => false, "message" => "Email already registered"]);
            exit;
        }

        // Check if username already exists
        $check_query = "SELECT COUNT(*) as count FROM users WHERE username = ?";
        $check_statement = $connection->prepare($check_query);
        $check_statement->execute([$username]);
        $result = $check_statement->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            echo json_encode(["success" => false, "message" => "Username already taken"]);
            exit;
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Insert new user
        $query = "INSERT INTO users (first_name, middle_name, last_name, username, password, email_address, mobile_no, status, role) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'A', ?)";
        $statement = $connection->prepare($query);
        $statement->execute([
            $first_name,
            $middle_name,
            $last_name,
            $username,
            $hashed_password,
            $email_address,
            $mobile_no,
            $role
        ]);

        $user_id = $connection->lastInsertId();

        // Record registration
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $reg_query = "INSERT INTO registration_records (user_id, username, email, ip_address) VALUES (?, ?, ?, ?)";
        $reg_statement = $connection->prepare($reg_query);
        $reg_statement->execute([$user_id, $username, $email_address, $ip_address]);

        echo json_encode([
            "success" => true,
            "message" => "User created successfully",
            "user_id" => $user_id
        ]);
    } catch (PDOException $err) {
        echo json_encode(["success" => false, "message" => $err->getMessage()]);
    }
?>
