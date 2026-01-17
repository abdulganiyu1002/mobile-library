<?php
// Get statistics for dashboard
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Book statistics
    $book_query = "SELECT 
        COUNT(*) as total_books,
        SUM(copies) as total_copies,
        SUM(available_copies) as available_copies,
        COUNT(DISTINCT genre) as total_genres
        FROM books";
    $book_stmt = $db->prepare($book_query);
    $book_stmt->execute();
    $book_stats = $book_stmt->fetch(PDO::FETCH_ASSOC);
    
    // User statistics
    $user_query = "SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users
        FROM users WHERE is_admin = 0";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute();
    $user_stats = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Borrowing statistics
    $borrowing_query = "SELECT 
        COUNT(*) as total_borrowings,
        SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as active_borrowings,
        SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as completed_borrowings,
        SUM(CASE WHEN status = 'borrowed' AND due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_borrowings
        FROM borrowings";
    $borrowing_stmt = $db->prepare($borrowing_query);
    $borrowing_stmt->execute();
    $borrowing_stats = $borrowing_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Recent activities
    $recent_query = "SELECT 
        b.id, b.borrow_date, b.due_date, b.status,
        u.name as user_name, u.email as user_email,
        bk.title as book_title, bk.author as book_author
        FROM borrowings b
        JOIN users u ON b.user_id = u.id
        JOIN books bk ON b.book_id = bk.id
        ORDER BY b.created_at DESC
        LIMIT 10";
    $recent_stmt = $db->prepare($recent_query);
    $recent_stmt->execute();
    $recent_activities = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Most borrowed books
    $popular_query = "SELECT 
        bk.title, bk.author, COUNT(b.id) as borrow_count
        FROM books bk
        LEFT JOIN borrowings b ON bk.id = b.book_id
        GROUP BY bk.id
        ORDER BY borrow_count DESC
        LIMIT 5";
    $popular_stmt = $db->prepare($popular_query);
    $popular_stmt->execute();
    $popular_books = $popular_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $db = null;
} catch (Exception $e) {
    $error_message = "Error loading dashboard data: " . $e->getMessage();
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h2><i class="fas fa-tachometer-alt"></i>Admin Dashboard</h2>
                <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($current_user['name']); ?>!</p>
            </div>
            <div class="text-muted">
                <small><?php echo date('l, F j, Y'); ?></small>
            </div>
        </div>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
</div>
<?php else: ?>

<!-- Statistics Cards -->
<div class="row mb-6">
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="dashboard-card">
            <div class="display-4"><?php echo number_format($book_stats['total_books']); ?></div>
            <p class="lead">Total Books</p>
            <small><?php echo number_format($book_stats['total_genres']); ?> genres available</small>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="dashboard-card success">
            <div class="display-4"><?php echo number_format($user_stats['total_users']); ?></div>
            <p class="lead">Total Users</p>
            <small><?php echo number_format($user_stats['new_users']); ?> new this month</small>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="dashboard-card warning">
            <div class="display-4"><?php echo number_format($borrowing_stats['active_borrowings']); ?></div>
            <p class="lead">Active Borrowings</p>
            <small><?php echo number_format($borrowing_stats['completed_borrowings']); ?> completed</small>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="dashboard-card danger">
            <div class="display-4"><?php echo number_format($borrowing_stats['overdue_borrowings']); ?></div>
            <p class="lead">Overdue Books</p>
            <small>Need immediate attention</small>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-6">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bolt"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="index.php?page=add-book" class="btn btn-primary w-100 py-4 d-flex flex-column align-items-center">
                            <i class="fas fa-plus-circle fa-2x mb-2"></i>
                            <span>Add New Book</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="index.php?page=manage-books" class="btn btn-success w-100 py-4 d-flex flex-column align-items-center">
                            <i class="fas fa-book fa-2x mb-2"></i>
                            <span>Manage Books</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="index.php?page=manage-users" class="btn btn-info w-100 py-4 d-flex flex-column align-items-center">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <span>Manage Users</span>
                        </a>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <a href="index.php?page=overdue-books" class="btn btn-warning w-100 py-4 d-flex flex-column align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <span>Overdue Books</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activities and Popular Books -->
<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-history me-2"></i>Recent Activities</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activities)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>No recent activities</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Book</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activities as $activity): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($activity['user_name']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($activity['user_email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($activity['book_title']); ?></strong>
                                            <br><small class="text-muted">by <?php echo htmlspecialchars($activity['book_author']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <?php echo date('M j, Y', strtotime($activity['borrow_date'])); ?>
                                            <br><small class="text-muted">Due: <?php echo date('M j, Y', strtotime($activity['due_date'])); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($activity['status']) {
                                            case 'borrowed':
                                                $status_class = 'status-borrowed';
                                                break;
                                            case 'returned':
                                                $status_class = 'status-returned';
                                                break;
                                            case 'overdue':
                                                $status_class = 'status-overdue';
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($activity['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-4">
                        <a href="index.php?page=borrowing-history" class="btn btn-outline-primary">
                            <i class="fas fa-eye"></i>View All Activities
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-star"></i>Popular Books</h5>
            </div>
            <div class="card-body">
                <?php if (empty($popular_books)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-book fa-3x mb-3"></i>
                        <p>No borrowing data yet</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($popular_books as $index => $book): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start border-0 px-0 py-3">
                            <div class="me-auto">
                                <div class="fw-bold text-gray-900"><?php echo htmlspecialchars($book['title']); ?></div>
                                <small class="text-muted">by <?php echo htmlspecialchars($book['author']); ?></small>
                            </div>
                            <span class="badge badge-primary"><?php echo $book['borrow_count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="index.php?page=manage-books" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye"></i>View All Books
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

