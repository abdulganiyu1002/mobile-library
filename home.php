<div class="row">
    <div class="col-12">
        <!-- Hero Section -->
        <div class="card bg-gradient-primary text-white mb-4">
            <div class="card-body text-center py-5">
                <h1 class="display-4 fw-bold mb-3">
                    <i class="fas fa-book-open me-3"></i>Welcome to Mobile Library
                </h1>
                <p class="lead mb-4">Your digital gateway to a world of knowledge and literature</p>
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <p class="mb-4">Discover thousands of books, manage your reading journey, and explore new worlds of knowledge with our comprehensive library management system.</p>
                    </div>
                </div>
                <?php if (!$is_logged_in): ?>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="index.php?page=register" class="btn btn-light btn-lg">
                        <i class="fas fa-user-plus me-2"></i>Get Started
                    </a>
                    <a href="index.php?page=login" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
                <?php else: ?>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <?php if ($current_user['is_admin']): ?>
                    <a href="index.php?page=admin-dashboard" class="btn btn-light btn-lg">
                        <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                    </a>
                    <?php else: ?>
                    <a href="index.php?page=user-dashboard" class="btn btn-light btn-lg">
                        <i class="fas fa-tachometer-alt me-2"></i>My Dashboard
                    </a>
                    <?php endif; ?>
                    <a href="index.php?page=browse-books" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-search me-2"></i>Browse Books
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-5 text-gradient">Why Choose Mobile Library?</h2>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <div class="bg-gradient-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fas fa-search fa-2x"></i>
                </div>
                <h5 class="card-title">Easy Book Discovery</h5>
                <p class="card-text">Search and filter through our extensive collection of books by title, author, genre, and availability.</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <div class="bg-gradient-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fas fa-book-reader fa-2x"></i>
                </div>
                <h5 class="card-title">Simple Borrowing</h5>
                <p class="card-text">Borrow books with just a click and manage your reading list with our intuitive interface.</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <div class="bg-gradient-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fas fa-clock fa-2x"></i>
                </div>
                <h5 class="card-title">Track Due Dates</h5>
                <p class="card-text">Never miss a return date with our automatic tracking and notification system.</p>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Section -->
<?php
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get book statistics
    $book_query = "SELECT COUNT(*) as total_books, SUM(copies) as total_copies, SUM(available_copies) as available_copies FROM books";
    $book_stmt = $db->prepare($book_query);
    $book_stmt->execute();
    $book_stats = $book_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user statistics
    $user_query = "SELECT COUNT(*) as total_users FROM users WHERE is_admin = 0";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute();
    $user_stats = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get borrowing statistics
    $borrowing_query = "SELECT COUNT(*) as active_borrowings FROM borrowings WHERE status = 'borrowed'";
    $borrowing_stmt = $db->prepare($borrowing_query);
    $borrowing_stmt->execute();
    $borrowing_stats = $borrowing_stmt->fetch(PDO::FETCH_ASSOC);
    
    $db = null;
?>
<div class="row mb-5">
    <div class="col-12">
        <h2 class="text-center mb-5 text-gradient">Library Statistics</h2>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card dashboard-card info text-center">
            <div class="card-body">
                <div class="display-4 fw-bold"><?php echo number_format($book_stats['total_books']); ?></div>
                <p class="lead mb-0">Total Books</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card dashboard-card success text-center">
            <div class="card-body">
                <div class="display-4 fw-bold"><?php echo number_format($book_stats['available_copies']); ?></div>
                <p class="lead mb-0">Available Copies</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card dashboard-card warning text-center">
            <div class="card-body">
                <div class="display-4 fw-bold"><?php echo number_format($user_stats['total_users']); ?></div>
                <p class="lead mb-0">Registered Users</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card dashboard-card danger text-center">
            <div class="card-body">
                <div class="display-4 fw-bold"><?php echo number_format($borrowing_stats['active_borrowings']); ?></div>
                <p class="lead mb-0">Active Borrowings</p>
            </div>
        </div>
    </div>
</div>
<?php
} catch (Exception $e) {
    // Silently handle database errors on home page
}
?>

<!-- Call to Action -->
<?php if (!$is_logged_in): ?>
<div class="row">
    <div class="col-12">
        <div class="card bg-light">
            <div class="card-body text-center py-5">
                <h3 class="mb-3">Ready to Start Your Reading Journey?</h3>
                <p class="lead mb-4">Join thousands of readers who have discovered their next favorite book with Mobile Library.</p>
                <a href="index.php?page=register" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </a>
                <a href="index.php?page=browse-books" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-eye me-2"></i>Browse Books
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

