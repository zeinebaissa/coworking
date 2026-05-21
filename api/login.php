<?php
// ─── auth/login.php ───────────────────────────────────────────────────────────
// Handles POST from login.html.
// On success  → redirect to admin/dashboard.php or user/dashboard.php
// On failure  → redirect back to login.html with an error flag
 
require_once __DIR__ . '/../config/db.php';
 
// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.html');
    exit;
}
 
$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');
 
// ─── Basic validation ─────────────────────────────────────────────────────────
if ($email === '' || $password === '') {
    header('Location: ../login.html?error=empty_fields');
    exit;
}
 
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../login.html?error=invalid_email');
    exit;
}
 
// ─── Lookup user ──────────────────────────────────────────────────────────────
$db   = getDB();
$stmt = $db->prepare('SELECT id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
 
if (!$user || !password_verify($password, $user['password'])) {
    header('Location: ../login.html?error=invalid_credentials');
    exit;
}
 
if ($user['status'] === 'disabled') {
    header('Location: ../login.html?error=account_disabled');
    exit;
}
 
// ─── Store session ────────────────────────────────────────────────────────────
$_SESSION['user_id'] = $user['id'];
$_SESSION['name']    = $user['name'];
$_SESSION['email']   = $user['email'];
$_SESSION['role']    = $user['role'];
 
// ─── Redirect by role ─────────────────────────────────────────────────────────
if ($user['role'] === 'admin') {
    header('Location: ../admin/admin-dashboard.php');
} else {
    header('Location: dashboard.php');
}
exit;