<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

// Check if using logged-in account
$use_logged_in_account = isset($_POST['use_logged_in_account']) && $_POST['use_logged_in_account'] == '1';
$logged_in_customer = null;

if ($use_logged_in_account && isCustomerLoggedIn()) {
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['customer_id']]);
    $logged_in_customer = $stmt->fetch();
    
    if (!$logged_in_customer) {
        setError('Customer account not found');
        redirect('checkout.php');
    }
    
    // Use customer's account info
    $customer_name = $logged_in_customer['full_name'];
    $customer_email = $logged_in_customer['email'];
    $customer_phone = $logged_in_customer['phone'] ?? '';
    $billing_address = $logged_in_customer['address'] ?? '';
    $billing_city = $logged_in_customer['city'] ?? '';
    $billing_state = $logged_in_customer['state'] ?? '';
    $billing_zip = $logged_in_customer['zip_code'] ?? '';
    $billing_country = $logged_in_customer['country'] ?? 'USA';
    $payment_method = 'account_balance'; // Special method for logged-in users
} else {
    // Get form data
    $customer_name = sanitizeInput($_POST['customer_name']);
    $customer_email = sanitizeInput($_POST['customer_email']);
    $customer_phone = sanitizeInput($_POST['customer_phone'] ?? '');
    $billing_address = sanitizeInput($_POST['billing_address']);
    $billing_city = sanitizeInput($_POST['billing_city']);
    $billing_state = sanitizeInput($_POST['billing_state']);
    $billing_zip = sanitizeInput($_POST['billing_zip']);
    $billing_country = sanitizeInput($_POST['billing_country']);
    $payment_method = $_POST['payment_method'];
}

// Calculate total
$total = 0;
$cart_items = [];

if (empty($_SESSION['cart'])) {
    setError('Your cart is empty');
    redirect('cart.php');
}

foreach ($_SESSION['cart'] as $cart_key => $cart_data) {
    // Handle both old format (product_id => quantity) and new format (cart_key => array)
    if (is_array($cart_data)) {
        $product_id = $cart_data['product_id'];
        $quantity = $cart_data['quantity'];
    } else {
        // Old format: cart_key is product_id, cart_data is quantity
        $product_id = intval($cart_key);
        $quantity = intval($cart_data);
    }
    
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        $subtotal = floatval($product['price']) * intval($quantity);
        $total += $subtotal;
        $cart_items[] = [
            'product_id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}

if ($total <= 0 || empty($cart_items)) {
    setError('Invalid cart');
    redirect('checkout.php');
}

try {
    $db->beginTransaction();
    
    $customer_id = null;
    $payment_instrument = '';
    $balance_before = 0;
    $balance_after = 0;
    $payment_approved = false;
    $decline_reason = '';

    // Process payment based on method
    if ($payment_method === 'account_balance') {
        // Logged-in customer paying with account balance
        if (!$logged_in_customer) {
            $decline_reason = 'Customer not logged in';
        } elseif ($logged_in_customer['status'] !== 'active') {
            $decline_reason = 'Customer account is not active';
        } elseif ($logged_in_customer['available_balance'] < $total) {
            $decline_reason = 'Insufficient balance';
        } else {
            // Payment approved
            $payment_approved = true;
            $customer_id = $logged_in_customer['id'];
            $payment_instrument = $logged_in_customer['business_number'];
            $balance_before = $logged_in_customer['balance'];
            $balance_after = $balance_before - $total;
            
            // Update customer balance
            $stmt = $db->prepare("
                UPDATE customers 
                SET balance = balance - ?, 
                    available_balance = available_balance - ?
                WHERE id = ?
            ");
            $stmt->execute([$total, $total, $customer_id]);
        }
    } elseif ($payment_method === 'card') {
        $card_number = str_replace(' ', '', $_POST['card_number']);
        $card_cvv = $_POST['card_cvv'];
        
        // Verify card exists and is active
        $stmt = $db->prepare("
            SELECT bc.*, c.id as customer_id, c.full_name, c.balance, c.available_balance, c.status as customer_status
            FROM business_cards bc
            JOIN customers c ON bc.customer_id = c.id
            WHERE bc.card_number = ? AND bc.cvv = ?
        ");
        $stmt->execute([$card_number, $card_cvv]);
        $card = $stmt->fetch();
        
        if (!$card) {
            $decline_reason = 'Invalid card number or CVV';
        } elseif ($card['status'] !== 'active') {
            $decline_reason = 'Card is ' . $card['status'];
        } elseif ($card['customer_status'] !== 'active') {
            $decline_reason = 'Customer account is not active';
        } elseif (strtotime($card['expiry_date']) < time()) {
            $decline_reason = 'Card has expired';
        } elseif ($card['available_balance'] < $total) {
            $decline_reason = 'Insufficient balance';
        } else {
            // Payment approved
            $payment_approved = true;
            $customer_id = $card['customer_id'];
            $payment_instrument = $card_number;
            $balance_before = $card['balance'];
            $balance_after = $balance_before - $total;
            
            // Update customer balance
            $stmt = $db->prepare("
                UPDATE customers 
                SET balance = balance - ?, 
                    available_balance = available_balance - ?
                WHERE id = ?
            ");
            $stmt->execute([$total, $total, $customer_id]);
            
            // Update card last used
            $stmt = $db->prepare("UPDATE business_cards SET last_used = NOW() WHERE id = ?");
            $stmt->execute([$card['id']]);
        }
        
    } elseif ($payment_method === 'number') {
        $business_number = sanitizeInput($_POST['business_number']);
        
        // Verify business number exists and is active
        $stmt = $db->prepare("
            SELECT bn.*, c.id as customer_id, c.full_name, c.balance, c.available_balance, c.status as customer_status
            FROM business_numbers bn
            JOIN customers c ON bn.customer_id = c.id
            WHERE bn.business_number = ?
        ");
        $stmt->execute([$business_number]);
        $number = $stmt->fetch();
        
        if (!$number) {
            $decline_reason = 'Invalid business number';
        } elseif ($number['status'] !== 'active') {
            $decline_reason = 'Business number is ' . $number['status'];
        } elseif ($number['customer_status'] !== 'active') {
            $decline_reason = 'Customer account is not active';
        } elseif ($number['available_balance'] < $total) {
            $decline_reason = 'Insufficient balance';
        } else {
            // Payment approved
            $payment_approved = true;
            $customer_id = $number['customer_id'];
            $payment_instrument = $business_number;
            $balance_before = $number['balance'];
            $balance_after = $balance_before - $total;
            
            // Update customer balance
            $stmt = $db->prepare("
                UPDATE customers 
                SET balance = balance - ?, 
                    available_balance = available_balance - ?
                WHERE id = ?
            ");
            $stmt->execute([$total, $total, $customer_id]);
            
            // Update number last used
            $stmt = $db->prepare("UPDATE business_numbers SET last_used = NOW() WHERE id = ?");
            $stmt->execute([$number['id']]);
        }
    } else {
        $decline_reason = 'Invalid payment method';
    }

    // If no customer_id (payment declined), try to find or create customer by email
    if (!$customer_id) {
        $stmt = $db->prepare("SELECT id FROM customers WHERE email = ? LIMIT 1");
        $stmt->execute([$customer_email]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $customer_id = $existing['id'];
        } else {
            // Create new customer with zero balance
            $stmt = $db->prepare("
                INSERT INTO customers (full_name, email, phone, address, city, state, zip_code, country, balance, available_balance)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0)
            ");
            $stmt->execute([
                $customer_name,
                $customer_email,
                $customer_phone,
                $billing_address,
                $billing_city,
                $billing_state,
                $billing_zip,
                $billing_country
            ]);
            $customer_id = $db->lastInsertId();
        }
    }

    // Create order
    $order_number = generateOrderNumber();
    $order_status = $payment_approved ? 'paid' : 'declined';
    $payment_status = $payment_approved ? 'approved' : 'declined';
    $full_address = "$billing_address, $billing_city, $billing_state $billing_zip, $billing_country";
    
    $stmt = $db->prepare("
        INSERT INTO orders (
            customer_id, order_number, customer_name, customer_email, customer_phone,
            billing_address, payment_method, payment_instrument, total_amount,
            balance_before, balance_after, status, payment_status, decline_reason
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $customer_id,
        $order_number,
        $customer_name,
        $customer_email,
        $customer_phone,
        $full_address,
        $payment_method === 'card' ? 'business_card' : 'business_number',
        $payment_instrument,
        $total,
        $payment_approved ? $balance_before : null,
        $payment_approved ? $balance_after : null,
        $order_status,
        $payment_status,
        $decline_reason ?: null
    ]);
    
    $order_id = $db->lastInsertId();

    // Create order items
    foreach ($cart_items as $item) {
        $stmt = $db->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_id,
            $item['product_id'],
            $item['name'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        ]);
    }

    // Record transaction if payment approved
    if ($payment_approved) {
        $stmt = $db->prepare("
            INSERT INTO transactions (customer_id, order_id, transaction_type, amount, balance_before, balance_after, description)
            VALUES (?, ?, 'debit', ?, ?, ?, ?)
        ");
        $stmt->execute([
            $customer_id,
            $order_id,
            $total,
            $balance_before,
            $balance_after,
            "Order payment: $order_number"
        ]);
    }

    $db->commit();

    // Clear cart
    $_SESSION['cart'] = [];

    // Redirect based on payment status
    if ($payment_approved) {
        $_SESSION['order_number'] = $order_number;
        $_SESSION['order_total'] = $total;
        redirect('payment-success.php');
    } else {
        $_SESSION['order_number'] = $order_number;
        $_SESSION['decline_reason'] = $decline_reason;
        redirect('payment-failed.php');
    }

} catch (PDOException $e) {
    $db->rollBack();
    setError('Payment processing error: ' . $e->getMessage());
    redirect('checkout.php');
}
