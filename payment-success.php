<?php
require_once 'config/config.php';
require_once 'config/session.php';

$order_number = $_SESSION['order_number'] ?? null;
$order_total = $_SESSION['order_total'] ?? 0;

if (!$order_number) {
    redirect('index.php');
}

// Clear the session variables
unset($_SESSION['order_number']);
unset($_SESSION['order_total']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Laraere</title>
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
                </div>
            </div>
        </div>
    </nav>

    <!-- Success Section -->
    <section style="padding: 80px 20px; min-height: 70vh; display: flex; align-items: center;">
        <div class="container">
            <div style="max-width: 600px; margin: 0 auto; text-align: center;">
                <!-- Success Icon -->
                <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 50%; margin: 0 auto 32px; display: flex; align-items: center; justify-content: center; animation: scaleIn 0.5s ease;">
                    <i class="fas fa-check" style="font-size: 48px; color: white;"></i>
                </div>

                <!-- Success Message -->
                <h1 style="font-size: 36px; font-weight: 700; margin-bottom: 16px; color: #1a1a1a;">
                    Payment Successful!
                </h1>
                
                <p style="font-size: 18px; color: #6b7280; margin-bottom: 32px;">
                    Your order has been confirmed and payment has been processed
                </p>

                <!-- Order Details -->
                <div style="background: white; border-radius: 16px; padding: 32px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); margin-bottom: 32px; border: 2px solid #d1fae5;">
                    <div style="margin-bottom: 24px;">
                        <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Order Number</div>
                        <div style="font-size: 24px; font-weight: 700; color: #4f46e5; font-family: monospace;">
                            <?= htmlspecialchars($order_number) ?>
                        </div>
                    </div>

                    <div style="padding-top: 24px; border-top: 2px dashed #e5e7eb;">
                        <div style="font-size: 14px; color: #6b7280; margin-bottom: 8px;">Total Amount</div>
                        <div style="font-size: 32px; font-weight: 700; color: #10b981;">
                            <?= formatCurrency($order_total) ?>
                        </div>
                        <div style="font-size: 14px; color: #10b981; margin-top: 8px;">
                            <i class="fas fa-check-circle"></i> Balance deducted successfully
                        </div>
                    </div>
                </div>

                <!-- Success Features -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 32px;">
                    <div style="background: #f0fdf4; padding: 20px; border-radius: 12px;">
                        <i class="fas fa-bolt" style="font-size: 24px; color: #10b981; margin-bottom: 8px;"></i>
                        <div style="font-size: 14px; font-weight: 600; color: #065f46;">Instant Payment</div>
                    </div>
                    <div style="background: #f0fdf4; padding: 20px; border-radius: 12px;">
                        <i class="fas fa-shield-alt" style="font-size: 24px; color: #10b981; margin-bottom: 8px;"></i>
                        <div style="font-size: 14px; font-weight: 600; color: #065f46;">Secure Transaction</div>
                    </div>
                    <div style="background: #f0fdf4; padding: 20px; border-radius: 12px;">
                        <i class="fas fa-check-double" style="font-size: 24px; color: #10b981; margin-bottom: 8px;"></i>
                        <div style="font-size: 14px; font-weight: 600; color: #065f46;">Order Confirmed</div>
                    </div>
                </div>

                <!-- Info Box -->
                <div style="background: #dbeafe; border: 1px solid #93c5fd; border-radius: 12px; padding: 20px; margin-bottom: 32px; text-align: left;">
                    <div style="display: flex; gap: 12px; align-items: start;">
                        <i class="fas fa-info-circle" style="color: #2563eb; margin-top: 2px;"></i>
                        <div style="font-size: 14px; color: #1e40af;">
                            <strong>What happens next?</strong>
                            <ul style="margin-top: 12px; padding-left: 20px;">
                                <li style="margin-bottom: 8px;">Order confirmation email sent to your inbox</li>
                                <li style="margin-bottom: 8px;">Your balance has been updated automatically</li>
                                <li style="margin-bottom: 8px;">Transaction logged in your account history</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap;">
                    <a href="index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                </div>

                <div style="margin-top: 24px;">
                    <p style="font-size: 12px; color: #9ca3af;">
                        Thank you for shopping with Laraere!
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
        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</body>
</html>
