<?php
/**
 * Reminder Cron Job Script
 * Pet Vaccination Log CMS
 * 
 * This script should be run daily via cron to automatically create reminders
 * Example cron entry: 0 9 * * * /usr/bin/php /path/to/reminder_cron.php
 */

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Reminder.php';

try {
    $reminder = new Reminder();
    
    // Create reminders for the next 30 days
    $remindersCreated = $reminder->autoCreateReminders(30);
    
    // Clean up old completed reminders (older than 90 days)
    $remindersDeleted = $reminder->cleanupOldReminders(90);
    
    // Log the results
    $logMessage = date('Y-m-d H:i:s') . " - Reminder cron job completed. ";
    $logMessage .= "Created: {$remindersCreated} reminders, ";
    $logMessage .= "Cleaned up: {$remindersDeleted} old reminders\n";
    
    // Write to log file
    $logFile = __DIR__ . '/../logs/reminder_cron.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    echo $logMessage;
    
} catch (Exception $e) {
    $errorMessage = date('Y-m-d H:i:s') . " - Reminder cron job failed: " . $e->getMessage() . "\n";
    
    // Write error to log file
    $logFile = __DIR__ . '/../logs/reminder_cron.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $errorMessage, FILE_APPEND | LOCK_EX);
    
    echo $errorMessage;
    exit(1);
}
?>

