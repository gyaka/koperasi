<?php
session_start();

// Log the logout activity
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/includes/functions.php';
    log_activity($_SESSION['user_id'], 'logout', 'User logged out');
}

// Destroy all session data
session_destroy();

// Redirect to login page
header('Location: index.php');
exit();
?> 