<?php
// logout.php
// Simple logout endpoint used by links in the UI.

session_start();

// Destroy session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

// Redirect back to login page
header('Location: login.php');
exit;
