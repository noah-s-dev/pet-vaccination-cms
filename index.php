<?php
/**
 * Pet Vaccination Log CMS
 * Main Entry Point
 */

// Start session
session_start();

// Include configuration and core files
require_once 'config/database.php';
require_once 'includes/Database.php';

// Simple routing
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);

// Redirect to login if not authenticated (except for login/register pages)
if (!$isLoggedIn && !in_array($page, ['login', 'register'])) {
    header('Location: index.php?page=login');
    exit;
}

// Include header
include 'templates/header.php';

// Route to appropriate page
switch ($page) {
    case 'login':
        include 'templates/login.php';
        break;
    case 'register':
        include 'templates/register.php';
        break;
    case 'dashboard':
        include 'templates/dashboard.php';
        break;
    case 'pets':
        include 'templates/pets.php';
        break;
    case 'vaccinations':
        include 'templates/vaccinations.php';
        break;
    case 'reminders':
        $action = $_GET['action'] ?? 'view';
        if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            // Handle adding new reminder
            $petId = $_POST['pet_id'];
            $vaccineTypeId = $_POST['vaccine_type_id'];
            $reminderDate = $_POST['reminder_date'];
            
            $db = new Database();
            $result = $db->execute("INSERT INTO reminders (pet_id, vaccine_type_id, reminder_date, status) VALUES (?, ?, ?, 'pending')", 
                                 [$petId, $vaccineTypeId, $reminderDate]);
            
            if ($result) {
                header('Location: index.php?page=reminders&success=1');
                exit;
            } else {
                header('Location: index.php?page=reminders&error=1');
                exit;
            }
        } elseif ($action === 'complete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            // Handle marking reminder as complete
            $reminderId = $_POST['reminder_id'];
            
            $db = new Database();
            $result = $db->execute("UPDATE reminders SET status = 'completed' WHERE id = ?", [$reminderId]);
            
            if ($result) {
                header('Location: index.php?page=reminders&success=2');
                exit;
            } else {
                header('Location: index.php?page=reminders&error=2');
                exit;
            }
        } else {
            include 'templates/reminders.php';
        }
        break;
    case 'profile':
        $action = $_GET['action'] ?? 'view';
        if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            // Profile update is handled in the template itself
            include 'templates/profile.php';
        } else {
            include 'templates/profile.php';
        }
        break;
    case 'logout':
        include 'includes/logout.php';
        break;
    default:
        include 'templates/dashboard.php';
}

// Include footer
include 'templates/footer.php';
?>

