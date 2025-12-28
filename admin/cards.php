<?php
$pageTitle = 'Business Cards Management';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Handle Issue Card
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue_card') {
    $customer_id = intval($_POST['customer_id']);
    $card_type = sanitizeInput($_POST['card_type']);
    
    // Generate card details
    $card_number = generateCardNumber();
    $expiry_date = date('Y-m-d', strtotime('+3 years'));
    $cvv = str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    // Get customer name
    $stmt = $db->prepare("SELECT full_name FROM customers WHERE id = :id");
    $stmt->execute(['id' => $customer_id]);
    $customer = $stmt->fetch();
    
    if ($customer) {
        $card_holder_name = strtoupper($customer['full_name']);
        
        $stmt = $db->prepare("
            INSERT INTO business_cards (customer_id, card_number, card_holder_name, expiry_date, cvv, card_type)
            VALUES (:customer_id, :card_number, :card_holder_name, :expiry_date, :cvv, :card_type)
        ");
        $stmt->execute([
            'customer_id' => $customer_id,
            'card_number' => $card_number,
            'card_holder_name' => $card_holder_name,
            'expiry_date' => $expiry_date,
            'cvv' => $cvv,
            'card_type' => $card_type
        ]);
        
        setSuccess('Business card issued successfully');
        redirect('cards.php');
    } else {
        setError('Customer not found');
    }
}

// Handle Update Status
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $card_id = intval($_GET['id']);
    $new_status = $_GET['status'];
    
    $stmt = $db->prepare("UPDATE business_cards SET status = :status WHERE id = :id");
    $stmt->execute(['status' => $new_status, 'id' => $card_id]);
    
    setSuccess('Card status updated successfully');
    redirect('cards.php');
}

// Fetch cards
$customer_filter = $_GET['customer_id'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "
    SELECT bc.*, c.full_name as customer_name, c.email as customer_email
    FROM business_cards bc
    LEFT JOIN customers c ON bc.customer_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($customer_filter)) {
    $query .= " AND bc.customer_id = :customer_id";
    $params['customer_id'] = $customer_filter;
}

if (!empty($status_filter)) {
    $query .= " AND bc.status = :status";
    $params['status'] = $status_filter;
}

$query .= " ORDER BY bc.issued_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$cards = $stmt->fetchAll();

// Fetch customers for dropdown
$stmt = $db->query("SELECT id, full_name, email FROM customers ORDER BY full_name");
$customers = $stmt->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">Business Cards</h2>
        <p style="color: #6b7280; font-size: 14px;">Manage business crypto cards issued to customers</p>
    </div>
    <button onclick="document.getElementById('issueCardModal').style.display='block'" class="btn btn-primary">
        <i class="fas fa-plus"></i> Issue Card
    </button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 16px; align-items: end;">
            <div class="form-group" style="flex: 1; margin: 0;">
                <label class="form-label">Customer</label>
                <select name="customer_id" class="form-control">
                    <option value="">All Customers</option>
                    <?php foreach ($customers as $cust): ?>
                        <option value="<?= $cust['id'] ?>" <?= $customer_filter == $cust['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cust['full_name']) ?> (<?= htmlspecialchars($cust['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="width: 200px; margin: 0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="frozen" <?= $status_filter === 'frozen' ? 'selected' : '' ?>>Frozen</option>
                    <option value="expired" <?= $status_filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
            <?php if (!empty($customer_filter) || !empty($status_filter)): ?>
                <a href="cards.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Cards Grid -->
<?php if (empty($cards)): ?>
    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <i class="fas fa-credit-card"></i>
                <h3>No cards issued yet</h3>
                <p>Issue your first business card to get started</p>
            </div>
        </div>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 24px;">
        <?php foreach ($cards as $card): ?>
            <div class="card">
                <div class="card-body">
                    <!-- Card Visual -->
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; padding: 24px; margin-bottom: 16px; color: white; position: relative; height: 200px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="font-size: 12px; opacity: 0.8; margin-bottom: 8px;">Business Crypto Card</div>
                            <div style="font-family: 'Courier New', monospace; font-size: 20px; letter-spacing: 3px; margin-bottom: 8px;">
                                <?= maskCardNumber($card['card_number']) ?>
                            </div>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: end;">
                            <div>
                                <div style="font-size: 10px; opacity: 0.8; margin-bottom: 4px;">CARD HOLDER</div>
                                <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($card['card_holder_name']) ?></div>
                            </div>
                            <div>
                                <div style="font-size: 10px; opacity: 0.8; margin-bottom: 4px;">EXPIRES</div>
                                <div style="font-size: 14px; font-weight: 600;"><?= date('m/y', strtotime($card['expiry_date'])) ?></div>
                            </div>
                        </div>
                        <?php
                        $statusBadge = $card['status'] === 'active' ? 'badge-success' : 'badge-danger';
                        ?>
                        <div style="position: absolute; top: 16px; right: 16px;">
                            <span class="badge <?= $statusBadge ?>" style="background: rgba(255,255,255,0.2); color: white;">
                                <?= htmlspecialchars($card['status']) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Card Details -->
                    <div style="padding: 8px 0;">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                            <div style="width: 36px; height: 36px; border-radius: 50%; background: #f3f4f6; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user" style="color: #6b7280;"></i>
                            </div>
                            <div>
                                <div style="font-weight: 600; font-size: 14px;">
                                    <?= htmlspecialchars($card['customer_name']) ?>
                                </div>
                                <div style="font-size: 12px; color: #6b7280;">
                                    <?= htmlspecialchars($card['customer_email']) ?>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 12px 0; border-top: 1px solid #e5e7eb; border-bottom: 1px solid #e5e7eb; margin-bottom: 16px;">
                            <div>
                                <div style="font-size: 11px; color: #6b7280; text-transform: uppercase; margin-bottom: 4px;">Card Type</div>
                                <div style="font-size: 13px; font-weight: 600;"><?= htmlspecialchars($card['card_type']) ?></div>
                            </div>
                            <div>
                                <div style="font-size: 11px; color: #6b7280; text-transform: uppercase; margin-bottom: 4px;">Issued Date</div>
                                <div style="font-size: 13px; font-weight: 600;"><?= formatDate($card['issued_date']) ?></div>
                            </div>
                        </div>

                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 12px;">
                            <strong>Full Card Number:</strong> <?= htmlspecialchars($card['card_number']) ?><br>
                            <strong>CVV:</strong> <?= htmlspecialchars($card['cvv']) ?>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <a href="customer-detail.php?id=<?= $card['customer_id'] ?>" class="btn btn-sm btn-primary" style="flex: 1;">
                                <i class="fas fa-user"></i> View Customer
                            </a>
                            <?php if ($card['status'] === 'active'): ?>
                                <a href="?action=update_status&id=<?= $card['id'] ?>&status=frozen" class="btn btn-sm btn-secondary" title="Freeze Card" onclick="return confirm('Freeze this card?')">
                                    <i class="fas fa-snowflake"></i>
                                </a>
                            <?php else: ?>
                                <a href="?action=update_status&id=<?= $card['id'] ?>&status=active" class="btn btn-sm btn-success" title="Activate Card" onclick="return confirm('Activate this card?')">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Issue Card Modal -->
<div id="issueCardModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
    <div style="max-width: 500px; margin: 100px auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Issue Business Card</h3>
            <button onclick="document.getElementById('issueCardModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;">
            <input type="hidden" name="action" value="issue_card">
            
            <div class="form-group">
                <label class="form-label">Select Customer *</label>
                <select name="customer_id" class="form-control" required>
                    <option value="">Choose a customer...</option>
                    <?php foreach ($customers as $cust): ?>
                        <option value="<?= $cust['id'] ?>" <?= ($customer_filter == $cust['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cust['full_name']) ?> - <?= htmlspecialchars($cust['email']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Card Type *</label>
                <select name="card_type" class="form-control" required>
                    <option value="crypto">Crypto Card</option>
                    <option value="standard">Standard Card</option>
                </select>
            </div>

            <div style="background: #f3f4f6; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                <div style="font-size: 13px; color: #6b7280;">
                    <i class="fas fa-info-circle" style="color: #4f46e5;"></i> 
                    Card number, expiry date, and CVV will be automatically generated
                </div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('issueCardModal').style.display='none'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-credit-card"></i> Issue Card
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
