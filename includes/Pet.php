<?php
/**
 * Pet Management Class
 * Pet Vaccination Log CMS
 */

class Pet {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Get all pets for a user
     */
    public function getUserPets($userId) {
        return $this->db->fetchAll(
            "SELECT * FROM pets WHERE user_id = ? ORDER BY name ASC",
            [$userId]
        );
    }
    
    /**
     * Get a specific pet by ID
     */
    public function getPetById($petId, $userId = null) {
        $sql = "SELECT * FROM pets WHERE id = ?";
        $params = [$petId];
        
        // If user ID is provided, ensure the pet belongs to the user
        if ($userId !== null) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        return $this->db->fetch($sql, $params);
    }
    
    /**
     * Add a new pet
     */
    public function addPet($userId, $data) {
        try {
            // Validate required fields
            if (empty($data['name']) || empty($data['species'])) {
                throw new Exception("Pet name and species are required");
            }
            
            // Prepare data
            $name = trim($data['name']);
            $species = trim($data['species']);
            $breed = trim($data['breed'] ?? '');
            $dateOfBirth = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
            $gender = $data['gender'] ?? 'unknown';
            $weight = !empty($data['weight']) ? floatval($data['weight']) : null;
            $color = trim($data['color'] ?? '');
            $microchipNumber = trim($data['microchip_number'] ?? '');
            $notes = trim($data['notes'] ?? '');
            $photoFilename = $data['photo_filename'] ?? null;
            
            // Insert pet
            $petId = $this->db->insert(
                "INSERT INTO pets (user_id, name, species, breed, date_of_birth, gender, weight, color, microchip_number, photo_filename, notes) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$userId, $name, $species, $breed, $dateOfBirth, $gender, $weight, $color, $microchipNumber, $photoFilename, $notes]
            );
            
            return $petId;
            
        } catch (Exception $e) {
            throw new Exception("Failed to add pet: " . $e->getMessage());
        }
    }
    
    /**
     * Update a pet
     */
    public function updatePet($petId, $userId, $data) {
        try {
            // Verify pet belongs to user
            $pet = $this->getPetById($petId, $userId);
            if (!$pet) {
                throw new Exception("Pet not found or access denied");
            }
            
            // Validate required fields
            if (empty($data['name']) || empty($data['species'])) {
                throw new Exception("Pet name and species are required");
            }
            
            // Prepare data
            $name = trim($data['name']);
            $species = trim($data['species']);
            $breed = trim($data['breed'] ?? '');
            $dateOfBirth = !empty($data['date_of_birth']) ? $data['date_of_birth'] : null;
            $gender = $data['gender'] ?? 'unknown';
            $weight = !empty($data['weight']) ? floatval($data['weight']) : null;
            $color = trim($data['color'] ?? '');
            $microchipNumber = trim($data['microchip_number'] ?? '');
            $notes = trim($data['notes'] ?? '');
            
            // Handle photo update
            $photoFilename = $pet['photo_filename']; // Keep existing photo by default
            if (isset($data['photo_filename'])) {
                $photoFilename = $data['photo_filename'];
            }
            
            // Update pet
            $affected = $this->db->execute(
                "UPDATE pets SET name = ?, species = ?, breed = ?, date_of_birth = ?, gender = ?, weight = ?, color = ?, microchip_number = ?, photo_filename = ?, notes = ? 
                 WHERE id = ? AND user_id = ?",
                [$name, $species, $breed, $dateOfBirth, $gender, $weight, $color, $microchipNumber, $photoFilename, $notes, $petId, $userId]
            );
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Failed to update pet: " . $e->getMessage());
        }
    }
    
    /**
     * Delete a pet
     */
    public function deletePet($petId, $userId) {
        try {
            // Verify pet belongs to user
            $pet = $this->getPetById($petId, $userId);
            if (!$pet) {
                throw new Exception("Pet not found or access denied");
            }
            
            // Delete associated photo file if exists
            if ($pet['photo_filename']) {
                $photoPath = UPLOAD_PATH . $pet['photo_filename'];
                if (file_exists($photoPath)) {
                    unlink($photoPath);
                }
            }
            
            // Delete pet (cascade will handle related records)
            $affected = $this->db->execute(
                "DELETE FROM pets WHERE id = ? AND user_id = ?",
                [$petId, $userId]
            );
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Failed to delete pet: " . $e->getMessage());
        }
    }
    
    /**
     * Upload pet photo
     */
    public function uploadPhoto($file) {
        try {
            // Check if file was uploaded
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("No file uploaded or upload error");
            }
            
            // Validate file size
            if ($file['size'] > MAX_FILE_SIZE) {
                throw new Exception("File size exceeds maximum allowed size");
            }
            
            // Validate file type
            $fileInfo = pathinfo($file['name']);
            $extension = strtolower($fileInfo['extension']);
            
            if (!in_array($extension, ALLOWED_IMAGE_TYPES)) {
                throw new Exception("Invalid file type. Allowed types: " . implode(', ', ALLOWED_IMAGE_TYPES));
            }
            
            // Generate unique filename
            $filename = uniqid('pet_') . '.' . $extension;
            $uploadPath = UPLOAD_PATH . $filename;
            
            // Create upload directory if it doesn't exist
            if (!is_dir(UPLOAD_PATH)) {
                mkdir(UPLOAD_PATH, 0755, true);
            }
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                throw new Exception("Failed to move uploaded file");
            }
            
            return $filename;
            
        } catch (Exception $e) {
            throw new Exception("Photo upload failed: " . $e->getMessage());
        }
    }
    
    /**
     * Delete photo file
     */
    public function deletePhoto($filename) {
        if ($filename) {
            $photoPath = UPLOAD_PATH . $filename;
            if (file_exists($photoPath)) {
                return unlink($photoPath);
            }
        }
        return true;
    }
    
    /**
     * Get pet age in years
     */
    public function getPetAge($dateOfBirth) {
        if (!$dateOfBirth) {
            return null;
        }
        
        $birthDate = new DateTime($dateOfBirth);
        $currentDate = new DateTime();
        $age = $currentDate->diff($birthDate);
        
        return $age->y;
    }
    
    /**
     * Get pets with upcoming vaccinations
     */
    public function getPetsWithUpcomingVaccinations($userId, $days = 30) {
        $futureDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return $this->db->fetchAll(
            "SELECT DISTINCT p.*, COUNT(vr.id) as upcoming_count
             FROM pets p
             LEFT JOIN vaccination_records vr ON p.id = vr.pet_id
             WHERE p.user_id = ? 
             AND vr.next_due_date BETWEEN CURDATE() AND ?
             GROUP BY p.id
             ORDER BY p.name ASC",
            [$userId, $futureDate]
        );
    }
    
    /**
     * Get pets with overdue vaccinations
     */
    public function getPetsWithOverdueVaccinations($userId) {
        return $this->db->fetchAll(
            "SELECT DISTINCT p.*, COUNT(vr.id) as overdue_count
             FROM pets p
             LEFT JOIN vaccination_records vr ON p.id = vr.pet_id
             WHERE p.user_id = ? 
             AND vr.next_due_date < CURDATE()
             GROUP BY p.id
             ORDER BY p.name ASC",
            [$userId]
        );
    }
    
    /**
     * Get pet statistics
     */
    public function getPetStats($userId) {
        $stats = [];
        
        // Total pets
        $result = $this->db->fetch(
            "SELECT COUNT(*) as total FROM pets WHERE user_id = ?",
            [$userId]
        );
        $stats['total_pets'] = $result['total'];
        
        // Pets by species
        $stats['by_species'] = $this->db->fetchAll(
            "SELECT species, COUNT(*) as count FROM pets WHERE user_id = ? GROUP BY species ORDER BY count DESC",
            [$userId]
        );
        
        // Upcoming vaccinations
        $result = $this->db->fetch(
            "SELECT COUNT(DISTINCT vr.pet_id) as count
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? AND vr.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
            [$userId]
        );
        $stats['upcoming_vaccinations'] = $result['count'];
        
        // Overdue vaccinations
        $result = $this->db->fetch(
            "SELECT COUNT(DISTINCT vr.pet_id) as count
             FROM vaccination_records vr
             JOIN pets p ON vr.pet_id = p.id
             WHERE p.user_id = ? AND vr.next_due_date < CURDATE()",
            [$userId]
        );
        $stats['overdue_vaccinations'] = $result['count'];
        
        return $stats;
    }
}
?>

