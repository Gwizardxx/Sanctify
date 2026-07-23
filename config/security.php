<?php

/**
 * --------------------------------------------------------
 * Sanctify Security Configuration
 * --------------------------------------------------------
 * Centralized security functions.
 * Handles:
 * - Session timeout
 * - Rate limiting
 * - Password complexity
 * - Secure headers
 * - Login attempt tracking
 */

require_once __DIR__ . '/../includes/helpers.php';

/*
|--------------------------------------------------------------------------
| Configuration
|--------------------------------------------------------------------------
*/

define('SESSION_TIMEOUT', 40 * 60);     // 40 minutes

define('MAX_LOGIN_ATTEMPTS', 5);

define('LOCKOUT_TIME', 15 * 60);         // 15 minutes

/*
|--------------------------------------------------------------------------
| Secure HTTP Headers
|--------------------------------------------------------------------------
*/

function applySecurityHeaders(): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer-when-downgrade');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    header(
        "Content-Security-Policy:
        default-src 'self';
        img-src 'self' data:;
        style-src 'self' 'unsafe-inline' https://fonts.googleapis.com;
        font-src https://fonts.gstatic.com;
        script-src 'self' 'unsafe-inline';"
    );
}

/*
|--------------------------------------------------------------------------
| Session Timeout
|--------------------------------------------------------------------------
*/

function checkSessionTimeout(): void
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    if (isset($_SESSION['last_activity'])) {

        if (
            (time() - $_SESSION['last_activity'])
            > SESSION_TIMEOUT
        ) {

            session_unset();

            session_destroy();

            session_start();

            flash(
                'warning',
                'Your session expired after 40 minutes of inactivity.'
            );

            redirect('login.php');
        }
    }

    $_SESSION['last_activity'] = time();
}

/*
|--------------------------------------------------------------------------
| Password Strength
|--------------------------------------------------------------------------
*/

function validatePasswordStrength(string $password): array
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Include at least one uppercase letter.';
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Include at least one lowercase letter.';
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Include at least one number.';
    }

    if (!preg_match('/[\W_]/', $password)) {
        $errors[] = 'Include at least one special character.';
    }

    return $errors;
}

/*
|--------------------------------------------------------------------------
| Login Rate Limiting
|--------------------------------------------------------------------------
*/

function isLoginLocked(string $email): bool
{
    if (!isset($_SESSION['login_attempts'][$email])) {
        return false;
    }

    $attempt = $_SESSION['login_attempts'][$email];

    if (
        $attempt['count'] >= MAX_LOGIN_ATTEMPTS &&
        time() < $attempt['expires']
    ) {
        return true;
    }

    if (time() >= $attempt['expires']) {
        unset($_SESSION['login_attempts'][$email]);
    }

    return false;
}

function recordFailedLogin(string $email): void
{
    if (!isset($_SESSION['login_attempts'][$email])) {

        $_SESSION['login_attempts'][$email] = [

            'count' => 1,

            'expires' => time() + LOCKOUT_TIME

        ];

        return;
    }

    $_SESSION['login_attempts'][$email]['count']++;
}

function clearLoginAttempts(string $email): void
{
    unset($_SESSION['login_attempts'][$email]);
}

/*
|--------------------------------------------------------------------------
| Secure Session Cookie
|--------------------------------------------------------------------------
*/

function secureSession(): void
{
    ini_set('session.cookie_httponly', '1');

    ini_set('session.use_only_cookies', '1');

    ini_set('session.cookie_samesite', 'Lax');

    if (!empty($_SERVER['HTTPS'])) {

        ini_set('session.cookie_secure', '1');

    }
}