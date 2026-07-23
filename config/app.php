<?php
/**
 * Application Configuration
 * 
 * Defines application-wide constants and initializes secure session settings.
 */

// Application constants
define('APP_NAME', 'Sanctify');
define('APP_VERSION', '1.2.1');
define('BASE_URL', '/');

define('APP_ENV', 'development');

date_default_timezone_set('Africa/Nairobi');

// Session configuration — must be called before session_start()
if (session_status() === PHP_SESSION_NONE) {
    // Set session cookie parameters for security
    session_set_cookie_params([
        'lifetime' => 0,            // Session cookie (expires when browser closes)
        'path'     => '/',
        'domain'   => '',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),         // Set to true in production with HTTPS
        'httponly'  => true,          // Prevent JavaScript access to session cookie
        'samesite' => 'Lax',      // Prevent CSRF via cross-site requests
    ]);

    session_start();
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/notifications.php';


applySecurityHeaders();
checkSessionTimeout();

