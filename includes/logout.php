<?php
/**
 * Logout Handler
 * Pet Vaccination Log CMS
 */

session_start();
require_once 'config/database.php';
require_once 'includes/Database.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$auth->logout();

// Redirect to login page
header('Location: index.php?page=login&message=logged_out');
exit;
?>

