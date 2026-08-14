<?php
/**
 * Database Configuration
 * 
 * Uses PDO for secure database access.
 * Change these values to match your local environment.
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_voting_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL - change if project is in a subfolder
define('BASE_URL', 'http://localhost/Online-Voting-Portal-main/');

// Upload directory
define('UPLOAD_DIR', __DIR__ . '/../uploads/candidates/');

/**
 * Get a PDO database connection
 * 
 * @return PDO
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error safely, do not expose to user
            error_log('Database connection failed: ' . $e->getMessage());
            die('Database connection failed. Please check your configuration and try again.');
        }
    }

    return $pdo;
}