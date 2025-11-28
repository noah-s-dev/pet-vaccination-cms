<?php
/**
 * Helper Functions
 * Pet Vaccination Log CMS
 */

/**
 * Generate a URL for the application
 * Handles subdirectory installations automatically
 * 
 * @param string $path The path (e.g., 'index.php?page=dashboard')
 * @return string The full URL path
 */
function url($path = '') {
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    $path = ltrim($path, '/');
    
    if ($basePath) {
        return rtrim($basePath, '/') . '/' . $path;
    }
    
    return $path;
}

/**
 * Redirect to a page
 * Uses relative paths to work with any base URL
 * 
 * @param string $page The page to redirect to (e.g., 'dashboard', 'login')
 * @param array $params Additional query parameters
 */
function redirect($page, $params = []) {
    $queryString = http_build_query($params);
    $url = 'index.php?page=' . $page;
    
    if (!empty($queryString)) {
        $url .= '&' . $queryString;
    }
    
    header('Location: ' . $url);
    exit;
}

