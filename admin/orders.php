<?php
$pageTitle = 'Orders';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Get all orders with customer details
$stmt = $db->query("
    SELECT o.*, c.full_name as customer_full_name, c.email as customer_email
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h3>All Orders</h3>
        <div style="color: #6b7280;">
            Total: <?= count($orders) ?> orders
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($orders)): ?>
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
                            <th>Payment Method</th>
                            <th>Amount</th>
                            <th>Balance Change</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong style="color: #4f46e5;">
                                        <?= htmlspecialchars($order['order_number']) ?>
                                    </strong>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">
                                        <?= htmlspecialchars($order['customer_full_name'] ?? $order['customer_name']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: #6b7280;">
                                        <?= htmlspecialchars($order['customer_email'] ?? $order['customer_email']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <?php if ($order['payment_method'] === 'business_card'): ?>
                                            <i class="fas fa-credit-card"></i> Card
                                        <?php else: ?>
                                            <i class="fas fa-hashtag"></i> Number
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: #6b7280;">
                                        ****<?= substr($order['payment_instrument'], -4) ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="font-size: 16px;">
                                        <?= formatCurrency($order['total_amount']) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if ($order['balance_before'] !== null): ?>
                                        <div style="font-size: 12px;">
                                            <div style="color: #6b7280;">Before: <?= formatCurrency($order['balance_before']) ?></div>
                                            <div style="color: #059669;">After: <?= formatCurrency($order['balance_after']) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">N/A</span>
                                    <?php endif; ?>
                                </td>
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
                                    <?php if ($order['decline_reason']): ?>
                                        <div style="font-size: 11px; color: #dc2626; margin-top: 4px;">
                                            <?= htmlspecialchars($order['decline_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= formatDateTime($order['created_at']) ?>
                                </td>
                                <td>
                                    <a href="order-details.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
