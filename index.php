<?php
// index.php - Main Login Page
session_start();

// If already logged in, redirect based on role
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    switch ($role) {
        case 'admin_sec':
            header('Location: pages/admin.php');
            exit;
        case 'staff_user':
            header('Location: pages/staff.php');
            exit;
        case 'regular_user':
            header('Location: pages/shop.php');
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Coffee Shop</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body {
    min-height:100vh;
    background:linear-gradient(rgba(15,23,42,.75),rgba(15,23,42,.75));
    display:flex;
    justify-content:center;
    align-items:center;
}
.container { width:100%; max-width:420px; padding:20px; }
.login-box {
    background:#fff;
    padding:35px;
    border-radius:14px;
    box-shadow:0 25px 50px rgba(0,0,0,.25);
}
.login-box h1 { text-align:center; color:#1e40af; }
.subtitle { text-align:center; color:#64748b; margin-bottom:25px; }
.alert {
    padding:12px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:14px;
}
.alert-danger { background:#fee2e2; color:#991b1b; }
.alert-success { background:#dcfce7; color:#166534; }
.form-group { margin-bottom:16px; }
label { display:block; margin-bottom:6px; color:#334155; }
input {
    width:100%;
    padding:11px;
    border-radius:8px;
    border:1px solid #cbd5f5;
}
.btn {
    width:100%;
    padding:12px;
    border:none;
    border-radius:10px;
    background:linear-gradient(135deg,#2563eb,#1e40af);
    color:#fff;
    font-size:16px;
    cursor:pointer;
}
.links {
    display:flex;
    justify-content:space-between;
    margin-top:18px;
}
.links a {
    font-size:13px;
    color:#2563eb;
    text-decoration:none;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.3s;
    justify-content: center;
    align-items: center;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal.show { display: flex; }

.modal-content {
    background-color: #fff;
    padding: 40px;
    border-radius: 14px;
    box-shadow: 0 25px 50px rgba(0,0,0,.3);
    text-align: center;
    max-width: 400px;
    animation: slideUp 0.3s;
}

@keyframes slideUp {
    from {
        transform: translateY(50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.modal-title {
    font-size: 24px;
    margin-bottom: 10px;
    color: #1e40af;
}

.modal-message {
    color: #64748b;
    margin-bottom: 30px;
    font-size: 15px;
}

.modal-btn {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 16px;
    transition: 0.3s;
}

.modal-btn:hover {
    background: linear-gradient(135deg, #1e40af, #1d3a8a);
}

.success .modal-icon { color: #16a34a; }
.success .modal-title { color: #16a34a; }

.error .modal-icon { color: #dc2626; }
.error .modal-title { color: #dc2626; }

/* Password validation styles */
input[name="password"] {
    transition: border-color 0.3s;
}

input[name="password"].valid {
    border-color: #16a34a !important;
    background-color: #f0fdf4;
}

input[name="password"].invalid {
    border-color: #dc2626 !important;
    background-color: #fef2f2;
}

input[name="confirm_password"] {
    transition: border-color 0.3s;
}

input[name="confirm_password"].valid {
    border-color: #16a34a !important;
    background-color: #f0fdf4;
}

input[name="confirm_password"].invalid {
    border-color: #dc2626 !important;
    background-color: #fef2f2;
}
</style>
</head>
<body>

<div class="container">
<div class="login-box">

<h1>Coffee Shop</h1>
<p class="subtitle">Login</p>

<!-- LOGIN FORM -->
<form method="POST" action="api/login.php" id="loginForm">
    <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" value="<?php echo isset($_GET['username']) ? htmlspecialchars($_GET['username']) : ''; ?>" required />
    </div>
    <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required />
    </div>
    <button class="btn">Login</button>
</form>

<form method="POST" action="api/register.php" id="registerForm" style="display:none;">
    <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" required />
    </div>
    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" required />
    </div>
    <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" id="registerPassword" required />
    </div>
    <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" id="confirmPassword" required />
    </div>
    <small>Password must be at least 8 characters and include uppercase, lowercase, number, and special character.</small>
    <br><br>
    <button class="btn" type="submit">Register</button>
</form>


<div class="links">
    <a href="#" onclick="toggleForms()">Don’t have an account? Register</a>
    <a href="pages/guest.php">Continue as Guest</a>
</div>
</div>
</div>

<!-- Modal -->
<div id="responseModal" class="modal">
    <div class="modal-content">
        <div class="modal-icon" id="modalIcon">✓</div>
        <div class="modal-title" id="modalTitle">Success</div>
        <div class="modal-message" id="modalMessage">Operation completed successfully</div>
        <button class="modal-btn" onclick="closeModal()">OK</button>
    </div>
</div>

<script>
function toggleForms() {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    if (loginForm.style.display === 'none') {
        loginForm.style.display = 'block';
        registerForm.style.display = 'none';
    } else {
        loginForm.style.display = 'none';
        registerForm.style.display = 'block';
    }
}

function validatePassword() {
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Password validation rules
    const hasMinLength = password.length >= 8;
    const hasUppercase = /[A-Z]/.test(password);
    const hasLowercase = /[a-z]/.test(password);
    const hasNumber = /\d/.test(password);
    const hasSpecialChar = /[\W_]/.test(password);
    
    const passwordInput = document.getElementById('registerPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    
    // Check if all password requirements are met
    const passwordValid = hasMinLength && hasUppercase && hasLowercase && hasNumber && hasSpecialChar;
    
    // Update password field color
    if (password.length > 0) {
        if (passwordValid) {
            passwordInput.classList.remove('invalid');
            passwordInput.classList.add('valid');
        } else {
            passwordInput.classList.remove('valid');
            passwordInput.classList.add('invalid');
        }
    } else {
        passwordInput.classList.remove('valid', 'invalid');
    }
    
    // Check if passwords match
    const passwordsMatch = password === confirmPassword && passwordValid;
    
    // Update confirm password field color
    if (confirmPassword.length > 0) {
        if (passwordsMatch) {
            confirmPasswordInput.classList.remove('invalid');
            confirmPasswordInput.classList.add('valid');
        } else {
            confirmPasswordInput.classList.remove('valid');
            confirmPasswordInput.classList.add('invalid');
        }
    } else {
        confirmPasswordInput.classList.remove('valid', 'invalid');
    }
}

// Add event listeners for real-time validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('registerPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const registerForm = document.getElementById('registerForm');
    
    if (passwordInput) {
        passwordInput.addEventListener('input', validatePassword);
        passwordInput.addEventListener('change', validatePassword);
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', validatePassword);
        confirmPasswordInput.addEventListener('change', validatePassword);
    }
    
    // Prevent form submission if password is invalid
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('registerPassword');
            const confirmPassword = document.getElementById('confirmPassword');
            
            // Check if both have valid class
            if (!password.classList.contains('valid') || !confirmPassword.classList.contains('valid')) {
                e.preventDefault();
                alert('Please ensure both passwords are valid and match');
            }
        });
    }
});

function closeModal() {
    document.getElementById('responseModal').classList.remove('show');
}

// Check for error or success messages in URL
window.addEventListener('load', function() {
    const params = new URLSearchParams(window.location.search);
    const modal = document.getElementById('responseModal');
    const modalIcon = document.getElementById('modalIcon');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    
    if (params.has('error')) {
        const error = params.get('error');
        modal.classList.add('show', 'error');
        modalIcon.textContent = '✕';
        modalTitle.textContent = 'Login Failed';
        modalMessage.textContent = getErrorMessage(error);
        
        // Remove error from URL
        window.history.replaceState({}, document.title, window.location.pathname);
    } else if (params.has('success')) {
        const success = params.get('success');
        modal.classList.add('show', 'success');
        modalIcon.textContent = '✓';
        modalTitle.textContent = 'Success';
        modalMessage.textContent = getSuccessMessage(success);
        
        // Remove success from URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});

function getErrorMessage(error) {
    let lockoutMsg = '<?php echo isset($_SESSION["lockout_error"]) ? addslashes($_SESSION["lockout_error"]) : "Account is locked. Try again later."; ?>';
    let loginMsg = '<?php echo isset($_SESSION["login_error"]) ? addslashes($_SESSION["login_error"]) : "Invalid username or password"; ?>';
    
    const messages = {
        'invalid': loginMsg || 'Invalid username or password',
        'locked': lockoutMsg || 'Account is locked. Try again later.',
        'disabled': 'Account disabled.',
        'password_mismatch': 'Passwords do not match.',
        'weak_password': 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.'
    };
    return messages[error] || 'Login failed.';
}

function getSuccessMessage(success) {
    const messages = {
        'registered': 'Registration successful! Please log in.',
        'verified': 'Email verified successfully. You may now log in.'
    };
    return messages[success] || 'Operation completed successfully.';
}
</script>

</body>
</html>
