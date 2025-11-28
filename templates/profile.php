<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userId = $_SESSION['user_id'];
$db = new Database();
$action = $_GET['action'] ?? 'view';
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'update') {
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        // Validate input
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $error = 'First name, last name, and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if email is already taken by another user
            $existingUser = $db->fetchAll("SELECT id FROM users WHERE email = ? AND id != ?", [$email, $userId]);
            if (!empty($existingUser)) {
                $error = 'This email address is already in use by another account.';
            } else {
                // Update basic profile information
                $result = $db->execute("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?", 
                                   [$firstName, $lastName, $email, $userId]);
                
                if ($result) {
                    $message = 'Profile updated successfully!';
                    
                    // Update session data
                    $_SESSION['user_first_name'] = $firstName;
                    $_SESSION['user_last_name'] = $lastName;
                    $_SESSION['user_email'] = $email;
                } else {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        }
        
        // Handle password change if requested
        if (!empty($currentPassword) && !empty($newPassword) && !empty($confirmPassword)) {
            if ($newPassword !== $confirmPassword) {
                $error = 'New password and confirmation password do not match.';
            } elseif (strlen($newPassword) < 6) {
                $error = 'New password must be at least 6 characters long.';
            } else {
                // Verify current password
                $user = $db->fetchAll("SELECT password_hash FROM users WHERE id = ?", [$userId]);
                if (!empty($user) && password_verify($currentPassword, $user[0]['password_hash'])) {
                    // Hash new password and update
                    $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $result = $db->execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newPasswordHash, $userId]);
                    
                    if ($result) {
                        $message = 'Profile and password updated successfully!';
                    } else {
                        $error = 'Profile updated but password change failed. Please try again.';
                    }
                } else {
                    $error = 'Current password is incorrect.';
                }
            }
        }
    }
}

// Get current user data
$user = $db->fetchAll("SELECT username, email, first_name, last_name, user_type, created_at FROM users WHERE id = ?", [$userId]);
$userData = $user[0] ?? [];

// Get user's pets count
$petsCount = $db->fetchAll("SELECT COUNT(*) as count FROM pets WHERE user_id = ?", [$userId]);
$petsCount = $petsCount[0]['count'] ?? 0;

// Get user's vaccination records count
$vaccinationsCount = $db->fetchAll("
    SELECT COUNT(*) as count 
    FROM vaccination_records vr 
    JOIN pets p ON vr.pet_id = p.id 
    WHERE p.user_id = ?
", [$userId]);
$vaccinationsCount = $vaccinationsCount[0]['count'] ?? 0;

// Get upcoming reminders count
$upcomingRemindersCount = $db->fetchAll("
    SELECT COUNT(*) as count 
    FROM reminders r 
    JOIN pets p ON r.pet_id = p.id 
    WHERE p.user_id = ? AND r.status = 'pending' AND r.reminder_date >= CURDATE()
", [$userId]);
$upcomingRemindersCount = $upcomingRemindersCount[0]['count'] ?? 0;

// Get overdue reminders count
$overdueRemindersCount = $db->fetchAll("
    SELECT COUNT(*) as count 
    FROM reminders r 
    JOIN pets p ON r.pet_id = p.id 
    WHERE p.user_id = ? AND r.status = 'pending' AND r.reminder_date < CURDATE()
", [$userId]);
$overdueRemindersCount = $overdueRemindersCount[0]['count'] ?? 0;
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h2><i class="fas fa-user"></i> User Profile</h2>
            <p class="text-muted">Manage your account information and preferences</p>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Overview -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Profile Overview</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle text-primary" style="font-size: 4rem;"></i>
                    </div>
                    <h5><?= htmlspecialchars($userData['first_name'] . ' ' . $userData['last_name']) ?></h5>
                    <p class="text-muted mb-2">@<?= htmlspecialchars($userData['username']) ?></p>
                    <span class="badge badge-info"><?= ucfirst(htmlspecialchars($userData['user_type'])) ?></span>
                    
                    <hr>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <h6 class="text-primary"><?= $petsCount ?></h6>
                            <small class="text-muted">Pets</small>
                        </div>
                        <div class="col-6">
                            <h6 class="text-success"><?= $vaccinationsCount ?></h6>
                            <small class="text-muted">Records</small>
                        </div>
                    </div>
                    
                    <div class="row text-center mt-2">
                        <div class="col-6">
                            <h6 class="text-warning"><?= $upcomingRemindersCount ?></h6>
                            <small class="text-muted">Upcoming</small>
                        </div>
                        <div class="col-6">
                            <h6 class="text-danger"><?= $overdueRemindersCount ?></h6>
                            <small class="text-muted">Overdue</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">Account Information</h6>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>Member since:</strong></p>
                    <p class="text-muted"><?= date('F j, Y', strtotime($userData['created_at'])) ?></p>
                    
                    <p class="mb-1"><strong>Last login:</strong></p>
                    <p class="text-muted"><?= isset($_SESSION['last_login']) ? date('F j, Y g:i A', strtotime($_SESSION['last_login'])) : 'Not available' ?></p>
                </div>
            </div>
        </div>

        <!-- Profile Edit Form -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Edit Profile</h6>
                </div>
                <div class="card-body">
                    <form action="index.php?page=profile&action=update" method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="first_name">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?= htmlspecialchars($userData['first_name'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="last_name">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?= htmlspecialchars($userData['last_name'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" class="form-control" id="username" 
                                           value="<?= htmlspecialchars($userData['username'] ?? '') ?>" readonly>
                                    <small class="text-muted">Username cannot be changed</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($userData['email'] ?? '') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        <h6>Change Password (Optional)</h6>
                        <p class="text-muted">Leave blank if you don't want to change your password</p>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" 
                                           minlength="6">
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Profile
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Account Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">Account Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <button class="btn btn-outline-warning btn-block mb-2" onclick="exportData()">
                                <i class="fas fa-download"></i> Export My Data
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button class="btn btn-outline-danger btn-block mb-2" onclick="deleteAccount()">
                                <i class="fas fa-trash"></i> Delete Account
                            </button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <a href="index.php?page=logout" class="btn btn-outline-secondary btn-block">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportData() {
    if (confirm('This will export all your pet and vaccination data. Continue?')) {
        // TODO: Implement data export functionality
        alert('Data export functionality coming soon!');
    }
}

function deleteAccount() {
    if (confirm('Are you sure you want to delete your account? This action cannot be undone and will permanently remove all your data.')) {
        if (confirm('This will delete ALL your data including pets, vaccinations, and reminders. Are you absolutely sure?')) {
            // TODO: Implement account deletion
            alert('Account deletion functionality coming soon!');
        }
    }
}
</script>
