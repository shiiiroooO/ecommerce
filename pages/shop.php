<?php
session_start();
require_once '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['user_id'];
$db = Database::getInstance()->getConnection();

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_to_cart') {
        $product_id = (int)$_POST['product_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            // Check if item already in cart
            $stmt = $db->prepare("SELECT quantity FROM cart WHERE user_id=? AND product_id=?");
            $stmt->execute([$user_id, $product_id]);
            $cart_item = $stmt->fetch();
            
            if ($cart_item) {
                // Update quantity
                $stmt = $db->prepare("UPDATE cart SET quantity=quantity+? WHERE user_id=? AND product_id=?");
                $stmt->execute([$quantity, $user_id, $product_id]);
            } else {
                // Add new item
                $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $product_id, $quantity]);
            }
        }
    }
    
    if ($_POST['action'] === 'update_cart') {
        $product_id = (int)$_POST['cart_id'];
        $quantity = (int)$_POST['quantity'];
        
        if ($quantity > 0) {
            $stmt = $db->prepare("UPDATE cart SET quantity=? WHERE user_id=? AND product_id=?");
            $stmt->execute([$quantity, $user_id, $product_id]);
        } else {
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id=? AND product_id=?");
            $stmt->execute([$user_id, $product_id]);
        }
    }
    
    if ($_POST['action'] === 'remove_from_cart') {
        $product_id = (int)$_POST['cart_id'];
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id=? AND product_id=?");
        $stmt->execute([$user_id, $product_id]);
    }
    
    if ($_POST['action'] === 'checkout') {
        // Create order
        $stmt = $db->prepare("SELECT SUM(c.quantity * p.price) as total FROM cart c JOIN products p ON c.product_id=p.product_id WHERE c.user_id=?");
        $stmt->execute([$user_id]);
        $total = $stmt->fetch()['total'] ?? 0;
        
        if ($total > 0) {
            // Insert order
            $stmt = $db->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$user_id, $total]);
            $order_id = $db->lastInsertId();
            
            // Insert order items
            $stmt = $db->prepare("SELECT c.product_id, c.quantity, p.price FROM cart c JOIN products p ON c.product_id=p.product_id WHERE c.user_id=?");
            $stmt->execute([$user_id]);
            $cart_items = $stmt->fetchAll();
            
            foreach ($cart_items as $item) {
                $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            }
            
            // Clear cart
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id=?");
            $stmt->execute([$user_id]);
            
            $_SESSION['success'] = 'Order placed successfully! Order ID: ' . $order_id;
        }
    }
}

// Get products
$products = $db->query("SELECT * FROM products")->fetchAll();

// Get cart items
$stmt = $db->prepare("SELECT c.user_id, c.product_id, c.quantity, p.name, p.price FROM cart c JOIN products p ON c.product_id=p.product_id WHERE c.user_id=? ORDER BY c.product_id DESC");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

$cart_total = 0;
foreach ($cart_items as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

// Get user orders
$stmt = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Shop - Coffee</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f0f2f5; }
.header {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: #fff;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.header h1 { margin: 0; }
.logout-btn {
    background: #dc2626;
    color: #fff;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}
.container { max-width: 1200px; margin: 20px auto; padding: 20px; }
.content { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
.products-section { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; margin-top: 15px; }
.product-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 15px;
    background: #f9fafb;
}
.product-card h3 { color: #1e40af; margin-bottom: 8px; }
.product-price { font-size: 18px; color: #16a34a; font-weight: bold; margin: 10px 0; }
.product-qty { margin: 10px 0; }
.product-qty input { width: 70px; padding: 6px; border: 1px solid #cbd5f5; border-radius: 4px; }
.add-btn {
    background: #2563eb;
    color: #fff;
    border: none;
    padding: 8px 15px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    margin-top: 10px;
}
.add-btn:hover { background: #1e40af; }

.cart-section {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.cart-section h2 { color: #1e40af; margin-bottom: 15px; }
.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    border-bottom: 1px solid #e5e7eb;
}
.cart-item-name { flex: 1; }
.cart-item-qty { width: 60px; }
.cart-item-qty input { width: 100%; padding: 5px; border: 1px solid #cbd5f5; border-radius: 4px; }
.cart-item-total { width: 80px; text-align: right; }
.remove-btn {
    background: #dc2626;
    color: #fff;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
}
.cart-empty { text-align: center; color: #64748b; padding: 30px 0; }
.cart-total {
    padding: 15px 10px;
    border-top: 2px solid #1e40af;
    font-weight: bold;
    font-size: 18px;
    color: #1e40af;
    margin: 15px 0;
}
.checkout-btn {
    background: #16a34a;
    color: #fff;
    border: none;
    padding: 12px;
    border-radius: 6px;
    cursor: pointer;
    width: 100%;
    font-size: 16px;
}
.checkout-btn:hover { background: #15803d; }

.orders-section {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-top: 20px;
    grid-column: 1/-1;
}
.orders-section h2 { color: #1e40af; margin-bottom: 15px; }
.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    margin-bottom: 10px;
    background: #f9fafb;
}
.order-info { flex: 1; }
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

.success-msg {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.update-form {
    display: flex;
    gap: 5px;
}
.update-form input { flex: 1; }
.update-form button { padding: 5px 10px; background: #2563eb; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
</style>
</head>
<body>

<div class="header">
    <h1>☕ Coffee Shop</h1>
    <div>
        <span style="margin-right: 20px;">Welcome, <?= htmlspecialchars($user['username']) ?></span>
        <a href="../logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="success-msg"><?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="content">
        <div class="products-section">
            <h2>Available Products</h2>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
                        <div class="product-price">$<?= number_format($product['price'], 2) ?></div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                            <div class="product-qty">
                                <input type="number" name="quantity" value="1" min="1" required>
                            </div>
                            <button type="submit" class="add-btn">Add to Cart</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="cart-section">
            <h2>Shopping Cart</h2>
            <?php if (empty($cart_items)): ?>
                <div class="cart-empty">Your cart is empty</div>
            <?php else: ?>
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="cart-item-qty">
                            <form method="POST" class="update-form">
                                <input type="hidden" name="action" value="update_cart">
                                <input type="hidden" name="cart_id" value="<?= $item['product_id'] ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1">
                                <button type="submit">Update</button>
                            </form>
                        </div>
                        <div class="cart-item-total">$<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="remove_from_cart">
                            <input type="hidden" name="cart_id" value="<?= $item['product_id'] ?>">
                            <button type="submit" class="remove-btn">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="cart-total">Total: $<?= number_format($cart_total, 2) ?></div>
            
            <?php if (!empty($cart_items)): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="checkout">
                    <button type="submit" class="checkout-btn">Checkout</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="orders-section">
        <h2>My Orders</h2>
        <?php if (empty($orders)): ?>
            <p style="color: #64748b;">No orders yet</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-item">
                    <div class="order-info">
                        <div class="order-id">Order #<?= $order['order_id'] ?></div>
                        <div style="font-size: 12px; color: #64748b;">
                            <?= date('M d, Y H:i', strtotime($order['created_at'])) ?>
                        </div>
                    </div>
                    <div style="text-align: right; margin-right: 15px;">
                        <div>$<?= number_format($order['total'], 2) ?></div>
                    </div>
                    <span class="order-status status-<?= $order['status'] ?>">
                        <?= ucfirst($order['status']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
