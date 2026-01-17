<?php
// Get user borrowings
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id = $current_user['id'];
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    // Build query
    $query = "SELECT 
        b.id, b.borrow_date, b.due_date, b.return_date, b.status,
        bk.title, bk.author, bk.isbn, bk.genre,
        DATEDIFF(CURDATE(), b.due_date) as days_overdue,
        DATEDIFF(b.due_date, CURDATE()) as days_until_due
        FROM borrowings b
        JOIN books bk ON b.book_id = bk.id
        WHERE b.user_id = :user_id";
    
    $count_query = "SELECT COUNT(*) as total FROM borrowings b WHERE b.user_id = :user_id";
    
    if (!empty($status_filter)) {
        $query .= " AND b.status = :status";
        $count_query .= " AND b.status = :status";
    }
    
    $query .= " ORDER BY b.created_at DESC LIMIT :limit OFFSET :offset";
    
    // Get total count
    $count_stmt = $db->prepare($count_query);
    $count_stmt->bindParam(':user_id', $user_id);
    if (!empty($status_filter)) {
        $count_stmt->bindParam(':status', $status_filter);
    }
    $count_stmt->execute();
    $total_borrowings = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_borrowings / $limit);
    
    // Get borrowings
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    if (!empty($status_filter)) {
        $stmt->bindParam(':status', $status_filter);
    }
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get status counts
    $status_query = "SELECT 
        status,
        COUNT(*) as count
        FROM borrowings 
        WHERE user_id = :user_id 
        GROUP BY status";
    $status_stmt = $db->prepare($status_query);
    $status_stmt->bindParam(':user_id', $user_id);
    $status_stmt->execute();
    $status_counts = [];
    while ($row = $status_stmt->fetch(PDO::FETCH_ASSOC)) {
        $status_counts[$row['status']] = $row['count'];
    }
    
    $db = null;
} catch (Exception $e) {
    $error_message = "Error loading borrowings: " . $e->getMessage();
    $borrowings = [];
    $status_counts = [];
    $total_borrowings = 0;
    $total_pages = 0;
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-book-reader me-2"></i>My Borrowings</h2>
            <div class="text-muted">
                <?php echo number_format($total_borrowings); ?> total borrowings
            </div>
        </div>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
</div>
<?php else: ?>

<!-- Status Filter Tabs -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <ul class="nav nav-pills justify-content-center">
                    <li class="nav-item">
                        <a class="nav-link <?php echo empty($status_filter) ? 'active' : ''; ?>" 
                           href="index.php?page=my-borrowings">
                            <i class="fas fa-list me-1"></i>All 
                            <span class="badge bg-light text-dark ms-1">
                                <?php echo array_sum($status_counts); ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'borrowed' ? 'active' : ''; ?>" 
                           href="index.php?page=my-borrowings&status=borrowed">
                            <i class="fas fa-book-open me-1"></i>Currently Reading 
                            <span class="badge bg-light text-dark ms-1">
                                <?php echo isset($status_counts['borrowed']) ? $status_counts['borrowed'] : 0; ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'returned' ? 'active' : ''; ?>" 
                           href="index.php?page=my-borrowings&status=returned">
                            <i class="fas fa-check-circle me-1"></i>Completed 
                            <span class="badge bg-light text-dark ms-1">
                                <?php echo isset($status_counts['returned']) ? $status_counts['returned'] : 0; ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $status_filter === 'overdue' ? 'active' : ''; ?>" 
                           href="index.php?page=my-borrowings&status=overdue">
                            <i class="fas fa-exclamation-triangle me-1"></i>Overdue 
                            <span class="badge bg-danger ms-1">
                                <?php echo isset($status_counts['overdue']) ? $status_counts['overdue'] : 0; ?>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Borrowings List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5>
                    <i class="fas fa-list me-2"></i>
                    <?php 
                    switch($status_filter) {
                        case 'borrowed': echo 'Currently Reading'; break;
                        case 'returned': echo 'Completed Books'; break;
                        case 'overdue': echo 'Overdue Books'; break;
                        default: echo 'All Borrowings'; break;
                    }
                    ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($borrowings)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book-open fa-5x text-muted mb-3"></i>
                        <h4>No borrowings found</h4>
                        <p class="text-muted">
                            <?php if (empty($status_filter)): ?>
                                You haven't borrowed any books yet.
                            <?php else: ?>
                                No books found with status: <?php echo ucfirst($status_filter); ?>
                            <?php endif; ?>
                        </p>
                        <a href="index.php?page=browse-books" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Browse Books
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Borrowed Date</th>
                                    <th>Due Date</th>
                                    <th>Return Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($borrowings as $borrowing): ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($borrowing['title']); ?></strong><br>
                                            <small class="text-muted">
                                                by <?php echo htmlspecialchars($borrowing['author']); ?>
                                                <?php if (!empty($borrowing['genre'])): ?>
                                                    • <?php echo htmlspecialchars($borrowing['genre']); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($borrowing['borrow_date'])); ?></td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($borrowing['due_date'])); ?>
                                        <?php if ($borrowing['status'] === 'borrowed'): ?>
                                            <br>
                                            <small class="<?php echo $borrowing['days_until_due'] < 0 ? 'text-danger' : ($borrowing['days_until_due'] <= 3 ? 'text-warning' : 'text-success'); ?>">
                                                <?php 
                                                if ($borrowing['days_until_due'] < 0) {
                                                    echo abs($borrowing['days_until_due']) . ' days overdue';
                                                } elseif ($borrowing['days_until_due'] == 0) {
                                                    echo 'Due today';
                                                } else {
                                                    echo $borrowing['days_until_due'] . ' days left';
                                                }
                                                ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($borrowing['return_date']): ?>
                                            <?php echo date('M j, Y', strtotime($borrowing['return_date'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not returned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        $status_icon = '';
                                        switch ($borrowing['status']) {
                                            case 'borrowed':
                                                if ($borrowing['days_until_due'] < 0) {
                                                    $status_class = 'status-overdue';
                                                    $status_icon = 'fas fa-exclamation-triangle';
                                                } else {
                                                    $status_class = 'status-borrowed';
                                                    $status_icon = 'fas fa-book-open';
                                                }
                                                break;
                                            case 'returned':
                                                $status_class = 'status-returned';
                                                $status_icon = 'fas fa-check-circle';
                                                break;
                                            case 'overdue':
                                                $status_class = 'status-overdue';
                                                $status_icon = 'fas fa-exclamation-triangle';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <i class="<?php echo $status_icon; ?> me-1"></i>
                                            <?php echo ucfirst($borrowing['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($borrowing['status'] === 'borrowed'): ?>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-success return-btn" 
                                                        data-borrowing-id="<?php echo $borrowing['id']; ?>"
                                                        title="Return Book">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                                <button class="btn btn-warning extend-btn" 
                                                        data-borrowing-id="<?php echo $borrowing['id']; ?>"
                                                        data-due-date="<?php echo $borrowing['due_date']; ?>"
                                                        title="Extend Due Date">
                                                    <i class="fas fa-calendar-plus"></i>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Borrowings pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=my-borrowings&p=<?php echo $page - 1; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?>">
                                    <i class="fas fa-chevron-left me-1"></i>Previous
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=my-borrowings&p=<?php echo $i; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=my-borrowings&p=<?php echo $page + 1; ?><?php echo !empty($status_filter) ? '&status=' . $status_filter : ''; ?>">
                                    Next<i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

