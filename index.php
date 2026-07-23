<?php
/**
 * Application Landing Entry Point
 * 
 * When first loading the website in the browser:
 * - If user is not logged in: Displays the Login Page (login.php)
 * - If user is already logged in: Redirects to Dashboard (dashboard.php)
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';

if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
