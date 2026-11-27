<?php

// Start the session if it has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether someone is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Require the user to log in before accessing a page
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

// Check whether the logged-in user is an admin
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role'])
        && $_SESSION['role'] === 'admin';
}

// Require admin permission
function requireAdmin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit;
    }

    if (!isAdmin()) {
        http_response_code(403);
        exit("403 Forbidden: You do not have permission to access this page.");
    }
}

?>