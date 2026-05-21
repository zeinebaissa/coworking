<?php
// ─── includes/auth_check.php ──────────────────────────────────────────────────
// Include at the top of any page that requires a logged-in user.
// Usage:
//   require_once __DIR__ . '/../includes/auth_check.php';          // any user
//   require_once __DIR__ . '/../includes/auth_check.php'; adminOnly(); // admin only
 
require_once __DIR__ . '/../config/db.php'; // ensures session is started
 
/**
 * Redirect to login if no session exists.
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ../login.html');
        exit;
    }
}
 
/**
 * Redirect to home if the logged-in user is not an admin.
 */
function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: ../home.html');
        exit;
    }
}
 
/**
 * Return true if a user is logged in.
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}
 
/**
 * Return true if the logged-in user is an admin.
 */
function isAdmin(): bool {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}