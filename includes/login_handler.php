<?php
/**
 * Login Handler
 * Pet Vaccination Log CMS
 */

session_start();
require_once '../config/database.php';
require_once 'Database.php';
require_once 'Auth.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $auth = new Auth();
        
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !$auth->verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception("Invalid request");
        }
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Attempt login
        $user = $auth->login($username, $password);
        
        $response['success'] = true;
        $response['message'] = 'Login successful';
        $response['redirect'] = '../index.php?page=dashboard';
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
} else {
    $response['message'] = 'Invalid request method';
}

// Return JSON response for AJAX requests
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// For regular form submissions, redirect with message
if ($response['success']) {
    header('Location: ../index.php?page=dashboard');
} else {
    $_SESSION['error_message'] = $response['message'];
    header('Location: ../index.php?page=login');
}
exit;
?>

