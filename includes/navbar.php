<?php
// Common Navigation Bar Component
// Include this in all customer-facing pages

// Ensure cart count is calculated
if (!isset($cart_count)) {
    $cart_count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $cart_count += is_array($item) ? $item['quantity'] : $item;
        }
    }
}

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Navigation -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-content">
            <!-- Logo -->
            <a href="index.php" class="logo">
                <span class="logo-icon">L</span>
                <span class="logo-text">Laraere</span>
            </a>
            
            <!-- Desktop Navigation -->
            <div class="nav-links navbar-menu">
                <a href="index.php" class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">Shop</a>
                <?php if (isCustomerLoggedIn()): ?>
                    <a href="customer-dashboard.php" class="nav-link <?= $current_page === 'customer-dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-user"></i> Dashboard
                    </a>
                    <a href="wishlist.php" class="nav-link <?= $current_page === 'wishlist.php' ? 'active' : '' ?>">
                        <i class="fas fa-heart"></i> Wishlist
                    </a>
                    <a href="customer-logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="customer-login.php" class="nav-link <?= $current_page === 'customer-login.php' ? 'active' : '' ?>">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                <?php endif; ?>
            </div>

            <!-- Right Actions -->
            <div class="navbar-actions">
                <a href="cart.php" style="position: relative; display: inline-block;">
                    <i class="fas fa-shopping-cart" style="font-size: 20px;"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>

                <!-- Mobile Menu Toggle -->
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </div>
</nav>

<!-- Mobile Menu -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
        <h3>Menu</h3>
        <button class="mobile-menu-close" id="mobileMenuClose">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <nav class="mobile-menu-nav">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Shop
        </a>
        <?php if (isCustomerLoggedIn()): ?>
            <a href="customer-dashboard.php" class="<?= $current_page === 'customer-dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-user"></i> Dashboard
            </a>
            <a href="wishlist.php" class="<?= $current_page === 'wishlist.php' ? 'active' : '' ?>">
                <i class="fas fa-heart"></i> Wishlist
            </a>
            <a href="cart.php" class="<?= $current_page === 'cart.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i> Cart <?php if ($cart_count > 0): ?>(<?= $cart_count ?>)<?php endif; ?>
            </a>
            <a href="customer-logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php else: ?>
            <a href="customer-login.php" class="<?= $current_page === 'customer-login.php' ? 'active' : '' ?>">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
            <a href="cart.php" class="<?= $current_page === 'cart.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i> Cart <?php if ($cart_count > 0): ?>(<?= $cart_count ?>)<?php endif; ?>
            </a>
        <?php endif; ?>
    </nav>
</div>

<!-- Mobile Menu JavaScript -->
<script>
// Mobile Menu Toggle
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const mobileMenu = document.getElementById('mobileMenu');
const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
const mobileMenuClose = document.getElementById('mobileMenuClose');

function openMobileMenu() {
    mobileMenu.classList.add('active');
    mobileMenuOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeMobileMenu() {
    mobileMenu.classList.remove('active');
    mobileMenuOverlay.classList.remove('active');
    document.body.style.overflow = '';
}

if (mobileMenuToggle) {
    mobileMenuToggle.addEventListener('click', openMobileMenu);
}

if (mobileMenuClose) {
    mobileMenuClose.addEventListener('click', closeMobileMenu);
}

if (mobileMenuOverlay) {
    mobileMenuOverlay.addEventListener('click', closeMobileMenu);
}
</script>
