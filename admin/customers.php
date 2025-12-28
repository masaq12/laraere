<?php
$pageTitle = 'Customers Management';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db = Database::getInstance()->getConnection();


// Handle Add Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_customer') {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $city = sanitizeInput($_POST['city']);
    $state = sanitizeInput($_POST['state']);
    $zip_code = sanitizeInput($_POST['zip_code']);
    $country = sanitizeInput($_POST['country']);
    $initial_balance = floatval($_POST['initial_balance']);
    $available_balance = $initial_balance;
    $password = $_POST['password'];
    
    // Generate business number if not provided
    $business_number = !empty($_POST['business_number']) ? sanitizeInput($_POST['business_number']) : generateBusinessNumber();
    
    // Validate password
    if (strlen($password) < 6) {
        setError('Password must be at least 6 characters long');
    } else {
        try {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("
                INSERT INTO customers (full_name, email, password, phone, business_number, address, city, state, zip_code, country, balance, available_balance)
                VALUES (:full_name, :email, :password, :phone, :business_number, :address, :city, :state, :zip_code, :country, :balance, :available_balance)
            ");
            $stmt->execute([
                'full_name' => $full_name,
                'email' => $email,
                'password' => $hashed_password,
                'phone' => $phone,
                'business_number' => $business_number,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'zip_code' => $zip_code,
                'country' => $country,
                'balance' => $initial_balance,
                'available_balance' => $available_balance
            ]);

            $customer_id = $db->lastInsertId();
            
            // Also create a business number entry
            $stmt = $db->prepare("
                INSERT INTO business_numbers (customer_id, business_number, number_type, status)
                VALUES (:customer_id, :business_number, 'account', 'active')
            ");
            $stmt->execute([
                'customer_id' => $customer_id,
                'business_number' => $business_number
            ]);

            setSuccess('Customer added successfully with Business Number: ' . $business_number);
            redirect('customers.php');
        } catch (PDOException $e) {
             echo '<pre>';
    echo 'Error code: ' . $e->getCode() . "\n";
    echo 'Error info: ' . $e->getMessage() . "\n";
    echo '</pre>';
    exit;
            if ($e->getCode() == 23000) { // Duplicate entry
                setError('Email or Business Number already exists');
            } else {
                setError('Error adding customer: ' . $e->getMessage());
            }
        }
    }
}

// Handle Update Status
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    $new_status = $_GET['status'];

    $stmt = $db->prepare("UPDATE customers SET status = :status WHERE id = :id");
    $stmt->execute(['status' => $new_status, 'id' => $customer_id]);

    setSuccess('Customer status updated successfully');
    redirect('customers.php');
}

// Fetch customers
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT * FROM customers WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE :search OR email LIKE :search OR phone LIKE :search OR business_number LIKE :search)";
    $params['search'] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND status = :status";
    $params['status'] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">Customers</h2>
        <p style="color: #6b7280; font-size: 14px;">Manage customer accounts and balances</p>
    </div>
    <button onclick="document.getElementById('addCustomerModal').style.display='block'" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Customer
    </button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 16px; align-items: end;">
            <div class="form-group" style="flex: 1; margin: 0;">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone, or business number..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="form-group" style="width: 200px; margin: 0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="frozen" <?= $status_filter === 'frozen' ? 'selected' : '' ?>>Frozen</option>
                    <option value="suspended" <?= $status_filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>
            <?php if (!empty($search) || !empty($status_filter)): ?>
                <a href="customers.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Customers Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($customers)): ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No customers found</h3>
                <p>Add your first customer to get started</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Business Number</th>
                            <th>Contact</th>
                            <th>Balance</th>
                            <th>Available</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; margin-bottom: 4px;">
                                        <?= htmlspecialchars($customer['full_name']) ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6b7280;">
                                        <?= htmlspecialchars($customer['email']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-family: monospace; font-weight: 600; color: #4f46e5;">
                                        <?= htmlspecialchars($customer['business_number'] ?? 'N/A') ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 14px;">
                                        <?= htmlspecialchars($customer['phone'] ?? 'N/A') ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6b7280;">
                                        <?= htmlspecialchars($customer['city'] ?? '') ?><?= !empty($customer['city']) && !empty($customer['state']) ? ', ' : '' ?><?= htmlspecialchars($customer['state'] ?? '') ?>
                                    </div>
                                </td>
                                <td style="font-weight: 600; color: #059669;">
                                    <?= formatCurrency($customer['balance']) ?>
                                </td>
                                <td style="font-weight: 600;">
                                    <?= formatCurrency($customer['available_balance']) ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge-success';
                                    if ($customer['status'] === 'frozen') $badgeClass = 'badge-warning';
                                    if ($customer['status'] === 'suspended') $badgeClass = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars($customer['status']) ?>
                                    </span>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= formatDate($customer['created_at']) ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="customer-detail.php?id=<?= $customer['id'] ?>" class="btn btn-sm btn-primary" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($customer['status'] === 'active'): ?>
                                            <a href="?action=update_status&id=<?= $customer['id'] ?>&status=frozen" class="btn btn-sm btn-secondary" title="Freeze Account" onclick="return confirm('Freeze this customer account?')">
                                                <i class="fas fa-snowflake"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=update_status&id=<?= $customer['id'] ?>&status=active" class="btn btn-sm btn-success" title="Activate Account" onclick="return confirm('Activate this customer account?')">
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

<!-- Add Customer Modal -->
<div id="addCustomerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; overflow-y: auto;">
    <div style="max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Add New Customer</h3>
            <button onclick="document.getElementById('addCustomerModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;" onsubmit="return validateCustomerForm()">
            <input type="hidden" name="action" value="add_customer">
            
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Business Number</label>
                <input type="text" name="business_number" class="form-control" placeholder="Leave empty to auto-generate">
                <small style="color: #6b7280; font-size: 12px;">Format: BN100XXXXXXX (auto-generated if empty)</small>
            </div>

            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" id="customer_password" class="form-control" required minlength="6">
                <small style="color: #6b7280; font-size: 12px;">Minimum 6 characters</small>
            </div>

            <div class="form-group">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">State</label>
                    <input type="text" name="state" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">ZIP Code</label>
                    <input type="text" name="zip_code" class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Country</label>
                <input type="text" name="country" class="form-control" value="USA">
            </div>

            <div class="form-group">
                <label class="form-label">Initial Balance</label>
                <input type="number" name="initial_balance" class="form-control" step="0.01" value="0.00">
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="document.getElementById('addCustomerModal').style.display='none'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Customer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function validateCustomerForm() {
    const password = document.getElementById('customer_password').value;
    if (password.length < 6) {
        alert('Password must be at least 6 characters long');
        return false;
    }
    return true;
}
</script>

<?php require_once 'includes/footer.php'; ?>
