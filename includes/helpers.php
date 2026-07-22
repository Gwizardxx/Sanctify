<?php
/**
 * Helper Functions
 * 
 * Provides utility functions for sanitization, CSRF protection,
 * flash messages, and safe redirects.
 */

/**
 * Sanitize a string for safe HTML output.
 * Prevents Cross-Site Scripting (XSS) attacks.
 *
 * @param string|null $string The string to sanitize.
 * @return string The sanitized string.
 */
function sanitize_output(?string $string): string
{
    if ($string === null) {
        return '';
    }
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a CSRF token and store it in the session.
 *
 * @return string The generated CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Generate an HTML hidden input field containing the CSRF token.
 *
 * @return string The HTML hidden input element.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Verify the submitted CSRF token against the session token.
 *
 * @param string $token The submitted token to verify.
 * @return bool True if valid, false otherwise.
 */
function verify_csrf(string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    $valid = hash_equals($_SESSION['csrf_token'], $token);
    // Regenerate token after verification to prevent reuse
    unset($_SESSION['csrf_token']);
    return $valid;
}

/**
 * Set a flash message in the session.
 *
 * @param string $key   The message type (e.g., 'success', 'error', 'info').
 * @param string $message The message content.
 */
function flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

/**
 * Retrieve and clear a flash message from the session.
 *
 * @param string $key The message type to retrieve.
 * @return string|null The message content, or null if not set.
 */
function get_flash(string $key): ?string
{
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}

/**
 * Display all flash messages as styled alert boxes.
 *
 * @return string HTML string containing all flash messages.
 */
function display_flashes(): string
{
    $html = '';
    $types = ['success', 'error', 'info', 'warning'];
    foreach ($types as $type) {
        $message = get_flash($type);
        if ($message !== null) {
            $html .= '<div class="alert alert-' . $type . '">';
            $html .= '<span class="alert-message">' . sanitize_output($message) . '</span>';
            $html .= '<button class="alert-close" onclick="this.parentElement.remove()">&times;</button>';
            $html .= '</div>';
        }
    }
    return $html;
}

/**
 * Redirect to a specified URL safely.
 *
 * @param string $url The URL to redirect to.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Check if the current request is a POST request.
 *
 * @return bool True if POST, false otherwise.
 */
function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Validate an email address format.
 *
 * @param string $email The email to validate.
 * @return bool True if valid, false otherwise.
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Trim all values in an associative array.
 *
 * @param array $data The array of form data.
 * @return array The trimmed array.
 */
function trim_inputs(array $data): array
{
    return array_map('trim', $data);
}
