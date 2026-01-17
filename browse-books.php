<?php
// Get books and genres for the page
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get search parameters
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $genre = isset($_GET['genre']) ? $_GET['genre'] : '';
    $available_only = isset($_GET['available']) ? true : false;
    $page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;
    
    // Build query
    $query = "SELECT * FROM books WHERE 1=1";
    $count_query = "SELECT COUNT(*) as total FROM books WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
        $count_query .= " AND (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
        $params[':search'] = "%{$search}%";
    }
    
    if (!empty($genre)) {
        $query .= " AND genre = :genre";
        $count_query .= " AND genre = :genre";
        $params[':genre'] = $genre;
    }
    
    if ($available_only) {
        $query .= " AND available_copies > 0";
        $count_query .= " AND available_copies > 0";
    }
    
    $query .= " ORDER BY title ASC LIMIT :limit OFFSET :offset";
    
    // Get total count
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_books = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_books / $limit);
    
    // Get books
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all genres for filter
    $genre_query = "SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL AND genre != '' ORDER BY genre ASC";
    $genre_stmt = $db->prepare($genre_query);
    $genre_stmt->execute();
    $genres = $genre_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $db = null;
} catch (Exception $e) {
    $error_message = "Error loading books: " . $e->getMessage();
    $books = [];
    $genres = [];
    $total_books = 0;
    $total_pages = 0;
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-search me-2"></i>Browse Books</h2>
            <div class="text-muted">
                <?php echo number_format($total_books); ?> books found
            </div>
        </div>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
</div>
<?php endif; ?>

<!-- Search and Filter -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="index.php" class="search-form">
                    <input type="hidden" name="page" value="browse-books">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="search-box">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" class="form-control search-input" name="search" 
                                       placeholder="Search by title, author, or ISBN..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="genre">
                                <option value="">All Genres</option>
                                <?php foreach ($genres as $g): ?>
                                <option value="<?php echo htmlspecialchars($g['genre']); ?>" 
                                        <?php echo $genre === $g['genre'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($g['genre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="available" 
                                       id="availableOnly" <?php echo $available_only ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="availableOnly">
                                    Available only
                                </label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>Search
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Books Grid -->
<div class="row" id="booksContainer">
    <?php if (empty($books)): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-book fa-5x text-muted mb-3"></i>
                <h4>No books found</h4>
                <p class="text-muted">Try adjusting your search criteria or browse all books.</p>
                <a href="index.php?page=browse-books" class="btn btn-primary">
                    <i class="fas fa-refresh me-1"></i>Show All Books
                </a>
            </div>
        </div>
    </div>
    <?php else: ?>
        <?php foreach ($books as $book): ?>
        <div class="col-md-4 col-lg-3 mb-4">
            <div class="card book-card h-100">
                <div class="card-img-top">
                    <i class="fas fa-book"></i>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                    <p class="card-text">
                        <strong>Author:</strong> <?php echo htmlspecialchars($book['author']); ?><br>
                        <strong>Genre:</strong> <?php echo htmlspecialchars($book['genre']); ?><br>
                        <strong>Year:</strong> <?php echo htmlspecialchars($book['publication_year']); ?><br>
                        <strong>Available:</strong> 
                        <span class="available-copies"><?php echo $book['available_copies']; ?></span>
                        /<?php echo $book['copies']; ?>
                    </p>
                    
                    <?php if (!empty($book['description'])): ?>
                    <p class="card-text">
                        <small class="text-muted">
                            <?php echo htmlspecialchars(substr($book['description'], 0, 100)); ?>
                            <?php if (strlen($book['description']) > 100): ?>...<?php endif; ?>
                        </small>
                    </p>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="index.php?page=book-details&id=<?php echo $book['id']; ?>" 
                           class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye me-1"></i>Details
                        </a>
                        
                        <?php if ($is_logged_in && !$current_user['is_admin']): ?>
                            <?php if ($book['available_copies'] > 0): ?>
                                <button class="btn btn-primary btn-sm borrow-btn" 
                                        data-book-id="<?php echo $book['id']; ?>">
                                    <i class="fas fa-book-reader me-1"></i>Borrow
                                </button>
                            <?php else: ?>
                                <button class="btn btn-secondary btn-sm" disabled>
                                    <i class="fas fa-times me-1"></i>Unavailable
                                </button>
                            <?php endif; ?>
                        <?php elseif (!$is_logged_in): ?>
                            <a href="index.php?page=login" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-sign-in-alt me-1"></i>Login to Borrow
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="row">
    <div class="col-12">
        <nav aria-label="Books pagination">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=browse-books&p=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre); ?><?php echo $available_only ? '&available=1' : ''; ?>">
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
                    <a class="page-link" href="?page=browse-books&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre); ?><?php echo $available_only ? '&available=1' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=browse-books&p=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre); ?><?php echo $available_only ? '&available=1' : ''; ?>">
                        Next<i class="fas fa-chevron-right ms-1"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</div>
<?php endif; ?>

