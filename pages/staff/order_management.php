<?php
session_start();
require_once '../../includes/db.php';

// Check if staff is logged in
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit;
}

$staff = $_SESSION['staff'];
$db = Database::getInstance()->getConnection();

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_product') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);

        if (!empty($name) && $price > 0 && $stock >= 0) {
            $stmt = $db->prepare("INSERT INTO products (name, description, price, stock) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $description, $price, $stock])) {
                $success = 'Product added successfully';
            } else {
                $error = 'Failed to add product';
            }
        } else {
            $error = 'Please fill in all required fields';
        }
    } elseif ($action === 'edit_product') {
        $product_id = intval($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);

        if ($product_id && !empty($name) && $price > 0 && $stock >= 0) {
            $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ? WHERE product_id = ?");
            if ($stmt->execute([$name, $description, $price, $stock, $product_id])) {
                $success = 'Product updated successfully';
            } else {
                $error = 'Failed to update product';
            }
        } else {
            $error = 'Please fill in all required fields';
        }
    } elseif ($action === 'delete_product') {
        $product_id = intval($_POST['product_id'] ?? 0);
        if ($product_id) {
            $stmt = $db->prepare("DELETE FROM products WHERE product_id = ?");
            if ($stmt->execute([$product_id])) {
                $success = 'Product deleted successfully';
            } else {
                $error = 'Failed to delete product';
            }
        }
    } elseif ($action === 'approve_order') {
        $order_id = intval($_POST['order_id'] ?? 0);
        if ($order_id) {
            $stmt = $db->prepare("UPDATE orders SET status = 'approved' WHERE order_id = ?");
            if ($stmt->execute([$order_id])) {
                $success = 'Order approved successfully';
            } else {
                $error = 'Failed to approve order';
            }
        }
    } elseif ($action === 'disapprove_order') {
        $order_id = intval($_POST['order_id'] ?? 0);
        if ($order_id) {
            $stmt = $db->prepare("UPDATE orders SET status = 'disapproved' WHERE order_id = ?");
            if ($stmt->execute([$order_id])) {
                $success = 'Order disapproved successfully';
            } else {
                $error = 'Failed to disapprove order';
            }
        }
    } elseif ($action === 'delete_order') {
        $order_id = intval($_POST['order_id'] ?? 0);
        if ($order_id) {
            // Delete order items first
            $stmt = $db->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            // Then delete the order
            $stmt = $db->prepare("DELETE FROM orders WHERE order_id = ?");
            if ($stmt->execute([$order_id])) {
                $success = 'Order deleted successfully';
            } else {
                $error = 'Failed to delete order';
            }
        }
    }
}

// Get all products
$stmt = $db->prepare("SELECT * FROM products ORDER BY created_at DESC");
$stmt->execute();
$products = $stmt->fetchAll();

// Get all pending and approved orders
$stmt = $db->prepare("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.created_at DESC");
$stmt->execute();
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff - Order Management</title>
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
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-disapprove {
            background: #ffc107;
            color: #333;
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
        .status-badge {
            padding: 4px 8px;
            border-radius: 3px;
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
        .status-disapproved {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-box"></i> Staff Management Portal</h1>
        <div class="header-right">
            <span>Welcome, <strong><?= htmlspecialchars($staff['username']); ?></strong></span>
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
            <button class="tab-btn active" onclick="switchTab('products')">Products</button>
            <button class="tab-btn" onclick="switchTab('orders')">Purchase Orders</button>
        </div>

        <!-- Products Management -->
        <div id="products" class="tab-content active">
            <div class="section">
                <h3>Add New Product</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_product">
                    <div class="form-row">
                        <div><label>Product Name</label><input type="text" name="name" required></div>
                        <div><label>Price</label><input type="number" name="price" step="0.01" required></div>
                    </div>
                    <div class="form-row full"><label>Description</label><textarea name="description"></textarea></div>
                    <div><label>Stock Amount</label><input type="number" name="stock" min="0" required></div>
                    <button type="submit">Add Product</button>
                </form>
            </div>

            <div class="section">
                <h3>Products List</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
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
                                <span class="status-badge status-<?= $order['status'] === 'approved' ? 'approved' : ($order['status'] === 'disapproved' ? 'disapproved' : 'pending'); ?>">
                                    <?= ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td>
                                <?php if ($order['status'] === 'pending'): ?>
                                <div style="display:flex; gap:5px;">
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="approve_order">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>">
                                        <button type="submit" class="btn-small btn-approve">Approve</button>
                                    </form>
                                    <form style="display:inline;" method="POST">
                                        <input type="hidden" name="action" value="disapprove_order">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>">
                                        <button type="submit" class="btn-small btn-disapprove">Disapprove</button>
                                    </form>
                                </div>
                                <?php elseif ($order['status'] === 'approved'): ?>
                                <form style="display:inline;" method="POST" onsubmit="return confirm('Are you sure you want to delete this order?');">
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>">
                                    <button type="submit" class="btn-small btn-delete">Delete</button>
                                </form>
                                <?php else: ?>
                                <span style="color: #999; font-size: 12px;"><?= ucfirst($order['status']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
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
                <div><label>Stock Amount</label><input type="number" name="stock" id="editProductStock" min="0" required></div>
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
