<?php
$pageTitle = 'Register';

// Redirect if already logged in
if ($isLoggedIn) {
    header('Location: index.php?page=dashboard');
    exit;
}

// Initialize Auth for CSRF token
if (!isset($auth)) {
    require_once 'includes/Auth.php';
    $auth = new Auth();
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header text-center">
                <h2 class="card-title">Create Account</h2>
                <p class="text-muted mb-0">Join us to track your pet's health</p>
            </div>
            <div class="card-body">
                <form action="includes/register_handler.php" method="POST" id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                        <div class="form-text">Choose a unique username (3-20 characters)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="user_type" class="form-label">Account Type</label>
                        <select class="form-control form-select" id="user_type" name="user_type" required>
                            <option value="owner">Pet Owner</option>
                            <option value="veterinarian">Veterinarian</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Minimum 6 characters</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-success btn-lg w-100">Create Account</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <p class="mb-0">Already have an account? <a href="index.php?page=login" class="text-primary">Sign in here</a></p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const email = document.getElementById('email').value;
    const username = document.getElementById('username').value.trim();
    
    // Validate password length
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long.');
        return false;
    }
    
    // Validate password match
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match.');
        return false;
    }
    
    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Please enter a valid email address.');
        return false;
    }
    
    // Validate username length
    if (username.length < 3 || username.length > 20) {
        e.preventDefault();
        alert('Username must be between 3 and 20 characters.');
        return false;
    }
});
</script>

