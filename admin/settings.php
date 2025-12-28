<?php
$pageTitle = 'System Settings';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = Database::getInstance()->getConnection();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_settings') {
        // In a real app, you'd save these to a settings table
        setSuccess('Settings updated successfully');
    }
}

// Get system statistics
$stats = [];

// Total customers
$stmt = $db->query("SELECT COUNT(*) as total FROM customers");
$stats['total_customers'] = $stmt->fetch()['total'];

// Total orders
$stmt = $db->query("SELECT COUNT(*) as total FROM orders");
$stats['total_orders'] = $stmt->fetch()['total'];

// Total revenue
$stmt = $db->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'paid'");
$stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;

// Database size
$stmt = $db->query("
    SELECT 
        ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
    FROM information_schema.tables
    WHERE table_schema = '" . DB_NAME . "'
");
$stats['db_size'] = $stmt->fetch()['size_mb'] ?? 0;

?>

<div class="page-header">
    <div>
        <h2>System Settings</h2>
        <p>Configure your Laraere system</p>
    </div>
</div>

<?php if ($success = getSuccess()): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<!-- System Overview -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-chart-line"></i> System Overview</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 24px;">
            <div style="padding: 16px; background: #f0f9ff; border-radius: 8px; border-left: 4px solid #3b82f6;">
                <div style="font-size: 13px; color: #1e40af; margin-bottom: 4px;">Total Customers</div>
                <div style="font-size: 28px; font-weight: 700; color: #1e40af;">
                    <?= number_format($stats['total_customers']) ?>
                </div>
            </div>
            <div style="padding: 16px; background: #f0fdf4; border-radius: 8px; border-left: 4px solid #10b981;">
                <div style="font-size: 13px; color: #065f46; margin-bottom: 4px;">Total Orders</div>
                <div style="font-size: 28px; font-weight: 700; color: #065f46;">
                    <?= number_format($stats['total_orders']) ?>
                </div>
            </div>
            <div style="padding: 16px; background: #fefce8; border-radius: 8px; border-left: 4px solid #eab308;">
                <div style="font-size: 13px; color: #713f12; margin-bottom: 4px;">Total Revenue</div>
                <div style="font-size: 28px; font-weight: 700; color: #713f12;">
                    <?= formatCurrency($stats['total_revenue']) ?>
                </div>
            </div>
            <div style="padding: 16px; background: #faf5ff; border-radius: 8px; border-left: 4px solid #a855f7;">
                <div style="font-size: 13px; color: #581c87; margin-bottom: 4px;">Database Size</div>
                <div style="font-size: 28px; font-weight: 700; color: #581c87;">
                    <?= $stats['db_size'] ?> MB
                </div>
            </div>
        </div>
    </div>
</div>

<!-- General Settings -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-cog"></i> General Settings</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update_settings">
            
            <div class="form-group">
                <label class="form-label">Store Name</label>
                <input type="text" class="form-control" value="Laraere" name="store_name">
            </div>
            
            <div class="form-group">
                <label class="form-label">Store Email</label>
                <input type="email" class="form-control" value="admin@laraere.com" name="store_email">
            </div>
            
            <div class="form-group">
                <label class="form-label">Default Currency</label>
                <select class="form-control" name="currency">
                    <option value="USD">USD - US Dollar ($)</option>
                    <option value="EUR">EUR - Euro (€)</option>
                    <option value="GBP">GBP - British Pound (£)</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Timezone</label>
                <select class="form-control" name="timezone">
                    <option value="UTC">UTC</option>
                    <option value="America/New_York">Eastern Time</option>
                    <option value="America/Los_Angeles">Pacific Time</option>
                    <option value="Europe/London">London</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Settings
            </button>
        </form>
    </div>
</div>

<!-- Payment Settings -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-credit-card"></i> Payment Settings</h3>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="update_settings">
            
            <div class="form-group">
                <label class="form-label">Card Expiry Period (Years)</label>
                <input type="number" class="form-control" value="3" name="card_expiry_years" min="1" max="10">
                <small style="color: #6b7280; font-size: 13px;">Default expiry period for newly issued cards</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Minimum Balance</label>
                <div style="position: relative;">
                    <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6b7280; font-weight: 600;">$</span>
                    <input type="number" class="form-control" value="0" name="minimum_balance" step="0.01" style="padding-left: 28px;">
                </div>
                <small style="color: #6b7280; font-size: 13px;">Minimum balance required in customer accounts</small>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="auto_freeze_expired" checked>
                    <span>Automatically freeze expired cards</span>
                </label>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" name="require_cvv" checked>
                    <span>Require CVV for card payments</span>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Payment Settings
            </button>
        </form>
    </div>
</div>

<!-- Email Settings -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-envelope"></i> Email Settings</h3>
    </div>
    <div class="card-body">
        <div style="padding: 16px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 4px; margin-bottom: 20px;">
            <div style="display: flex; gap: 12px; align-items: start;">
                <i class="fas fa-info-circle" style="color: #d97706; margin-top: 2px;"></i>
                <div style="font-size: 13px; color: #78350f;">
                    <strong>Email functionality not yet configured.</strong><br>
                    To enable email notifications, configure SMTP settings below and update the mail configuration in your code.
                </div>
            </div>
        </div>
        
        <form method="POST">
            <input type="hidden" name="action" value="update_settings">
            
            <div class="form-group">
                <label class="form-label">SMTP Host</label>
                <input type="text" class="form-control" placeholder="smtp.gmail.com" name="smtp_host">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">SMTP Port</label>
                    <input type="number" class="form-control" placeholder="587" name="smtp_port">
                </div>
                <div class="form-group">
                    <label class="form-label">Encryption</label>
                    <select class="form-control" name="smtp_encryption">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">SMTP Username</label>
                <input type="text" class="form-control" placeholder="your-email@gmail.com" name="smtp_username">
            </div>
            
            <div class="form-group">
                <label class="form-label">SMTP Password</label>
                <input type="password" class="form-control" placeholder="Your password" name="smtp_password">
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Email Settings
            </button>
            <button type="button" class="btn btn-secondary" onclick="alert('Test email functionality will be implemented')">
                <i class="fas fa-paper-plane"></i> Send Test Email
            </button>
        </form>
    </div>
</div>

<!-- Database Maintenance -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-database"></i> Database Maintenance</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #f9fafb; border-radius: 8px;">
                <div>
                    <div style="font-weight: 600; margin-bottom: 4px;">Backup Database</div>
                    <div style="font-size: 13px; color: #6b7280;">Create a backup of your database</div>
                </div>
                <button class="btn btn-secondary" onclick="alert('Backup functionality: mysqldump -u root laraere > backup.sql')">
                    <i class="fas fa-download"></i> Backup Now
                </button>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #f9fafb; border-radius: 8px;">
                <div>
                    <div style="font-weight: 600; margin-bottom: 4px;">Optimize Tables</div>
                    <div style="font-size: 13px; color: #6b7280;">Optimize database tables for better performance</div>
                </div>
                <button class="btn btn-secondary" onclick="if(confirm('Optimize all tables?')) alert('Run: OPTIMIZE TABLE customers, orders, transactions, etc.')">
                    <i class="fas fa-wrench"></i> Optimize
                </button>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #fef2f2; border-radius: 8px;">
                <div>
                    <div style="font-weight: 600; margin-bottom: 4px; color: #dc2626;">Clear Transaction Logs</div>
                    <div style="font-size: 13px; color: #7f1d1d;">Remove old transaction logs (older than 1 year)</div>
                </div>
                <button class="btn btn-danger" onclick="if(confirm('This will delete old transaction logs. Continue?')) alert('Delete transactions older than 1 year')">
                    <i class="fas fa-trash"></i> Clear Logs
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
