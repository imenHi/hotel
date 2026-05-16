<?php
// ============================================================
// GESTION DES SESSIONS
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /hotel/hotel_fixed/frontend/pages/login.html');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /hotel/hotel_fixed/frontend/index.html');
        exit;
    }
}
?>
