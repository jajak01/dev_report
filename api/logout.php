<?php
// Logout API
require_once '../includes/auth.php';
require_once '../config/database.php';

// Destroy session
session_unset();
session_destroy();

// Return success
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully',
    'redirect' => '/login.php'
]);
?>
