<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

// Redirect to login if not logged in
if (!isCustomerLoggedIn()) {
    setError('Please login to view your cart');
    header('Location: customer-login.php?redirect=cart.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle Update Quantity
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_key => $quantity) {
        $quantity = intval($quantity);
        if ($quantity > 0 && isset($_SESSION['cart'][$cart_key])) {
            if (is_array($_SESSION['cart'][$cart_key])) {
                $_SESSION['cart'][$cart_key]['quantity'] = $quantity;
            } else {
                $_SESSION['cart'][$cart_key] = $quantity;
            }
        } elseif ($quantity <= 0) {
            unset($_SESSION['cart'][$cart_key]);
        }
    }
    setSuccess('Cart updated successfully');
    redirect('cart.php');
}

// Handle Remove Item
if (isset($_GET['remove'])) {
    $cart_key = $_GET['remove'];
    unset($_SESSION['cart'][$cart_key]);
    setSuccess('Item removed from cart');
    redirect('cart.php');
}

// Handle Clear Cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    setSuccess('Cart cleared');
    redirect('cart.php');
}

// Fetch cart items
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $cart_key => $cart_data) {
        // Handle both old format (product_id => quantity) and new format (cart_key => array)
        if (is_array($cart_data)) {
            $product_id = $cart_data['product_id'];
            $quantity = $cart_data['quantity'];
            $size = $cart_data['size'] ?? '';
            $color = $cart_data['color'] ?? '';
        } else {
            // Old format: cart_key is product_id, cart_data is quantity
            $product_id = intval($cart_key);
            $quantity = $cart_data;
            $size = '';
            $color = '';
        }
        
        $stmt = $db->prepare("
            SELECT p.*, 
                   c.name as category_name,
                   sc.name as subcategory_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN categories sc ON p.subcategory_id = sc.id
            WHERE p.id = :id
        ");
        $stmt->execute(['id' => $product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;
            
            $cart_items[] = [
                'cart_key' => $cart_key,
                'product' => $product,
                'quantity' => $quantity,
                'size' => $size,
                'color' => $color,
                'subtotal' => $subtotal
            ];
        }
    }
}

$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += is_array($item) ? $item['quantity'] : $item;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
</head>
<body data-customer-logged-in="<?= isCustomerLoggedIn() ? 'true' : 'false' ?>">
    <?php include 'includes/navbar.php'; ?>

    <!-- Category Menu -->
    <?php include 'includes/category-menu.php'; ?>

    <!-- Cart Section -->
    <section class="cart-section">
        <div class="container">
            <?php if ($success = getSuccess()): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <div class="cart-header">
                <h1>Shopping Cart</h1>
                <?php if (!empty($cart_items)): ?>
                    <a href="?clear=1" class="btn btn-secondary" onclick="return confirm('Clear entire cart?')">
                        <i class="fas fa-trash"></i> Clear Cart
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Add some products to get started</p>
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="cart-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="cart-item-info">
                                                <img src="<?= htmlspecialchars($item['product']['primary_image'] ?? $item['product']['image_url'] ?? 'uploads/products/default.jpg') ?>" 
                                                     alt="<?= htmlspecialchars($item['product']['name']) ?>" 
                                                     class="cart-item-image">
                                                <div>
                                                    <div class="cart-item-name">
                                                        <?= displayText($item['product']['name']) ?>
                                                    </div>
                                                    <div style="font-size: 13px; color: #6b7280;">
                                                        <?= htmlspecialchars($item['product']['subcategory_name'] ?? $item['product']['category_name'] ?? '') ?>
                                                    </div>
                                                    <?php if (!empty($item['size'])): ?>
                                                        <div style="font-size: 13px; color: #6b7280; margin-top: 4px;">
                                                            Size: <strong><?= htmlspecialchars($item['size']) ?></strong>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($item['color'])): ?>
                                                        <div style="font-size: 13px; color: #6b7280;">
                                                            Color: <strong><?= htmlspecialchars($item['color']) ?></strong>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="font-weight: 600;">
                                            <?= formatCurrency($item['product']['price']) ?>
                                        </td>
                                        <td>
                                            <div class="quantity-control">
                                                <input type="number" 
                                                       name="quantity[<?= htmlspecialchars($item['cart_key']) ?>]" 
                                                       value="<?= $item['quantity'] ?>" 
                                                       min="1" 
                                                       max="<?= $item['product']['stock_quantity'] ?>">
                                            </div>
                                        </td>
                                        <td style="font-weight: 700; font-size: 18px; color: #4f46e5;">
                                            <?= formatCurrency($item['subtotal']) ?>
                                        </td>
                                        <td>
                                            <a href="?remove=<?= urlencode($item['cart_key']) ?>" 
                                               class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Remove this item?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Continue Shopping
                        </a>
                        <button type="submit" name="update_cart" class="btn btn-primary">
                            <i class="fas fa-sync"></i> Update Cart
                        </button>
                    </div>
                </form>

                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 24px;">Order Summary</h3>
                    
                    <div style="display: flex; justify-content: space-between; padding: 16px 0; border-bottom: 1px solid #e5e7eb;">
                        <span style="color: #6b7280;">Subtotal</span>
                        <span style="font-weight: 600;"><?= formatCurrency($total) ?></span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; padding: 16px 0; border-bottom: 2px solid #1f2937; margin-bottom: 24px;">
                        <span style="font-size: 18px; font-weight: 600;">Total</span>
                        <span style="font-size: 24px; font-weight: 700; color: #4f46e5;"><?= formatCurrency($total) ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-primary" style="width: 100%; justify-content: center;">
                        Proceed to Checkout <i class="fas fa-arrow-right"></i>
                    </a>
                    
                    <p style="text-align: center; color: #6b7280; font-size: 13px; margin-top: 16px;">
                        <i class="fas fa-lock"></i> Secure checkout
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer style="background: #1f2937; color: white; padding: 48px 0; margin-top: 64px;">
        <div class="container">
            <div style="text-align: center;">
                <div class="logo" style="margin-bottom: 16px;">
                    <span class="logo-icon">L</span>
                    <span class="logo-text">Laraere</span>
                </div>
                <p style="color: #9ca3af;">Premium athletic wear for your active lifestyle</p>
                <p style="color: #6b7280; margin-top: 24px; font-size: 14px;">
                    © <?= date('Y') ?> Laraere. All rights reserved.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
