<?php
/**
 * Reminder System Class
 * Pet Vaccination Log CMS
 */

class Reminder {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Create reminders for upcoming vaccinations
     */
    public function createReminders($userId, $daysAhead = 30) {
        try {
            $this->db->beginTransaction();
            
            // Get all vaccination records that need reminders
            $upcomingVaccinations = $this->db->fetchAll(
                "SELECT vr.*, p.user_id, vt.name as vaccine_type_name
                 FROM vaccination_records vr
                 JOIN pets p ON vr.pet_id = p.id
                 LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
                 WHERE p.user_id = ? 
                 AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                 AND vr.next_due_date IS NOT NULL",
                [$userId, $daysAhead]
            );
            
            $remindersCreated = 0;
            
            foreach ($upcomingVaccinations as $vaccination) {
                // Check if reminder already exists
                $existingReminder = $this->db->fetch(
                    "SELECT id FROM reminders WHERE pet_id = ? AND vaccine_type_id = ? AND reminder_date = ?",
                    [$vaccination['pet_id'], $vaccination['vaccine_type_id'], $vaccination['next_due_date']]
                );
                
                if (!$existingReminder) {
                    // Create new reminder
                    $this->db->insert(
                        "INSERT INTO reminders (pet_id, vaccine_type_id, reminder_date, status) VALUES (?, ?, ?, 'pending')",
                        [$vaccination['pet_id'], $vaccination['vaccine_type_id'], $vaccination['next_due_date']]
                    );
                    $remindersCreated++;
                }
            }
            
            $this->db->commit();
            return $remindersCreated;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw new Exception("Failed to create reminders: " . $e->getMessage());
        }
    }
    
    /**
     * Get pending reminders for a user
     */
    public function getPendingReminders($userId) {
        return $this->db->fetchAll(
            "SELECT r.*, p.name as pet_name, p.species, vt.name as vaccine_type_name,
                    DATEDIFF(r.reminder_date, CURDATE()) as days_until_due
             FROM reminders r
             JOIN pets p ON r.pet_id = p.id
             LEFT JOIN vaccine_types vt ON r.vaccine_type_id = vt.id
             WHERE p.user_id = ? AND r.status = 'pending'
             ORDER BY r.reminder_date ASC",
            [$userId]
        );
    }
    
    /**
     * Get overdue vaccinations
     */
    public function getOverdueVaccinations($userId) {
        return $this->db->fetchAll(
            "SELECT vr.*, p.name as pet_name, p.species, vt.name as vaccine_type_name,
                    DATEDIFF(CURDATE(), vr.next_due_date) as days_overdue
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             WHERE p.user_id = ? 
             AND vr.next_due_date < CURDATE()
             AND vr.next_due_date IS NOT NULL
             ORDER BY vr.next_due_date ASC",
            [$userId]
        );
    }
    
    /**
     * Get upcoming vaccinations (next 30 days)
     */
    public function getUpcomingVaccinations($userId, $days = 30) {
        return $this->db->fetchAll(
            "SELECT vr.*, p.name as pet_name, p.species, vt.name as vaccine_type_name,
                    DATEDIFF(vr.next_due_date, CURDATE()) as days_until_due
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             AND vr.next_due_date IS NOT NULL
             ORDER BY vr.next_due_date ASC",
            [$userId, $days]
        );
    }
    
    /**
     * Mark reminder as sent
     */
    public function markReminderSent($reminderId) {
        return $this->db->execute(
            "UPDATE reminders SET status = 'sent' WHERE id = ?",
            [$reminderId]
        );
    }
    
    /**
     * Mark reminder as completed
     */
    public function markReminderCompleted($reminderId) {
        return $this->db->execute(
            "UPDATE reminders SET status = 'completed' WHERE id = ?",
            [$reminderId]
        );
    }
    
    /**
     * Delete old completed reminders
     */
    public function cleanupOldReminders($daysOld = 90) {
        return $this->db->execute(
            "DELETE FROM reminders WHERE status = 'completed' AND created_at < DATE_SUB(CURDATE(), INTERVAL ? DAY)",
            [$daysOld]
        );
    }
    
    /**
     * Get reminder statistics for dashboard
     */
    public function getReminderStats($userId) {
        $stats = [];
        
        // Overdue count
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? AND vr.next_due_date < CURDATE() AND vr.next_due_date IS NOT NULL",
            [$userId]
        );
        $stats['overdue'] = $result['count'];
        
        // Due this week
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
             AND vr.next_due_date IS NOT NULL",
            [$userId]
        );
        $stats['due_this_week'] = $result['count'];
        
        // Due this month
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             AND vr.next_due_date IS NOT NULL",
            [$userId]
        );
        $stats['due_this_month'] = $result['count'];
        
        // Pending reminders
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count
             FROM reminders r
             JOIN pets p ON r.pet_id = p.id
             WHERE p.user_id = ? AND r.status = 'pending'",
            [$userId]
        );
        $stats['pending_reminders'] = $result['count'];
        
        return $stats;
    }
    
    /**
     * Get vaccination calendar data
     */
    public function getVaccinationCalendar($userId, $year = null, $month = null) {
        if (!$year) $year = date('Y');
        if (!$month) $month = date('m');
        
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        
        return $this->db->fetchAll(
            "SELECT vr.*, p.name as pet_name, p.species, vt.name as vaccine_type_name,
                    DAY(vr.next_due_date) as day_of_month,
                    CASE 
                        WHEN vr.next_due_date < CURDATE() THEN 'overdue'
                        WHEN vr.next_due_date = CURDATE() THEN 'due_today'
                        WHEN vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
                        ELSE 'upcoming'
                    END as status
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN ? AND ?
             AND vr.next_due_date IS NOT NULL
             ORDER BY vr.next_due_date ASC",
            [$userId, $startDate, $endDate]
        );
    }
    
    /**
     * Send email reminder (placeholder for future implementation)
     */
    public function sendEmailReminder($userId, $reminderId) {
        // This is a placeholder for email functionality
        // In a real implementation, you would integrate with an email service
        
        $reminder = $this->db->fetch(
            "SELECT r.*, p.name as pet_name, p.species, vt.name as vaccine_type_name, u.email, u.first_name
             FROM reminders r
             JOIN pets p ON r.pet_id = p.id
             JOIN users u ON p.user_id = u.id
             LEFT JOIN vaccine_types vt ON r.vaccine_type_id = vt.id
             WHERE r.id = ? AND u.id = ?",
            [$reminderId, $userId]
        );
        
        if (!$reminder) {
            throw new Exception("Reminder not found");
        }
        
        // Email content
        $subject = "Vaccination Reminder for " . $reminder['pet_name'];
        $message = "Dear " . $reminder['first_name'] . ",\n\n";
        $message .= "This is a reminder that " . $reminder['pet_name'] . " (" . $reminder['species'] . ") ";
        $message .= "is due for a " . $reminder['vaccine_type_name'] . " vaccination on " . date('M d, Y', strtotime($reminder['reminder_date'])) . ".\n\n";
        $message .= "Please contact your veterinarian to schedule an appointment.\n\n";
        $message .= "Best regards,\n";
        $message .= APP_NAME;
        
        // Log the reminder (in a real implementation, you would send the actual email)
        error_log("Email reminder would be sent to: " . $reminder['email']);
        error_log("Subject: " . $subject);
        error_log("Message: " . $message);
        
        // Mark reminder as sent
        $this->markReminderSent($reminderId);
        
        return true;
    }
    
    /**
     * Auto-create reminders for all users (for cron job)
     */
    public function autoCreateReminders($daysAhead = 30) {
        $users = $this->db->fetchAll("SELECT id FROM users");
        $totalReminders = 0;
        
        foreach ($users as $user) {
            $reminders = $this->createReminders($user['id'], $daysAhead);
            $totalReminders += $reminders;
        }
        
        return $totalReminders;
    }
}
?>

