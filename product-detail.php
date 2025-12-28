<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance()->getConnection();

// Get product ID
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id === 0) {
    header('Location: index.php');
    exit;
}

// Fetch product with category info
$stmt = $db->prepare("
    SELECT p.*, 
           c.name as category_name, 
           c.slug as category_slug,
           sc.name as subcategory_name,
           sc.slug as subcategory_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN categories sc ON p.subcategory_id = sc.id
    WHERE p.id = :id
");
$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Handle Add to Cart (only for logged-in users)
if (isset($_POST['add_to_cart'])) {
    if (!isCustomerLoggedIn()) {
        setError('Please login to add items to cart');
        header('Location: customer-login.php?redirect=product-detail.php?id=' . $product_id);
        exit;
    }
    
    $quantity = intval($_POST['quantity'] ?? 1);
    $selected_size = $_POST['size'] ?? '';
    $selected_color = $_POST['color'] ?? '';
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Create unique cart key with size and color
    $cart_key = $product_id . '_' . $selected_size . '_' . $selected_color;
    
    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$cart_key] = [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'size' => $selected_size,
            'color' => $selected_color
        ];
    }
    
    setSuccess('Product added to cart!');
    header('Location: product-detail.php?id=' . $product_id);
    exit;
}

// Parse JSON fields
$available_sizes = json_decode($product['available_sizes'] ?? '[]', true);
$available_colors = json_decode($product['available_colors'] ?? '[]', true);
$features = json_decode($product['features'] ?? '[]', true);
$image_gallery = json_decode($product['image_gallery'] ?? '[]', true);

// Get cart count
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += is_array($item) ? $item['quantity'] : $item;
    }
}

// Check if product is in wishlist
$in_wishlist = false;
if (isCustomerLoggedIn()) {
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE customer_id = :customer_id AND product_id = :product_id");
    $stmt->execute([
        'customer_id' => $_SESSION['customer_id'],
        'product_id' => $product_id
    ]);
    $in_wishlist = $stmt->fetch() !== false;
}
?>

<?php
// Fetch customer video embeds if logged in
$customer_video_products = '';
if (isCustomerLoggedIn()) {
    $stmt = $db->prepare("SELECT video_products FROM customers WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['customer_id']]);
    $video_data = $stmt->fetch();
    $customer_video_products = $video_data['video_products'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
    <style>
        .product-detail-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 48px 24px;
        }
        
        .product-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 64px;
        }
        
        .product-images {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .main-image {
            width: 100%;
            aspect-ratio: 3/4;
            object-fit: cover;
            border-radius: 16px;
            margin-bottom: 16px;
        }
        
        .thumbnail-gallery {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }
        
        .thumbnail {
            aspect-ratio: 3/4;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s;
        }
        
        .thumbnail:hover,
        .thumbnail.active {
            border-color: #4f46e5;
        }
        
        .product-info-section {
            padding: 24px 0;
        }
        
        .breadcrumb {
            display: flex;
            gap: 8px;
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 24px;
        }
        
        .breadcrumb a {
            color: #6b7280;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            color: #4f46e5;
        }
        
        .product-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .product-subtitle {
            font-size: 16px;
            color: #6b7280;
            margin-bottom: 24px;
        }
        
        .price-section {
            display: flex;
            align-items: baseline;
            gap: 16px;
            margin-bottom: 32px;
        }
        
        .current-price {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
        }
        
        .original-price {
            font-size: 20px;
            color: #9ca3af;
            text-decoration: line-through;
        }
        
        .size-selector,
        .color-selector {
            margin-bottom: 32px;
        }
        
        .selector-label {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .size-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .size-option {
            padding: 12px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
        }
        
        .size-option:hover {
            border-color: #4f46e5;
        }
        
        .size-option.selected {
            border-color: #4f46e5;
            background: #eef2ff;
            color: #4f46e5;
        }
        
        .color-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .color-option {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.2s;
            position: relative;
        }
        
        .color-option.selected {
            border-color: #4f46e5;
            transform: scale(1.1);
        }
        
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 32px;
        }
        
        .quantity-btn {
            width: 40px;
            height: 40px;
            border: 1px solid #e5e7eb;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.2s;
        }
        
        .quantity-btn:hover {
            border-color: #4f46e5;
            color: #4f46e5;
        }
        
        .quantity-input {
            width: 60px;
            height: 40px;
            text-align: center;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .action-buttons {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
        }
        
        .add-to-cart-btn {
            flex: 1;
            padding: 16px 32px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .add-to-cart-btn:hover {
            background: #4338ca;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(79, 70, 229, 0.3);
        }
        
        .add-to-cart-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }
        
        .wishlist-btn {
            width: 56px;
            height: 56px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 20px;
        }
        
        .wishlist-btn:hover {
            border-color: #ef4444;
            color: #ef4444;
        }
        
        .wishlist-btn.active {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }
        
        .product-features {
            border-top: 1px solid #e5e7eb;
            padding-top: 32px;
            margin-bottom: 32px;
        }
        
        .features-list {
            display: grid;
            gap: 16px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .feature-icon {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4f46e5;
        }
        
        .product-description {
            border-top: 1px solid #e5e7eb;
            padding-top: 32px;
        }
        
        .description-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        @media (max-width: 768px) {
            .product-layout {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            
            .product-images {
                position: relative;
                top: 0;
            }
        }
    </style>
</head>
<body data-customer-logged-in="<?= isCustomerLoggedIn() ? 'true' : 'false' ?>">
    <?php include 'includes/navbar.php'; ?>

    <!-- Category Menu -->
    <?php include 'includes/category-menu.php'; ?>

    <!-- Product Detail -->
    <div class="product-detail-container">
        <?php if ($success = getSuccess()): ?>
            <div class="alert alert-success" style="margin-bottom: 32px;">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error = getError()): ?>
            <div class="alert alert-danger" style="margin-bottom: 32px;">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($customer_video_products)): ?>
        <div class="container" style="margin-bottom: 40px;">
            <div class="video-wrapper">
                <?= $customer_video_products ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span>/</span>
            <?php if (!empty($product['category_name'])): ?>
                <a href="index.php?category=<?= htmlspecialchars($product['category_slug']) ?>">
                    <?= htmlspecialchars($product['category_name']) ?>
                </a>
                <span>/</span>
            <?php endif; ?>
            <?php if (!empty($product['subcategory_name'])): ?>
                <a href="index.php?subcategory=<?= htmlspecialchars($product['subcategory_slug']) ?>">
                    <?= htmlspecialchars($product['subcategory_name']) ?>
                </a>
                <span>/</span>
            <?php endif; ?>
            <span><?= htmlspecialchars($product['name']) ?></span>
        </div>

        <div class="product-layout">
            <!-- Product Images -->
            <div class="product-images">
                <img id="mainImage" 
                     src="<?= htmlspecialchars($product['primary_image'] ?? $product['image_url'] ?? 'uploads/products/default.jpg') ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>" 
                     class="main-image">
                
                <?php if (!empty($image_gallery)): ?>
                    <div class="thumbnail-gallery">
                        <img src="<?= htmlspecialchars($product['primary_image'] ?? $product['image_url']) ?>" 
                             class="thumbnail active" 
                             onclick="changeMainImage(this)">
                        <?php foreach ($image_gallery as $image): ?>
                            <img src="<?= htmlspecialchars($image) ?>" 
                                 class="thumbnail" 
                                 onclick="changeMainImage(this)">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Product Info -->
            <div class="product-info-section">
                <h1 class="product-title"><?= displayText($product['name']) ?></h1>
                <p class="product-subtitle"><?= displayText($product['description']) ?></p>

                <!-- Price -->
                <div class="deliver-section" style="color: green;">
                    <div >Product will be delivered in <?= $product['shipping_time'] ?> Days</div>
                </div>

                <!-- Price -->
                <div class="price-section">
                    <div class="current-price"><?= formatCurrency($product['price']) ?></div>
                    <?php if (!empty($product['compare_at_price']) && $product['compare_at_price'] > $product['price']): ?>
                        <div class="original-price"><?= formatCurrency($product['compare_at_price']) ?></div>
                    <?php endif; ?>
                </div>

                <form method="POST" id="addToCartForm">
                    <input type="hidden" name="add_to_cart" value="1">
                    
                    <!-- Size Selector -->
                    <?php if (!empty($available_sizes)): ?>
                        <div class="size-selector">
                            <div class="selector-label">Select Size</div>
                            <div class="size-options">
                                <?php foreach ($available_sizes as $size): ?>
                                    <label class="size-option">
                                        <input type="radio" 
                                               name="size" 
                                               value="<?= htmlspecialchars($size) ?>" 
                                               required 
                                               style="display: none;"
                                               onchange="this.parentElement.classList.add('selected'); 
                                                        document.querySelectorAll('.size-option').forEach(el => {
                                                            if(el !== this.parentElement) el.classList.remove('selected');
                                                        })">
                                        <?= htmlspecialchars($size) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Color Selector -->
                    <?php if (!empty($available_colors)): ?>
                        <div class="color-selector">
                            <div class="selector-label">Select Color</div>
                            <div class="color-options">
                                <?php foreach ($available_colors as $color): ?>
                                    <label class="color-option" 
                                           style="background-color: <?= htmlspecialchars($color['hex'] ?? '#000000') ?>;"
                                           title="<?= htmlspecialchars($color['name'] ?? 'Color') ?>">
                                        <input type="radio" 
                                               name="color" 
                                               value="<?= htmlspecialchars($color['name'] ?? '') ?>" 
                                               required 
                                               style="display: none;"
                                               onchange="this.parentElement.classList.add('selected'); 
                                                        document.querySelectorAll('.color-option').forEach(el => {
                                                            if(el !== this.parentElement) el.classList.remove('selected');
                                                        })">
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Quantity -->
                    <div class="quantity-selector">
                        <div class="selector-label">Quantity</div>
                        <button type="button" class="quantity-btn" onclick="decrementQuantity()">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="number" 
                               name="quantity" 
                               id="quantity" 
                               value="1" 
                               min="1" 
                               max="<?= $product['stock_quantity'] ?>" 
                               class="quantity-input" 
                               readonly>
                        <button type="button" class="quantity-btn" onclick="incrementQuantity(<?= $product['stock_quantity'] ?>)">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <?php if ($product['stock_quantity'] > 0): ?>
                            <button type="submit" class="add-to-cart-btn">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                        <?php else: ?>
                            <button type="button" class="add-to-cart-btn" disabled>
                                <i class="fas fa-times"></i> Out of Stock
                            </button>
                        <?php endif; ?>
                        
                        <?php if (isCustomerLoggedIn()): ?>
                            <button type="button" 
                                    class="wishlist-btn <?= $in_wishlist ? 'active' : '' ?>" 
                                    onclick="toggleWishlist(<?= $product_id ?>)">
                                <i class="<?= $in_wishlist ? 'fas' : 'far' ?> fa-heart"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>

                <!-- Features -->
                <?php if (!empty($features)): ?>
                    <div class="product-features">
                        <div class="selector-label">Features</div>
                        <div class="features-list">
                            <?php foreach ($features as $feature): ?>
                                <div class="feature-item">
                                    <div class="feature-icon">
                                        <i class="fas fa-check"></i>
                                    </div>
                                    <div><?= htmlspecialchars($feature) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Additional Info -->
                <?php if (!empty($product['fabric']) || !empty($product['fit']) || !empty($product['climate'])): ?>
                    <div class="product-features">
                        <div class="selector-label">Product Details</div>
                        <div class="features-list">
                            <?php if (!empty($product['fabric'])): ?>
                                <div class="feature-item">
                                    <strong>Fabric:</strong> <?= htmlspecialchars($product['fabric']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($product['fit'])): ?>
                                <div class="feature-item">
                                    <strong>Fit:</strong> <?= htmlspecialchars($product['fit']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($product['climate'])): ?>
                                <div class="feature-item">
                                    <strong>Climate:</strong> <?= htmlspecialchars($product['climate']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Description -->
                <?php if (!empty($product['long_description'])): ?>
                    <div class="product-description">
                        <div class="description-title">Description</div>
                        <p style="line-height: 1.7; color: #4b5563;">
                            <?= nl2br(displayText($product['long_description'])) ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    function changeMainImage(thumbnail) {
        document.getElementById('mainImage').src = thumbnail.src;
        document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
        thumbnail.classList.add('active');
    }

    function incrementQuantity(max) {
        const input = document.getElementById('quantity');
        if (parseInt(input.value) < max) {
            input.value = parseInt(input.value) + 1;
        }
    }

    function decrementQuantity() {
        const input = document.getElementById('quantity');
        if (parseInt(input.value) > 1) {
            input.value = parseInt(input.value) - 1;
        }
    }

    function toggleWishlist(productId) {
        fetch('toggle-wishlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const btn = document.querySelector('.wishlist-btn');
                const icon = btn.querySelector('i');
                if (data.action === 'added') {
                    btn.classList.add('active');
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                } else {
                    btn.classList.remove('active');
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                }
            }
        });
    }
    </script>
</body>
</html>
