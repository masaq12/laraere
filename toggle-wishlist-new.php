<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isCustomerLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in']);
    exit;
}

$db = Database::getInstance()->getConnection();
$customer_id = $_SESSION['customer_id'];

// Handle get wishlist
if (isset($_GET['action']) && $_GET['action'] === 'get_wishlist') {
    $stmt = $db->prepare("SELECT product_id FROM wishlist WHERE customer_id = :customer_id");
    $stmt->execute(['customer_id' => $customer_id]);
    $wishlist = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode(['success' => true, 'wishlist' => $wishlist]);
    exit;
}

// Handle toggle wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    
    // Check if already in wishlist
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE customer_id = :customer_id AND product_id = :product_id");
    $stmt->execute([
        'customer_id' => $customer_id,
        'product_id' => $product_id
    ]);
    
    if ($stmt->fetch()) {
        // Remove from wishlist
        $stmt = $db->prepare("DELETE FROM wishlist WHERE customer_id = :customer_id AND product_id = :product_id");
        $stmt->execute([
            'customer_id' => $customer_id,
            'product_id' => $product_id
        ]);
        echo json_encode(['success' => true, 'action' => 'removed']);
    } else {
        // Add to wishlist
        $stmt = $db->prepare("INSERT INTO wishlist (customer_id, product_id) VALUES (:customer_id, :product_id)");
        $stmt->execute([
            'customer_id' => $customer_id,
            'product_id' => $product_id
        ]);
        echo json_encode(['success' => true, 'action' => 'added']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'invalid_request']);
