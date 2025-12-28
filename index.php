<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance()->getConnection();

// Get filter parameters
$category_filter = $_GET['category'] ?? '';
$subcategory_filter = $_GET['subcategory'] ?? '';

// Fetch categories for menu
$stmt = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM categories WHERE parent_id = c.id) as subcategory_count
    FROM categories c 
    WHERE c.parent_id IS NULL AND c.status = 'active'
    ORDER BY c.display_order
");
$main_categories = $stmt->fetchAll();

// Fetch subcategories for dropdown
$categories_with_subs = [];
foreach ($main_categories as $cat) {
    $stmt = $db->prepare("
        SELECT * FROM categories 
        WHERE parent_id = :parent_id AND status = 'active'
        ORDER BY display_order
    ");
    $stmt->execute(['parent_id' => $cat['id']]);
    $categories_with_subs[$cat['id']] = $stmt->fetchAll();
}

// Build product query with filters
$query = "
    SELECT p.*, 
           c.name as category_name, 
           c.slug as category_slug,
           sc.name as subcategory_name,
           sc.slug as subcategory_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN categories sc ON p.subcategory_id = sc.id
    WHERE p.status = 'active'
";

$params = [];

if (!empty($category_filter)) {
    // FIXED: Use different parameter names for category and subcategory
    $query .= " AND (c.slug = :cat_slug OR sc.slug = :subcat_slug)";
    $params['cat_slug'] = $category_filter;
    $params['subcat_slug'] = $category_filter;
}

if (!empty($subcategory_filter)) {
    $query .= " AND sc.slug = :subcategory";
    $params['subcategory'] = $subcategory_filter;
}

$query .= " ORDER BY p.is_featured DESC, p.is_new_arrival DESC, p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += is_array($item) ? $item['quantity'] : $item;
}

// Get current page name for filtering
$current_category = '';
if (!empty($category_filter)) {
    $stmt = $db->prepare("SELECT name FROM categories WHERE slug = :slug");
    $stmt->execute(['slug' => $category_filter]);
    $cat_data = $stmt->fetch();
    $current_category = $cat_data ? $cat_data['name'] : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laraere - Premium Athletic Wear</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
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
</head>
<body data-customer-logged-in="<?= isCustomerLoggedIn() ? 'true' : 'false' ?>">
    <?php include 'includes/navbar.php'; ?>

    <!-- Category Menu -->
    <?php include 'includes/category-menu.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">
                     
                    <span class="gradient-textd">Shop Alo, Lululemon, & More At Laraere</span>
                </h1>
                <p class="hero-subtitle">Shop with your business account number</p>
                <a href="#products" class="btn btn-primary btn-lg">
                    Start Shopping <i class="fas fa-arrow-down"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Success Message -->
    <?php if ($success = getSuccess()): ?>
        <div class="container">
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Products Section -->
    <section id="products" class="products-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">
                    <?= !empty($current_category) ? $current_category : 'Featured Products' ?>
                </h2>
                <p class="section-subtitle">
                    <?= count($products) ?> product<?= count($products) != 1 ? 's' : '' ?> found
                </p>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>Try a different category or check back soon for new arrivals</p>
                    <a href="index.php" class="btn btn-primary">View All Products</a>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <a href="product-detail.php?id=<?= $product['id'] ?>">
                                    <img src="<?= htmlspecialchars($product['primary_image'] ?? $product['image_url'] ?? 'uploads/products/default.jpg') ?>" 
                                         alt="<?= htmlspecialchars($product['name']) ?>" 
                                         loading="lazy">
                                </a>
                                
                                <?php if (isCustomerLoggedIn()): ?>
                                    <button class="product-wishlist-btn" 
                                            data-product-id="<?= $product['id'] ?>"
                                            onclick="toggleWishlist(<?= $product['id'] ?>, this)">
                                        <i class="far fa-heart"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($product['is_new_arrival']): ?>
                                    <span class="product-badge" style="background: #4f46e5;">New</span>
                                <?php elseif ($product['stock_quantity'] < 10 && $product['stock_quantity'] > 0): ?>
                                    <span class="product-badge badge-warning">Low Stock</span>
                                <?php elseif ($product['stock_quantity'] == 0): ?>
                                    <span class="product-badge badge-danger">Out of Stock</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-info">
                                <div class="product-category">
                                    <?= htmlspecialchars($product['subcategory_name'] ?? $product['category_name'] ?? 'Uncategorized') ?>
                                </div>
                                <h3 class="product-name">
                                    <a href="product-detail.php?id=<?= $product['id'] ?>" style="text-decoration: none; color: inherit;">
                                        <?= displayText($product['name']) ?>
                                    </a>
                                </h3>
                                <p class="product-description"><?= displayText($product['description']) ?></p>
                                
                                <div class="product-footer">
                                    <div>
                                        <div class="product-price"><?= formatCurrency($product['price']) ?></div>
                                        <?php if (!empty($product['compare_at_price']) && $product['compare_at_price'] > $product['price']): ?>
                                            <div style="font-size: 14px; color: #9ca3af; text-decoration: line-through;">
                                                <?= formatCurrency($product['compare_at_price']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <a href="product-detail.php?id=<?= $product['id'] ?>" class="btn btn-primary">
                                            View Details <i class="fas fa-arrow-right"></i>
                                        </a>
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
                const icon = button.querySelector('i');
                if (data.action === 'added') {
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                    button.classList.add('active');
                } else {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                    button.classList.remove('active');
                }
            } else if (data.error === 'not_logged_in') {
                window.location.href = 'customer-login.php';
            }
        })
        .catch(error => console.error('Error:', error));
    }

    // Load wishlist status for logged-in users
    <?php if (isCustomerLoggedIn()): ?>
    document.addEventListener('DOMContentLoaded', function() {
        fetch('toggle-wishlist.php?action=get_wishlist')
        .then(response => response.json())
        .then(data => {
            if (data.wishlist) {
                data.wishlist.forEach(productId => {
                    const button = document.querySelector(`[data-product-id="${productId}"]`);
                    if (button) {
                        button.classList.add('active');
                        button.querySelector('i').classList.remove('far');
                        button.querySelector('i').classList.add('fas');
                    }
                });
            }
        });
    });
    <?php endif; ?>
    </script>
</body>
</html>
