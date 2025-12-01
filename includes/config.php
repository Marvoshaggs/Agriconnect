<?php
/**
 * Database Configuration
 * 
 * This file contains the database connection settings for the Agriconnect platform.
 */

// Load environment variables from .env if present (project root or includes dir)
function loadEnvIfPresent($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue; // comment
        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;
        $key = trim($parts[0]);
        $value = trim($parts[1]);
        // Strip quotes if present
        if ((substr($value,0,1) === '"' && substr($value,-1) === '"') || (substr($value,0,1) === "'" && substr($value,-1) === "'")) {
            $value = substr($value,1,-1);
        }
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

// Try loading .env from root and includes
loadEnvIfPresent(__DIR__ . '/../.env');
loadEnvIfPresent(__DIR__ . '/.env');

// Database credentials (can be overridden by environment variables)
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_NAME = getenv('DB_NAME') ?: 'agriconnect';
$DB_PORT = getenv('DB_PORT') ?: null; // optional, defaults to MySQL default
$DB_AUTO_SETUP = getenv('DB_AUTO_SETUP'); // '1' or '0' (default to '1' if not set)

// M-Pesa environment variables
$MPESA_ENV = getenv('MPESA_ENV') ?: 'sandbox';
$MPESA_CONSUMER_KEY = getenv('MPESA_CONSUMER_KEY') ?: '';
$MPESA_CONSUMER_SECRET = getenv('MPESA_CONSUMER_SECRET') ?: '';
$MPESA_SHORTCODE = getenv('MPESA_SHORTCODE') ?: '';
$MPESA_PASSKEY = getenv('MPESA_PASSKEY') ?: '';
$MPESA_CALLBACK_URL = getenv('MPESA_CALLBACK_URL') ?: '';

define('DB_HOST', $DB_HOST);
define('DB_USER', $DB_USER);
define('DB_PASS', $DB_PASS);
define('DB_NAME', $DB_NAME);

// Establish database connection
// Simple logger for DB diagnostics
function _db_log($message) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $file = $logDir . '/db.log';
    $ts = date('Y-m-d H:i:s');
    @file_put_contents($file, "[$ts] $message\n", FILE_APPEND);
}

try {
    if ($DB_PORT !== null && $DB_PORT !== '') {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)$DB_PORT);
        _db_log("Connecting with port: host=" . DB_HOST . ", db=" . DB_NAME . ", port=" . (int)$DB_PORT);
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        _db_log("Connecting: host=" . DB_HOST . ", db=" . DB_NAME);
    }
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
    _db_log("Connection successful, charset set to utf8mb4");
    
} catch (Exception $e) {
    // If database doesn't exist, optionally create it (controlled by DB_AUTO_SETUP)
    _db_log("Connection error: " . $e->getMessage());
    $autoSetup = ($DB_AUTO_SETUP === false || $DB_AUTO_SETUP === null) ? '1' : $DB_AUTO_SETUP;
    if (strpos($e->getMessage(), "Unknown database") !== false && $autoSetup === '1') {
        $temp_conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($temp_conn->connect_error) {
            die("Connection failed: " . $temp_conn->connect_error);
        }
        
        // Create database
        $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
        if ($temp_conn->query($sql) === TRUE) {
            // Connect to the newly created database
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->set_charset("utf8mb4");
            
            // Include and run the database setup script
            include_once 'db_setup.php';
            setupDatabase($conn);
            
            // Log success
            _db_log("Database created successfully and tables initialized.");
        } else {
            _db_log("Error creating database: " . $temp_conn->error);
            die("Error creating database: " . $temp_conn->error);
        }
        
        $temp_conn->close();
    } else {
        die("Connection failed: " . $e->getMessage());
    }
}

// Set application constants
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/Agriconnect');
define('UPLOAD_DIR', $_SERVER['DOCUMENT_ROOT'] . '/Agriconnect/uploads/');
define('PRODUCT_IMG_DIR', UPLOAD_DIR . 'products/');
define('PROFILE_IMG_DIR', UPLOAD_DIR . 'profiles/');

// M-Pesa constants
define('MPESA_ENV', $MPESA_ENV);
define('MPESA_CONSUMER_KEY', $MPESA_CONSUMER_KEY);
define('MPESA_CONSUMER_SECRET', $MPESA_CONSUMER_SECRET);
define('MPESA_SHORTCODE', $MPESA_SHORTCODE);
define('MPESA_PASSKEY', $MPESA_PASSKEY);
// Default callback to SITE_URL/mpesa/callback.php if not set
define('MPESA_CALLBACK_URL', $MPESA_CALLBACK_URL ?: (SITE_URL . '/mpesa/callback.php'));

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
    mkdir(PRODUCT_IMG_DIR, 0755, true);
    mkdir(PROFILE_IMG_DIR, 0755, true);
}