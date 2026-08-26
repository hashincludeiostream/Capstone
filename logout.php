<?php
require_once 'config.php';

// Destroy all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Delete remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to home page
redirect('index.php');
?>
