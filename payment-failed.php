<?php
require_once 'config/config.php';
require_once 'config/session.php';

$order_number = $_SESSION['order_number'] ?? null;
$decline_reason = $_SESSION['decline_reason'] ?? 'Payment was declined';

if (!$order_number) {
    redirect('index.php');
}

// Clear the session variables
unset($_SESSION['order_number']);
unset($_SESSION['decline_reason']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-content">
                <a href="index.php" class="logo">
                    <span class="logo-icon">L</span>
                    <span class="logo-text">Laraere</span>
                </a>
                
                <div class="nav-links">
                    <a href="index.php" class="nav-link">Shop</a>
                    <a href="cart.php" class="nav-link">
                        <i class="fas fa-shopping-cart"></i>
                        Cart
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Failed Section -->
    <section style="padding: 80px 20px; min-height: 70vh; display: flex; align-items: center;">
        <div class="container">
            <div style="max-width: 600px; margin: 0 auto; text-align: center;">
                <!-- Error Icon -->
                <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #ef4444, #dc2626); border-radius: 50%; margin: 0 auto 32px; display: flex; align-items: center; justify-content: center; animation: shake 0.5s ease;">
                    <i class="fas fa-times" style="font-size: 48px; color: white;"></i>
                </div>

                <!-- Error Message -->
                <h1 style="font-size: 36px; font-weight: 700; margin-bottom: 16px; color: #1a1a1a;">
                    Payment Declined
                </h1>
                
                <p style="font-size: 18px; color: #6b7280; margin-bottom: 32px;">
                    We couldn't process your payment
                </p>

                <!-- Order Details -->
                <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); margin-bottom: 32px; border: 2px solid #fee2e2;">
                    <div style="margin-bottom: 24px;">
                        <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Order Number</div>
                        <div style="font-size: 24px; font-weight: 700; color: #6b7280; font-family: monospace;">
                            <?= htmlspecialchars($order_number) ?>
                        </div>
                        <div style="margin-top: 8px;">
                            <span class="badge badge-danger" style="font-size: 14px; padding: 6px 16px;">
                                <i class="fas fa-ban"></i> Payment Declined
                            </span>
                        </div>
                    </div>

                    <div style="padding-top: 24px; border-top: 2px dashed #e5e7eb;">
                        <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Reason</div>
                        <div style="font-size: 18px; font-weight: 600; color: #dc2626;">
                            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($decline_reason) ?>
                        </div>
                    </div>
                </div>

                <!-- Common Reasons -->
                <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 12px; padding: 24px; margin-bottom: 32px; text-align: left;">
                    <div style="display: flex; gap: 12px; align-items: start;">
                        <i class="fas fa-lightbulb" style="color: #d97706; margin-top: 2px;"></i>
                        <div style="font-size: 14px; color: #92400e;">
                            <strong>Common reasons for payment decline:</strong>
                            <ul style="margin-top: 12px; padding-left: 20px;">
                                <li style="margin-bottom: 8px;">Insufficient balance in your account</li>
                                <li style="margin-bottom: 8px;">Invalid card number or CVV</li>
                                <li style="margin-bottom: 8px;">Card or account number is frozen/inactive</li>
                                <li style="margin-bottom: 8px;">Card has expired</li>
                                <li style="margin-bottom: 8px;">Incorrect payment credentials</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Help Box -->
                <div style="background: #dbeafe; border: 1px solid #93c5fd; border-radius: 12px; padding: 20px; margin-bottom: 32px; text-align: left;">
                    <div style="display: flex; gap: 12px; align-items: start;">
                        <i class="fas fa-question-circle" style="color: #2563eb; margin-top: 2px;"></i>
                        <div style="font-size: 14px; color: #1e40af;">
                            <strong>What should I do?</strong>
                            <ul style="margin-top: 12px; padding-left: 20px;">
                                <li style="margin-bottom: 8px;">Check your account balance</li>
                                <li style="margin-bottom: 8px;">Verify your payment credentials are correct</li>
                                <li style="margin-bottom: 8px;">Contact admin if you need balance added</li>
                                <li style="margin-bottom: 8px;">Try a different payment method</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap;">
                    <a href="cart.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-cart"></i> Back to Cart
                    </a>
                    <a href="index.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-home"></i> Go to Store
                    </a>
                </div>

                <div style="margin-top: 24px;">
                    <p style="font-size: 13px; color: #6b7280;">
                        <i class="fas fa-headset"></i> Need help? Contact support for assistance
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Laraere</h4>
                    <p>Premium products with business payment solutions</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Laraere. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
    </style>
</body>
</html>
