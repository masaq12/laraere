<?php
require_once 'config/config.php';
require_once 'config/session.php';

// Clear customer session
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_email']);
unset($_SESSION['customer_business_number']);

setSuccess('You have been logged out successfully');
redirect('customer-login.php');
