<?php
/**
 * Vaccination Management Handler
 * Pet Vaccination Log CMS
 */

session_start();
require_once '../config/database.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'Vaccination.php';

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
$vaccination = new Vaccination();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || !$auth->verifyCSRFToken($_POST['csrf_token'])) {
            throw new Exception("Invalid request");
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add':
                $vaccinationData = [
                    'pet_id' => $_POST['pet_id'] ?? '',
                    'vaccine_type_id' => $_POST['vaccine_type_id'] ?? '',
                    'vaccine_name' => $_POST['vaccine_name'] ?? '',
                    'date_administered' => $_POST['date_administered'] ?? '',
                    'next_due_date' => $_POST['next_due_date'] ?? '',
                    'veterinarian_name' => $_POST['veterinarian_name'] ?? '',
                    'veterinarian_clinic' => $_POST['veterinarian_clinic'] ?? '',
                    'batch_number' => $_POST['batch_number'] ?? '',
                    'notes' => $_POST['notes'] ?? ''
                ];
                
                $vaccinationId = $vaccination->addVaccination($vaccinationData, $userId);
                
                if ($vaccinationId) {
                    $response['success'] = true;
                    $response['message'] = 'Vaccination record added successfully';
                    $response['vaccination_id'] = $vaccinationId;
                } else {
                    throw new Exception("Failed to add vaccination record");
                }
                break;
                
            case 'update':
                $vaccinationId = intval($_POST['vaccination_id'] ?? 0);
                if (!$vaccinationId) {
                    throw new Exception("Invalid vaccination ID");
                }
                
                $vaccinationData = [
                    'vaccine_type_id' => $_POST['vaccine_type_id'] ?? '',
                    'vaccine_name' => $_POST['vaccine_name'] ?? '',
                    'date_administered' => $_POST['date_administered'] ?? '',
                    'next_due_date' => $_POST['next_due_date'] ?? '',
                    'veterinarian_name' => $_POST['veterinarian_name'] ?? '',
                    'veterinarian_clinic' => $_POST['veterinarian_clinic'] ?? '',
                    'batch_number' => $_POST['batch_number'] ?? '',
                    'notes' => $_POST['notes'] ?? ''
                ];
                
                $success = $vaccination->updateVaccination($vaccinationId, $vaccinationData, $userId);
                
                if ($success) {
                    $response['success'] = true;
                    $response['message'] = 'Vaccination record updated successfully';
                } else {
                    throw new Exception("Failed to update vaccination record");
                }
                break;
                
            case 'delete':
                $vaccinationId = intval($_POST['vaccination_id'] ?? 0);
                if (!$vaccinationId) {
                    throw new Exception("Invalid vaccination ID");
                }
                
                $success = $vaccination->deleteVaccination($vaccinationId, $userId);
                
                if ($success) {
                    $response['success'] = true;
                    $response['message'] = 'Vaccination record deleted successfully';
                } else {
                    throw new Exception("Failed to delete vaccination record");
                }
                break;
                
            default:
                throw new Exception("Invalid action");
        }
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle GET requests for fetching data
    try {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'get_vaccine_types':
                $species = $_GET['species'] ?? null;
                $vaccineTypes = $vaccination->getVaccineTypes($species);
                $response['success'] = true;
                $response['data'] = $vaccineTypes;
                break;
                
            case 'get_pet_vaccinations':
                $petId = intval($_GET['pet_id'] ?? 0);
                if (!$petId) {
                    throw new Exception("Invalid pet ID");
                }
                
                $vaccinations = $vaccination->getPetVaccinations($petId, $userId);
                $response['success'] = true;
                $response['data'] = $vaccinations;
                break;
                
            case 'get_vaccination':
                $vaccinationId = intval($_GET['vaccination_id'] ?? 0);
                if (!$vaccinationId) {
                    throw new Exception("Invalid vaccination ID");
                }
                
                $vaccinationRecord = $vaccination->getVaccinationById($vaccinationId, $userId);
                if (!$vaccinationRecord) {
                    throw new Exception("Vaccination record not found");
                }
                
                $response['success'] = true;
                $response['data'] = $vaccinationRecord;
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
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' || isset($_GET['ajax'])) {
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

$redirectPage = $_POST['redirect'] ?? 'vaccinations';
header('Location: ../index.php?page=' . $redirectPage);
exit;
?>

