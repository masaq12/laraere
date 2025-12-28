<?php
// Application Configuration
define('APP_NAME', 'Laraere');
define('APP_URL', 'http://localhost/laraere');
define('ADMIN_URL', APP_URL . '/admin');

// Timezone
date_default_timezone_set('UTC');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Helper Functions
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($date) {
    return date('M d, Y h:i A', strtotime($date));
}

function generateOrderNumber() {
    return 'ORD-' . strtoupper(substr(uniqid(), -8));
}

function generateCardNumber() {
    // Generate a 16-digit card number starting with 4532
    return '4532' . mt_rand(100000000000, 999999999999);
}

function generateBusinessNumber() {
    // Generate a business number in format BN100XXXXXXX
    return 'BN100' . mt_rand(1000000, 9999999);
}

function maskCardNumber($cardNumber) {
    if (strlen($cardNumber) < 4) return $cardNumber;
    return '**** **** **** ' . substr($cardNumber, -4);
}

function maskBusinessNumber($businessNumber) {
    if (strlen($businessNumber) < 4) return $businessNumber;
    return '****' . substr($businessNumber, -4);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function displayText($data) {
    // For displaying text - decode HTML entities to show proper characters
    return html_entity_decode($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function safeOutput($data) {
    // For output that needs minimal encoding (preserves quotes and ampersands)
    return htmlspecialchars($data, ENT_NOQUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}
