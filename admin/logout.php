<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';

// Destroy session
session_destroy();
$_SESSION = array();

// Redirect to login
redirect('/laraere/admin/login.php');
