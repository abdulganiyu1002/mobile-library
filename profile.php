<?php
// Get user profile data
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = $current_user['id'];
    
    // Get user details
    $user_query = "SELECT * FROM users WHERE id = :user_id";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':user_id', $user_id);
    $user_stmt->execute();
    $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user statistics
    $stats_query = "SELECT 
        COUNT(*) as total_borrowings,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as active_borrowings,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as completed_borrowings
        FROM borrowings WHERE user_id = :user_id";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->bindParam(':user_id', $user_id);
    $stats_stmt->execute();
    $user_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    $db = null;
} catch (Exception $e) {
    $error_message = "Error loading profile data: " . $e->getMessage();
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user-edit me-2"></i>My Profile</h2>
        </div>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
</div>
<?php else: ?>

<div class="row">
    <!-- Profile Information -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user me-2"></i>Profile Information</h5>
            </div>
            <div class="card-body">
                <form id="profileForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">
                                <i class="fas fa-user me-1"></i>Full Name *
                            </label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-1"></i>Email Address *
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                <i class="fas fa-phone me-1"></i>Phone Number
                            </label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($user_data['phone']); ?>">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="address" class="form-label">
                                <i class="fas fa-map-marker-alt me-1"></i>Address
                            </label>
                            <input type="text" class="form-control" id="address" name="address" 
                                   value="<?php echo htmlspecialchars($user_data['address']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-calendar me-1"></i>Member Since
                        </label>
                        <input type="text" class="form-control" 
                               value="<?php echo date('F j, Y', strtotime($user_data['created_at'])); ?>" readonly>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="updateProfileBtn">
                            <i class="fas fa-save me-1"></i>Update Profile
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="location.reload()">
                            <i class="fas fa-undo me-1"></i>Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
            </div>
            <div class="card-body">
                <form id="passwordForm">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="currentPassword" class="form-label">Current Password *</label>
                            <input type="password" class="form-control" id="currentPassword" name="currentPassword" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="newPassword" class="form-label">New Password *</label>
                            <input type="password" class="form-control" id="newPassword" name="newPassword" required minlength="6">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="confirmNewPassword" class="form-label">Confirm New Password *</label>
                            <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" required minlength="6">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-warning" id="changePasswordBtn">
                        <i class="fas fa-key me-1"></i>Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Profile Statistics -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-chart-bar me-2"></i>My Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-12 mb-3">
                        <div class="bg-gradient-primary text-white rounded p-3">
                            <div class="h3 mb-0"><?php echo number_format($user_stats['total_borrowings']); ?></div>
                            <small>Total Books Borrowed</small>
                        </div>
                    </div>
                    
                    <div class="col-6 mb-3">
                        <div class="bg-gradient-warning text-white rounded p-3">
                            <div class="h4 mb-0"><?php echo number_format($user_stats['active_borrowings']); ?></div>
                            <small>Currently Reading</small>
                        </div>
                    </div>
                    
                    <div class="col-6 mb-3">
                        <div class="bg-gradient-success text-white rounded p-3">
                            <div class="h4 mb-0"><?php echo number_format($user_stats['completed_borrowings']); ?></div>
                            <small>Books Completed</small>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="index.php?page=my-borrowings" class="btn btn-outline-primary">
                        <i class="fas fa-book-reader me-1"></i>View My Borrowings
                    </a>
                    <a href="index.php?page=browse-books" class="btn btn-outline-success">
                        <i class="fas fa-search me-1"></i>Browse Books
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Account Information -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i>Account Information</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                        <span><i class="fas fa-user-tag me-2"></i>Account Type</span>
                        <span class="badge bg-primary">
                            <?php echo $user_data['is_admin'] ? 'Administrator' : 'Regular User'; ?>
                        </span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                        <span><i class="fas fa-calendar-alt me-2"></i>Member Since</span>
                        <span><?php echo date('M Y', strtotime($user_data['created_at'])); ?></span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                        <span><i class="fas fa-clock me-2"></i>Last Updated</span>
                        <span><?php echo date('M j, Y', strtotime($user_data['updated_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<script>
// Handle profile form submission
$('#profileForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = {
        name: $('#name').val(),
        email: $('#email').val(),
        phone: $('#phone').val(),
        address: $('#address').val()
    };
    
    const submitBtn = $('#updateProfileBtn');
    const originalText = submitBtn.html();
    
    submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Updating...').prop('disabled', true);
    
    $.ajax({
        url: 'api/users/profile',
        method: 'PUT',
        contentType: 'application/json',
        data: JSON.stringify(formData)
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Profile updated successfully!');
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Failed to update profile');
    })
    .always(function() {
        submitBtn.html(originalText).prop('disabled', false);
    });
});

// Handle password form submission
$('#passwordForm').on('submit', function(e) {
    e.preventDefault();
    
    const newPassword = $('#newPassword').val();
    const confirmPassword = $('#confirmNewPassword').val();
    
    if (newPassword !== confirmPassword) {
        showAlert('danger', 'New passwords do not match');
        return;
    }
    
    const formData = {
        current_password: $('#currentPassword').val(),
        new_password: newPassword
    };
    
    const submitBtn = $('#changePasswordBtn');
    const originalText = submitBtn.html();
    
    submitBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Changing...').prop('disabled', true);
    
    $.ajax({
        url: 'api/users/password',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(formData)
    })
    .done(function(response) {
        if (response.success) {
            showAlert('success', 'Password changed successfully!');
            $('#passwordForm')[0].reset();
        } else {
            showAlert('danger', response.message);
        }
    })
    .fail(function(xhr) {
        const response = xhr.responseJSON;
        showAlert('danger', response ? response.message : 'Failed to change password');
    })
    .always(function() {
        submitBtn.html(originalText).prop('disabled', false);
    });
});

// Password confirmation validation
$('#confirmNewPassword').on('input', function() {
    const newPassword = $('#newPassword').val();
    const confirmPassword = $(this).val();
    
    if (newPassword !== confirmPassword) {
        $(this).addClass('is-invalid');
        if (!$(this).next('.invalid-feedback').length) {
            $(this).after('<div class="invalid-feedback">Passwords do not match</div>');
        }
    } else {
        $(this).removeClass('is-invalid');
        $(this).next('.invalid-feedback').remove();
    }
});
</script>

