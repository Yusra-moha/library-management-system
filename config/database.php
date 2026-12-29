<?php
/**
 * Database connection and application settings.
 */

// Database settings (XAMPP defaults)
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'library_management';

// Secret key used to sign the "remember me" cookie. Change it to any long random text.
const APP_KEY = 'change-this-to-a-long-random-secret-key-2026';

// Session and cookie settings (in seconds)
const SESSION_TIMEOUT   =  900;      // 15 minutes of inactivity
const REMEMBER_DURATION = 2592000;  // 30 days

// Make MySQLi throw exceptions when something fails
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage()); // details go to the server log, not to the visitor
    http_response_code(500);
    exit('Database connection failed. Check that MySQL is running in XAMPP.');
}