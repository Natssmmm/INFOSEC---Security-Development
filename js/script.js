const loginBox = document.getElementById('loginBox');
const signupBox = document.getElementById('signupBox');
const dashboardBox = document.getElementById('dashboardBox');
const loginForm = document.getElementById('loginForm');
const signupForm = document.getElementById('signupForm');
const showSignup = document.getElementById('showSignup');
const showLogin = document.getElementById('showLogin');
const logoutBtn = document.getElementById('logoutBtn');

// Token management
let currentToken = localStorage.getItem('jwt_token');

// Check if user is already logged in on page load
$(document).ready(function() {
    if (currentToken) {
        verifyToken(currentToken);
    }
});

showSignup.addEventListener('click', function(e) {
    e.preventDefault();
    loginBox.style.display = 'none';
    signupBox.style.display = 'block';
    hideForgotPassword();
});

showLogin.addEventListener('click', function(e) {
    e.preventDefault();
    signupBox.style.display = 'none';
    loginBox.style.display = 'block';
    hideForgotPassword();
});

function setupPasswordToggle(toggleId, inputId) {
    const toggleBtn = document.getElementById(toggleId);
    const passwordInput = document.getElementById(inputId);

    toggleBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
}

setupPasswordToggle('toggleLoginPassword', 'loginPassword');
setupPasswordToggle('toggleSignupPassword', 'signupPassword');
setupPasswordToggle('toggleConfirmPassword', 'signupConfirmPassword');

// Login form with JWT
$('#loginForm').on('submit', function(e) {
    e.preventDefault();
    
    var email = $('#loginEmail').val();
    var password = $('#loginPassword').val();
    var errorDiv = $('#loginError');
    
    errorDiv.text('');

    $.ajax({
        url: 'api/login.php',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/x-www-form-urlencoded',
        data: {
            email: email,
            password: password
        },
        success: function(response) {
            if (response.success) {
                // Store JWT token
                currentToken = response.token;
                localStorage.setItem('jwt_token', currentToken);
                
                // Show dashboard
                $('#loginBox').hide();
                $('#signupBox').hide();
                $('#dashboardBox').show();
                $('#userName').text(response.user.first_name + ' ' + response.user.last_name);
                $('#userEmail').text(response.user.email_address);
                
                // Show role badge
                showRoleBadge(response.user.role);
            } else {
                errorDiv.text(response.message);
                
                // Show remaining attempts if available
                if (response.remaining !== undefined && !response.locked) {
                    errorDiv.append(`<br><small>Attempts remaining: ${response.remaining}</small>`);
                }
            }
        },
        error: function(xhr, status, error) {
            errorDiv.text('Connection error: ' + error);
        }
    });
});

// Signup form
signupForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const name = document.getElementById('signupName').value;
    const email = document.getElementById('signupEmail').value;
    const password = document.getElementById('signupPassword').value;
    const confirmPassword = document.getElementById('signupConfirmPassword').value;
    const errorDiv = document.getElementById('signupError');
    const confirmErrorDiv = document.getElementById('confirmError');

    errorDiv.innerText = '';
    confirmErrorDiv.innerText = '';

    let hasError = false;

    if (password.length < 6) {
        errorDiv.innerText = 'Password must be at least 6 characters!';
        hasError = true;
    }

    if (password !== confirmPassword) {
        confirmErrorDiv.innerText = 'Passwords do not match!';
        hasError = true;
    }

    if (!hasError) {
        const nameParts = name.trim().split(/\s+/);
        let firstName, middleName, lastName;
        
        if (nameParts.length === 1) {
            firstName = nameParts[0];
            middleName = '';
            lastName = nameParts[0];
        } else if (nameParts.length === 2) {
            firstName = nameParts[0];
            middleName = '';
            lastName = nameParts[1];
        } else {
            firstName = nameParts[0];
            middleName = nameParts.slice(1, -1).join(' ');
            lastName = nameParts[nameParts.length - 1];
        }

        $.ajax({
            url: 'api/create-user.php',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/x-www-form-urlencoded',
            data: {
                first_name: firstName,
                middle_name: middleName,
                last_name: lastName,
                username: email.split('@')[0],
                password: password,
                email_address: email,
                mobile_no: '0000-000-0000'
            },
            success: function(response) {
                if (response.success) {
                    loginBox.style.display = 'none';
                    signupBox.style.display = 'none';
                    dashboardBox.style.display = 'block';
                    document.getElementById('userName').innerText = name;
                    document.getElementById('userEmail').innerText = email;
                    alert('Registration successful!');
                } else {
                    errorDiv.innerText = response.message || 'Registration failed. Please try again.';
                }
            },
            error: function(xhr, status, error) {
                errorDiv.innerText = 'Connection error: ' + error;
            }
        });
    }
});

// Logout with JWT blacklisting
logoutBtn.addEventListener('click', function() {
    if (currentToken) {
        $.ajax({
            url: 'api/logout.php',
            type: 'POST',
            dataType: 'json',
            headers: {
                'Authorization': 'Bearer ' + currentToken
            },
            success: function(response) {
                console.log('Logout response:', response);
            },
            error: function(xhr, status, error) {
                console.error('Logout error:', error);
            },
            complete: function() {
                // Clear token and show login
                currentToken = null;
                localStorage.removeItem('jwt_token');
                showLoginBox();
            }
        });
    } else {
        showLoginBox();
    }
});

function showLoginBox() {
    dashboardBox.style.display = 'none';
    signupBox.style.display = 'none';
    loginBox.style.display = 'block';
    
    loginForm.reset();
    signupForm.reset();
    
    document.getElementById('loginError').innerText = '';
    document.getElementById('signupError').innerText = '';
    document.getElementById('confirmError').innerText = '';
}

function submitForm() {
    // Form submission is handled by jQuery
}

// Verify token on page load
function verifyToken(token) {
    $.ajax({
        url: 'api/verify-token.php',
        type: 'GET',
        dataType: 'json',
        headers: {
            'Authorization': 'Bearer ' + token
        },
        success: function(response) {
            if (response.valid) {
                // Token is valid, show dashboard
                $('#loginBox').hide();
                $('#signupBox').hide();
                $('#dashboardBox').show();
                $('#userName').text(response.user.username);
                $('#userEmail').text(response.user.email);
                showRoleBadge(response.user.role);
            } else {
                // Token invalid, clear and show login
                currentToken = null;
                localStorage.removeItem('jwt_token');
                showLoginBox();
            }
        },
        error: function() {
            // Error verifying token, show login
            currentToken = null;
            localStorage.removeItem('jwt_token');
            showLoginBox();
        }
    });
}

// Show role badge
function showRoleBadge(role) {
    // Remove existing badge if any
    $('.role-badge').remove();
    
    // Add role badge
    const badgeClass = role === 'admin' ? 'badge-admin' : 'badge-user';
    const badgeHtml = `<span class="role-badge ${badgeClass}">${role.toUpperCase()}</span>`;
    $('#userName').after(badgeHtml);
}

// ============================================
// PASSWORD RESET FUNCTIONALITY
// ============================================

// Add forgot password link to login form
$(document).ready(function() {
    // Add forgot password link after login form
    if (!$('#forgotPasswordLink').length) {
        $('#loginForm').after(`
            <div class="forgot-password-link">
                <a href="#" id="forgotPasswordLink">Forgot Password?</a>
            </div>
        `);
    }
    
    // Add forgot password form (hidden by default)
    if (!$('#forgotPasswordBox').length) {
        $('body').append(`
            <div class="login-box" id="forgotPasswordBox" style="display: none;">
                <h2>RESET PASSWORD</h2>
                <form id="forgotPasswordForm">
                    <div class="input-box">
                        <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/regular/envelope.svg" alt="Email" class="input-icon">
                        <input type="email" id="resetEmail" placeholder="Enter your email" required>
                    </div>
                    <div class="error-message" id="forgotError"></div>
                    <div class="success-message" id="forgotSuccess"></div>
                    <button type="submit" class="login-btn">Send Reset Link</button>
                </form>
                <div class="signup">
                    Remember your password? <a href="#" id="backToLogin">Login</a>
                </div>
            </div>
            
            <div class="login-box" id="resetPasswordBox" style="display: none;">
                <h2>NEW PASSWORD</h2>
                <form id="resetPasswordForm">
                    <input type="hidden" id="resetToken">
                    <div class="input-box password-container">
                        <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/lock.svg" alt="Password" class="input-icon">
                        <input type="password" id="newPassword" placeholder="New Password" required>
                        <i class="fa-solid fa-eye" id="toggleNewPassword"></i>
                    </div>
                    <div class="input-box password-container">
                        <img src="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/svgs/solid/lock.svg" alt="Confirm Password" class="input-icon">
                        <input type="password" id="confirmNewPassword" placeholder="Confirm New Password" required>
                        <i class="fa-solid fa-eye" id="toggleConfirmNewPassword"></i>
                    </div>
                    <div class="error-message" id="resetError"></div>
                    <div class="success-message" id="resetSuccess"></div>
                    <button type="submit" class="login-btn">Reset Password</button>
                </form>
            </div>
        `);
        
        // Setup password toggles for new fields
        setupPasswordToggle('toggleNewPassword', 'newPassword');
        setupPasswordToggle('toggleConfirmNewPassword', 'confirmNewPassword');
    }
    
    // Forgot password link click
    $(document).on('click', '#forgotPasswordLink', function(e) {
        e.preventDefault();
        $('#loginBox').hide();
        $('#forgotPasswordBox').show();
    });
    
    // Back to login link click
    $(document).on('click', '#backToLogin', function(e) {
        e.preventDefault();
        $('#forgotPasswordBox').hide();
        $('#loginBox').show();
    });
    
    // Forgot password form submission
    $(document).on('submit', '#forgotPasswordForm', function(e) {
        e.preventDefault();
        
        var email = $('#resetEmail').val();
        var errorDiv = $('#forgotError');
        var successDiv = $('#forgotSuccess');
        
        errorDiv.text('');
        successDiv.text('');
        
        $.ajax({
            url: 'api/forgot-password.php',
            type: 'POST',
            dataType: 'json',
            data: { email: email },
            success: function(response) {
                if (response.success) {
                    successDiv.text(response.message);
                    // In demo mode, show the token
                    if (response.token) {
                        successDiv.append(`<br><small>Demo token: ${response.token}</small>`);
                        // Auto-fill token for demo
                        $('#resetToken').val(response.token);
                        // Show reset password form
                        setTimeout(function() {
                            $('#forgotPasswordBox').hide();
                            $('#resetPasswordBox').show();
                        }, 2000);
                    }
                } else {
                    errorDiv.text(response.message);
                }
            },
            error: function(xhr, status, error) {
                errorDiv.text('Connection error: ' + error);
            }
        });
    });
    
    // Reset password form submission
    $(document).on('submit', '#resetPasswordForm', function(e) {
        e.preventDefault();
        
        var token = $('#resetToken').val();
        var newPassword = $('#newPassword').val();
        var confirmNewPassword = $('#confirmNewPassword').val();
        var errorDiv = $('#resetError');
        var successDiv = $('#resetSuccess');
        
        errorDiv.text('');
        successDiv.text('');
        
        if (newPassword !== confirmNewPassword) {
            errorDiv.text('Passwords do not match!');
            return;
        }
        
        if (newPassword.length < 6) {
            errorDiv.text('Password must be at least 6 characters!');
            return;
        }
        
        $.ajax({
            url: 'api/reset-password.php',
            type: 'POST',
            dataType: 'json',
            data: {
                token: token,
                new_password: newPassword,
                confirm_password: confirmNewPassword
            },
            success: function(response) {
                if (response.success) {
                    successDiv.text(response.message + ' You can now login with your new password.');
                    setTimeout(function() {
                        $('#resetPasswordBox').hide();
                        $('#loginBox').show();
                        // Clear forms
                        $('#forgotPasswordForm')[0].reset();
                        $('#resetPasswordForm')[0].reset();
                    }, 2000);
                } else {
                    errorDiv.text(response.message);
                }
            },
            error: function(xhr, status, error) {
                errorDiv.text('Connection error: ' + error);
            }
        });
    });
});

function hideForgotPassword() {
    $('#forgotPasswordBox').hide();
    $('#resetPasswordBox').hide();
}
