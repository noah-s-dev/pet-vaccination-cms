<?php
/**
 * Authentication Class
 * Pet Vaccination Log CMS
 */

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Register a new user
     */
    public function register($username, $email, $password, $firstName, $lastName, $userType = 'owner') {
        try {
            // Validate input
            if (empty($username) || empty($email) || empty($password) || empty($firstName) || empty($lastName)) {
                throw new Exception("All fields are required");
            }
            
            if (strlen($password) < 6) {
                throw new Exception("Password must be at least 6 characters long");
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }
            
            // Check if username or email already exists
            $existingUser = $this->db->fetch(
                "SELECT id FROM users WHERE username = ? OR email = ?",
                [$username, $email]
            );
            
            if ($existingUser) {
                throw new Exception("Username or email already exists");
            }
            
            // Hash password
            $passwordHash = password_hash($password, HASH_ALGO);
            
            // Insert new user
            $userId = $this->db->insert(
                "INSERT INTO users (username, email, password_hash, first_name, last_name, user_type) VALUES (?, ?, ?, ?, ?, ?)",
                [$username, $email, $passwordHash, $firstName, $lastName, $userType]
            );
            
            return $userId;
            
        } catch (Exception $e) {
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        try {
            if (empty($username) || empty($password)) {
                throw new Exception("Username and password are required");
            }
            
            // Get user by username or email
            $user = $this->db->fetch(
                "SELECT * FROM users WHERE username = ? OR email = ?",
                [$username, $username]
            );
            
            if (!$user) {
                throw new Exception("Invalid username or password");
            }
            
            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                throw new Exception("Invalid username or password");
            }
            
            // Start session
            $this->startSession($user);
            
            return $user;
            
        } catch (Exception $e) {
            throw new Exception("Login failed: " . $e->getMessage());
        }
    }
    
    /**
     * Start user session
     */
    private function startSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['login_time'] = time();
        
        // Regenerate session ID for security
        session_regenerate_id(true);
    }
    
    /**
     * Logout user
     */
    public function logout() {
        // Clear session data
        $_SESSION = array();
        
        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && $this->isSessionValid();
    }
    
    /**
     * Check if session is valid (not expired)
     */
    private function isSessionValid() {
        if (!isset($_SESSION['login_time'])) {
            return false;
        }
        
        // Check session timeout
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }
        
        // Update login time
        $_SESSION['login_time'] = time();
        return true;
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return $this->db->fetch(
            "SELECT * FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $firstName, $lastName, $email) {
        try {
            if (empty($firstName) || empty($lastName) || empty($email)) {
                throw new Exception("All fields are required");
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }
            
            // Check if email is already used by another user
            $existingUser = $this->db->fetch(
                "SELECT id FROM users WHERE email = ? AND id != ?",
                [$email, $userId]
            );
            
            if ($existingUser) {
                throw new Exception("Email already exists");
            }
            
            // Update user
            $affected = $this->db->execute(
                "UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?",
                [$firstName, $lastName, $email, $userId]
            );
            
            if ($affected > 0) {
                // Update session data
                $_SESSION['first_name'] = $firstName;
                $_SESSION['last_name'] = $lastName;
                $_SESSION['email'] = $email;
            }
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Profile update failed: " . $e->getMessage());
        }
    }
    
    /**
     * Change user password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            if (empty($currentPassword) || empty($newPassword)) {
                throw new Exception("Current and new passwords are required");
            }
            
            if (strlen($newPassword) < 6) {
                throw new Exception("New password must be at least 6 characters long");
            }
            
            // Get current user
            $user = $this->db->fetch(
                "SELECT password_hash FROM users WHERE id = ?",
                [$userId]
            );
            
            if (!$user) {
                throw new Exception("User not found");
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                throw new Exception("Current password is incorrect");
            }
            
            // Hash new password
            $newPasswordHash = password_hash($newPassword, HASH_ALGO);
            
            // Update password
            $affected = $this->db->execute(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [$newPasswordHash, $userId]
            );
            
            return $affected > 0;
            
        } catch (Exception $e) {
            throw new Exception("Password change failed: " . $e->getMessage());
        }
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
?>

