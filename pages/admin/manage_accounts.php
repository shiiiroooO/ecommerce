<?php
session_start();
require_once '../../includes/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: ../adminsec.php");
    exit;
}

$admin = $_SESSION['admin'];
$db = Database::getInstance()->getConnection();
$error = '';
$success = '';

// Handle account actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Add new admin account
    if ($action === 'add_admin') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required';
        } else {
            // Check if username/email already exists
            $stmt = $db->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'admin_sec')");
                if ($stmt->execute([$username, $email, $hash])) {
                    $success = 'Admin account created successfully';
                } else {
                    $error = 'Failed to create admin account';
                }
            }
        }
    }

    // Add new staff account
    elseif ($action === 'add_staff') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required';
        } else {
            // Check if username/email already exists
            $stmt = $db->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'staff_user')");
                if ($stmt->execute([$username, $email, $hash])) {
                    $success = 'Staff account created successfully';
                } else {
                    $error = 'Failed to create staff account';
                }
            }
        }
    }

    // Edit admin account
    elseif ($action === 'edit_admin') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!$user_id || empty($username) || empty($email)) {
            $error = 'All fields are required';
        } else {
            // Check if username/email already exists for other users
            $stmt = $db->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
            $stmt->execute([$username, $email, $user_id]);
            if ($stmt->fetch()) {
                $error = 'Username or email already in use';
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ? AND role = 'admin_sec'");
                if ($stmt->execute([$username, $email, $user_id])) {
                    $success = 'Admin account updated successfully';
                } else {
                    $error = 'Failed to update admin account';
                }
            }
        }
    }

    // Edit staff account
    elseif ($action === 'edit_staff') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (!$user_id || empty($username) || empty($email)) {
            $error = 'All fields are required';
        } else {
            // Check if username/email already exists for other users
            $stmt = $db->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
            $stmt->execute([$username, $email, $user_id]);
            if ($stmt->fetch()) {
                $error = 'Username or email already in use';
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ? AND role = 'staff_user'");
                if ($stmt->execute([$username, $email, $user_id])) {
                    $success = 'Staff account updated successfully';
                } else {
                    $error = 'Failed to update staff account';
                }
            }
        }
    }

    // Delete admin account
    elseif ($action === 'delete_admin') {
        $user_id = intval($_POST['user_id'] ?? 0);
        if ($user_id && $user_id != $admin['user_id']) {
            $stmt = $db->prepare("DELETE FROM users WHERE user_id = ? AND role = 'admin_sec'");
            if ($stmt->execute([$user_id])) {
                $success = 'Admin account deleted successfully';
            } else {
                $error = 'Failed to delete admin account';
            }
        } else {
            $error = 'Cannot delete your own account';
        }
    }

    // Delete staff account
    elseif ($action === 'delete_staff') {
        $user_id = intval($_POST['user_id'] ?? 0);
        if ($user_id) {
            $stmt = $db->prepare("DELETE FROM users WHERE user_id = ? AND role = 'staff_user'");
            if ($stmt->execute([$user_id])) {
                $success = 'Staff account deleted successfully';
            } else {
                $error = 'Failed to delete staff account';
            }
        }
    }

    // Reset password
    elseif ($action === 'reset_password') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $new_password = trim($_POST['new_password'] ?? '');

        if (!$user_id || empty($new_password)) {
            $error = 'Password is required';
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ? AND role IN ('admin_sec', 'staff_user')");
            if ($stmt->execute([$hash, $user_id])) {
                $success = 'Password reset successfully';
            } else {
                $error = 'Failed to reset password';
            }
        }
    }
}

// Get all admin accounts
$stmt = $db->prepare("SELECT user_id, username, email, created_at FROM users WHERE role = 'admin_sec' ORDER BY created_at DESC");
$stmt->execute();
$admins = $stmt->fetchAll();

// Get all staff accounts
$stmt = $db->prepare("SELECT user_id, username, email, created_at FROM users WHERE role = 'staff_user' ORDER BY created_at DESC");
$stmt->execute();
$staff_accounts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Account Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header h1 { font-size: 24px; }
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .logout-btn {
            background: white;
            color: #667eea;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .logout-btn:hover { background: #f0f0f0; }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }
        .tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #999;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        .tab-content {
            display: none;
            animation: fadeIn 0.3s;
        }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #f5c6cb;
        }
        .section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .section h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        form {
            display: grid;
            gap: 15px;
            margin-bottom: 20px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .form-row.full { grid-template-columns: 1fr; }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        button[type="submit"] {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s;
        }
        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.3);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #ddd;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover { background: #f9f9f9; }
        .action-btns {
            display: flex;
            gap: 8px;
        }
        .btn-small {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }
        .btn-edit {
            background: #007bff;
            color: white;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-reset {
            background: #ffc107;
            color: black;
        }
        .btn-small:hover {
            opacity: 0.8;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
        }
        .modal-close {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        .modal-close:hover { color: #333; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-users"></i> Account Management</h1>
        <div class="header-right">
            <span>Admin: <strong><?= htmlspecialchars($admin['username']); ?></strong></span>
            <a href="dashboard.php" class="logout-btn">Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <?php if (!empty($success)): ?>
            <div class="message success"><?= htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="message error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('admins')">Admin Accounts</button>
            <button class="tab-btn" onclick="switchTab('staff')">Staff Accounts</button>
        </div>

        <!-- Admin Accounts Management -->
        <div id="admins" class="tab-content active">
            <div class="section">
                <h3>Create New Admin Account</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_admin">
                    <div class="form-row">
                        <div><label>Username</label><input type="text" name="username" required></div>
                        <div><label>Email</label><input type="email" name="email" required></div>
                    </div>
                    <div><label>Password</label><input type="password" name="password" required></div>
                    <button type="submit">Create Admin Account</button>
                </form>
            </div>

            <div class="section">
                <h3>Admin Accounts</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $admin_user): ?>
                        <tr>
                            <td><?= htmlspecialchars($admin_user['username']); ?></td>
                            <td><?= htmlspecialchars($admin_user['email']); ?></td>
                            <td><?= date('M d, Y', strtotime($admin_user['created_at'])); ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-small btn-edit" onclick="editAdmin(<?= $admin_user['user_id']; ?>)">Edit</button>
                                    <button class="btn-small btn-reset" onclick="resetPassword(<?= $admin_user['user_id']; ?>)">Reset Pass</button>
                                    <?php if ($admin_user['user_id'] != $admin['user_id']): ?>
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="delete_admin">
                                        <input type="hidden" name="user_id" value="<?= $admin_user['user_id']; ?>">
                                        <button type="submit" class="btn-small btn-delete" onclick="return confirm('Delete this admin account?')">Delete</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Staff Accounts Management -->
        <div id="staff" class="tab-content">
            <div class="section">
                <h3>Create New Staff Account</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_staff">
                    <div class="form-row">
                        <div><label>Username</label><input type="text" name="username" required></div>
                        <div><label>Email</label><input type="email" name="email" required></div>
                    </div>
                    <div><label>Password</label><input type="password" name="password" required></div>
                    <button type="submit">Create Staff Account</button>
                </form>
            </div>

            <div class="section">
                <h3>Staff Accounts</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_accounts as $staff_user): ?>
                        <tr>
                            <td><?= htmlspecialchars($staff_user['username']); ?></td>
                            <td><?= htmlspecialchars($staff_user['email']); ?></td>
                            <td><?= date('M d, Y', strtotime($staff_user['created_at'])); ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-small btn-edit" onclick="editStaff(<?= $staff_user['user_id']; ?>)">Edit</button>
                                    <button class="btn-small btn-reset" onclick="resetPassword(<?= $staff_user['user_id']; ?>)">Reset Pass</button>
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="delete_staff">
                                        <input type="hidden" name="user_id" value="<?= $staff_user['user_id']; ?>">
                                        <button type="submit" class="btn-small btn-delete" onclick="return confirm('Delete this staff account?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Admin Modal -->
    <div id="editAdminModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editAdminModal')">&times;</span>
            <h3>Edit Admin Account</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_admin">
                <input type="hidden" name="user_id" id="editAdminId">
                <div><label>Username</label><input type="text" name="username" id="editAdminUsername" required></div>
                <div><label>Email</label><input type="email" name="email" id="editAdminEmail" required></div>
                <button type="submit">Update Admin</button>
            </form>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div id="editStaffModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editStaffModal')">&times;</span>
            <h3>Edit Staff Account</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_staff">
                <input type="hidden" name="user_id" id="editStaffId">
                <div><label>Username</label><input type="text" name="username" id="editStaffUsername" required></div>
                <div><label>Email</label><input type="email" name="email" id="editStaffEmail" required></div>
                <button type="submit">Update Staff</button>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('resetPasswordModal')">&times;</span>
            <h3>Reset Password</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                <div><label>New Password</label><input type="password" name="new_password" required></div>
                <button type="submit">Reset Password</button>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        function editAdmin(userId) {
            const row = event.target.closest('tr');
            document.getElementById('editAdminId').value = userId;
            document.getElementById('editAdminUsername').value = row.cells[0].textContent;
            document.getElementById('editAdminEmail').value = row.cells[1].textContent;
            document.getElementById('editAdminModal').classList.add('active');
        }

        function editStaff(userId) {
            const row = event.target.closest('tr');
            document.getElementById('editStaffId').value = userId;
            document.getElementById('editStaffUsername').value = row.cells[0].textContent;
            document.getElementById('editStaffEmail').value = row.cells[1].textContent;
            document.getElementById('editStaffModal').classList.add('active');
        }

        function resetPassword(userId) {
            document.getElementById('resetUserId').value = userId;
            document.getElementById('resetPasswordModal').classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>
