<?php
    // login.php - Enhanced with Security Features
    include("../config/connection.php");
    include("../includes/SecurityHelper.php");

    header('Content-Type: application/json');

    try {
        $email = $_POST["email"];
        $password = $_POST["password"];

        if (empty($email) || empty($password)) {
            echo json_encode(["success" => false, "message" => "Email and password are required"]);
            exit;
        }

        // Initialize security helper
        $security = new SecurityHelper($connection);

        // Check if account is locked
        $lockStatus = $security->isAccountLocked($email);
        if ($lockStatus['locked']) {
            echo json_encode([
                "success" => false,
                "message" => "Account locked. Try again in {$lockStatus['remaining_minutes']} minutes and {$lockStatus['remaining_seconds']} seconds.",
                "locked" => true,
                "remaining_minutes" => $lockStatus['remaining_minutes'],
                "remaining_seconds" => $lockStatus['remaining_seconds']
            ]);
            exit;
        }

        // Get user by email
        $query = "SELECT * FROM users WHERE email_address = ? AND status = 'A'";
        $statement = $connection->prepare($query);
        $statement->execute([$email]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Verify password
        if ($user && password_verify($password, $user['password'])) {
            // Clear failed attempts on successful login
            $security->clearFailedAttempts($email);

            // Generate JWT token
            $token = $security->generateJWT($user);

            // Record successful login
            $login_query = "INSERT INTO login_records (user_id, username, email, success, ip_address, failure_reason) VALUES (?, ?, ?, 1, ?, NULL)";
            $login_statement = $connection->prepare($login_query);
            $login_statement->execute([$user['code'], $user['username'], $user['email_address'], $ip_address]);

            // Remove password from user data
            unset($user['password']);

            echo json_encode([
                "success" => true,
                "user" => $user,
                "token" => $token,
                "message" => "Login successful"
            ]);
        } else {
            // Record failed attempt
            $attemptResult = $security->recordFailedAttempt($email, $ip_address);

            // Record failed login in login_records
            $failure_reason = $user ? "Invalid password" : "User not found";
            $login_query = "INSERT INTO login_records (user_id, username, email, success, ip_address, failure_reason) VALUES (?, ?, ?, 0, ?, ?)";
            $login_statement = $connection->prepare($login_query);
            $login_statement->execute([
                $user ? $user['code'] : null,
                $user ? $user['username'] : null,
                $email,
                $ip_address,
                $failure_reason
            ]);

            $response = [
                "success" => false,
                "message" => $attemptResult['message'] ?? "Invalid email or password",
                "attempts" => $attemptResult['attempts'] ?? 0,
                "remaining" => $attemptResult['remaining'] ?? 0
            ];

            if (isset($attemptResult['locked']) && $attemptResult['locked']) {
                $response['locked'] = true;
            }

            echo json_encode($response);
        }
    } catch (PDOException $err) {
        echo json_encode(["success" => false, "message" => $err->getMessage()]);
    }
?>
