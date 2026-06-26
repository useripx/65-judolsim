<?php
session_start();
require_once 'config.php';
require_once 'includes/Session.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$session = new Session();

// Redirect ke login jika belum login
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Ambil user data
$user = $session->get('user');

// Redirect ke dashboard
header('Location: dashboard.php');
exit;
?>