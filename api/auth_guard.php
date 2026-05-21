<?php
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
 
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit;
}
 
// Raccourcis pratiques
$currentUserId   = (int) $_SESSION['user_id'];
$currentUserName = $_SESSION['name']  ?? 'User';
$currentUserEmail= $_SESSION['email'] ?? '';
 