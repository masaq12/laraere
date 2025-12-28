<?php
$pageTitle = 'Add Balance';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Get customer ID
$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch customer
$stmt = $db->prepare("SELECT * FROM customers WHERE id = :id");
$stmt->execute(['id' => $customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    setError('Customer not found');
    redirect('customers.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    $description = sanitizeInput($_POST['description']);
    
    if ($amount <= 0) {
        setError('Amount must be greater than zero');
    } else {
        try {
            $db->beginTransaction();
            
            $balance_before = $customer['balance'];
            $balance_after = $balance_before + $amount;
            
            // Update customer balance
            $stmt = $db->prepare("
                UPDATE customers 
                SET balance = balance + :amount, 
                    available_balance = available_balance + :amount
                WHERE id = :id
            ");
            $stmt->execute([
                'amount' => $amount,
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
                'balance_before' => $balance_before,
                'balance_after' => $balance_after,
                'description' => $description
            ]);
            
            $db->commit();
            
            setSuccess("Balance added successfully! New balance: " . formatCurrency($balance_after));
            redirect('customer-detail.php?id=' . $customer_id);
        } catch (PDOException $e) {
            $db->rollBack();
            setError('Error adding balance: ' . $e->getMessage());
        }
    }
}
?>

<div class="page-header">
    <div>
        <a href="customer-detail.php?id=<?= $customer_id ?>" style="color: #4f46e5; text-decoration: none; font-weight: 500; display: inline-block; margin-bottom: 12px;">
            <i class="fas fa-arrow-left"></i> Back to Customer
        </a>
        <h2>Add Balance</h2>
        <p>Add funds to <?= htmlspecialchars($customer['full_name']) ?>'s account</p>
    </div>
</div>

<?php if ($error = getError()): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Customer Information</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px; padding: 16px; background: #f9fafb; border-radius: 8px; margin-bottom: 24px;">
            <div>
                <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;">Customer</div>
                <div style="font-weight: 600;"><?= htmlspecialchars($customer['full_name']) ?></div>
            </div>
            <div>
                <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;">Email</div>
                <div style="font-weight: 600;"><?= htmlspecialchars($customer['email']) ?></div>
            </div>
            <div>
                <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;">Current Balance</div>
                <div style="font-weight: 600; font-size: 20px; color: #10b981;">
                    <?= formatCurrency($customer['balance']) ?>
                </div>
            </div>
            <div>
                <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;">Available Balance</div>
                <div style="font-weight: 600; font-size: 20px; color: #4f46e5;">
                    <?= formatCurrency($customer['available_balance']) ?>
                </div>
            </div>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Amount to Add *</label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6b7280; font-weight: 600;">$</span>
                    <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required style="padding-left: 28px;">
                </div>
                <small style="color: #6b7280; font-size: 13px;">Enter the amount to add to customer's balance</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Optional note about this transaction..."></textarea>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-plus-circle"></i> Add Balance
                </button>
                <a href="customer-detail.php?id=<?= $customer_id ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
        
        <div style="margin-top: 24px; padding: 16px; background: #dbeafe; border-left: 4px solid #3b82f6; border-radius: 4px;">
            <div style="display: flex; gap: 12px; align-items: start;">
                <i class="fas fa-info-circle" style="color: #2563eb; margin-top: 2px;"></i>
                <div style="font-size: 13px; color: #1e40af;">
                    <strong>Transaction Details:</strong><br>
                    • A credit transaction will be recorded in the system<br>
                    • Both balance and available balance will be updated<br>
                    • Customer can immediately use the added funds<br>
                    • All transactions are logged with timestamp
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
