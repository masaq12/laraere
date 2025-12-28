<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';

requireAdmin();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$adminInfo = getAdminInfo();
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h2>Laraere</h2>
        <p style="font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 4px;">Business Admin</p>
    </div>
    <nav class="sidebar-menu">
        <a href="index.php" class="menu-item <?= $currentPage === 'index' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="customers.php" class="menu-item <?= $currentPage === 'customers' || $currentPage === 'customer-detail' || $currentPage === 'add-balance' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span>Customers</span>
        </a>
        <a href="cards.php" class="menu-item <?= $currentPage === 'cards' ? 'active' : '' ?>">
            <i class="fas fa-credit-card"></i>
            <span>Business Cards</span>
        </a>
        <a href="numbers.php" class="menu-item <?= $currentPage === 'numbers' ? 'active' : '' ?>">
            <i class="fas fa-hashtag"></i>
            <span>Business Numbers</span>
        </a>
        <a href="categories.php" class="menu-item <?= $currentPage === 'categories' ? 'active' : '' ?>">
            <i class="fas fa-folder"></i>
            <span>Categories</span>
        </a>
        <a href="products.php" class="menu-item <?= $currentPage === 'products' ? 'active' : '' ?>">
            <i class="fas fa-box"></i>
            <span>Products</span>
        </a>
        <a href="orders.php" class="menu-item <?= $currentPage === 'orders' || $currentPage === 'order-details' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Orders</span>
        </a>
        <a href="transactions.php" class="menu-item <?= $currentPage === 'transactions' ? 'active' : '' ?>">
            <i class="fas fa-exchange-alt"></i>
            <span>Transactions</span>
        </a>
        
        <div style="margin: 16px 0; border-top: 1px solid rgba(255,255,255,0.1);"></div>
        
        <a href="settings.php" class="menu-item <?= $currentPage === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </nav>
</div>

<div class="main-content">
    <div class="header">
        <div class="header-title">
            <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
        </div>
        <div class="header-actions">
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($adminInfo['full_name'], 0, 1)) ?>
                </div>
                <div>
                    <div style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($adminInfo['full_name']) ?></div>
                    <div style="font-size: 12px; color: #6b7280;">Administrator</div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="content">
        <?php if ($success = getSuccess()): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error = getError()): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
