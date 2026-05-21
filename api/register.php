<?php
// ─── auth/register.php ────────────────────────────────────────────────────────
// Handles POST from register.html.
// Validates inputs, hashes password, inserts user, starts session, redirects.
 
require_once __DIR__ . '/../config/db.php';
 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.html');
    exit;
}
 
$name     = trim($_POST['name']             ?? '');
$email    = trim($_POST['email']            ?? '');
$password = trim($_POST['password']         ?? '');
$confirm  = trim($_POST['confirm_password'] ?? '');
 
// ─── Validation ───────────────────────────────────────────────────────────────
$errors = [];
 
if (strlen($name) < 2) {
    $errors[] = 'invalid_name';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'invalid_email';
}

if (strlen($password) < 6) {
    $errors[] = 'weak_password';
}

if ($password !== $confirm) {
    $errors[] = 'password_mismatch';
}
 
if (!empty($errors)) {
    header('Location: ../register.html?error=' . implode(',', $errors));
    exit;
}
 
// ─── Check email uniqueness ───────────────────────────────────────────────────
$db   = getDB();
$stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
 
if ($stmt->fetch()) {
    header('Location: ../register.html?error=email_taken');
    exit;
}
 
// ─── Insert user ──────────────────────────────────────────────────────────────
$hashed = password_hash($password, PASSWORD_BCRYPT);
 
$stmt = $db->prepare(
    'INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, "user", "active")'
);
$stmt->execute([$name, $email, $hashed]);
$newId = (int) $db->lastInsertId();
 
// ─── Auto-login after registration ───────────────────────────────────────────
$_SESSION['user_id'] = $newId;
$_SESSION['name']    = $name;
$_SESSION['email']   = $email;
$_SESSION['role']    = 'user';
 
header('Location: dashboard.php');
exit;