<?php
    //index.php

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <title>Login UI</title>
</head>
<body>

    <!-- Login Form -->
    <div class="login-box" id="loginBox">
        <h2>LOGIN</h2>
        <form id="loginForm">
            <div class="input-box">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/regular/envelope.svg" alt="Email" class="input-icon">
                <input type="email" id="loginEmail" placeholder="Email" required>
            </div>

            <div class="input-box password-container">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/lock.svg" alt="Password" class="input-icon">
                <input type="password" id="loginPassword" placeholder="Password" required>
                <i class="fa-solid fa-eye" id="toggleLoginPassword"></i>
            </div>
            <div class="error-message" id="loginError"></div>

            <div class="remember">
                <input type="checkbox" id="remember">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="login-btn" onclick="submitForm()">Submit</button>
        </form>

        <div class="social-buttons">
            <button class="fb-btn"><img src="Facebook.png" alt="Facebook" class="social-icon"> Facebook</button>
            <button class="google-btn"><img src="Google.png" alt="Google" class="social-icon"> Google</button>
        </div>

        <div class="signup">
            Don't have an account? <a href="#" id="showSignup">Sign up</a>
        </div>
    </div>

    <!-- Signup Form -->
    <div class="login-box" id="signupBox" style="display: none;">
        <h2>SIGN UP</h2>
        <form id="signupForm">
            <div class="input-box">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/user.svg" alt="Name" class="input-icon">
                <input type="text" id="signupName" placeholder="Full Name" required>
            </div>

            <div class="input-box">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/regular/envelope.svg" alt="Email" class="input-icon">
                <input type="email" id="signupEmail" placeholder="Email" required>
            </div>

            <div class="input-box password-container">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/lock.svg" alt="Password" class="input-icon">
                <input type="password" id="signupPassword" placeholder="Password" required>
                <i class="fa-solid fa-eye" id="toggleSignupPassword"></i>
            </div>
            <div class="error-message" id="signupError"></div>

            <div class="input-box password-container">
                <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/lock.svg" alt="Confirm Password" class="input-icon">
                <input type="password" id="signupConfirmPassword" placeholder="Confirm Password" required>
                <i class="fa-solid fa-eye" id="toggleConfirmPassword"></i>
            </div>
            <div class="error-message" id="confirmError"></div>

            <button type="submit" class="login-btn">SIGN UP</button>
        </form>

        <div class="signup">
            Already have an account? <a href="#" id="showLogin">Login</a>
        </div>
    </div>

    <!-- Dashboard (Logged In) -->
    <div class="login-box" id="dashboardBox" style="display: none;">
        <div class="user-info">
            <i class="fa-solid fa-circle-user user-icon"></i>
            <h2>Welcome!</h2>
            <p id="userName" class="user-name"></p>
            <p id="userEmail" class="user-email"></p>
        </div>

        <button class="logout-btn" id="logoutBtn">
            <i class="fa-solid fa-sign-out-alt"></i> Logout
        </button>
    </div>
    <script src="js/script.js"></script>
</body>
</html>