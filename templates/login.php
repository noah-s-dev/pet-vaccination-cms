<?php
$pageTitle = 'Login';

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
                <h2 class="card-title">Welcome Back</h2>
                <p class="text-muted mb-0">Sign in to your account</p>
            </div>
            <div class="card-body">
                <form action="includes/login_handler.php" method="POST" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username or Email</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-primary btn-lg w-100">Sign In</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <p class="mb-0">Don't have an account? <a href="index.php?page=register" class="text-primary">Sign up here</a></p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    
    if (!username || !password) {
        e.preventDefault();
        alert('Please fill in all fields.');
        return false;
    }
});
</script>

