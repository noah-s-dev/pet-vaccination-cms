<?php
/**
 * Database Configuration
 * Pet Vaccination Log CMS
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'pet_vaccination_cms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'Pet Vaccination Log');
define('APP_VERSION', '1.0.0');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Base URL configuration - for subdirectory installations
// Set this to your project's subdirectory path (e.g., '/pet-vaccination-cms') or leave empty for root
// This is automatically detected, but can be manually set if needed
if (!defined('BASE_PATH')) {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    $basePath = rtrim(str_replace('\\', '/', $scriptDir), '/');
    // If in root, base path is empty, otherwise it's the directory path
    define('BASE_PATH', $basePath === '.' || $basePath === '' ? '' : $basePath);
}

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('SESSION_NAME', 'pet_vac_session');

// Security settings
define('HASH_ALGO', PASSWORD_DEFAULT);
define('CSRF_TOKEN_LENGTH', 32);

// Date format
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'M d, Y');
?>

