<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance()->getConnection();

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    redirect('cart.php');
}

// Get customer info if logged in
$logged_in_customer = null;
if (isCustomerLoggedIn()) {
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['customer_id']]);
    $logged_in_customer = $stmt->fetch();
}

// Calculate cart total
$cart_items = [];
$total = 0;

foreach ($_SESSION['cart'] as $cart_key => $cart_data) {
    // Handle both old and new cart formats
    if (is_array($cart_data)) {
        $product_id = $cart_data['product_id'];
        $quantity = $cart_data['quantity'];
    } else {
        $product_id = intval($cart_key);
        $quantity = $cart_data;
    }
    
    $stmt = $db->prepare("
        SELECT p.*, 
               c.name as category_name,
               sc.name as subcategory_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN categories sc ON p.subcategory_id = sc.id
        WHERE p.id = :id
    ");
    $stmt->execute(['id' => $product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        $subtotal = $product['price'] * $quantity;
        $total += $subtotal;
        
        $cart_items[] = [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}

$cart_count = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_count += is_array($item) ? $item['quantity'] : $item;
}
?>

<?php
// Fetch customer video embed if logged in
$customer_video_checkout = '';
if (isCustomerLoggedIn()) {
    $stmt = $db->prepare("SELECT video_checkout FROM customers WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['customer_id']]);
    $video_data = $stmt->fetch();
    $customer_video_checkout = $video_data['video_checkout'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Laraere</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="checkout-section">
        <div class="container">
            <div style="margin-bottom: 32px;">
                <a href="cart.php" style="color: #4f46e5; text-decoration: none; font-weight: 500;">
                    <i class="fas fa-arrow-left"></i> Back to Cart
                </a>
            </div>

            <h1 style="font-size: 32px; font-weight: 700; margin-bottom: 40px;">Checkout</h1>

            <?php if ($error = getError()): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?> 
                </div>
            <?php endif; ?>

            <?php if ($logged_in_customer): ?>
                <div class="alert" style="background: #dbeafe; border: 1px solid #93c5fd; color: #1e40af; margin-bottom: 24px;">
                    <i class="fas fa-info-circle"></i>
                    Checking out as <strong><?php echo htmlspecialchars($logged_in_customer['full_name']); ?></strong> 
                    (<?php echo htmlspecialchars($logged_in_customer['business_number']); ?>)
                    - Balance: <strong><?php echo formatCurrency($logged_in_customer['available_balance']) ?></strong>
                </div>
            <?php endif; ?>

            <?php if (!empty($customer_video_checkout)): ?>
            <div class="video-wrapper" style="margin-bottom: 40px;">
                <?= $customer_video_checkout ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="process-payment.php" id="checkoutForm">
                <?php if ($logged_in_customer): ?>
                    <input type="hidden" name="use_logged_in_account" value="1">
                <?php endif; ?>
                <div class="checkout-grid">
                    <div style="display: flex; flex-direction: column; gap: 24px;">
                        <div class="form-section">
                            <h3><i class="fas fa-user"></i> Customer Information</h3>
                            <?php if ($logged_in_customer): ?>
                                <div style="background: #f9fafb; padding: 16px; border-radius: 8px;">
                                    <p style="margin-bottom: 8px;"><strong>Name:</strong> <?php echo htmlspecialchars($logged_in_customer['full_name']); ?></p>
                                    <p style="margin-bottom: 8px;"><strong>Email:</strong> <?php echo htmlspecialchars($logged_in_customer['email']); ?></p>
                                    <p style="margin-bottom: 0;"><strong>Phone:</strong> <?php echo htmlspecialchars($logged_in_customer['phone'] ?? 'N/A'); ?></p>
                                </div>
                            <?php else: ?>
                            <div class="form-group">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="customer_name" class="form-control" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="customer_email" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="customer_phone" class="form-control">
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-map-marker-alt"></i> Shipping Address</h3>
                            <?php if ($logged_in_customer && !empty($logged_in_customer['address'])): ?>
                                <div style="background: #f9fafb; padding: 16px; border-radius: 8px;">
                                    <p style="margin-bottom: 8px;"><strong>Address:</strong> <?php echo htmlspecialchars($logged_in_customer['address']); ?></p>
                                    <p style="margin-bottom: 0;">
                                        <?php echo htmlspecialchars($logged_in_customer['city'] ?? ''); ?>, 
                                        <?php echo htmlspecialchars($logged_in_customer['state'] ?? ''); ?> 
                                        <?php echo htmlspecialchars($logged_in_customer['zip_code'] ?? ''); ?>, 
                                        <?php echo htmlspecialchars($logged_in_customer['country'] ?? ''); ?>
                                    </p>
                                </div>
                            <?php else: ?>
                            <div class="form-group">
                                <label class="form-label">Street Address *</label>
                                <input type="text" name="billing_address" class="form-control" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="billing_city" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">State *</label>
                                    <input type="text" name="billing_state" class="form-control" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">ZIP Code *</label>
                                    <input type="text" name="billing_zip" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Country *</label>
                                    <input type="text" name="billing_country" class="form-control" value="USA" required>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-section">
                            <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                            <?php if ($logged_in_customer): ?>
                                <p style="color: #6b7280; font-size: 14px; margin-bottom: 20px;">
                                    Payment will be deducted from your account balance
                                </p>
                                <div style="background: #d1fae5; border: 1px solid #6ee7b7; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                                    <p style="color: #065f46; margin: 0;">
                                        <i class="fas fa-check-circle"></i> 
                                        <strong>Using Account Balance:</strong> <?php echo formatCurrency($logged_in_customer['available_balance']) ?>
                                    </p>
                                </div>
                            <?php else: ?>
                            <p style="color: #6b7280; font-size: 14px; margin-bottom: 20px;">
                                Pay securely with your business-issued payment credentials
                            </p>

                            <div class="payment-method" onclick="selectPaymentMethod('card')">
                                <input type="radio" name="payment_method" value="card" id="payment_card" required>
                                <label for="payment_card" style="cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-credit-card" style="margin-right: 8px;"></i>
                                    Business Crypto Card
                                </label>
                            </div>

                            <div id="cardFields" style="display: none; padding: 20px; background: #f9fafb; border-radius: 8px; margin-top: 12px;">
                                <div class="form-group">
                                    <label class="form-label">Card Number *</label>
                                    <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" maxlength="16">
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Expiry Date *</label>
                                        <input type="text" name="card_expiry" class="form-control" placeholder="MM/YY">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">CVV *</label>
                                        <input type="text" name="card_cvv" class="form-control" placeholder="123" maxlength="3">
                                    </div>
                                </div>
                            </div>

                            <div class="payment-method" onclick="selectPaymentMethod('number')">
                                <input type="radio" name="payment_method" value="number" id="payment_number" required>
                                <label for="payment_number" style="cursor: pointer; font-weight: 600;">
                                    <i class="fas fa-hashtag" style="margin-right: 8px;"></i>
                                    Business Account Number
                                </label>
                            </div>

                            <div id="numberFields" style="display: none; padding: 20px; background: #f9fafb; border-radius: 8px; margin-top: 12px;">
                                <div class="form-group">
                                    <label class="form-label">Business Number *</label>
                                    <input type="text" name="business_number" class="form-control" placeholder="BN100XXXXXXX">
                                </div>
                            </div>

                           
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <div class="form-section" style="position: sticky; top: 100px;">
                            <h3><i class="fas fa-shopping-bag"></i> Order Summary</h3>
                            
                            <div style="max-height: 300px; overflow-y: auto; margin: 20px 0;">
                                <?php foreach ($cart_items as $item): ?>
                                    <div style="display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #e5e7eb;">
                                        <img src="<?php echo htmlspecialchars($item['product']['image_url']) ?>" style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; font-size: 14px; margin-bottom: 4px;">
                                                <?php echo htmlspecialchars($item['product']['name']) ?>
                                            </div>
                                            <div style="font-size: 13px; color: #6b7280;">
                                                Qty: <?php echo $item['quantity']; ?> &times; <?php echo formatCurrency($item['product']['price']) ?>
                                            </div>
                                        </div>
                                        <div style="font-weight: 600; color: #4f46e5;">
                                            <?php echo formatCurrency($item['subtotal']) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span><?php echo formatCurrency($total) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping</span>
                                <span>FREE</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span><?php echo formatCurrency($total) ?></span>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 24px;">
                                <i class="fas fa-lock"></i> Place Order - <?php echo formatCurrency($total) ?>
                            </button>

                            <div style="text-align: center; margin-top: 16px;">
                                <p style="font-size: 12px; color: #6b7280;">
                                    <i class="fas fa-shield-alt"></i> Your payment is secure and encrypted
                                </p>
                                <p style="font-size: 12px; color: #6b7280; margin-top: 8px;">
                                    Balance will be verified automatically
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Laraere</h4>
                    <p>Premium products with business payment solutions</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Laraere. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        function selectPaymentMethod(method) {
            const cardFields = document.getElementById('cardFields');
            const numberFields = document.getElementById('numberFields');
            const cardRadio = document.getElementById('payment_card');
            const numberRadio = document.getElementById('payment_number');
            
            // Get all payment-related fields for dynamic setting
            const cardNumberField = document.querySelector('[name="card_number"]');
            const cardExpiryField = document.querySelector('[name="card_expiry"]'); // Added for fix
            const cardCvvField = document.querySelector('[name="card_cvv"]');
            const businessNumberField = document.querySelector('[name="business_number"]');
            
            if (method === 'card') {
                cardRadio.checked = true;
                cardFields.style.display = 'block';
                numberFields.style.display = 'none';
                
                // Make card fields required
                cardNumberField.required = true;
                cardExpiryField.required = true; // FIX: Ensure expiry is required
                cardCvvField.required = true;
                businessNumberField.required = false;
            } else {
                numberRadio.checked = true;
                numberFields.style.display = 'block';
                cardFields.style.display = 'none';
                
                // Make number fields required and disable card fields
                businessNumberField.required = true;
                cardNumberField.required = false;
                cardExpiryField.required = false; // FIX: Ensure expiry is NOT required
                cardCvvField.required = false;
            }
        }

        // Form validation
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            // 1. Check if the logged-in hidden field is present.
            const useLoggedInAccount = document.querySelector('[name="use_logged_in_account"]');

            if (useLoggedInAccount) {
                // Logged-in customer: Payment is assumed to be via account balance.
                // No need to check for payment_method radio buttons.
                return true; // Allow form submission
            } else {
                // Guest customer: Must select a payment method radio button.
                const paymentMethod = document.querySelector('[name="payment_method"]:checked');
                
                if (!paymentMethod) {
                    e.preventDefault();
                    alert('Please select a payment method');
                    return false;
                }
            }
        });
    </script>
</body>
</html>