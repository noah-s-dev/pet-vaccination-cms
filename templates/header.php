<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
    <?php
    // Initialize Auth if not already done
    if (!isset($auth)) {
        require_once 'includes/Auth.php';
        $auth = new Auth();
    }
    
    $currentUser = $auth->getCurrentUser();
    $isLoggedIn = $auth->isLoggedIn();
    ?>
    
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">
                🐾 <?php echo APP_NAME; ?>
            </a>
            
            <?php if ($isLoggedIn): ?>
            <nav>
                <ul class="nav">
                    <li><a href="index.php?page=dashboard" class="<?php echo ($page === 'dashboard') ? 'active' : ''; ?>">Dashboard</a></li>
                    <li><a href="index.php?page=pets" class="<?php echo ($page === 'pets') ? 'active' : ''; ?>">My Pets</a></li>
                    <li><a href="index.php?page=vaccinations" class="<?php echo ($page === 'vaccinations') ? 'active' : ''; ?>">Vaccinations</a></li>
                    <li><a href="index.php?page=reminders" class="<?php echo ($page === 'reminders') ? 'active' : ''; ?>">Reminders</a></li>
                </ul>
            </nav>
            
            <div class="user-menu">
                <span class="user-name">Hello, <?php echo htmlspecialchars($currentUser['first_name']); ?>!</span>
                <a href="index.php?page=profile" class="btn btn-secondary btn-sm">Profile</a>
                <a href="index.php?page=logout" class="btn btn-danger btn-sm">Logout</a>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php
            // Display success message
            if (isset($_SESSION['success_message'])) {
                echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
                unset($_SESSION['success_message']);
            }
            
            // Display error message
            if (isset($_SESSION['error_message'])) {
                echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
                unset($_SESSION['error_message']);
            }
            
            // Display info message
            if (isset($_SESSION['info_message'])) {
                echo '<div class="alert alert-info">' . htmlspecialchars($_SESSION['info_message']) . '</div>';
                unset($_SESSION['info_message']);
            }
            
            // Display URL parameter messages
            if (isset($_GET['message'])) {
                switch ($_GET['message']) {
                    case 'logged_out':
                        echo '<div class="alert alert-info">You have been logged out successfully.</div>';
                        break;
                    case 'registration_success':
                        echo '<div class="alert alert-success">Registration successful! Welcome to ' . APP_NAME . '.</div>';
                        break;
                }
            }
            ?>

