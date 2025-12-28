<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();
$customer_id = intval($_GET['id'] ?? 0);

if ($customer_id <= 0) {
    setError('Invalid customer ID');
    header('Location: customers.php');
    exit;
}

// Handle Video Embed Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_video') {
    $video_type = sanitizeInput($_POST['video_type']);
    $embed_code = $_POST['embed_code'] ?? '';

    $allowed_types = ['video_dashboard', 'video_products', 'video_checkout'];
    if (in_array($video_type, $allowed_types)) {
        try {
            $stmt = $db->prepare("UPDATE customers SET $video_type = :embed_code WHERE id = :id");
            $stmt->execute([
                'embed_code' => $embed_code,
                'id' => $customer_id
            ]);
            setSuccess('Video embed updated successfully');
            header("Location: customer-detail.php?id=$customer_id");
            exit;
        } catch (PDOException $e) {
            setError('Error updating video embed: ' . $e->getMessage());
        }
    } else {
        setError('Invalid video type');
    }
}

// Handle Add Balance BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_balance') {
    $amount = floatval($_POST['amount']);
    $description = sanitizeInput($_POST['description']);

    if ($amount > 0) {
        try {
            $db->beginTransaction();

            // Get current balance
            $stmt = $db->prepare("SELECT balance, available_balance FROM customers WHERE id = :id");
            $stmt->execute(['id' => $customer_id]);
            $current = $stmt->fetch();

            $new_balance = $current['balance'] + $amount;
            $new_available = $current['available_balance'] + $amount;

            // Update customer balance
            $stmt = $db->prepare("UPDATE customers SET balance = :balance, available_balance = :available WHERE id = :id");
            $stmt->execute([
                'balance' => $new_balance,
                'available' => $new_available,
                'id' => $customer_id
            ]);

            // Record transaction
            $stmt = $db->prepare("
                INSERT INTO transactions (customer_id, transaction_type, amount, balance_before, balance_after, description)
                VALUES (:customer_id, 'credit', :amount, :balance_before, :balance_after, :description)
            ");
            $stmt->execute([
                'customer_id' => $customer_id,
                'amount' => $amount,
                'balance_before' => $current['balance'],
                'balance_after' => $new_balance,
                'description' => $description
            ]);

            $db->commit();
            setSuccess('Balance added successfully');
            header("Location: customer-detail.php?id=$customer_id");
            exit;
        } catch (PDOException $e) {
            $db->rollBack();
            setError('Error adding balance: ' . $e->getMessage());
        }
    } else {
        setError('Amount must be greater than zero');
    }
}

// Handle Freeze/Activate BEFORE any output
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'freeze' && $customer_id > 0) {
        $stmt = $db->prepare("UPDATE customers SET status = 'frozen' WHERE id = :id");
        $stmt->execute(['id' => $customer_id]);
        setSuccess('Customer account frozen successfully');
        header("Location: customer-detail.php?id=$customer_id");
        exit;
    } elseif ($_GET['action'] === 'activate' && $customer_id > 0) {
        $stmt = $db->prepare("UPDATE customers SET status = 'active' WHERE id = :id");
        $stmt->execute(['id' => $customer_id]);
        setSuccess('Customer account activated successfully');
        header("Location: customer-detail.php?id=$customer_id");
        exit;
    }
}

// Fetch customer
$stmt = $db->prepare("SELECT * FROM customers WHERE id = :id");
$stmt->execute(['id' => $customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    setError('Customer not found');
    header('Location: customers.php');
    exit;
}

// Fetch cards
$stmt = $db->prepare("SELECT * FROM business_cards WHERE customer_id = :id ORDER BY issued_date DESC");
$stmt->execute(['id' => $customer_id]);
$cards = $stmt->fetchAll();

// Fetch numbers
$stmt = $db->prepare("SELECT * FROM business_numbers WHERE customer_id = :id ORDER BY issued_date DESC");
$stmt->execute(['id' => $customer_id]);
$numbers = $stmt->fetchAll();

// Fetch transactions
$stmt = $db->prepare("
    SELECT t.*, o.order_number
    FROM transactions t
    LEFT JOIN orders o ON t.order_id = o.id
    WHERE t.customer_id = :id
    ORDER BY t.created_at DESC
    LIMIT 50
");
$stmt->execute(['id' => $customer_id]);
$transactions = $stmt->fetchAll();

// Fetch orders
$stmt = $db->prepare("SELECT * FROM orders WHERE customer_id = :id ORDER BY created_at DESC LIMIT 20");
$stmt->execute(['id' => $customer_id]);
$orders = $stmt->fetchAll();

// NOW include header and sidebar after all processing
$pageTitle = 'Customer Details';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div style="margin-bottom: 24px;">
    <a href="customers.php" style="color: #4f46e5; text-decoration: none; font-weight: 500;">
        <i class="fas fa-arrow-left"></i> Back to Customers
    </a>
</div>

<!-- Customer Info Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <div class="card">
        <div class="card-body">
            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 700;">
                    <?= strtoupper(substr($customer['full_name'], 0, 1)) ?>
                </div>
                <div style="flex: 1;">
                    <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 4px;">
                        <?= htmlspecialchars($customer['full_name']) ?>
                    </h2>
                    <div style="font-size: 14px; color: #6b7280;">
                        <?= htmlspecialchars($customer['email']) ?>
                    </div>
                </div>
            </div>
            
            <div style="padding-top: 16px; border-top: 1px solid #e5e7eb;">
                <div style="display: grid; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-phone" style="color: #6b7280; width: 20px;"></i>
                        <span style="font-size: 14px;"><?= htmlspecialchars($customer['phone'] ?? 'N/A') ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-map-marker-alt" style="color: #6b7280; width: 20px;"></i>
                        <span style="font-size: 14px;">
                            <?= htmlspecialchars($customer['address'] ?? 'N/A') ?><br>
                            <?= htmlspecialchars($customer['city'] ?? '') ?>, <?= htmlspecialchars($customer['state'] ?? '') ?> <?= htmlspecialchars($customer['zip_code'] ?? '') ?>
                        </span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-calendar" style="color: #6b7280; width: 20px;"></i>
                        <span style="font-size: 14px;">Joined <?= formatDate($customer['created_at']) ?></span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-info-circle" style="color: #6b7280; width: 20px;"></i>
                        <?php
                        $badgeClass = 'badge-success';
                        if ($customer['status'] === 'frozen') $badgeClass = 'badge-warning';
                        if ($customer['status'] === 'suspended') $badgeClass = 'badge-danger';
                        ?>
                        <span class="badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($customer['status']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div style="padding-top: 16px; border-top: 1px solid #e5e7eb; margin-top: 16px; display: flex; gap: 8px;">
                <?php if ($customer['status'] === 'active'): ?>
                    <a href="?id=<?= $customer_id ?>&action=freeze" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to freeze this customer account?')">
                        <i class="fas fa-ban"></i> Freeze Account
                    </a>
                <?php else: ?>
                    <a href="?id=<?= $customer_id ?>&action=activate" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to activate this customer account?')">
                        <i class="fas fa-check"></i> Activate Account
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 20px;">Balance Overview</h3>
            
            <div style="margin-bottom: 24px;">
                <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Total Balance</div>
                <div style="font-size: 36px; font-weight: 700; color: #059669;">
                    <?= formatCurrency($customer['balance']) ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
                <div>
                    <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Available</div>
                    <div style="font-size: 20px; font-weight: 600; color: #059669;">
                        <?= formatCurrency($customer['available_balance']) ?>
                    </div>
                </div>
                <div>
                    <div style="color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Pending</div>
                    <div style="font-size: 20px; font-weight: 600; color: #f59e0b;">
                        <?= formatCurrency($customer['pending_holds']) ?>
                    </div>
                </div>
            </div>

            <button onclick="document.getElementById('addBalanceModal').style.display='flex'" class="btn btn-success" style="width: 100%; margin-top: 20px;">
                <i class="fas fa-plus"></i> Add Balance
            </button>
        </div>
    </div>
</div>

<!-- Payment Instruments -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
    <div class="card">
        <div class="card-header">
            <h3>Business Cards</h3>
            <a href="cards.php?customer_id=<?= $customer_id ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Issue Card
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($cards)): ?>
                <div class="empty-state">
                    <i class="fas fa-credit-card"></i>
                    <p>No cards issued</p>
                </div>
            <?php else: ?>
                <div style="padding: 16px;">
                    <?php foreach ($cards as $card): ?>
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 20px; margin-bottom: 12px; color: white;">
                            <div style="font-size: 12px; opacity: 0.8; margin-bottom: 12px;">Business Crypto Card</div>
                            <div style="font-family: 'Courier New', monospace; font-size: 18px; letter-spacing: 2px; margin-bottom: 16px;">
                                <?= maskCardNumber($card['card_number']) ?>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-size: 10px; opacity: 0.8;">CARD HOLDER</div>
                                    <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($card['card_holder_name']) ?></div>
                                </div>
                                <div>
                                    <div style="font-size: 10px; opacity: 0.8;">EXPIRES</div>
                                    <div style="font-size: 14px; font-weight: 600;"><?= date('m/y', strtotime($card['expiry_date'])) ?></div>
                                </div>
                                <div>
                                    <?php
                                    $statusBadge = $card['status'] === 'active' ? 'badge-success' : 'badge-danger';
                                    ?>
                                    <span class="badge <?= $statusBadge ?>" style="background: rgba(255,255,255,0.2); color: white;">
                                        <?= htmlspecialchars($card['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Business Numbers</h3>
            <a href="numbers.php?customer_id=<?= $customer_id ?>" class="btn btn-sm btn-primary">
                <i class="fas fa-plus"></i> Issue Number
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($numbers)): ?>
                <div class="empty-state">
                    <i class="fas fa-hashtag"></i>
                    <p>No business numbers issued</p>
                </div>
            <?php else: ?>
                <div style="padding: 16px;">
                    <?php foreach ($numbers as $number): ?>
                        <div style="background: #f3f4f6; border-radius: 8px; padding: 16px; margin-bottom: 12px; border-left: 4px solid #4f46e5;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <div style="font-family: 'Courier New', monospace; font-size: 16px; font-weight: 600;">
                                    <?= maskBusinessNumber($number['business_number']) ?>
                                </div>
                                <?php
                                $statusBadge = $number['status'] === 'active' ? 'badge-success' : 'badge-danger';
                                ?>
                                <span class="badge <?= $statusBadge ?>">
                                    <?= htmlspecialchars($number['status']) ?>
                                </span>
                            </div>
                            <div style="font-size: 12px; color: #6b7280;">
                                Type: <?= htmlspecialchars($number['number_type']) ?> | Issued: <?= formatDate($number['issued_date']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Transactions & Orders -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <div class="card">
        <div class="card-header">
            <h3>Recent Transactions</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($transactions)): ?>
                <div class="empty-state">
                    <i class="fas fa-exchange-alt"></i>
                    <p>No transactions</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($transactions, 0, 10) as $transaction): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $typeBadge = $transaction['transaction_type'] === 'credit' ? 'badge-success' : 'badge-danger';
                                        ?>
                                        <span class="badge <?= $typeBadge ?>">
                                            <?= htmlspecialchars($transaction['transaction_type']) ?>
                                        </span>
                                    </td>
                                    <td style="font-weight: 600;">
                                        <?= $transaction['transaction_type'] === 'credit' ? '+' : '-' ?>
                                        <?= formatCurrency($transaction['amount']) ?>
                                    </td>
                                    <td style="font-size: 13px;">
                                        <?= htmlspecialchars($transaction['description'] ?? ($transaction['order_number'] ? 'Order: ' . $transaction['order_number'] : 'N/A')) ?>
                                    </td>
                                    <td style="font-size: 12px; color: #6b7280;">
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

    <div class="card">
        <div class="card-header">
            <h3>Recent Orders</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <p>No orders</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($orders, 0, 10) as $order): ?>
                                <tr>
                                    <td>
                                        <a href="order-details.php?id=<?= $order['id'] ?>" style="color: #4f46e5; text-decoration: none; font-weight: 500;">
                                            <?= htmlspecialchars($order['order_number']) ?>
                                        </a>
                                    </td>
                                    <td style="font-weight: 600;">
                                        <?= formatCurrency($order['total_amount']) ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusBadge = 'badge-info';
                                        if ($order['status'] === 'paid') $statusBadge = 'badge-success';
                                        if ($order['status'] === 'declined') $statusBadge = 'badge-danger';
                                        ?>
                                        <span class="badge <?= $statusBadge ?>">
                                            <?= htmlspecialchars($order['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 12px; color: #6b7280;">
                                        <?= formatDateTime($order['created_at']) ?>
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

<!-- Video Embed Management -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-video"></i> Video Embed Management</h3>
    </div>
    <div class="card-body">
        <p style="color: #6b7280; margin-bottom: 20px;">Add custom video embeds that will be displayed to this customer on their dashboard, products page, or checkout page.</p>
        
        <form method="POST" id="videoEmbedForm">
            <input type="hidden" name="action" value="update_video">
            
            <div class="form-group">
                <label class="form-label">Video Location *</label>
                <select name="video_type" id="videoType" class="form-control" required onchange="updateEmbedPreview()">
                    <option value="video_dashboard">Customer Dashboard</option>
                    <option value="video_products">Products Page</option>
                    <option value="video_checkout">Checkout Page</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">HTML Embed Code</label>
                <textarea name="embed_code" id="embedCode" class="form-control" rows="6" 
                    placeholder='Paste your video embed code here (e.g., <iframe src="..." width="560" height="315"></iframe>)'
                    style="font-family: 'Courier New', monospace; font-size: 13px;" onchange="updateEmbedPreview()"><?= htmlspecialchars($customer['video_dashboard'] ?? '') ?></textarea>
                <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 8px;">
                    <i class="fas fa-info-circle"></i> You can paste iframe embed codes from YouTube, Vimeo, or any HTML5 video code
                </small>
            </div>

            <div id="previewContainer" style="margin-bottom: 20px; display: none;">
                <h4 style="font-size: 14px; font-weight: 600; margin-bottom: 12px;">Preview:</h4>
                <div id="embedPreview" style="border: 2px dashed #e5e7eb; border-radius: 8px; padding: 20px; background: #f9fafb; text-align: center; min-height: 200px;">
                    <p style="color: #9ca3af;">Preview will appear here</p>
                </div>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Video Embed
                </button>
                <button type="button" onclick="clearEmbed()" class="btn btn-secondary">
                    <i class="fas fa-trash"></i> Clear
                </button>
            </div>
        </form>

        <!-- Current Videos Display -->
        <div style="margin-top: 32px; padding-top: 32px; border-top: 2px solid #e5e7eb;">
            <h4 style="font-size: 16px; font-weight: 600; margin-bottom: 16px;">Current Video Embeds</h4>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px;">
                <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; background: #fff;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <h5 style="font-size: 14px; font-weight: 600; margin: 0;">Dashboard Video</h5>
                        <?php if (!empty($customer['video_dashboard'])): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Not Set</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($customer['video_dashboard'])): ?>
                        <div style="background: #f9fafb; border-radius: 4px; padding: 12px; max-height: 150px; overflow: auto;">
                            <code style="font-size: 11px; word-break: break-all;"><?= htmlspecialchars(substr($customer['video_dashboard'], 0, 200)) ?><?= strlen($customer['video_dashboard']) > 200 ? '...' : '' ?></code>
                        </div>
                    <?php else: ?>
                        <p style="color: #9ca3af; font-size: 13px; margin: 0;">No video embed configured</p>
                    <?php endif; ?>
                </div>

                <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; background: #fff;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <h5 style="font-size: 14px; font-weight: 600; margin: 0;">Products Video</h5>
                        <?php if (!empty($customer['video_products'])): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Not Set</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($customer['video_products'])): ?>
                        <div style="background: #f9fafb; border-radius: 4px; padding: 12px; max-height: 150px; overflow: auto;">
                            <code style="font-size: 11px; word-break: break-all;"><?= htmlspecialchars(substr($customer['video_products'], 0, 200)) ?><?= strlen($customer['video_products']) > 200 ? '...' : '' ?></code>
                        </div>
                    <?php else: ?>
                        <p style="color: #9ca3af; font-size: 13px; margin: 0;">No video embed configured</p>
                    <?php endif; ?>
                </div>

                <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; background: #fff;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <h5 style="font-size: 14px; font-weight: 600; margin: 0;">Checkout Video</h5>
                        <?php if (!empty($customer['video_checkout'])): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Not Set</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($customer['video_checkout'])): ?>
                        <div style="background: #f9fafb; border-radius: 4px; padding: 12px; max-height: 150px; overflow: auto;">
                            <code style="font-size: 11px; word-break: break-all;"><?= htmlspecialchars(substr($customer['video_checkout'], 0, 200)) ?><?= strlen($customer['video_checkout']) > 200 ? '...' : '' ?></code>
                        </div>
                    <?php else: ?>
                        <p style="color: #9ca3af; font-size: 13px; margin: 0;">No video embed configured</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
const customerVideos = {
    video_dashboard: <?= json_encode($customer['video_dashboard'] ?? '') ?>,
    video_products: <?= json_encode($customer['video_products'] ?? '') ?>,
    video_checkout: <?= json_encode($customer['video_checkout'] ?? '') ?>
};

function updateEmbedPreview() {
    const type = document.getElementById('videoType').value;
    const embedCode = document.getElementById('embedCode').value;
    const previewContainer = document.getElementById('previewContainer');
    const preview = document.getElementById('embedPreview');
    
    // Load saved embed for selected type
    if (!embedCode && customerVideos[type]) {
        document.getElementById('embedCode').value = customerVideos[type];
    }
    
    const currentEmbed = document.getElementById('embedCode').value;
    
    if (currentEmbed.trim()) {
        previewContainer.style.display = 'block';
        preview.innerHTML = currentEmbed;
    } else {
        previewContainer.style.display = 'none';
        preview.innerHTML = '<p style="color: #9ca3af;">Preview will appear here</p>';
    }
}

function clearEmbed() {
    document.getElementById('embedCode').value = '';
    updateEmbedPreview();
}

// Update embed code when video type changes
document.getElementById('videoType').addEventListener('change', function() {
    const type = this.value;
    document.getElementById('embedCode').value = customerVideos[type] || '';
    updateEmbedPreview();
});

// Initial preview
updateEmbedPreview();
</script>

<!-- Add Balance Modal -->
<div id="addBalanceModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="max-width: 500px; margin: 0 auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Add Balance</h3>
            <button onclick="document.getElementById('addBalanceModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;">
            <input type="hidden" name="action" value="add_balance">
            
            <div class="form-group">
                <label class="form-label">Amount *</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="e.g., Account top-up, Refund, etc."></textarea>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="document.getElementById('addBalanceModal').style.display='none'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-plus"></i> Add Balance
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
