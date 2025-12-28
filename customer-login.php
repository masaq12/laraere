<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

// Redirect if already logged in
if (isCustomerLoggedIn()) {
    redirect('customer-dashboard.php');
}

$db = Database::getInstance()->getConnection();

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $business_number = sanitizeInput($_POST['business_number']);
    $password = $_POST['password'];
    
    if (empty($business_number) || empty($password)) {
        setError('Please enter both business number and password');
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM customers WHERE business_number = :business_number");
            $stmt->execute(['business_number' => $business_number]);
            $customer = $stmt->fetch();
            
            if ($customer && password_verify($password, $customer['password'])) {
                // Check if account is active
                if ($customer['status'] !== 'active') {
                    setError('Your account is ' . $customer['status'] . '. Please contact support.');
                } else {
                    // Set session variables
                    $_SESSION['customer_id'] = $customer['id'];
                    $_SESSION['customer_name'] = $customer['full_name'];
                    $_SESSION['customer_email'] = $customer['email'];
                    $_SESSION['customer_business_number'] = $customer['business_number'];
                    
                    setSuccess('Welcome back, ' . $customer['full_name'] . '!');
                    redirect('customer-dashboard.php');
                }
            } else {
                setError('Invalid business number or password');
            }
        } catch (PDOException $e) {
            setError('Login error. Please try again.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Laraere</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 32px;
            text-align: center;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            background: white;
            color: #667eea;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
        }

        .logo-text {
            font-size: 32px;
            font-weight: 700;
        }

        .login-header h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .login-body {
            padding: 32px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: #374151;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        .input-icon input {
            padding-left: 48px;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:active {
            transform: translateY(0);
        }

        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 100%;
            height: 1px;
            background: #e5e7eb;
        }

        .divider span {
            background: white;
            padding: 0 16px;
            position: relative;
            font-size: 14px;
            color: #6b7280;
        }

        .login-footer {
            text-align: center;
            padding: 24px 32px;
            background: #f9fafb;
            border-top: 1px solid #e5e7eb;
        }

        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        .demo-info {
            background: #dbeafe;
            border: 1px solid #93c5fd;
            border-radius: 8px;
            padding: 16px;
            margin-top: 20px;
        }

        .demo-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 8px;
        }

        .demo-info p {
            font-size: 13px;
            color: #1e40af;
            margin: 4px 0;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <div class="logo-icon">L</div>
                <div class="logo-text">Laraere</div>
            </div>
            <h2>Customer Portal</h2>
            <p>Login with your business number</p>
        </div>

        <div class="login-body">
            <?php if ($error = getError()): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success = getSuccess()): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Business Number</label>
                    <div class="input-icon">
                        <i class="fas fa-hashtag"></i>
                        <input type="text" name="business_number" class="form-control" placeholder="BN100XXXXXXX" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" name="login" class="btn">
                    <i class="fas fa-sign-in-alt"></i> Login to Dashboard
                </button>
            </form>

            <!-- <div class="demo-info">
                <h4><i class="fas fa-info-circle"></i> Demo Credentials</h4>
                <p><strong>Business Number:</strong> BN1001234567</p>
                <p><strong>Password:</strong> password123</p>
                <p style="margin-top: 8px; font-size: 12px; opacity: 0.8;">
                    <em>Use these credentials to test the customer portal</em>
                </p>
            </div> -->
        </div>

        <div class="login-footer">
            <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Store</a>
            <span style="color: #6b7280; margin: 0 12px;">|</span>
            <a href="admin/login.php">Admin Login</a>
        </div>
    </div>
</body>
</html>
