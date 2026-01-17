<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg fade-in">
            <div class="card-header text-center">
                <h4><i class="fas fa-sign-in-alt"></i>Login to Your Account</h4>
            </div>
            <div class="card-body">
                <form id="loginForm">
                    <div class="mb-4">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i>Email Address
                        </label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i>Password
                        </label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <div class="mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">
                                Remember me
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-primary btn-lg" id="loginBtn">
                            <i class="fas fa-sign-in-alt"></i>Login
                        </button>
                    </div>
                </form>
                
                <div class="text-center">
                    <p class="mb-3">Don't have an account?</p>
                    <a href="index.php?page=register" class="btn btn-outline-primary">
                        <i class="fas fa-user-plus"></i>Create Account
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Demo Credentials -->
        <div class="card mt-6 bg-light">
            <div class="card-body">
                <h6 class="card-title mb-3">
                    <i class="fas fa-info-circle"></i>Demo Credentials
                </h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white rounded border">
                            <strong class="text-primary">Admin Account</strong><br>
                            <small class="text-muted">
                                Email: admin@library.com<br>
                                Password: admin123
                            </small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 bg-white rounded border">
                            <strong class="text-success">User Account</strong><br>
                            <small class="text-muted">
                                Email: john@example.com<br>
                                Password: password123
                            </small>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <button class="btn btn-sm btn-outline-primary" onclick="fillDemoAdmin()">
                        <i class="fas fa-user-shield"></i>Fill Admin
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" onclick="fillDemoUser()">
                        <i class="fas fa-user"></i>Fill User
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemoAdmin() {
    $('#email').val('admin@library.com');
    $('#password').val('admin123');
}

function fillDemoUser() {
    $('#email').val('john@example.com');
    $('#password').val('password123');
}
</script>

