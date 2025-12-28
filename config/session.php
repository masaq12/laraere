<?php
// Session Management - must be called BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Redirect if not logged in
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: /laraere/admin/login.php');
        exit;
    }
}

// Get admin info
function getAdminInfo() {
    if (isAdminLoggedIn()) {
        return [
            'id' => $_SESSION['admin_id'] ?? null,
            'username' => $_SESSION['admin_username'] ?? null,
            'full_name' => $_SESSION['admin_name'] ?? null,
            'email' => $_SESSION['admin_email'] ?? null
        ];
    }
    return null;
}

// Set success message
function setSuccess($message) {
    $_SESSION['success_message'] = $message;
}

// Get and clear success message
function getSuccess() {
    if (isset($_SESSION['success_message'])) {
        $message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        return $message;
    }
    return null;
}

// Set error message
function setError($message) {
    $_SESSION['error_message'] = $message;
}

// Get and clear error message
function getError() {
    if (isset($_SESSION['error_message'])) {
        $message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
        return $message;
    }
    return null;
}

// Check if user/customer is logged in (for store frontend)
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
}

// Get customer info
function getCustomerInfo() {
    if (isCustomerLoggedIn()) {
        return [
            'id' => $_SESSION['customer_id'] ?? null,
            'name' => $_SESSION['customer_name'] ?? null,
            'email' => $_SESSION['customer_email'] ?? null
        ];
    }
    return null;
}
