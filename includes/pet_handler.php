<?php
/**
 * Pet Management Handler
 * Pet Vaccination Log CMS
 */

session_start();
require_once '../config/database.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'Pet.php';

$response = ['success' => false, 'message' => ''];

// Check if user is logged in
$auth = new Auth();
if (!$auth->isLoggedIn()) {
    $response['message'] = 'Access denied';
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$userId = $_SESSION['user_id'];
$pet = new Pet();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !$auth->verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception("Invalid request");
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add':
                // Handle photo upload if present
                $photoFilename = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $photoFilename = $pet->uploadPhoto($_FILES['photo']);
                }
                
                $petData = [
                    'name' => $_POST['name'] ?? '',
                    'species' => $_POST['species'] ?? '',
                    'breed' => $_POST['breed'] ?? '',
                    'date_of_birth' => $_POST['date_of_birth'] ?? '',
                    'gender' => $_POST['gender'] ?? 'unknown',
                    'weight' => $_POST['weight'] ?? '',
                    'color' => $_POST['color'] ?? '',
                    'microchip_number' => $_POST['microchip_number'] ?? '',
                    'notes' => $_POST['notes'] ?? '',
                    'photo_filename' => $photoFilename
                ];
                
                $petId = $pet->addPet($userId, $petData);
                
                if ($petId) {
                    $response['success'] = true;
                    $response['message'] = 'Pet added successfully';
                    $response['pet_id'] = $petId;
                } else {
                    throw new Exception("Failed to add pet");
                }
                break;
                
            case 'update':
                $petId = intval($_POST['pet_id'] ?? 0);
                if (!$petId) {
                    throw new Exception("Invalid pet ID");
                }
                
                // Handle photo upload if present
                $petData = [
                    'name' => $_POST['name'] ?? '',
                    'species' => $_POST['species'] ?? '',
                    'breed' => $_POST['breed'] ?? '',
                    'date_of_birth' => $_POST['date_of_birth'] ?? '',
                    'gender' => $_POST['gender'] ?? 'unknown',
                    'weight' => $_POST['weight'] ?? '',
                    'color' => $_POST['color'] ?? '',
                    'microchip_number' => $_POST['microchip_number'] ?? '',
                    'notes' => $_POST['notes'] ?? ''
                ];
                
                // Handle photo update
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    // Get current pet to delete old photo
                    $currentPet = $pet->getPetById($petId, $userId);
                    if ($currentPet && $currentPet['photo_filename']) {
                        $pet->deletePhoto($currentPet['photo_filename']);
                    }
                    
                    $petData['photo_filename'] = $pet->uploadPhoto($_FILES['photo']);
                } elseif (isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1') {
                    // Remove existing photo
                    $currentPet = $pet->getPetById($petId, $userId);
                    if ($currentPet && $currentPet['photo_filename']) {
                        $pet->deletePhoto($currentPet['photo_filename']);
                    }
                    $petData['photo_filename'] = null;
                }
                
                $success = $pet->updatePet($petId, $userId, $petData);
                
                if ($success) {
                    $response['success'] = true;
                    $response['message'] = 'Pet updated successfully';
                } else {
                    throw new Exception("Failed to update pet");
                }
                break;
                
            case 'delete':
                $petId = intval($_POST['pet_id'] ?? 0);
                if (!$petId) {
                    throw new Exception("Invalid pet ID");
                }
                
                $success = $pet->deletePet($petId, $userId);
                
                if ($success) {
                    $response['success'] = true;
                    $response['message'] = 'Pet deleted successfully';
                } else {
                    throw new Exception("Failed to delete pet");
                }
                break;
                
            default:
                throw new Exception("Invalid action");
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
    $_SESSION['success_message'] = $response['message'];
} else {
    $_SESSION['error_message'] = $response['message'];
}

header('Location: ../index.php?page=pets');
exit;
?>

