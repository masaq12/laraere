<?php
// System Check - Verify Installation
error_reporting(E_ALL);
ini_set('display_errors', 1);

$checks = [];
$allGood = true;

// Check 1: PHP Version
$phpVersion = phpversion();
$checks[] = [
    'name' => 'PHP Version',
    'status' => version_compare($phpVersion, '7.4', '>='),
    'message' => "PHP $phpVersion" . (version_compare($phpVersion, '7.4', '>=') ? ' ✓' : ' (Need 7.4+)')
];

// Check 2: Database Connection
try {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance()->getConnection();
    $checks[] = [
        'name' => 'Database Connection',
        'status' => true,
        'message' => 'Connected to database successfully ✓'
    ];
    
    // Check 3: Required Tables
    $tables = ['admins', 'customers', 'business_cards', 'business_numbers', 'products', 'orders', 'order_items', 'transactions'];
    $existingTables = [];
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            $existingTables[] = $table;
        }
    }
    
    $checks[] = [
        'name' => 'Database Tables',
        'status' => count($existingTables) === count($tables),
        'message' => count($existingTables) . '/' . count($tables) . ' tables found' . (count($existingTables) === count($tables) ? ' ✓' : ' (Run database.sql)')
    ];
    
    // Check 4: Sample Data
    $stmt = $db->query("SELECT COUNT(*) as count FROM customers");
    $customerCount = $stmt->fetch()['count'];
    $checks[] = [
        'name' => 'Sample Customers',
        'status' => $customerCount > 0,
        'message' => "$customerCount customers found" . ($customerCount > 0 ? ' ✓' : ' (Import database.sql)')
    ];
    
    // Check 5: Admin Account
    $stmt = $db->query("SELECT COUNT(*) as count FROM admins");
    $adminCount = $stmt->fetch()['count'];
    $checks[] = [
        'name' => 'Admin Account',
        'status' => $adminCount > 0,
        'message' => "$adminCount admin account(s) found" . ($adminCount > 0 ? ' ✓' : ' (Import database.sql)')
    ];
    
    // Check 6: Products
    $stmt = $db->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
    $productCount = $stmt->fetch()['count'];
    $checks[] = [
        'name' => 'Active Products',
        'status' => $productCount > 0,
        'message' => "$productCount active products found" . ($productCount > 0 ? ' ✓' : ' (Add products)')
    ];
    
} catch (Exception $e) {
    $checks[] = [
        'name' => 'Database Connection',
        'status' => false,
        'message' => 'Failed: ' . $e->getMessage()
    ];
    $allGood = false;
}

// Check 7: Session
session_start();
$checks[] = [
    'name' => 'PHP Sessions',
    'status' => session_status() === PHP_SESSION_ACTIVE,
    'message' => 'Sessions working ' . (session_status() === PHP_SESSION_ACTIVE ? '✓' : '✗')
];

// Check 8: Required Files
$requiredFiles = [
    'config/database.php',
    'config/config.php',
    'config/session.php',
    'admin/index.php',
    'admin/login.php',
    'index.php'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!file_exists(__DIR__ . '/' . $file)) {
        $missingFiles[] = $file;
    }
}

$checks[] = [
    'name' => 'Required Files',
    'status' => count($missingFiles) === 0,
    'message' => (count($missingFiles) === 0 ? 'All files present ✓' : count($missingFiles) . ' files missing')
];

foreach ($checks as $check) {
    if (!$check['status']) {
        $allGood = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Check - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .header h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .header p {
            opacity: 0.8;
            font-size: 14px;
        }

        .content {
            padding: 40px;
        }

        .status-banner {
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 32px;
            text-align: center;
            font-weight: 600;
            font-size: 18px;
        }

        .status-success {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #6ee7b7;
        }

        .status-error {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #fca5a5;
        }

        .check-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .check-item:last-child {
            border-bottom: none;
        }

        .check-name {
            font-weight: 600;
            font-size: 16px;
            color: #1a1a1a;
        }

        .check-message {
            font-size: 14px;
            color: #6b7280;
            margin-top: 4px;
        }

        .check-status {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .check-status.success {
            background: #d1fae5;
            color: #065f46;
        }

        .check-status.error {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            margin-top: 32px;
            display: flex;
            gap: 16px;
            justify-content: center;
        }

        .btn {
            padding: 12px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #1a1a1a;
        }

        .info-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 20px;
            margin-top: 32px;
        }

        .info-box h3 {
            color: #1e40af;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .info-box p {
            color: #1e3a8a;
            font-size: 14px;
            line-height: 1.6;
        }

        .info-box ul {
            margin-top: 12px;
            padding-left: 20px;
        }

        .info-box li {
            color: #1e3a8a;
            font-size: 14px;
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏪 Laraere System Check</h1>
            <p>Verify your installation is working correctly</p>
        </div>

        <div class="content">
            <?php if ($allGood): ?>
                <div class="status-banner status-success">
                    <i class="fas fa-check-circle"></i> All Systems Operational!
                </div>
            <?php else: ?>
                <div class="status-banner status-error">
                    <i class="fas fa-exclamation-triangle"></i> Some Issues Detected
                </div>
            <?php endif; ?>

            <?php foreach ($checks as $check): ?>
                <div class="check-item">
                    <div>
                        <div class="check-name"><?= htmlspecialchars($check['name']) ?></div>
                        <div class="check-message"><?= htmlspecialchars($check['message']) ?></div>
                    </div>
                    <div class="check-status <?= $check['status'] ? 'success' : 'error' ?>">
                        <?= $check['status'] ? '<i class="fas fa-check"></i>' : '<i class="fas fa-times"></i>' ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="actions">
                <?php if ($allGood): ?>
                    <a href="/laraere/admin/" class="btn btn-primary">
                        <i class="fas fa-shield-alt"></i> Go to Admin Dashboard
                    </a>
                    <a href="/laraere/" class="btn btn-secondary">
                        <i class="fas fa-store"></i> Visit Store
                    </a>
                <?php else: ?>
                    <a href="INSTALLATION.md" class="btn btn-primary">
                        <i class="fas fa-book"></i> Read Installation Guide
                    </a>
                    <a href="system-check.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Recheck System
                    </a>
                <?php endif; ?>
            </div>

            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Quick Start</h3>
                <?php if ($allGood): ?>
                    <p><strong>Everything looks good!</strong> Your system is ready to use.</p>
                    <ul>
                        <li><strong>Admin Login:</strong> /laraere/admin/ (Username: admin, Password: password)</li>
                        <li><strong>Customer Store:</strong> /laraere/</li>
                        <li><strong>Test Card:</strong> 4532123456789012 (CVV: 123)</li>
                        <li><strong>Test Business Number:</strong> BN1001234567</li>
                    </ul>
                <?php else: ?>
                    <p><strong>Installation Steps:</strong></p>
                    <ul>
                        <li>1. Create database named "laraere" in phpMyAdmin</li>
                        <li>2. Import the database.sql file</li>
                        <li>3. Ensure Apache and MySQL are running in XAMPP</li>
                        <li>4. Refresh this page to verify</li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
