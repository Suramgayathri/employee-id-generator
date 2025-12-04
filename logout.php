<?php
/**
 * Logout Handler
 * Destroys user session and cleans up session data
 * Redirects to login page
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log the logout action before destroying session
if (isset($_SESSION['admin_email'])) {
    error_log("User logged out: " . $_SESSION['admin_email'] . " at " . date('Y-m-d H:i:s'));
}

// Unset all session variables
$_SESSION = array();

// Delete session cookie if it exists
if (isset($_COOKIE[session_name()])) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Regenerate session ID for security
session_start();
session_regenerate_id(true);

// Set response header
header('Content-Type: application/json');

// Send success response
echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully',
    'redirect' => 'index.html'
]);

exit();
?>