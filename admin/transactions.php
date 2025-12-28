<?php
$pageTitle = 'Transactions';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Get all transactions with customer info
$stmt = $db->query("
    SELECT t.*, c.full_name as customer_name, c.email as customer_email
    FROM transactions t
    LEFT JOIN customers c ON t.customer_id = c.id
    ORDER BY t.created_at DESC
    LIMIT 200
");
$transactions = $stmt->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h3>Transaction History</h3>
        <div style="color: #6b7280;">
            Showing last 200 transactions
        </div>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($transactions)): ?>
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
                            <th>ID</th>
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Balance Before</th>
                            <th>Balance After</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $txn): ?>
                            <tr>
                                <td><strong>#<?= $txn['id'] ?></strong></td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= formatDateTime($txn['created_at']) ?>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">
                                        <?= htmlspecialchars($txn['customer_name']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: #6b7280;">
                                        <?= htmlspecialchars($txn['customer_email']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge-info';
                                    $icon = 'fas fa-exchange-alt';
                                    if ($txn['transaction_type'] === 'credit') {
                                        $badgeClass = 'badge-success';
                                        $icon = 'fas fa-arrow-down';
                                    } elseif ($txn['transaction_type'] === 'debit') {
                                        $badgeClass = 'badge-danger';
                                        $icon = 'fas fa-arrow-up';
                                    } elseif ($txn['transaction_type'] === 'hold') {
                                        $badgeClass = 'badge-warning';
                                        $icon = 'fas fa-lock';
                                    } elseif ($txn['transaction_type'] === 'release') {
                                        $badgeClass = 'badge-info';
                                        $icon = 'fas fa-unlock';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <i class="<?= $icon ?>"></i>
                                        <?= ucfirst($txn['transaction_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="font-size: 16px; color: <?= $txn['transaction_type'] === 'credit' ? '#059669' : '#dc2626' ?>;">
                                        <?= $txn['transaction_type'] === 'credit' ? '+' : '-' ?><?= formatCurrency($txn['amount']) ?>
                                    </strong>
                                </td>
                                <td><?= formatCurrency($txn['balance_before']) ?></td>
                                <td>
                                    <strong style="color: #4f46e5;">
                                        <?= formatCurrency($txn['balance_after']) ?>
                                    </strong>
                                </td>
                                <td>
                                    <div style="font-size: 13px;">
                                        <?= htmlspecialchars($txn['description'] ?? 'N/A') ?>
                                    </div>
                                    <?php if ($txn['order_id']): ?>
                                        <div style="font-size: 12px; margin-top: 4px;">
                                            <a href="order-details.php?id=<?= $txn['order_id'] ?>" style="color: #4f46e5; text-decoration: none;">
                                                <i class="fas fa-receipt"></i> View Order
                                            </a>
                                        </div>
                                    <?php endif; ?>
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
