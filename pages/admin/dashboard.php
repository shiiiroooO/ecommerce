<?php
session_start();
require_once '../../includes/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header("Location: ../../adminsec.php");
    exit;
}

$admin = $_SESSION['admin'];
$db = Database::getInstance()->getConnection();

$error = '';
$success = '';

// Handle staff actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_staff') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!empty($username) && !empty($email) && !empty($password)) {
            // Check if username or email already exists
            $stmt = $db->prepare("SELECT staff_id FROM staff WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = 'Username or email already exists';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO staff (username, email, password_hash, is_active) VALUES (?, ?, ?, 1)");
                if ($stmt->execute([$username, $email, $hash])) {
                    $success = 'Staff user added successfully';
                } else {
                    $error = 'Failed to add staff user';
                }
            }
        } else {
            $error = 'All fields are required';
        }
    } elseif ($action === 'edit_staff') {
        $staff_id = intval($_POST['staff_id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($staff_id && !empty($username) && !empty($email)) {
            $stmt = $db->prepare("SELECT staff_id FROM staff WHERE (username = ? OR email = ?) AND staff_id != ?");
            $stmt->execute([$username, $email, $staff_id]);
            if ($stmt->fetch()) {
                $error = 'Username or email already in use';
            } else {
                $stmt = $db->prepare("UPDATE staff SET username = ?, email = ? WHERE staff_id = ?");
                if ($stmt->execute([$username, $email, $staff_id])) {
                    $success = 'Staff user updated successfully';
                } else {
                    $error = 'Failed to update staff user';
                }
            }
        } else {
            $error = 'All fields are required';
        }
    } elseif ($action === 'delete_staff') {
        $staff_id = intval($_POST['staff_id'] ?? 0);
        if ($staff_id) {
            $stmt = $db->prepare("DELETE FROM staff WHERE staff_id = ?");
            if ($stmt->execute([$staff_id])) {
                $success = 'Staff user deleted successfully';
            } else {
                $error = 'Failed to delete staff user';
            }
        }
    } elseif ($action === 'reset_password') {
        $staff_id = intval($_POST['staff_id'] ?? 0);
        $new_password = trim($_POST['new_password'] ?? '');

        if ($staff_id && !empty($new_password)) {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE staff SET password_hash = ? WHERE staff_id = ?");
            if ($stmt->execute([$hash, $staff_id])) {
                $success = 'Password reset successfully';
            } else {
                $error = 'Failed to reset password';
            }
        } else {
            $error = 'Password is required';
        }
    }
}

// Get staff list
$stmt = $db->prepare("SELECT * FROM staff ORDER BY created_at DESC");
$stmt->execute();
$staffList = $stmt->fetchAll();

// Get purchase records
$stmt = $db->prepare("SELECT o.order_id, o.user_id, u.username, o.total, o.status, o.created_at FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.created_at DESC");
$stmt->execute();
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-info i {
            font-size: 24px;
            background: rgba(255,255,255,0.2);
            padding: 8px 12px;
            border-radius: 50%;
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
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #ddd;
            overflow-x: auto;
        }
        
        .tab-btn {
            padding: 14px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: #999;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f5c6cb;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section h3 i {
            color: #667eea;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: #f8f9fa;
            border-bottom: 2px solid #ddd;
        }
        
        table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
        }
        
        table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        
        table tr:hover {
            background: #f9f9f9;
        }
        
        .action-btns {
            display: flex;
            gap: 8px;
        }
        
        .action-btns .btn {
            padding: 8px 12px;
            font-size: 12px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 90%;
            animation: slideUp 0.3s;
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
            padding-bottom: 15px;
        }
        
        .modal-header h2 {
            font-size: 20px;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            table {
                font-size: 12px;
            }
            
            table th, table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>
            <i class="fas fa-shield-alt"></i>
            Admin Dashboard
        </h1>
        <div class="header-right">
            <div class="user-info">
                <i class="fas fa-user"></i>
                <div>
                    <div style="font-size: 14px; opacity: 0.9;">Welcome,</div>
                    <div style="font-weight: 600;"><?= htmlspecialchars($admin['username']); ?></div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Container -->
    <div class="container">
        <!-- Messages -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('staff')">
                <i class="fas fa-users"></i> Staff Management
            </button>
            <button class="tab-btn" onclick="switchTab('purchases')">
                <i class="fas fa-shopping-cart"></i> Purchase Records
            </button>
        </div>

        <!-- Staff Management Tab -->
        <div id="staff" class="tab-content active">
            <!-- Add Staff Form -->
            <div class="section">
                <h3>
                    <i class="fas fa-plus-circle"></i>
                    Add New Staff Member
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_staff">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" required placeholder="Enter username">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" required placeholder="Enter email">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Enter password">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Staff
                    </button>
                </form>
            </div>

            <!-- Staff List -->
            <div class="section">
                <h3>
                    <i class="fas fa-list"></i>
                    Staff Members (<?= count($staffList); ?>)
                </h3>
                <?php if (count($staffList) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Created Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staffList as $staff): ?>
                                    <tr>
                                        <td><?= $staff['staff_id']; ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($staff['username']); ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($staff['email']); ?></td>
                                        <td>
                                            <span class="status-badge" style="<?= $staff['is_active'] ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;'; ?>">
                                                <?= $staff['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($staff['created_at'])); ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <button class="btn btn-warning" onclick="openEditModal(<?= $staff['staff_id']; ?>, '<?= htmlspecialchars($staff['username']); ?>', '<?= htmlspecialchars($staff['email']); ?>')">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button class="btn btn-warning" onclick="openResetModal(<?= $staff['staff_id']; ?>, '<?= htmlspecialchars($staff['username']); ?>')">
                                                    <i class="fas fa-key"></i> Reset Pass
                                                </button>
                                                <button class="btn btn-danger" onclick="deleteStaff(<?= $staff['staff_id']; ?>)">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 30px;">No staff members yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Purchase Records Tab -->
        <div id="purchases" class="tab-content">
            <div class="section">
                <h3>
                    <i class="fas fa-receipt"></i>
                    Purchase Records (<?= count($orders); ?>)
                </h3>
                <?php if (count($orders) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?= $order['order_id']; ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($order['username']); ?></td>
                                        <td>$<?= number_format($order['total'], 2); ?></td>
                                        <td>
                                            <span class="status-badge <?= $order['status'] === 'approved' ? 'status-approved' : 'status-pending'; ?>">
                                                <?= ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?= date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 30px;">No purchase records yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Staff Member</h2>
                <button class="modal-close" onclick="closeModal('editModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_staff">
                <input type="hidden" name="staff_id" id="editStaffId">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="editUsername" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="editEmail" required>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reset Password</h2>
                <button class="modal-close" onclick="closeModal('resetModal')">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="staff_id" id="resetStaffId">
                <p style="margin-bottom: 15px; color: #666;">Reset password for: <strong id="resetUsername"></strong></p>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required placeholder="Enter new password">
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Reset Password</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('resetModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.closest('.tab-btn').classList.add('active');
        }
        
        function openEditModal(staffId, username, email) {
            document.getElementById('editStaffId').value = staffId;
            document.getElementById('editUsername').value = username;
            document.getElementById('editEmail').value = email;
            openModal('editModal');
        }
        
        function openResetModal(staffId, username) {
            document.getElementById('resetStaffId').value = staffId;
            document.getElementById('resetUsername').textContent = username;
            openModal('resetModal');
        }
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        
        function deleteStaff(staffId) {
            if (confirm('Are you sure you want to delete this staff member?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_staff">
                    <input type="hidden" name="staff_id" value="${staffId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>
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
        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        textarea {
            min-height: 80px;
            resize: vertical;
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
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-reset {
            background: #ffc107;
            color: black;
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
        <h1><?= $isAdmin ? 'Admin Dashboard' : 'Staff Dashboard' ?></h1>
        <div>
            <span>Welcome, <?= htmlspecialchars($user['username']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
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
            <?php if ($isAdmin): ?>
                <button class="tab-btn active" onclick="switchTab('staff')">Staff Management</button>
            <?php endif; ?>
            <button class="tab-btn <?= !$isAdmin ? 'active' : '' ?>" onclick="switchTab('products')">Products</button>
            <button class="tab-btn" onclick="switchTab('orders')">Purchase Orders</button>
        </div>

        <!-- Staff Management (Admin Only) -->
        <?php if ($isAdmin): ?>
        <div id="staff" class="tab-content active">
            <div class="section">
                <h3>Add New Staff User</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_staff">
                    <div class="form-row">
                        <div><label>Username</label><input type="text" name="username" required></div>
                        <div><label>Email</label><input type="email" name="email" required></div>
                    </div>
                    <div><label>Password</label><input type="password" name="password" required></div>
                    <button type="submit">Add Staff User</button>
                </form>
            </div>

            <div class="section">
                <h3>Staff Users</h3>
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
                        <?php foreach ($staffList as $staff): ?>
                        <tr>
                            <td><?= htmlspecialchars($staff['username']); ?></td>
                            <td><?= htmlspecialchars($staff['email']); ?></td>
                            <td><?= date('M d, Y', strtotime($staff['created_at'])); ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-small btn-edit" onclick="editStaff(<?= $staff['user_id']; ?>)">Edit</button>
                                    <button class="btn-small btn-reset" onclick="resetPassword(<?= $staff['user_id']; ?>)">Reset Pass</button>
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="delete_staff">
                                        <input type="hidden" name="staff_id" value="<?= $staff['user_id']; ?>">
                                        <button type="submit" class="btn-small btn-delete" onclick="return confirm('Delete this staff member?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Products Management -->
        <div id="products" class="tab-content <?= !$isAdmin ? 'active' : '' ?>">
            <div class="section">
                <h3>Add New Product</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_product">
                    <div class="form-row">
                        <div><label>Product Name</label><input type="text" name="name" required></div>
                        <div><label>Price</label><input type="number" name="price" step="0.01" required></div>
                    </div>
                    <div><label>Description</label><textarea name="description"></textarea></div>
                    <div><label>Stock</label><input type="number" name="stock" min="0" required></div>
                    <button type="submit">Add Product</button>
                </form>
            </div>

            <div class="section">
                <h3>Products List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['name']); ?></td>
                            <td>$<?= number_format($product['price'], 2); ?></td>
                            <td><?= $product['stock']; ?></td>
                            <td><?= htmlspecialchars(substr($product['description'], 0, 50)); ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn-small btn-edit" onclick="editProduct(<?= $product['product_id']; ?>)">Edit</button>
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="product_id" value="<?= $product['product_id']; ?>">
                                        <button type="submit" class="btn-small btn-delete" onclick="return confirm('Delete this product?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Orders Management -->
        <div id="orders" class="tab-content">
            <div class="section">
                <h3>Purchase Orders</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= $order['order_id']; ?></td>
                            <td><?= htmlspecialchars($order['username']); ?></td>
                            <td>$<?= number_format($order['total'], 2); ?></td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 3px; background: <?= $order['status'] === 'approved' ? '#d4edda' : '#fff3cd'; ?>; color: <?= $order['status'] === 'approved' ? '#155724' : '#856404'; ?>;">
                                    <?= ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td>
                                <?php if ($order['status'] !== 'approved'): ?>
                                <form style="display:inline;" method="POST">
                                    <input type="hidden" name="action" value="approve_order">
                                    <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>">
                                    <button type="submit" class="btn-small btn-approve">Approve</button>
                                </form>
                                <?php else: ?>
                                <span style="color: #999;">Approved</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div id="editStaffModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editStaffModal')">&times;</span>
            <h3>Edit Staff User</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_staff">
                <input type="hidden" name="staff_id" id="editStaffId">
                <div><label>Username</label><input type="text" name="username" id="editUsername" required></div>
                <div><label>Email</label><input type="email" name="email" id="editEmail" required></div>
                <button type="submit">Update Staff</button>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPassModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('resetPassModal')">&times;</span>
            <h3>Reset Password</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="staff_id" id="resetStaffId">
                <div><label>New Password</label><input type="password" name="new_password" required></div>
                <button type="submit">Reset Password</button>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editProductModal')">&times;</span>
            <h3>Edit Product</h3>
            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="edit_product">
                <input type="hidden" name="product_id" id="editProductId">
                <div><label>Product Name</label><input type="text" name="name" id="editProductName" required></div>
                <div><label>Price</label><input type="number" name="price" id="editProductPrice" step="0.01" required></div>
                <div><label>Description</label><textarea name="description" id="editProductDesc"></textarea></div>
                <div><label>Stock</label><input type="number" name="stock" id="editProductStock" min="0" required></div>
                <button type="submit">Update Product</button>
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

        function editStaff(staffId) {
            const row = event.target.closest('tr');
            document.getElementById('editStaffId').value = staffId;
            document.getElementById('editUsername').value = row.cells[0].textContent;
            document.getElementById('editEmail').value = row.cells[1].textContent;
            document.getElementById('editStaffModal').classList.add('active');
        }

        function resetPassword(staffId) {
            document.getElementById('resetStaffId').value = staffId;
            document.getElementById('resetPassModal').classList.add('active');
        }

        function editProduct(productId) {
            const row = event.target.closest('tr');
            document.getElementById('editProductId').value = productId;
            document.getElementById('editProductName').value = row.cells[0].textContent;
            document.getElementById('editProductPrice').value = row.cells[1].textContent.replace('$', '');
            document.getElementById('editProductStock').value = row.cells[2].textContent;
            document.getElementById('editProductDesc').value = row.cells[3].textContent;
            document.getElementById('editProductModal').classList.add('active');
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
