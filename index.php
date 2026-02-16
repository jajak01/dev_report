<?php
// Main Router - Redirect based on authentication and role
require_once 'includes/auth.php';
require_once 'config/database.php';

// Check session
checkSession();

if (isLoggedIn()) {
    $currentUser = getCurrentUser();

    // Redirect to appropriate dashboard based on role
    if ($currentUser['role'] === 'administrator') {
        header('Location: /admin_dashboard.php');
    } else {
        header('Location: /dashboard.php');
    }
    exit;
}

// If not authenticated, redirect to login
header('Location: /login.php');
exit;
?>
