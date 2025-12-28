<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

// Require customer authentication
if (!isCustomerLoggedIn()) {
    redirect('customer-login.php');
}

$db = Database::getInstance()->getConnection();
$customer_id = $_SESSION['customer_id'];

// Fetch customer details
$stmt = $db->prepare("SELECT * FROM customers WHERE id = :id");
$stmt->execute(['id' => $customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    session_destroy();
    redirect('customer-login.php');
}

// Fetch customer orders
$stmt = $db->prepare("
    SELECT * FROM orders 
    WHERE customer_id = :customer_id 
    ORDER BY created_at DESC
");
$stmt->execute(['customer_id' => $customer_id]);
$orders = $stmt->fetchAll();

// Fetch recent transactions
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE customer_id = :customer_id 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute(['customer_id' => $customer_id]);
$transactions = $stmt->fetchAll();

// Calculate statistics
$total_orders = count($orders);
$pending_orders = count(array_filter($orders, fn($o) => $o['status'] === 'pending'));
$paid_orders = count(array_filter($orders, fn($o) => $o['status'] === 'paid'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
    <style>
        .dashboard-container {
            min-height: 100vh;
            background: #f8f9fa;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
        }

        .dashboard-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .dashboard-title h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .dashboard-title p {
            font-size: 16px;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin: -40px 0 40px 0;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.purple { background: #ede9fe; color: #7c3aed; }
        .stat-icon.green { background: #d1fae5; color: #059669; }
        .stat-icon.blue { background: #dbeafe; color: #2563eb; }
        .stat-icon.orange { background: #fed7aa; color: #ea580c; }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .section-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .section-header {
            padding: 24px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 600;
        }

        .section-body {
            padding: 24px;
        }

        .order-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
            transition: box-shadow 0.3s;
        }

        .order-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }

        .order-number {
            font-weight: 600;
            font-size: 16px;
            color: #4f46e5;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #e5e7eb;
        }

        .transaction-item:last-child {
            border-bottom: none;
        }

        .transaction-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .transaction-icon.debit { background: #fee2e2; color: #dc2626; }
        .transaction-icon.credit { background: #d1fae5; color: #059669; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php 
        // Calculate cart count for navbar
        $cart_count = 0;
        if (isset($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $cart_count += is_array($item) ? $item['quantity'] : $item;
            }
        }
        include 'includes/navbar.php'; 
        ?>

        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <div class="dashboard-title">
                        <h1>Welcome, <?= htmlspecialchars($customer['full_name']) ?>!</h1>
                        <p>Business Number: <strong><?= htmlspecialchars($customer['business_number']) ?></strong></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-label">Total Balance</div>
                            <div class="stat-value"><?= formatCurrency($customer['balance']) ?></div>
                        </div>
                        <div class="stat-icon green">
                            <i class="fas fa-wallet"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-label">Available Balance</div>
                            <div class="stat-value"><?= formatCurrency($customer['available_balance']) ?></div>
                        </div>
                        <div class="stat-icon blue">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-label">Total Orders</div>
                            <div class="stat-value"><?= $total_orders ?></div>
                        </div>
                        <div class="stat-icon purple">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-label">Account Status</div>
                            <div class="stat-value" style="font-size: 24px;">
                                <?php
                                $badgeClass = 'badge-success';
                                if ($customer['status'] === 'frozen') $badgeClass = 'badge-warning';
                                if ($customer['status'] === 'suspended') $badgeClass = 'badge-danger';
                                ?>
                                <span class="badge <?= $badgeClass ?>" style="font-size: 16px;">
                                    <?= ucfirst($customer['status']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="stat-icon orange">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 16px; margin-bottom: 40px;">
                <a href="index.php" class="btn btn-primary">
                    <i class="fas fa-shopping-cart"></i> Continue Shopping
                </a>
                <a href="cart.php" class="btn btn-secondary">
                    <i class="fas fa-cart-arrow-down"></i> View Cart
                </a>
            </div>

            <?php if (!empty($customer['video_dashboard'])): ?>
                <div class="section-card" >
                    <div class="section-body video-wrapper">
                        <?= $customer['video_dashboard'] ?>
                    </div>
                </div>
                <?php endif; ?>

            <!-- Recent Orders -->
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-shopping-bag"></i> Recent Orders</h2>
                </div>
                <div class="section-body" style="padding: 0;">
                    <?php if (empty($orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-bag"></i>
                            <h3>No orders yet</h3>
                            <p>Start shopping to see your orders here</p>
                            <a href="index.php" class="btn btn-primary" style="margin-top: 16px;">
                                Browse Products
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="padding: 24px;">
                            <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div>
                                            <div class="order-number"><?= htmlspecialchars($order['order_number']) ?></div>
                                            <div style="font-size: 13px; color: #6b7280; margin-top: 4px;">
                                                <?= formatDateTime($order['created_at']) ?>
                                            </div>
                                        </div>
                                        <div>
                                            <?php
                                            $statusClass = 'badge-info';
                                            if ($order['status'] === 'paid') $statusClass = 'badge-success';
                                            if ($order['status'] === 'declined') $statusClass = 'badge-danger';
                                            if ($order['status'] === 'cancelled') $statusClass = 'badge-secondary';
                                            ?>
                                            <span class="badge <?= $statusClass ?>">
                                                <?= ucfirst($order['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <div style="font-size: 14px; color: #6b7280;">
                                                Payment: <?= $order['payment_method'] === 'business_card' ? 'Card' : 'Number' ?> 
                                                (<?= maskCardNumber($order['payment_instrument']) ?>)
                                            </div>
                                        </div>
                                        <div style="font-size: 20px; font-weight: 700; color: #4f46e5;">
                                            <?= formatCurrency($order['total_amount']) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Transactions -->
            <div class="section-card">
                <div class="section-header">
                    <h2><i class="fas fa-receipt"></i> Recent Transactions</h2>
                </div>
                <div class="section-body" style="padding: 0;">
                    <?php if (empty($transactions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-receipt"></i>
                            <h3>No transactions yet</h3>
                            <p>Your transaction history will appear here</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <div class="transaction-item">
                                <div style="display: flex; align-items: center;">
                                    <div class="transaction-icon <?= $transaction['transaction_type'] ?>">
                                        <i class="fas fa-<?= $transaction['transaction_type'] === 'debit' ? 'arrow-down' : 'arrow-up' ?>"></i>
                                    </div>
                                    <div>
                                        <div style="font-weight: 600; font-size: 14px;">
                                            <?= ucfirst($transaction['transaction_type']) ?>
                                        </div>
                                        <div style="font-size: 12px; color: #6b7280;">
                                            <?= htmlspecialchars($transaction['description'] ?? 'Transaction') ?>
                                        </div>
                                        <div style="font-size: 12px; color: #9ca3af; margin-top: 2px;">
                                            <?= formatDateTime($transaction['created_at']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 700; font-size: 16px; color: <?= $transaction['transaction_type'] === 'debit' ? '#dc2626' : '#059669' ?>;">
                                        <?= $transaction['transaction_type'] === 'debit' ? '-' : '+' ?><?= formatCurrency($transaction['amount']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: #6b7280;">
                                        Balance: <?= formatCurrency($transaction['balance_after']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Laraere</h4>
                    <p>Premium products with business payment solutions</p>
                </div>
                <div class="footer-section">
                    <h4>Account</h4>
                    <a href="customer-dashboard.php">Dashboard</a>
                    <a href="index.php">Shop</a>
                    <a href="customer-logout.php">Logout</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Laraere. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
