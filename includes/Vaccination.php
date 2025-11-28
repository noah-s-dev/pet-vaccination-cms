<?php
/**
 * Vaccination Management Class
 * Pet Vaccination Log CMS
 */

class Vaccination {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Get all vaccination records for a pet
     */
    public function getPetVaccinations($petId, $userId = null) {
        $sql = "SELECT vr.*, vt.name as vaccine_type_name, vt.frequency_months, p.name as pet_name
                FROM vaccination_records vr
                LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
                LEFT JOIN pets p ON vr.pet_id = p.id
                WHERE vr.pet_id = ?";
        $params = [$petId];
        
        // If user ID is provided, ensure the pet belongs to the user
        if ($userId !== null) {
            $sql .= " AND p.user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY vr.date_administered DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get all vaccination records for a user
     */
    public function getUserVaccinations($userId, $limit = null) {
        $sql = "SELECT vr.*, vt.name as vaccine_type_name, vt.frequency_months, p.name as pet_name, p.species
                FROM vaccination_records vr
                LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
                LEFT JOIN pets p ON vr.pet_id = p.id
                WHERE p.user_id = ?
                ORDER BY vr.date_administered DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        return $this->db->fetchAll($sql, [$userId]);
    }
    
    /**
     * Get a specific vaccination record
     */
    public function getVaccinationById($vaccinationId, $userId = null) {
        $sql = "SELECT vr.*, vt.name as vaccine_type_name, vt.frequency_months, p.name as pet_name, p.user_id
                FROM vaccination_records vr
                LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
                LEFT JOIN pets p ON vr.pet_id = p.id
                WHERE vr.id = ?";
        $params = [$vaccinationId];
        
        if ($userId !== null) {
            $sql .= " AND p.user_id = ?";
            $params[] = $userId;
        }
        
        return $this->db->fetch($sql, $params);
    }
    
    /**
     * Add a new vaccination record
     */
    public function addVaccination($data, $userId) {
        try {
            // Validate required fields
            if (empty($data['pet_id']) || empty($data['vaccine_name']) || empty($data['date_administered'])) {
                throw new Exception("Pet, vaccine name, and date administered are required");
            }
            
            // Verify pet belongs to user
            $pet = $this->db->fetch(
                "SELECT id FROM pets WHERE id = ? AND user_id = ?",
                [$data['pet_id'], $userId]
            );
            
            if (!$pet) {
                throw new Exception("Pet not found or access denied");
            }
            
            // Prepare data
            $petId = intval($data['pet_id']);
            $vaccineTypeId = !empty($data['vaccine_type_id']) ? intval($data['vaccine_type_id']) : null;
            $vaccineName = trim($data['vaccine_name']);
            $dateAdministered = $data['date_administered'];
            $nextDueDate = !empty($data['next_due_date']) ? $data['next_due_date'] : null;
            $veterinarianName = trim($data['veterinarian_name'] ?? '');
            $veterinarianClinic = trim($data['veterinarian_clinic'] ?? '');
            $batchNumber = trim($data['batch_number'] ?? '');
            $notes = trim($data['notes'] ?? '');
            
            // Auto-calculate next due date if not provided and vaccine type is selected
            if (!$nextDueDate && $vaccineTypeId) {
                $vaccineType = $this->db->fetch(
                    "SELECT frequency_months FROM vaccine_types WHERE id = ?",
                    [$vaccineTypeId]
                );
                
                if ($vaccineType && $vaccineType['frequency_months']) {
                    $nextDueDate = date('Y-m-d', strtotime($dateAdministered . ' + ' . $vaccineType['frequency_months'] . ' months'));
                }
            }
            
            // Insert vaccination record
            $vaccinationId = $this->db->insert(
                "INSERT INTO vaccination_records (pet_id, vaccine_type_id, vaccine_name, date_administered, next_due_date, veterinarian_name, veterinarian_clinic, batch_number, notes) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$petId, $vaccineTypeId, $vaccineName, $dateAdministered, $nextDueDate, $veterinarianName, $veterinarianClinic, $batchNumber, $notes]
            );
            
            return $vaccinationId;
            
        } catch (Exception $e) {
            throw new Exception("Failed to add vaccination record: " . $e->getMessage());
        }
    }
    
    /**
     * Update a vaccination record
     */
    public function updateVaccination($vaccinationId, $data, $userId) {
        try {
            // Verify vaccination belongs to user
            $vaccination = $this->getVaccinationById($vaccinationId, $userId);
            if (!$vaccination) {
                throw new Exception("Vaccination record not found or access denied");
            }
            
            // Validate required fields
            if (empty($data['vaccine_name']) || empty($data['date_administered'])) {
                throw new Exception("Vaccine name and date administered are required");
            }
            
            // Prepare data
            $vaccineTypeId = !empty($data['vaccine_type_id']) ? intval($data['vaccine_type_id']) : null;
            $vaccineName = trim($data['vaccine_name']);
            $dateAdministered = $data['date_administered'];
            $nextDueDate = !empty($data['next_due_date']) ? $data['next_due_date'] : null;
            $veterinarianName = trim($data['veterinarian_name'] ?? '');
            $veterinarianClinic = trim($data['veterinarian_clinic'] ?? '');
            $batchNumber = trim($data['batch_number'] ?? '');
            $notes = trim($data['notes'] ?? '');
            
            // Auto-calculate next due date if not provided and vaccine type is selected
            if (!$nextDueDate && $vaccineTypeId) {
                $vaccineType = $this->db->fetch(
                    "SELECT frequency_months FROM vaccine_types WHERE id = ?",
                    [$vaccineTypeId]
                );
                
                if ($vaccineType && $vaccineType['frequency_months']) {
                    $nextDueDate = date('Y-m-d', strtotime($dateAdministered . ' + ' . $vaccineType['frequency_months'] . ' months'));
                }
            }
            
            // Update vaccination record
            $affected = $this->db->execute(
                "UPDATE vaccination_records SET vaccine_type_id = ?, vaccine_name = ?, date_administered = ?, next_due_date = ?, veterinarian_name = ?, veterinarian_clinic = ?, batch_number = ?, notes = ? 
                 WHERE id = ?",
                [$vaccineTypeId, $vaccineName, $dateAdministered, $nextDueDate, $veterinarianName, $veterinarianClinic, $batchNumber, $notes, $vaccinationId]
            );
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Failed to update vaccination record: " . $e->getMessage());
        }
    }
    
    /**
     * Delete a vaccination record
     */
    public function deleteVaccination($vaccinationId, $userId) {
        try {
            // Verify vaccination belongs to user
            $vaccination = $this->getVaccinationById($vaccinationId, $userId);
            if (!$vaccination) {
                throw new Exception("Vaccination record not found or access denied");
            }
            
            // Delete vaccination record
            $affected = $this->db->execute(
                "DELETE FROM vaccination_records WHERE id = ?",
                [$vaccinationId]
            );
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Failed to delete vaccination record: " . $e->getMessage());
        }
    }
    
    /**
     * Get all vaccine types
     */
    public function getVaccineTypes($species = null) {
        $sql = "SELECT * FROM vaccine_types";
        $params = [];
        
        if ($species) {
            $sql .= " WHERE species = ?";
            $params[] = $species;
        }
        
        $sql .= " ORDER BY species ASC, name ASC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get upcoming vaccinations for a user
     */
    public function getUpcomingVaccinations($userId, $days = 30) {
        $futureDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return $this->db->fetchAll(
            "SELECT vr.*, vt.name as vaccine_type_name, p.name as pet_name, p.species,
                    DATEDIFF(vr.next_due_date, CURDATE()) as days_until_due
             FROM vaccination_records vr
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             LEFT JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND ?
             ORDER BY vr.next_due_date ASC",
            [$userId, $futureDate]
        );
    }
    
    /**
     * Get overdue vaccinations for a user
     */
    public function getOverdueVaccinations($userId) {
        return $this->db->fetchAll(
            "SELECT vr.*, vt.name as vaccine_type_name, p.name as pet_name, p.species,
                    DATEDIFF(CURDATE(), vr.next_due_date) as days_overdue
             FROM vaccination_records vr
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             LEFT JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? 
             AND vr.next_due_date < CURDATE()
             ORDER BY vr.next_due_date ASC",
            [$userId]
        );
    }
    
    /**
     * Get vaccination statistics for a user
     */
    public function getVaccinationStats($userId) {
        $stats = [];
        
        // Total vaccinations
        $result = $this->db->fetch(
            "SELECT COUNT(*) as total 
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ?",
            [$userId]
        );
        $stats['total_vaccinations'] = $result['total'];
        
        // Vaccinations this year
        $result = $this->db->fetch(
            "SELECT COUNT(*) as total 
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? AND YEAR(vr.date_administered) = YEAR(CURDATE())",
            [$userId]
        );
        $stats['this_year'] = $result['total'];
        
        // Upcoming vaccinations (next 30 days)
        $result = $this->db->fetch(
            "SELECT COUNT(*) as total 
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
            [$userId]
        );
        $stats['upcoming'] = $result['total'];
        
        // Overdue vaccinations
        $result = $this->db->fetch(
            "SELECT COUNT(*) as total 
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? AND vr.next_due_date < CURDATE()",
            [$userId]
        );
        $stats['overdue'] = $result['total'];
        
        return $stats;
    }
    
    /**
     * Get vaccination history for a specific vaccine type and pet
     */
    public function getVaccineHistory($petId, $vaccineTypeId, $userId) {
        return $this->db->fetchAll(
            "SELECT vr.*, vt.name as vaccine_type_name
             FROM vaccination_records vr
             LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
             LEFT JOIN pets p ON vr.pet_id = p.id
             WHERE vr.pet_id = ? AND vr.vaccine_type_id = ? AND p.user_id = ?
             ORDER BY vr.date_administered DESC",
            [$petId, $vaccineTypeId, $userId]
        );
    }
}
?>

