<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Fetch dashboard statistics
$stats = [];

// Total Customers
$stmt = $db->query("SELECT COUNT(*) as total FROM customers");
$stats['total_customers'] = $stmt->fetch()['total'];

// Total Active Cards
$stmt = $db->query("SELECT COUNT(*) as total FROM business_cards WHERE status = 'active'");
$stats['total_cards'] = $stmt->fetch()['total'];

// Total Active Business Numbers
$stmt = $db->query("SELECT COUNT(*) as total FROM business_numbers WHERE status = 'active'");
$stats['total_numbers'] = $stmt->fetch()['total'];

// Total Balance
$stmt = $db->query("SELECT SUM(balance) as total FROM customers");
$stats['total_balance'] = $stmt->fetch()['total'] ?? 0;

// Today's Orders
$stmt = $db->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()");
$stats['today_orders'] = $stmt->fetch()['total'];

// Today's Revenue
$stmt = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'paid'");
$stats['today_revenue'] = $stmt->fetch()['total'] ?? 0;

// Recent Orders
$stmt = $db->prepare("
    SELECT o.*, c.full_name as customer_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    ORDER BY o.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentOrders = $stmt->fetchAll();

// Recent Transactions
$stmt = $db->prepare("
    SELECT t.*, c.full_name as customer_name
    FROM transactions t
    LEFT JOIN customers c ON t.customer_id = c.id
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentTransactions = $stmt->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon purple">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-label">Total Customers</div>
        <div class="stat-value"><?= number_format($stats['total_customers']) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-credit-card"></i>
        </div>
        <div class="stat-label">Active Cards</div>
        <div class="stat-value"><?= number_format($stats['total_cards']) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-hashtag"></i>
        </div>
        <div class="stat-label">Active Numbers</div>
        <div class="stat-value"><?= number_format($stats['total_numbers']) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-wallet"></i>
        </div>
        <div class="stat-label">Total Balance</div>
        <div class="stat-value"><?= formatCurrency($stats['total_balance']) ?></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-icon purple">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-label">Today's Orders</div>
        <div class="stat-value"><?= number_format($stats['today_orders']) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-label">Today's Revenue</div>
        <div class="stat-value"><?= formatCurrency($stats['today_revenue']) ?></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <!-- Recent Orders -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Orders</h3>
            <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($recentOrders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No orders yet</h3>
                    <p>Orders will appear here once customers start purchasing</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>
                                        <a href="order-details.php?id=<?= $order['id'] ?>" style="color: #4f46e5; text-decoration: none; font-weight: 500;">
                                            <?= htmlspecialchars($order['order_number']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                    <td><?= formatCurrency($order['total_amount']) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = 'badge-info';
                                        if ($order['status'] === 'paid') $badgeClass = 'badge-success';
                                        if ($order['status'] === 'declined') $badgeClass = 'badge-danger';
                                        if ($order['status'] === 'cancelled') $badgeClass = 'badge-warning';
                                        ?>
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars($order['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Transactions</h3>
            <a href="transactions.php" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($recentTransactions)): ?>
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>No transactions yet</h3>
                    <p>Transaction history will appear here</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $transaction): ?>
                                <tr>
                                    <td><?= htmlspecialchars($transaction['customer_name']) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = $transaction['transaction_type'] === 'credit' ? 'badge-success' : 'badge-danger';
                                        ?>
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= htmlspecialchars($transaction['transaction_type']) ?>
                                        </span>
                                    </td>
                                    <td><?= formatCurrency($transaction['amount']) ?></td>
                                    <td style="font-size: 13px; color: #6b7280;">
                                        <?= formatDateTime($transaction['created_at']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
