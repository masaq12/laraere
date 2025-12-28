<?php
$pageTitle = 'Business Numbers Management';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Handle Issue Number
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue_number') {
    $customer_id = intval($_POST['customer_id']);
    $number_type = sanitizeInput($_POST['number_type']);
    
    // Generate business number
    $business_number = generateBusinessNumber();
    
    $stmt = $db->prepare("
        INSERT INTO business_numbers (customer_id, business_number, number_type)
        VALUES (:customer_id, :business_number, :number_type)
    ");
    $stmt->execute([
        'customer_id' => $customer_id,
        'business_number' => $business_number,
        'number_type' => $number_type
    ]);
    
    setSuccess('Business number issued successfully');
    redirect('numbers.php');
}

// Handle Update Status
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $number_id = intval($_GET['id']);
    $new_status = $_GET['status'];
    
    $stmt = $db->prepare("UPDATE business_numbers SET status = :status WHERE id = :id");
    $stmt->execute(['status' => $new_status, 'id' => $number_id]);
    
    setSuccess('Business number status updated successfully');
    redirect('numbers.php');
}

// Fetch numbers
$customer_filter = $_GET['customer_id'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "
    SELECT bn.*, c.full_name as customer_name, c.email as customer_email, c.balance
    FROM business_numbers bn
    LEFT JOIN customers c ON bn.customer_id = c.id
    WHERE 1=1
";
$params = [];

if (!empty($customer_filter)) {
    $query .= " AND bn.customer_id = :customer_id";
    $params['customer_id'] = $customer_filter;
}

if (!empty($status_filter)) {
    $query .= " AND bn.status = :status";
    $params['status'] = $status_filter;
}

$query .= " ORDER BY bn.issued_date DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$numbers = $stmt->fetchAll();

// Fetch customers for dropdown
$stmt = $db->query("SELECT id, full_name, email FROM customers ORDER BY full_name");
$customers = $stmt->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">Business Numbers</h2>
        <p style="color: #6b7280; font-size: 14px;">Manage business account numbers issued to customers</p>
    </div>
    <button onclick="document.getElementById('issueNumberModal').style.display='block'" class="btn btn-primary">
        <i class="fas fa-plus"></i> Issue Number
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
                <a href="numbers.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Numbers Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($numbers)): ?>
            <div class="empty-state">
                <i class="fas fa-hashtag"></i>
                <h3>No business numbers issued yet</h3>
                <p>Issue your first business number to get started</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Business Number</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Linked Balance</th>
                            <th>Status</th>
                            <th>Issued Date</th>
                            <th>Last Used</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($numbers as $number): ?>
                            <tr>
                                <td>
                                    <div style="font-family: 'Courier New', monospace; font-size: 16px; font-weight: 600; color: #4f46e5;">
                                        <?= htmlspecialchars($number['business_number']) ?>
                                    </div>
                                    <div style="font-size: 12px; color: #6b7280; margin-top: 2px;">
                                        Masked: <?= maskBusinessNumber($number['business_number']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; margin-bottom: 4px;">
                                        <?= htmlspecialchars($number['customer_name']) ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6b7280;">
                                        <?= htmlspecialchars($number['customer_email']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-info">
                                        <?= htmlspecialchars($number['number_type']) ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; color: #059669;">
                                    <?= formatCurrency($number['balance']) ?>
                                </td>
                                <td>
                                    <?php
                                    $statusBadge = 'badge-success';
                                    if ($number['status'] === 'frozen') $statusBadge = 'badge-warning';
                                    if ($number['status'] === 'expired') $statusBadge = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $statusBadge ?>">
                                        <?= htmlspecialchars($number['status']) ?>
                                    </span>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= formatDate($number['issued_date']) ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= $number['last_used'] ? formatDateTime($number['last_used']) : 'Never' ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="customer-detail.php?id=<?= $number['customer_id'] ?>" class="btn btn-sm btn-primary" title="View Customer">
                                            <i class="fas fa-user"></i>
                                        </a>
                                        <?php if ($number['status'] === 'active'): ?>
                                            <a href="?action=update_status&id=<?= $number['id'] ?>&status=frozen" class="btn btn-sm btn-secondary" title="Freeze" onclick="return confirm('Freeze this business number?')">
                                                <i class="fas fa-snowflake"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=update_status&id=<?= $number['id'] ?>&status=active" class="btn btn-sm btn-success" title="Activate" onclick="return confirm('Activate this business number?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Issue Number Modal -->
<div id="issueNumberModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
    <div style="max-width: 500px; margin: 100px auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Issue Business Number</h3>
            <button onclick="document.getElementById('issueNumberModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;">
            <input type="hidden" name="action" value="issue_number">
            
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
                <label class="form-label">Number Type *</label>
                <select name="number_type" class="form-control" required>
                    <option value="account">Account Number</option>
                    <option value="reference">Reference Number</option>
                    <option value="crypto">Crypto Number</option>
                </select>
            </div>

            <div style="background: #f3f4f6; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                <div style="font-size: 13px; color: #6b7280;">
                    <i class="fas fa-info-circle" style="color: #4f46e5;"></i> 
                    Business number will be automatically generated in format: BN100XXXXXXX
                </div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('issueNumberModal').style.display='none'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-hashtag"></i> Issue Number
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
