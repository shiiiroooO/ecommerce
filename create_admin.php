<?php
require_once 'includes/db.php';

$result = '';
$success = false;

try {
    $db = Database::getInstance()->getConnection();
    
    // Admin credentials
    $username = 'admin';
    $email = 'admin@ecommerce.com';
    $password = 'ADMIN@123';
    // Generate hash for ADMIN@123
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Delete existing admin if any
    $stmt = $db->prepare("DELETE FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    
    // Insert new admin
    $stmt = $db->prepare("INSERT INTO admin (username, email, password_hash, is_active) VALUES (?, ?, ?, 1)");
    if ($stmt->execute([$username, $email, $password_hash])) {
        $result = "✓ Admin account created successfully!\n\n";
        
        // Verify it works
        $stmt = $db->prepare("SELECT password_hash FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $result .= "✓ Password verification: PASSED\n\n";
            $result .= "Login Credentials:\n";
            $result .= "Username: admin\n";
            $result .= "Password: ADMIN@123\n\n";
            $result .= "Generated Hash:\n";
            $result .= $password_hash;
            $success = true;
        } else {
            $result = "✗ Password verification failed";
        }
    }
    
} catch (Exception $e) {
    $result = "✗ Error: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        .result {
            background: <?= $success ? '#d4edda' : '#f8d7da' ?>;
            border: 1px solid <?= $success ? '#c3e6cb' : '#f5c2c7' ?>;
            color: <?= $success ? '#155724' : '#842029' ?>;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            white-space: pre-wrap;
            font-family: 'Courier New', monospace;
            line-height: 1.8;
        }
        .button {
            display: block;
            text-align: center;
            margin-top: 20px;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .button:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Admin Account Setup</h1>
        <div class="result"><?= htmlspecialchars($result); ?></div>
        <a href="pages/admin/admin_login.php" class="button">Go to Login</a>
    </div>
</body>
</html>
