<?php
$pageTitle = 'Order Details';
require_once '../config/database.php';
require_once '../config/session.php';
requireAdmin();

$order_id = $_GET['id'] ?? 0;
$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT o.*, c.full_name, c.email
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    setError('Order not found');
    redirect('orders.php');
}

// Get order items
$stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div style="margin-bottom: 24px;">
    <a href="orders.php" style="color: #4f46e5; text-decoration: none; font-weight: 500;">
        <i class="fas fa-arrow-left"></i> Back to Orders
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 style="margin-bottom: 8px;">Order #<?= htmlspecialchars($order['order_number']) ?></h3>
            <p style="color: #6b7280; font-size: 14px; margin: 0;"><?= formatDateTime($order['created_at']) ?></p>
        </div>
        <div>
            <?php
            $statusBadge = 'badge-info';
            if ($order['status'] === 'paid') $statusBadge = 'badge-success';
            if ($order['status'] === 'declined') $statusBadge = 'badge-danger';
            ?>
            <span class="badge <?= $statusBadge ?>" style="font-size: 14px; padding: 8px 16px;">
                <?= htmlspecialchars(ucfirst($order['status'])) ?>
            </span>
        </div>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 32px; margin-bottom: 32px;">
            <!-- Customer Information -->
            <div>
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 16px; color: #374151;">Customer Information</h4>
                <div style="background: #f9fafb; padding: 16px; border-radius: 8px;">
                    <div style="margin-bottom: 12px;">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Name</div>
                        <div style="font-weight: 500;"><?= htmlspecialchars($order['customer_name']) ?></div>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Email</div>
                        <div style="font-weight: 500;"><?= htmlspecialchars($order['customer_email']) ?></div>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Phone</div>
                        <div style="font-weight: 500;"><?= htmlspecialchars($order['customer_phone']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Shipping Address</div>
                        <div style="font-weight: 500;"><?= htmlspecialchars($order['billing_address']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Payment Details -->
            <div>
                <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 16px; color: #374151;">Payment Details</h4>
                <div style="background: #f9fafb; padding: 16px; border-radius: 8px;">
                    <div style="margin-bottom: 12px;">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Payment Method</div>
                        <div style="font-weight: 500;">
                            <?php if ($order['payment_method'] === 'business_card'): ?>
                                <i class="fas fa-credit-card"></i> Business Card
                            <?php else: ?>
                                <i class="fas fa-hashtag"></i> Business Number
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Payment Instrument</div>
                        <div style="font-family: 'Courier New', monospace; font-weight: 600;">
                            ****<?= substr($order['payment_instrument'], -4) ?>
                        </div>
                    </div>
                    <?php if ($order['decline_reason']): ?>
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Decline Reason</div>
                            <div style="color: #ef4444; font-weight: 500;"><?= htmlspecialchars($order['decline_reason']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($order['balance_before'] !== null): ?>
        <!-- Balance Information -->
        <div style="background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%); padding: 20px; border-radius: 12px; margin-bottom: 32px;">
            <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 16px; color: #1e40af;">
                <i class="fas fa-wallet"></i> Balance Information
            </h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px;">
                <div>
                    <div style="font-size: 12px; color: #4b5563; margin-bottom: 4px;">Balance Before</div>
                    <div style="font-size: 20px; font-weight: 700; color: #1e40af;">
                        <?= formatCurrency($order['balance_before']) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #4b5563; margin-bottom: 4px;">Amount Charged</div>
                    <div style="font-size: 20px; font-weight: 700; color: #ef4444;">
                        -<?= formatCurrency($order['total_amount']) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #4b5563; margin-bottom: 4px;">Balance After</div>
                    <div style="font-size: 20px; font-weight: 700; color: #059669;">
                        <?= formatCurrency($order['balance_after']) ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Order Items -->
        <div>
            <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 16px; color: #374151;">Order Items</h4>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="text-align: center;">Quantity</th>
                            <th style="text-align: right;">Unit Price</th>
                            <th style="text-align: right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td style="font-weight: 500;"><?= htmlspecialchars($item['product_name']) ?></td>
                            <td style="text-align: center;"><?= $item['quantity'] ?></td>
                            <td style="text-align: right;"><?= formatCurrency($item['unit_price']) ?></td>
                            <td style="text-align: right; font-weight: 600;"><?= formatCurrency($item['total_price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="border-top: 2px solid #e5e7eb;">
                            <td colspan="3" style="text-align: right; font-weight: 600; padding: 16px;">Order Total:</td>
                            <td style="text-align: right; padding: 16px;">
                                <span style="font-size: 24px; font-weight: 700; color: #4f46e5;">
                                    <?= formatCurrency($order['total_amount']) ?>
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
