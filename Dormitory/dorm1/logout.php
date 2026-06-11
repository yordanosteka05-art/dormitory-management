<?php
/**
 * Logout Page
 * Handles user logout and session destruction
 */

session_start();
require_once 'includes/classes/Auth.php';

$auth = new Auth();
$result = $auth->logout();

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php?logout=1');
exit();
?>
