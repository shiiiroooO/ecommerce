<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}

$user = $_SESSION['user'];
if ($user['role'] !== 'admin_sec') {
    header("Location: ../index.php");
    exit;
}

$db = Database::getInstance()->getConnection();

// Handle order approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $order_id = (int)$_POST['order_id'];
    
    if ($_POST['action'] === 'approve') {
        $stmt = $db->prepare("UPDATE orders SET status='approved' WHERE order_id=?");
        $stmt->execute([$order_id]);
        $_SESSION['message'] = 'Order approved successfully';
    } elseif ($_POST['action'] === 'reject') {
        $stmt = $db->prepare("UPDATE orders SET status='rejected' WHERE order_id=?");
        $stmt->execute([$order_id]);
        $_SESSION['message'] = 'Order rejected';
    }
}

// Get all pending orders
$stmt = $db->prepare("SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id=u.user_id ORDER BY o.created_at DESC");
$stmt->execute();
$orders = $stmt->fetchAll();

// Get order statistics
$stmt = $db->query("SELECT COUNT(*) as total_orders FROM orders");
$total_orders = $stmt->fetch()['total_orders'];

$stmt = $db->query("SELECT COUNT(*) as pending_orders FROM orders WHERE status='pending'");
$pending_orders = $stmt->fetch()['pending_orders'];

$stmt = $db->query("SELECT SUM(total) as total_revenue FROM orders WHERE status='approved'");
$total_revenue = $stmt->fetch()['total_revenue'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin Dashboard</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f0f2f5; }
.header {
    background: linear-gradient(135deg, #dc2626, #991b1b);
    color: #fff;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.header h1 { margin: 0; }
.logout-btn {
    background: rgba(255,255,255,0.2);
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}
.logout-btn:hover { background: rgba(255,255,255,0.3); }

.container { max-width: 1200px; margin: 20px auto; padding: 20px; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 30px;
}
.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-left: 4px solid #2563eb;
}
.stat-card h3 { color: #64748b; font-size: 14px; margin-bottom: 10px; }
.stat-value { color: #1e40af; font-size: 28px; font-weight: bold; }

.message {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #16a34a;
}

.orders-section {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.orders-section h2 { color: #1e40af; margin-bottom: 20px; }

.order-table {
    width: 100%;
    border-collapse: collapse;
}
.order-table th {
    background: #f3f4f6;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    color: #1e40af;
    border-bottom: 2px solid #e5e7eb;
}
.order-table td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
}
.order-table tr:hover { background: #f9fafb; }

.order-id { color: #1e40af; font-weight: bold; }
.order-status {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}
.status-pending { background: #fef08a; color: #b45309; }
.status-approved { background: #dcfce7; color: #166534; }
.status-rejected { background: #fee2e2; color: #991b1b; }

.action-btns {
    display: flex;
    gap: 8px;
}
.approve-btn, .reject-btn {
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
}
.approve-btn {
    background: #16a34a;
    color: #fff;
}
.approve-btn:hover { background: #15803d; }
.reject-btn {
    background: #dc2626;
    color: #fff;
}
.reject-btn:hover { background: #b91c1c; }
.disabled-btn {
    opacity: 0.5;
    cursor: not-allowed;
}

.no-orders { color: #64748b; padding: 20px; text-align: center; }
</style>
</head>
<body>

<div class="header">
    <h1>🔒 Admin Dashboard</h1>
    <div>
        <span style="margin-right: 20px;">Welcome, <?= htmlspecialchars($user['username']) ?></span>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="message"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Orders</h3>
            <div class="stat-value"><?= $total_orders ?></div>
        </div>
        <div class="stat-card">
            <h3>Pending Approval</h3>
            <div class="stat-value" style="color: #b45309;"><?= $pending_orders ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Revenue</h3>
            <div class="stat-value" style="color: #16a34a;">$<?= number_format($total_revenue, 2) ?></div>
        </div>
    </div>

    <div class="orders-section">
        <h2>All Orders</h2>
        <?php if (empty($orders)): ?>
            <div class="no-orders">No orders found</div>
        <?php else: ?>
            <table class="order-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="order-id">#<?= $order['order_id'] ?></td>
                            <td><?= htmlspecialchars($order['username']) ?></td>
                            <td><?= htmlspecialchars($order['email']) ?></td>
                            <td><strong>$<?= number_format($order['total'], 2) ?></strong></td>
                            <td>
                                <span class="order-status status-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                            <td>
                                <?php if ($order['status'] === 'pending'): ?>
                                    <div class="action-btns">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                            <button type="submit" class="approve-btn">Approve</button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                            <button type="submit" class="reject-btn">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="disabled-btn">No actions</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
