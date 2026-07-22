<?php
/**
 * Logout Handler
 * 
 * Destroys the session, clears cookies, and redirects to the login page.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';

// Unset all session variables
$_SESSION = [];
session_unset();

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Start a new session for flash message
session_start();
flash('info', 'You have been logged out successfully.');

// Redirect to login
redirect('login.php');
