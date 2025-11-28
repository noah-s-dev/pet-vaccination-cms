<?php
/**
 * Registration Handler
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
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $userType = $_POST['user_type'] ?? 'owner';
        
        // Validate password confirmation
        if ($password !== $confirmPassword) {
            throw new Exception("Passwords do not match");
        }
        
        // Attempt registration
        $userId = $auth->register($username, $email, $password, $firstName, $lastName, $userType);
        
        if ($userId) {
            // Auto-login after successful registration
            $auth->login($username, $password);
            
            $response['success'] = true;
            $response['message'] = 'Registration successful';
            $response['redirect'] = '../index.php?page=dashboard';
        } else {
            throw new Exception("Registration failed");
        }
        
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
    header('Location: ../index.php?page=register');
}
exit;
?>

