<?php
session_start();
require_once '../includes/db.php';

$username = trim($_POST['username']);
$email = trim($_POST['email']);
$password = trim($_POST['password']);
$confirm = trim($_POST['confirm_password']);
// Password validation
$errors = [];
if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters long.";
if (!preg_match('/[A-Z]/', $password)) $errors[] = "Include at least one uppercase letter.";
if (!preg_match('/[a-z]/', $password)) $errors[] = "Include at least one lowercase letter.";
if (!preg_match('/[0-9]/', $password)) $errors[] = "Include at least one number.";
if (!preg_match('/[\W_]/', $password)) $errors[] = "Include at least one special character.";
if ($password !== $confirm) $errors[] = "Passwords do not match.";

if (!empty($errors)) {
    header("Location: ../index.php?error=" . urlencode(implode(' ', $errors)));
    exit;
}

$db = Database::getInstance()->getConnection();

// Check if username/email already exists in users table
$stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username=? OR email=?");
$stmt->execute([$username, $email]);
if ($stmt->fetchColumn() > 0) {
    header("Location: ../index.php?error=" . urlencode("Username or email already exists"));
    exit;
}

// Also check if pending OTP exists for this email
$stmt = $db->prepare("DELETE FROM otp_codes WHERE email=? OR username=?");
$stmt->execute([$email, $username]);  // Delete expired or old OTP attempts

// Hash password
$hash = password_hash($password, PASSWORD_DEFAULT);

// Generate 6-digit numeric OTP code
$otp_code = rand(100000, 999999);

// Insert OTP record (user will be created after verification)
// OTP expires in 15 minutes
$stmt = $db->prepare("INSERT INTO otp_codes (username, email, password_hash, otp_code, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
$stmt->execute([$username, $email, $hash, $otp_code]);

// Get the OTP ID
$otp_id = $db->lastInsertId();

// Store OTP ID in session for verification page
$_SESSION['otp_id'] = $otp_id;

// Redirect to OTP verification page
header("Location: ../pages/verify_otp.php");
exit;
?>
