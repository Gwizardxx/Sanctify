<?php
/**
 * Database Configuration
 * 
 * Establishes a PDO connection to the MySQL database.
 * Uses real prepared statements, UTF-8 charset, and exception error mode.
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'sanctify_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Create and return a PDO database connection.
 *
 * @return PDO The database connection instance.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // Use real prepared statements
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES '" . DB_CHARSET . "'"
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the error and show a user-friendly message
            error_log('Database Connection Error: ' . $e->getMessage());
            die('A database connection error occurred. Please try again later.');
        }
    }

    return $pdo;
}
