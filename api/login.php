<?php
session_start();
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$username = trim($_POST['username']);
$password = trim($_POST['password']);

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM users WHERE username=?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: ../index.php?error=invalid&username=" . urlencode($username));
    exit;
}

// Check if account is locked
if ($user['locked_until']) {
    $locked_until = strtotime($user['locked_until']);
    $now = time();
    
    if ($now < $locked_until) {
        $remaining_seconds = $locked_until - $now;
        $minutes = floor($remaining_seconds / 60);
        $seconds = $remaining_seconds % 60;
        $_SESSION['lockout_error'] = "Account is locked. Try again in {$minutes}m {$seconds}s";
        header("Location: ../index.php?error=locked&username=" . urlencode($username));
        exit;
    } else {
        // Lock period expired, reset
        $stmt = $db->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
    }
}

// Verify password
if (!password_verify($password, $user['password_hash'])) {
    // Increment failed attempts
    $new_attempts = $user['failed_attempts'] + 1;
    
    if ($new_attempts >= 3) {
        // Lock account for 15 minutes
        $locked_until = date('Y-m-d H:i:s', time() + (15 * 60));
        $stmt = $db->prepare("UPDATE users SET failed_attempts = ?, locked_until = ? WHERE user_id = ?");
        $stmt->execute([$new_attempts, $locked_until, $user['user_id']]);
        $_SESSION['lockout_error'] = 'Account locked after 3 failed attempts. Try again in 15 minutes.';
        header("Location: ../index.php?error=locked&username=" . urlencode($username));
    } else {
        $stmt = $db->prepare("UPDATE users SET failed_attempts = ? WHERE user_id = ?");
        $stmt->execute([$new_attempts, $user['user_id']]);
        $remaining_attempts = 3 - $new_attempts;
        $_SESSION['login_error'] = "Invalid password. $remaining_attempts attempt(s) remaining.";
        header("Location: ../index.php?error=invalid&username=" . urlencode($username));
    }
    exit;
}

// Successful login: reset failed attempts
$stmt = $db->prepare("UPDATE users SET failed_attempts=0, locked_until=NULL WHERE user_id=?");
$stmt->execute([$user['user_id']]);

// Check if verified
if ($user['is_verified'] == 0 && $user['role'] === 'regular_user') {
    // Generate and store OTP code in database
    $otp_code = rand(100000, 999999);
    $stmt = $db->prepare("UPDATE users SET otp_code=? WHERE user_id=?");
    $stmt->execute([$otp_code, $user['user_id']]);
    
    $_SESSION['otp_user_id'] = $user['user_id'];
    header("Location: ../pages/verify_otp.php");
    exit;
}

// Save session
$_SESSION['user'] = [
    'user_id' => $user['user_id'],
    'username' => $user['username'],
    'email' => $user['email'],
    'role' => $user['role']
];

// Redirect based on role
switch ($user['role']) {
    case 'admin_sec': header("Location: ../pages/admin.php"); break;
    case 'staff_user': header("Location: ../pages/staff.php"); break;
    case 'regular_user': header("Location: ../pages/shop.php"); break;
    default: header("Location: ../pages/guest.php"); break;
}
exit;
?>
