<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

// Redirect to login if not logged in
if (!isCustomerLoggedIn()) {
    setError('Please login to view your wishlist');
    header('Location: customer-login.php?redirect=wishlist.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$customer_id = $_SESSION['customer_id'];

// Handle Add to Cart from Wishlist
if (isset($_POST['add_to_cart_from_wishlist'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = 1;
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add to cart
    $cart_key = $product_id;
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$cart_key] = [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'size' => '',
            'color' => ''
        ];
    }
    
    setSuccess('Product added to cart!');
    header('Location: wishlist.php');
    exit;
}

// Fetch wishlist items
$stmt = $db->prepare("
    SELECT w.*, p.*, 
           c.name as category_name,
           sc.name as subcategory_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN categories sc ON p.subcategory_id = sc.id
    WHERE w.customer_id = :customer_id
    ORDER BY w.created_at DESC
");
$stmt->execute(['customer_id' => $customer_id]);
$wishlist_items = $stmt->fetchAll();

// Get cart count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += is_array($item) ? $item['quantity'] : $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
</head>
<body data-customer-logged-in="<?= isCustomerLoggedIn() ? 'true' : 'false' ?>">
    <?php include 'includes/navbar.php'; ?>

    <!-- Category Menu -->
    <?php include 'includes/category-menu.php'; ?>

    <!-- Wishlist Section -->
    <section class="wishlist-section" style="padding: 48px 0; min-height: 60vh;">
        <div class="container">
            <?php if ($success = getSuccess()): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 32px;">
                <h1 style="font-size: 32px; font-weight: 700; margin-bottom: 8px;">My Wishlist</h1>
                <p style="color: #6b7280; font-size: 16px;">
                    <?= count($wishlist_items) ?> item<?= count($wishlist_items) != 1 ? 's' : '' ?> saved
                </p>
            </div>

            <?php if (empty($wishlist_items)): ?>
                <div class="empty-state">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Save items you love for later</p>
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($wishlist_items as $item): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <a href="product-detail.php?id=<?= $item['product_id'] ?>">
                                    <img src="<?= htmlspecialchars($item['primary_image'] ?? $item['image_url'] ?? 'uploads/products/default.jpg') ?>" 
                                         alt="<?= htmlspecialchars($item['name']) ?>" 
                                         loading="lazy">
                                </a>
                                
                                <button class="product-wishlist-btn active" 
                                        data-product-id="<?= $item['product_id'] ?>"
                                        onclick="toggleWishlist(<?= $item['product_id'] ?>, this)"
                                        title="Remove from wishlist">
                                    <i class="fas fa-heart"></i>
                                </button>
                                
                                <?php if ($item['is_new_arrival']): ?>
                                    <span class="product-badge" style="background: #4f46e5;">New</span>
                                <?php elseif ($item['stock_quantity'] < 10 && $item['stock_quantity'] > 0): ?>
                                    <span class="product-badge badge-warning">Low Stock</span>
                                <?php elseif ($item['stock_quantity'] == 0): ?>
                                    <span class="product-badge badge-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <div class="product-category">
                                    <?= htmlspecialchars($item['subcategory_name'] ?? $item['category_name'] ?? 'Uncategorized') ?>
                                </div>
                                <h3 class="product-name">
                                    <a href="product-detail.php?id=<?= $item['product_id'] ?>" style="text-decoration: none; color: inherit;">
                                        <?= displayText($item['name']) ?>
                                    </a>
                                </h3>
                                <p class="product-description"><?= displayText($item['description']) ?></p>
                                
                                <div class="product-footer">
                                    <div>
                                        <div class="product-price"><?= formatCurrency($item['price']) ?></div>
                                        <?php if (!empty($item['compare_at_price']) && $item['compare_at_price'] > $item['price']): ?>
                                            <div style="font-size: 14px; color: #9ca3af; text-decoration: line-through;">
                                                <?= formatCurrency($item['compare_at_price']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($item['stock_quantity'] > 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            <button type="submit" name="add_to_cart_from_wishlist" class="btn btn-primary">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" disabled>
                                            <i class="fas fa-times"></i> Out of Stock
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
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

    <style>
        .product-wishlist-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.2s;
            z-index: 10;
        }

        .product-wishlist-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .product-wishlist-btn.active {
            background: #ef4444;
            color: white;
        }

        .product-wishlist-btn.active:hover {
            background: #dc2626;
        }
    </style>

    <script>
    function toggleWishlist(productId, button) {
        fetch('toggle-wishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.action === 'removed') {
                    // Reload page to update the grid
                    window.location.reload();
                }
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>
</body>
</html>
