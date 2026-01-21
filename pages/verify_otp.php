<?php
session_start();
require_once '../includes/db.php';

// Check if user has OTP session from registration
if (!isset($_SESSION['otp_id'])) {
    header("Location: ../index.php");
    exit;
}

$otp_id = $_SESSION['otp_id'];
$error = '';
$success = '';
$show_modal = false;
$modal_type = '';
$should_redirect = false;  // Track if we should redirect to login

// Get OTP record from otp_codes table
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM otp_codes WHERE otp_id=?");
$stmt->execute([$otp_id]);
$otp_record = $stmt->fetch();

if (!$otp_record) {
    header("Location: ../index.php");
    exit;
}

// Check if OTP has expired
if (strtotime($otp_record['expires_at']) < time()) {
    $error = "OTP code has expired. Please register again.";
    $show_modal = true;
    $modal_type = 'error';
}

// Handle OTP verification and resend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'resend') {
        // Generate new OTP code
        $new_otp = rand(100000, 999999);
        $stmt = $db->prepare("UPDATE otp_codes SET otp_code=?, created_at=NOW(), expires_at=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE otp_id=?");
        $stmt->execute([$new_otp, $otp_id]);
        
        $success = "New OTP code has been generated! Check the database.";
        $show_modal = true;
        $modal_type = 'success';
        $should_redirect = false;  // Don't redirect, stay on page
        
        // Refresh OTP record to get new OTP
        $stmt = $db->prepare("SELECT * FROM otp_codes WHERE otp_id=?");
        $stmt->execute([$otp_id]);
        $otp_record = $stmt->fetch();
    } else {
        // Verify OTP
        $entered_otp = trim($_POST['otp'] ?? '');
        
        if ($entered_otp === '') {
            $error = "Please enter the OTP code.";
            $show_modal = true;
            $modal_type = 'error';
            $should_redirect = false;
        } elseif (strtotime($otp_record['expires_at']) < time()) {
            // OTP has expired
            $error = "OTP code has expired. Please request a new one.";
            $show_modal = true;
            $modal_type = 'error';
            $should_redirect = false;
        } elseif ((int)$entered_otp === (int)$otp_record['otp_code']) {
            // OTP is correct - create user in users table
            $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, role, is_verified) VALUES (?, ?, ?, 'regular_user', 1)");
            $stmt->execute([$otp_record['username'], $otp_record['email'], $otp_record['password_hash']]);
            
            // Delete OTP record after successful verification
            $stmt = $db->prepare("DELETE FROM otp_codes WHERE otp_id=?");
            $stmt->execute([$otp_id]);
            
            // Clear OTP session
            unset($_SESSION['otp_id']);
            
            $success = "Email verified successfully! You can now login.";
            $show_modal = true;
            $modal_type = 'success';
            $should_redirect = true;  // Redirect to login on successful verification
        } else {
            $error = "Invalid OTP code. Please try again.";
            $show_modal = true;
            $modal_type = 'error';
            $should_redirect = false;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Verify Email - Coffee Shop</title>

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
.otp-box {
    background:#fff;
    padding:35px;
    border-radius:14px;
    box-shadow:0 25px 50px rgba(0,0,0,.25);
}
.otp-box h1 { text-align:center; color:#1e40af; margin-bottom:10px; }
.subtitle { text-align:center; color:#64748b; margin-bottom:25px; font-size:14px; }
.form-group { margin-bottom:16px; }
label { display:block; margin-bottom:6px; color:#334155; }
input {
    width:100%;
    padding:11px;
    border-radius:8px;
    border:1px solid #cbd5f5;
    font-size:20px;
    text-align:center;
    letter-spacing:5px;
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
    transition: 0.3s;
}
.btn:hover { background:linear-gradient(135deg,#1e40af,#1d3a8a); }
.info-text { text-align:center; color:#666; font-size:13px; }

.links {
    display: flex;
    justify-content: center;
    margin-top: 15px;
}

.links a {
    font-size: 13px;
    color: #2563eb;
    text-decoration: none;
}

.links a:hover {
    text-decoration: underline;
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
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal.show { display: flex; }
.modal { justify-content: center; align-items: center; }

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

.button-group {
    display: flex;
    gap: 10px;
    margin-bottom: 16px;
}

.btn-secondary {
    flex: 1;
    padding: 12px;
    border: 2px solid #2563eb;
    border-radius: 10px;
    background: white;
    color: #2563eb;
    font-size: 14px;
    cursor: pointer;
    transition: 0.3s;
}

.btn-secondary:hover {
    background: #f0f7ff;
}
</style>
</head>
<body>

<div class="container">
<div class="otp-box">

<h1>Verify Email</h1>
<p class="subtitle">An OTP code has been sent to your registered email. Enter it below to complete registration.</p>

<form method="POST">
    <div class="form-group">
        <label>Enter OTP Code</label>
        <input type="text" name="otp" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus />
    </div>
    <button type="submit" class="btn" name="action" value="verify">Verify OTP</button>
</form>

<div class="links">
    <form method="POST" style="display:inline;">
        <button type="submit" style="background:none; border:none; color:#2563eb; font-size:13px; cursor:pointer; text-decoration:none; padding:0;" name="action" value="resend">Didn't receive OTP? Resend</button>
    </form>
</div>

<p class="info-text">A 6-digit OTP code has been sent to your registered email. Enter it below.</p>

</div>
</div>

<!-- Modal -->
<div id="responseModal" class="modal <?php echo $show_modal ? 'show' : ''; ?> <?php echo $modal_type; ?>" data-redirect="<?php echo $should_redirect ? 'true' : 'false'; ?>">
    <div class="modal-content">
        <div class="modal-icon">
            <?php echo $modal_type === 'success' ? '✓' : '✕'; ?>
        </div>
        <div class="modal-title">
            <?php echo $modal_type === 'success' ? 'Registration Successful!' : 'Registration Failed'; ?>
        </div>
        <div class="modal-message">
            <?php echo htmlspecialchars($success ?: $error); ?>
        </div>
        <button class="modal-btn" onclick="handleModal()">
            <?php echo $should_redirect ? 'Go to Login' : 'OK'; ?>
        </button>
    </div>
</div>

<script>
function handleModal() {
    const modal = document.getElementById('responseModal');
    const shouldRedirect = modal.getAttribute('data-redirect') === 'true';
    
    if (shouldRedirect) {
        window.location.href = '../index.php?success=verified';
    } else {
        modal.classList.remove('show');
    }
}
</script>

</body>
</html>

</div>
</div>

</body>
</html>
