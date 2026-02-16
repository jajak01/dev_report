<?php
// Authentication Utilities
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role']
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header('Location: /');
        exit;
    }
}

function requireAdmin() {
    requireRole('administrator');
}

function requireDeveloper() {
    requireRole('developer');
}

function logout() {
    session_destroy();
    header('Location: /login.php');
    exit;
}

function checkSession() {
    // Check if session is valid and not expired (optional)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        header('Location: /login.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}
?>
