<?php
session_start();
require_once '../includes/db.php';

$db = Database::getInstance()->getConnection();

// Get products
$products = $db->query("SELECT * FROM products")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Browse Products - Coffee Shop</title>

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
.header-links a {
    color: #fff;
    text-decoration: none;
    margin-left: 20px;
    padding: 10px 20px;
    background: rgba(255,255,255,0.2);
    border-radius: 6px;
    transition: 0.3s;
}
.header-links a:hover {
    background: rgba(255,255,255,0.3);
}

.container { max-width: 1200px; margin: 20px auto; padding: 20px; }
.content { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.content h2 { color: #1e40af; margin-bottom: 20px; }

.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
.product-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 15px;
    background: #f9fafb;
    transition: 0.3s;
}
.product-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.product-card h3 { color: #1e40af; margin-bottom: 8px; }
.product-desc { color: #64748b; font-size: 13px; margin-bottom: 10px; }
.product-price { font-size: 20px; color: #16a34a; font-weight: bold; }
.product-stock { color: #666; font-size: 12px; margin-top: 8px; }

.note {
    background: #fef08a;
    color: #b45309;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #b45309;
}

.note a {
    color: #b45309;
    text-decoration: underline;
}
</style>
</head>
<body>

<div class="header">
    <h1>☕ Coffee Shop</h1>
    <div class="header-links">
        <span style="margin-right: 20px;">Guest User</span>
        <a href="../index.php">Login</a>
        <a href="../index.php" onclick="document.location='#registerForm'">Register</a>
    </div>
</div>

<div class="container">
    <div class="note">
        <strong>👤 Guest Mode</strong> - You're browsing as a guest. <a href="../index.php">Sign in</a> to place orders and manage your cart.
    </div>

    <div class="content">
        <h2>Available Products</h2>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    <p class="product-desc"><?= htmlspecialchars($product['description'] ?? '') ?></p>
                    <div class="product-price">$<?= number_format($product['price'], 2) ?></div>
                    <div class="product-stock">Stock: <?= $product['stock'] ?> available</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</body>
</html>
