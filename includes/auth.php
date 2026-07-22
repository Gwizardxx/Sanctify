<?php
/**
 * Authentication Guard
 * 
 * Include this file at the top of every protected page.
 * Redirects unauthenticated users to the login page.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    flash('error', 'Please log in to access that page.');
    redirect('login.php');
}
